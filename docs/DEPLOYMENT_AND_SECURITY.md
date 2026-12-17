# DHISHAN — Deployment, Security Audit & Operations Guide

## 1. Architecture Summary
- **Stack**: Pure HTML5, Tailwind CSS (matching `dhishan.html` grand black × metallic gold design tokens), Vanilla JS, and PHP 8+ (`api/index.php` + `index.php`).
- **Database**: PostgreSQL (Supabase) in production via `DATABASE_URL` + SQLite fallback (`database/dhishan.sqlite`) for local XAMPP testing.
- **Authentication**: Direct Email + Password accounts (`password_hash` / `password_verify`) stored in `profiles` and verified into hardened PHP sessions (`HttpOnly`, `SameSite=Lax`, `Secure` over HTTPS). Optional Supabase Google OAuth endpoint (`/api/auth/session`) remains available if enabled.
- **Business Rule**: `1 Registration = 1 Attendee = 1 Ticket` and `1 Normalized College Roll Number = 1 Active Ticket Per Event`. Shared mobile numbers are permitted unless `enforce_unique_mobile` is enabled by an admin.

## 2. Supabase Database Setup
Run the migration files in order in the Supabase SQL Editor (or `psql $DATABASE_URL`):
1. `database/migrations/001_schema.sql` — Creates `profiles`, `student_profiles`, `events`, `bookings`, `tickets`, `student_roster`, `admin_audit_logs`, `event_announcements`, and `rate_limits` with partial unique index `uq_bookings_active_event_roll`.
2. `database/migrations/002_atomic_functions.sql` — Creates transactional RPCs `create_individual_booking`, `cancel_individual_booking`, and `verify_and_checkin_ticket` using `FOR UPDATE` row locking.
3. `database/migrations/003_rls_and_realtime.sql` — Enables Row Level Security on all tables, defines `SECURITY DEFINER` role helpers, and adds `events` to `supabase_realtime`.
4. `database/migrations/004_seed_dhishan.sql` — Seeds the `DHISHAN — Keynote Talk Series` (`2027`) event at `Open Theatre, GCEK` (`09th January 2027`, default capacity `500`).
5. `database/migrations/005_email_password_auth.sql` — Adds `password_hash` column to `profiles` for email + password accounts.

## 3. Google OAuth Configuration (Supabase)
1. In Google Cloud Console, create an OAuth 2.0 Web Client.
2. Add Supabase's callback URL: `https://<your-project-ref>.supabase.co/auth/v1/callback`.
3. In Supabase Dashboard → **Authentication → Providers → Google**, enable Google and paste the Client ID and Client Secret.
4. In Supabase Dashboard → **Authentication → URL Configuration**, add your Vercel domain and local XAMPP URLs to **Redirect URLs**:
   - `https://your-domain.vercel.app/auth/callback`
   - `http://localhost/Dhishan/auth/callback`

## 4. Environment Variables (Vercel & Local `.env`)
Configure these in Vercel Project Settings (never commit `.env` or expose `SUPABASE_SERVICE_ROLE_KEY` / `QR_SIGNING_SECRET` to the client):
- `APP_ENV=production`
- `APP_URL=https://your-domain.vercel.app`
- `DB_DRIVER=pgsql`
- `DATABASE_URL=postgresql://postgres.<ref>:<url-encoded-password>@aws-1-ap-northeast-1.pooler.supabase.com:6543/postgres?sslmode=require`
- `SUPABASE_URL=https://<ref>.supabase.co`
- `SUPABASE_ANON_KEY=<anon-key>`
- `SUPABASE_SERVICE_ROLE_KEY=<service-role-key>` *(server-only)*
- `QR_SIGNING_SECRET=<64-char-random-hex>` *(server-only)*
- `ADMIN_SEED_EMAILS=patilnik9187@gmail.com,aryankalekar9217@gmail.com`

## 5. Admin Provisioning & Student Roster Import
- **Initial Super Admin**: Only the 2 emails in `ADMIN_SEED_EMAILS` can access `/admin/login` and `/admin`. Provision their passwords securely via CLI:
  `php database/provision_admin.php patilnik9187@gmail.com <password> "Nikhil Patil"`
  `php database/provision_admin.php aryankalekar9217@gmail.com <password> "Aryan Kalekar"`
- **Promoting Staff**: Sign in as `super_admin`, visit `/admin/audit`, and assign `event_admin` or `entry_coordinator` roles.
- **Official Roster CSV**: Visit `/admin/roster` and upload CSV with columns:
  `roll_number,full_name,department,academic_year`

## 6. Security Audit Checklist
- **SQL Injection**: All queries use prepared PDO statements with parameterized bindings.
- **Concurrent Overbooking / Duplicate Roll**: Prevented by PostgreSQL `SELECT ... FOR UPDATE` row locking + partial unique index `uq_bookings_active_event_roll (event_id, normalized_roll_number) WHERE status = 'confirmed'`.
- **Idempotency**: Enforced via `uq_bookings_user_idempotency (user_id, idempotency_key)` and transactional replay lookup.
- **QR Security**: QR tokens are HMAC-SHA256 signed opaque identifiers with zero personal data; only SHA-256 `qr_token_hash` is persisted in `tickets`.
- **PII Protection**: Mobile numbers and emails are restricted to the booking owner and `event_admin`/`super_admin`. Public `/verify` and `/api/registrations/check-roll` never return PII.
- **CSRF & Rate Limiting**: Mutating API routes require `X-CSRF-Token`; auth, roll checks, bookings, and scanner check-ins are rate-limited via `rate_limits`.
- **CSV / Excel Formula Injection**: Cells starting with `=`, `+`, `-`, `@`, `\t`, or `\r` are prefixed with `'` on export.

## 7. Backup & Data Retention Policy
- Enable Supabase Point-in-Time Recovery (PITR) / daily automated backups for PostgreSQL.
- Retain audit logs and cancelled booking history through the end of Aavishkar'27 post-event reconciliation (recommended 180 days), then anonymize or purge student phone numbers and emails per institutional policy while keeping aggregate attendance counts.
