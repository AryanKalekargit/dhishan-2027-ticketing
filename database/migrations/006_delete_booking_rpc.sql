-- DHISHAN Ticketing Platform — Super Admin Delete Registration RPC (Migration 006)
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
