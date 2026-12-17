-- DHISHAN Ticketing Platform — Transactional Atomic Operations (Migration 002)

-- 1. Atomic Individual Registration & Ticket Issuance
CREATE OR REPLACE FUNCTION create_individual_booking(
    p_event_id UUID,
    p_user_id UUID,
    p_full_name TEXT,
    p_roll_number TEXT,
    p_normalized_roll TEXT,
    p_email TEXT,
    p_country_code TEXT,
    p_mobile_number TEXT,
    p_normalized_mobile TEXT,
    p_department TEXT,
    p_academic_year TEXT,
    p_idempotency_key TEXT,
    p_booking_reference TEXT,
    p_ticket_id UUID,
    p_ticket_reference TEXT,
    p_qr_token_hash TEXT
)
RETURNS TABLE (
    booking_id UUID,
    booking_reference TEXT,
    ticket_id UUID,
    ticket_reference TEXT,
    student_profile_id UUID,
    verification_status TEXT,
    confirmed_attendees INTEGER,
    total_capacity INTEGER,
    idempotent_replay BOOLEAN
) AS $$
#variable_conflict use_column
DECLARE
    v_event events%ROWTYPE;
    v_existing_booking RECORD;
    v_student_id UUID;
    v_booking_id UUID;
    v_roster student_roster%ROWTYPE;
    v_verification TEXT := 'pending';
    v_now TIMESTAMPTZ := NOW();
BEGIN
    -- Step A: Idempotency check (same Google user + same key)
    IF p_idempotency_key IS NOT NULL AND length(trim(p_idempotency_key)) > 0 THEN
        SELECT b.id AS b_id, b.booking_reference AS b_ref, t.id AS t_id, t.ticket_reference AS t_ref,
               b.student_profile_id AS sp_id, sp.verification_status AS v_stat
        INTO v_existing_booking
        FROM bookings b
        JOIN tickets t ON t.booking_id = b.id
        JOIN student_profiles sp ON sp.id = b.student_profile_id
        WHERE b.user_id = p_user_id AND b.idempotency_key = p_idempotency_key
        LIMIT 1;

        IF FOUND THEN
            SELECT * INTO v_event FROM events WHERE id = p_event_id;
            RETURN QUERY SELECT
                v_existing_booking.b_id,
                v_existing_booking.b_ref,
                v_existing_booking.t_id,
                v_existing_booking.t_ref,
                v_existing_booking.sp_id,
                v_existing_booking.v_stat,
                v_event.confirmed_attendees,
                v_event.total_capacity,
                TRUE;
            RETURN;
        END IF;
    END IF;

    -- Step B: Lock the event row FOR UPDATE to serialize capacity checks
    SELECT * INTO v_event FROM events WHERE id = p_event_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'EVENT_NOT_FOUND';
    END IF;

    IF v_event.registration_status <> 'open' THEN
        RAISE EXCEPTION 'REGISTRATION_CLOSED';
    END IF;

    IF v_event.registration_start IS NOT NULL AND v_now < v_event.registration_start THEN
        RAISE EXCEPTION 'REGISTRATION_NOT_STARTED';
    END IF;

    IF v_event.registration_end IS NOT NULL AND v_now > v_event.registration_end THEN
        RAISE EXCEPTION 'REGISTRATION_CLOSED';
    END IF;

    IF v_event.confirmed_attendees >= v_event.total_capacity THEN
        RAISE EXCEPTION 'CAPACITY_FULL';
    END IF;

    -- Step C: Check roll-number uniqueness across ALL Google accounts for this event
    IF EXISTS (
        SELECT 1 FROM bookings
        WHERE event_id = p_event_id
          AND normalized_roll_number = p_normalized_roll
          AND status = 'confirmed'
    ) THEN
        RAISE EXCEPTION 'DUPLICATE_ROLL_NUMBER';
    END IF;

    -- Optional admin-enabled mobile uniqueness policy (OFF by default)
    IF v_event.enforce_unique_mobile THEN
        IF EXISTS (
            SELECT 1 FROM bookings b
            JOIN student_profiles sp ON sp.id = b.student_profile_id
            WHERE b.event_id = p_event_id
              AND b.status = 'confirmed'
              AND sp.normalized_mobile_number = p_normalized_mobile
        ) THEN
            RAISE EXCEPTION 'DUPLICATE_MOBILE_POLICY';
        END IF;
    END IF;

    -- Step D: Compare against official student_roster if present
    SELECT * INTO v_roster FROM student_roster WHERE normalized_roll_number = p_normalized_roll LIMIT 1;
    IF FOUND THEN
        IF lower(trim(v_roster.full_name)) = lower(trim(p_full_name))
           AND lower(trim(v_roster.department)) = lower(trim(p_department))
           AND lower(trim(v_roster.academic_year)) = lower(trim(p_academic_year)) THEN
            v_verification := 'verified';
        ELSE
            v_verification := 'mismatch';
        END IF;
    END IF;

    -- Step E: Create exactly ONE student_profile
    INSERT INTO student_profiles (
        roll_number, normalized_roll_number, full_name, email,
        country_code, mobile_number, normalized_mobile_number,
        department, academic_year, verification_status
    ) VALUES (
        p_roll_number, p_normalized_roll, p_full_name, p_email,
        p_country_code, p_mobile_number, p_normalized_mobile,
        p_department, p_academic_year, v_verification
    ) RETURNING id INTO v_student_id;

    -- Step F: Create exactly ONE booking
    INSERT INTO bookings (
        event_id, user_id, student_profile_id, normalized_roll_number,
        booking_reference, status, idempotency_key
    ) VALUES (
        p_event_id, p_user_id, v_student_id, p_normalized_roll,
        p_booking_reference, 'confirmed', NULLIF(trim(p_idempotency_key), '')
    ) RETURNING id INTO v_booking_id;

    -- Step G: Create exactly ONE ticket (storing only qr_token_hash)
    INSERT INTO tickets (
        id, booking_id, ticket_reference,
        attendee_name_snapshot, attendee_roll_number_snapshot,
        qr_token_hash, status
    ) VALUES (
        p_ticket_id, v_booking_id, p_ticket_reference,
        p_full_name, p_roll_number,
        p_qr_token_hash, 'active'
    );

    -- Step H: Update confirmed attendee count atomically
    UPDATE events
    SET confirmed_attendees = events.confirmed_attendees + 1
    WHERE events.id = p_event_id
    RETURNING events.confirmed_attendees INTO v_event.confirmed_attendees;

    RETURN QUERY SELECT
        v_booking_id,
        p_booking_reference,
        p_ticket_id,
        p_ticket_reference,
        v_student_id,
        v_verification,
        v_event.confirmed_attendees,
        v_event.total_capacity,
        FALSE;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER SET search_path = public;


-- 2. Atomic Cancellation & Capacity Restoration (preserves history)
CREATE OR REPLACE FUNCTION cancel_individual_booking(
    p_booking_id UUID,
    p_actor_id UUID,
    p_is_admin BOOLEAN DEFAULT FALSE
)
RETURNS TABLE (
    booking_id UUID,
    confirmed_attendees INTEGER,
    total_capacity INTEGER
) AS $$
#variable_conflict use_column
DECLARE
    v_booking bookings%ROWTYPE;
    v_ticket tickets%ROWTYPE;
    v_event events%ROWTYPE;
BEGIN
    SELECT * INTO v_booking FROM bookings WHERE id = p_booking_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'BOOKING_NOT_FOUND';
    END IF;

    IF NOT p_is_admin AND v_booking.user_id <> p_actor_id THEN
        RAISE EXCEPTION 'FORBIDDEN';
    END IF;

    IF v_booking.status = 'cancelled' THEN
        RAISE EXCEPTION 'ALREADY_CANCELLED';
    END IF;

    SELECT * INTO v_ticket FROM tickets WHERE tickets.booking_id = p_booking_id FOR UPDATE;
    IF NOT p_is_admin AND FOUND AND v_ticket.checked_in_at IS NOT NULL THEN
        RAISE EXCEPTION 'ALREADY_CHECKED_IN';
    END IF;

    SELECT * INTO v_event FROM events WHERE id = v_booking.event_id FOR UPDATE;

    UPDATE bookings
    SET status = 'cancelled', cancelled_at = NOW()
    WHERE bookings.id = p_booking_id;

    UPDATE tickets
    SET status = 'cancelled'
    WHERE tickets.booking_id = p_booking_id;

    UPDATE events
    SET confirmed_attendees = GREATEST(0, events.confirmed_attendees - 1)
    WHERE events.id = v_booking.event_id
    RETURNING events.confirmed_attendees INTO v_event.confirmed_attendees;

    RETURN QUERY SELECT p_booking_id, v_event.confirmed_attendees, v_event.total_capacity;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER SET search_path = public;


-- 3. Atomic QR Check-In Verification
CREATE OR REPLACE FUNCTION verify_and_checkin_ticket(
    p_event_id UUID,
    p_qr_token_hash TEXT,
    p_ticket_reference TEXT,
    p_staff_id UUID
)
RETURNS TABLE (
    result_code TEXT,
    ticket_id UUID,
    ticket_reference TEXT,
    attendee_name TEXT,
    roll_number TEXT,
    department TEXT,
    academic_year TEXT,
    checked_in_at TIMESTAMPTZ
) AS $$
#variable_conflict use_column
DECLARE
    v_ticket tickets%ROWTYPE;
    v_booking bookings%ROWTYPE;
    v_sp student_profiles%ROWTYPE;
    v_now TIMESTAMPTZ := NOW();
BEGIN
    IF p_qr_token_hash IS NOT NULL AND length(trim(p_qr_token_hash)) > 0 THEN
        SELECT * INTO v_ticket FROM tickets WHERE tickets.qr_token_hash = p_qr_token_hash FOR UPDATE;
    ELSIF p_ticket_reference IS NOT NULL AND length(trim(p_ticket_reference)) > 0 THEN
        SELECT * INTO v_ticket FROM tickets WHERE upper(tickets.ticket_reference) = upper(trim(p_ticket_reference)) FOR UPDATE;
    ELSE
        RETURN QUERY SELECT 'INVALID'::TEXT, NULL::UUID, NULL::TEXT, NULL::TEXT, NULL::TEXT, NULL::TEXT, NULL::TEXT, NULL::TIMESTAMPTZ;
        RETURN;
    END IF;

    IF NOT FOUND THEN
        RETURN QUERY SELECT 'INVALID'::TEXT, NULL::UUID, NULL::TEXT, NULL::TEXT, NULL::TEXT, NULL::TEXT, NULL::TEXT, NULL::TIMESTAMPTZ;
        RETURN;
    END IF;

    SELECT * INTO v_booking FROM bookings WHERE id = v_ticket.booking_id;
    IF NOT FOUND OR v_booking.event_id <> p_event_id THEN
        RETURN QUERY SELECT 'INVALID'::TEXT, NULL::UUID, NULL::TEXT, NULL::TEXT, NULL::TEXT, NULL::TEXT, NULL::TEXT, NULL::TIMESTAMPTZ;
        RETURN;
    END IF;

    SELECT * INTO v_sp FROM student_profiles WHERE id = v_booking.student_profile_id;

    IF v_ticket.status = 'revoked' OR v_ticket.status = 'cancelled' OR v_booking.status = 'cancelled' THEN
        RETURN QUERY SELECT 'REVOKED'::TEXT, v_ticket.id, v_ticket.ticket_reference,
            v_ticket.attendee_name_snapshot, v_ticket.attendee_roll_number_snapshot,
            v_sp.department, v_sp.academic_year, v_ticket.checked_in_at;
        RETURN;
    END IF;

    IF v_ticket.checked_in_at IS NOT NULL THEN
        RETURN QUERY SELECT 'ALREADY_SCANNED'::TEXT, v_ticket.id, v_ticket.ticket_reference,
            v_ticket.attendee_name_snapshot, v_ticket.attendee_roll_number_snapshot,
            v_sp.department, v_sp.academic_year, v_ticket.checked_in_at;
        RETURN;
    END IF;

    UPDATE tickets
    SET checked_in_at = v_now, checked_in_by = p_staff_id
    WHERE id = v_ticket.id;

    RETURN QUERY SELECT 'VALID'::TEXT, v_ticket.id, v_ticket.ticket_reference,
        v_ticket.attendee_name_snapshot, v_ticket.attendee_roll_number_snapshot,
        v_sp.department, v_sp.academic_year, v_now;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER SET search_path = public;


-- 4. Super Admin Hard Delete of Mistaken Registration (frees roll number & restores seat)
CREATE OR REPLACE FUNCTION delete_individual_booking(
    p_booking_id UUID,
    p_actor_id UUID
)
RETURNS TABLE (
    deleted_booking_id UUID,
    confirmed_attendees INTEGER,
    total_capacity INTEGER,
    roll_number TEXT,
    full_name TEXT,
    ticket_reference TEXT,
    booking_reference TEXT,
    previous_status TEXT
) AS $$
#variable_conflict use_column
DECLARE
    v_booking bookings%ROWTYPE;
    v_sp student_profiles%ROWTYPE;
    v_ticket tickets%ROWTYPE;
    v_event events%ROWTYPE;
BEGIN
    SELECT * INTO v_booking FROM bookings WHERE bookings.id = p_booking_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'BOOKING_NOT_FOUND';
    END IF;

    SELECT * INTO v_sp FROM student_profiles WHERE student_profiles.id = v_booking.student_profile_id FOR UPDATE;
    SELECT * INTO v_ticket FROM tickets WHERE tickets.booking_id = p_booking_id FOR UPDATE;
    SELECT * INTO v_event FROM events WHERE events.id = v_booking.event_id FOR UPDATE;

    DELETE FROM tickets WHERE tickets.booking_id = p_booking_id;
    DELETE FROM bookings WHERE bookings.id = p_booking_id;
    DELETE FROM student_profiles WHERE student_profiles.id = v_booking.student_profile_id;

    IF v_booking.status = 'confirmed' THEN
        UPDATE events
        SET confirmed_attendees = GREATEST(0, events.confirmed_attendees - 1),
            updated_at = NOW()
        WHERE events.id = v_booking.event_id
        RETURNING events.confirmed_attendees INTO v_event.confirmed_attendees;
    END IF;

    RETURN QUERY SELECT
        p_booking_id,
        v_event.confirmed_attendees,
        v_event.total_capacity,
        v_sp.roll_number,
        v_sp.full_name,
        v_ticket.ticket_reference,
        v_booking.booking_reference,
        v_booking.status;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER SET search_path = public;
