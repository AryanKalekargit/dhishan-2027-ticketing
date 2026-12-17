-- DHISHAN Ticketing Platform — Email + Password Authentication Support (Migration 005)
ALTER TABLE profiles ADD COLUMN IF NOT EXISTS password_hash TEXT;
