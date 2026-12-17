-- DHISHAN Ticketing Platform — Initial Event Seed (Migration 004)
-- Government College Of Engineering, Karad

INSERT INTO events (
    id,
    event_name,
    edition,
    venue,
    event_date_label,
    total_capacity,
    confirmed_attendees,
    registration_status,
    enforce_unique_mobile
) VALUES (
    'd2700000-0000-4000-8000-000000002027',
    'DHISHAN — Keynote Talk Series',
    '2027',
    'Open Theatre, GCEK',
    '09th January 2027',
    500,
    0,
    'open',
    FALSE
) ON CONFLICT (id) DO NOTHING;

INSERT INTO event_announcements (
    id,
    event_id,
    title,
    body,
    priority
) VALUES (
    'a2700000-0000-4000-8000-000000000001',
    'd2700000-0000-4000-8000-000000002027',
    'Mandatory Registration & Gate Entry Rules',
    '1. Every student must register individually (1 registration = 1 attendee = 1 ticket). 2. Only one active pass is issued per college roll number. 3. Carry your downloaded QR pass (PNG or PDF) along with your college ID card at Open Theatre, GCEK on 09th January 2027.',
    'important'
) ON CONFLICT (id) DO NOTHING;
