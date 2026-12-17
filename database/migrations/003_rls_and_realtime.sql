-- DHISHAN Ticketing Platform — Row Level Security & Realtime (Migration 003)

-- Role Helper Functions (SECURITY DEFINER to avoid recursive RLS lookups)
CREATE OR REPLACE FUNCTION get_my_role()
RETURNS TEXT AS $$
    SELECT role FROM profiles WHERE id = auth.uid();
$$ LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public;

CREATE OR REPLACE FUNCTION is_admin_manager()
RETURNS BOOLEAN AS $$
    SELECT EXISTS (
        SELECT 1 FROM profiles
        WHERE id = auth.uid() AND role IN ('super_admin', 'event_admin')
    );
$$ LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public;

CREATE OR REPLACE FUNCTION is_entry_staff()
RETURNS BOOLEAN AS $$
    SELECT EXISTS (
        SELECT 1 FROM profiles
        WHERE id = auth.uid() AND role IN ('super_admin', 'event_admin', 'entry_coordinator')
    );
$$ LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public;

-- Enable RLS on all tables
ALTER TABLE profiles ENABLE ROW LEVEL SECURITY;
ALTER TABLE student_profiles ENABLE ROW LEVEL SECURITY;
ALTER TABLE events ENABLE ROW LEVEL SECURITY;
ALTER TABLE bookings ENABLE ROW LEVEL SECURITY;
ALTER TABLE tickets ENABLE ROW LEVEL SECURITY;
ALTER TABLE student_roster ENABLE ROW LEVEL SECURITY;
ALTER TABLE admin_audit_logs ENABLE ROW LEVEL SECURITY;
ALTER TABLE event_announcements ENABLE ROW LEVEL SECURITY;
ALTER TABLE rate_limits ENABLE ROW LEVEL SECURITY;

-- PROFILES policies
DROP POLICY IF EXISTS profiles_self_read ON profiles;
CREATE POLICY profiles_self_read ON profiles
    FOR SELECT USING (id = auth.uid() OR is_admin_manager());

DROP POLICY IF EXISTS profiles_self_update ON profiles;
CREATE POLICY profiles_self_update ON profiles
    FOR UPDATE USING (id = auth.uid())
    WITH CHECK (id = auth.uid() AND role = get_my_role());

-- EVENTS policies (public read of capacity & status; admin write only)
DROP POLICY IF EXISTS events_public_read ON events;
CREATE POLICY events_public_read ON events
    FOR SELECT USING (TRUE);

DROP POLICY IF EXISTS events_admin_manage ON events;
CREATE POLICY events_admin_manage ON events
    FOR ALL USING (is_admin_manager()) WITH CHECK (is_admin_manager());

-- STUDENT_PROFILES policies (never publicly readable; only booking owner or admin manager)
DROP POLICY IF EXISTS student_profiles_owner_or_admin ON student_profiles;
CREATE POLICY student_profiles_owner_or_admin ON student_profiles
    FOR SELECT USING (
        is_admin_manager() OR EXISTS (
            SELECT 1 FROM bookings b WHERE b.student_profile_id = student_profiles.id AND b.user_id = auth.uid()
        )
    );

-- BOOKINGS policies (owner or admin manager read; all mutations go through server/RPC)
DROP POLICY IF EXISTS bookings_owner_or_admin ON bookings;
CREATE POLICY bookings_owner_or_admin ON bookings
    FOR SELECT USING (user_id = auth.uid() OR is_admin_manager());

-- TICKETS policies (owner or entry staff / admin read; never directly mutable by students)
DROP POLICY IF EXISTS tickets_owner_or_staff ON tickets;
CREATE POLICY tickets_owner_or_staff ON tickets
    FOR SELECT USING (
        is_entry_staff() OR EXISTS (
            SELECT 1 FROM bookings b WHERE b.id = tickets.booking_id AND b.user_id = auth.uid()
        )
    );

-- STUDENT_ROSTER policies (admin managers only)
DROP POLICY IF EXISTS roster_admin_only ON student_roster;
CREATE POLICY roster_admin_only ON student_roster
    FOR ALL USING (is_admin_manager()) WITH CHECK (is_admin_manager());

-- ADMIN_AUDIT_LOGS policies (admin managers read only; inserted via server)
DROP POLICY IF EXISTS audit_logs_admin_read ON admin_audit_logs;
CREATE POLICY audit_logs_admin_read ON admin_audit_logs
    FOR SELECT USING (is_admin_manager());

-- EVENT_ANNOUNCEMENTS policies
DROP POLICY IF EXISTS announcements_read_all ON event_announcements;
CREATE POLICY announcements_read_all ON event_announcements
    FOR SELECT USING (TRUE);

DROP POLICY IF EXISTS announcements_admin_manage ON event_announcements;
CREATE POLICY announcements_admin_manage ON event_announcements
    FOR ALL USING (is_admin_manager()) WITH CHECK (is_admin_manager());

-- Enable Supabase Realtime for live capacity tracking on `events`
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM pg_publication WHERE pubname = 'supabase_realtime') THEN
        IF NOT EXISTS (
            SELECT 1 FROM pg_publication_tables
            WHERE pubname = 'supabase_realtime' AND tablename = 'events'
        ) THEN
            ALTER PUBLICATION supabase_realtime ADD TABLE events;
        END IF;
    END IF;
END $$;
