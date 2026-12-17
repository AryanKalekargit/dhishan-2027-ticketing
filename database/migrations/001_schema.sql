-- DHISHAN Ticketing Platform — PostgreSQL / Supabase Schema Migration 001
-- Government College Of Engineering, Karad

CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- 1. PROFILES (Google-authenticated users + RBAC roles)
CREATE TABLE IF NOT EXISTS profiles (
    id UUID PRIMARY KEY,
    full_name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT,
    role TEXT NOT NULL DEFAULT 'student' CHECK (role IN ('student', 'entry_coordinator', 'event_admin', 'super_admin')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 2. STUDENT_PROFILES (One immutable/audited attendee profile per individual registration)
CREATE TABLE IF NOT EXISTS student_profiles (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    roll_number TEXT NOT NULL,
    normalized_roll_number TEXT NOT NULL,
    full_name TEXT NOT NULL,
    email TEXT NOT NULL,
    country_code TEXT NOT NULL DEFAULT '+91',
    mobile_number TEXT NOT NULL,
    normalized_mobile_number TEXT NOT NULL,
    department TEXT NOT NULL,
    academic_year TEXT NOT NULL,
    verification_status TEXT NOT NULL DEFAULT 'pending' CHECK (verification_status IN ('verified', 'pending', 'mismatch', 'rejected')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_student_profiles_norm_roll ON student_profiles (normalized_roll_number);
CREATE INDEX IF NOT EXISTS idx_student_profiles_norm_mobile ON student_profiles (normalized_mobile_number);
CREATE INDEX IF NOT EXISTS idx_student_profiles_email ON student_profiles (LOWER(email));
CREATE INDEX IF NOT EXISTS idx_student_profiles_dept_year ON student_profiles (department, academic_year);

-- 3. EVENTS
CREATE TABLE IF NOT EXISTS events (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    event_name TEXT NOT NULL,
    edition TEXT NOT NULL,
    venue TEXT NOT NULL DEFAULT 'Open Theatre, GCEK',
    event_date_label TEXT NOT NULL DEFAULT '09th January 2027',
    total_capacity INTEGER NOT NULL CHECK (total_capacity >= 0),
    confirmed_attendees INTEGER NOT NULL DEFAULT 0 CHECK (confirmed_attendees >= 0 AND confirmed_attendees <= total_capacity),
    registration_status TEXT NOT NULL DEFAULT 'open' CHECK (registration_status IN ('open', 'closed', 'paused')),
    registration_start TIMESTAMPTZ,
    registration_end TIMESTAMPTZ,
    enforce_unique_mobile BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 4. BOOKINGS (1 booking = 1 attendee = 1 ticket; preserves cancelled history)
CREATE TABLE IF NOT EXISTS bookings (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    event_id UUID NOT NULL REFERENCES events(id) ON DELETE RESTRICT,
    user_id UUID NOT NULL REFERENCES profiles(id) ON DELETE RESTRICT,
    student_profile_id UUID NOT NULL UNIQUE REFERENCES student_profiles(id) ON DELETE RESTRICT,
    normalized_roll_number TEXT NOT NULL,
    booking_reference TEXT NOT NULL UNIQUE,
    status TEXT NOT NULL DEFAULT 'confirmed' CHECK (status IN ('confirmed', 'cancelled')),
    idempotency_key TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    cancelled_at TIMESTAMPTZ
);

-- Strictly enforce: ONE UNIQUE COLLEGE ROLL NUMBER = ONE ACTIVE TICKET PER EVENT
CREATE UNIQUE INDEX IF NOT EXISTS uq_bookings_active_event_roll
    ON bookings (event_id, normalized_roll_number)
    WHERE status = 'confirmed';

-- Enforce idempotency per submitting account
CREATE UNIQUE INDEX IF NOT EXISTS uq_bookings_user_idempotency
    ON bookings (user_id, idempotency_key)
    WHERE idempotency_key IS NOT NULL;

CREATE INDEX IF NOT EXISTS idx_bookings_user_created ON bookings (user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_bookings_event_status ON bookings (event_id, status);

-- 5. TICKETS (1:1 with booking; stores ONLY SHA-256 hash of QR token)
CREATE TABLE IF NOT EXISTS tickets (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    booking_id UUID NOT NULL UNIQUE REFERENCES bookings(id) ON DELETE RESTRICT,
    ticket_reference TEXT NOT NULL UNIQUE,
    attendee_name_snapshot TEXT NOT NULL,
    attendee_roll_number_snapshot TEXT NOT NULL,
    qr_token_hash TEXT NOT NULL UNIQUE,
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'revoked', 'cancelled')),
    checked_in_at TIMESTAMPTZ,
    checked_in_by UUID REFERENCES profiles(id) ON DELETE SET NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_tickets_qr_hash ON tickets (qr_token_hash);
CREATE INDEX IF NOT EXISTS idx_tickets_reference ON tickets (ticket_reference);
CREATE INDEX IF NOT EXISTS idx_tickets_status ON tickets (status);

-- 6. STUDENT_ROSTER (Official institutional verification roster)
CREATE TABLE IF NOT EXISTS student_roster (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    normalized_roll_number TEXT NOT NULL UNIQUE,
    full_name TEXT NOT NULL,
    department TEXT NOT NULL,
    academic_year TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 7. ADMIN_AUDIT_LOGS
CREATE TABLE IF NOT EXISTS admin_audit_logs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    admin_id UUID REFERENCES profiles(id) ON DELETE SET NULL,
    action TEXT NOT NULL,
    target_type TEXT NOT NULL,
    target_id TEXT NOT NULL,
    metadata JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_audit_logs_created ON admin_audit_logs (created_at DESC);

-- 8. EVENT ANNOUNCEMENTS
CREATE TABLE IF NOT EXISTS event_announcements (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    event_id UUID NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    title TEXT NOT NULL,
    body TEXT NOT NULL,
    priority TEXT NOT NULL DEFAULT 'normal' CHECK (priority IN ('normal', 'important')),
    created_by UUID REFERENCES profiles(id) ON DELETE SET NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 9. RATE LIMITS
CREATE TABLE IF NOT EXISTS rate_limits (
    bucket_key TEXT PRIMARY KEY,
    hits INTEGER NOT NULL DEFAULT 1,
    window_start TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Auto-update updated_at trigger
CREATE OR REPLACE FUNCTION set_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_profiles_updated_at ON profiles;
CREATE TRIGGER trg_profiles_updated_at BEFORE UPDATE ON profiles FOR EACH ROW EXECUTE FUNCTION set_updated_at();

DROP TRIGGER IF EXISTS trg_student_profiles_updated_at ON student_profiles;
CREATE TRIGGER trg_student_profiles_updated_at BEFORE UPDATE ON student_profiles FOR EACH ROW EXECUTE FUNCTION set_updated_at();

DROP TRIGGER IF EXISTS trg_events_updated_at ON events;
CREATE TRIGGER trg_events_updated_at BEFORE UPDATE ON events FOR EACH ROW EXECUTE FUNCTION set_updated_at();
