<?php
namespace App\Models;

use PDO;
use PDOException;

class Database {
    private static ?PDO $instance = null;
    private static string $driver = 'sqlite';

    public static function driver(): string {
        if (self::$instance === null) {
            self::getConnection();
        }
        return self::$driver;
    }

    public static function resetConnection(): void {
        self::$instance = null;
    }

    public static function getConnection(): PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $config = require __DIR__ . '/../../config/database.php';
        $default = $config['default'];
        self::$driver = $default;
        $connConfig = $config['connections'][$default] ?? [];

        try {
            if ($default === 'sqlite') {
                if (getenv('VERCEL')) {
                    throw new PDOException('DATABASE_URL environment variable is not set in Vercel Project Settings (Production).');
                }
                $dbPath = $connConfig['database'];
                $dbDir = dirname($dbPath);
                if (!is_dir($dbDir)) {
                    mkdir($dbDir, 0777, true);
                }
                self::$instance = new PDO('sqlite:' . $dbPath);
                self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                self::$instance->exec('PRAGMA foreign_keys = ON;');
                self::$instance->exec('PRAGMA busy_timeout = 15000;');
                self::$instance->exec('PRAGMA journal_mode = WAL;');
                $hasSchema = self::$instance->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='events'")->fetchColumn();
                if (!$hasSchema) {
                    self::ensureSqliteSchema(self::$instance);
                }
            } elseif ($default === 'pgsql') {
                $host = $connConfig['host'] ?? '';
                $port = $connConfig['port'] ?? '6543';
                $dbname = $connConfig['database'] ?? 'postgres';
                $user = $connConfig['username'] ?? 'postgres';
                $pass = $connConfig['password'] ?? '';
                $sslmode = $connConfig['sslmode'] ?? 'require';

                if (!empty($connConfig['url'])) {
                    $parts = parse_url($connConfig['url']);
                    if ($parts !== false) {
                        $host = $parts['host'] ?? $host;
                        $port = (string)($parts['port'] ?? $port);
                        $dbname = isset($parts['path']) ? ltrim($parts['path'], '/') : $dbname;
                        $user = isset($parts['user']) ? rawurldecode($parts['user']) : $user;
                        $pass = isset($parts['pass']) ? rawurldecode($parts['pass']) : $pass;
                        if (!empty($parts['query'])) {
                            parse_str($parts['query'], $qParams);
                            if (!empty($qParams['sslmode'])) {
                                $sslmode = $qParams['sslmode'];
                            }
                        }
                    }
                }

                $dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode={$sslmode}";
                self::$instance = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => true,
                ]);
                self::$instance->exec("SET TIME ZONE 'Asia/Kolkata';");
            } else {
                throw new PDOException("Unsupported DB driver: {$default}");
            }
        } catch (PDOException $e) {
            $safeMsg = $e->getMessage();
            if (!empty($pass)) {
                $safeMsg = str_replace([$pass, rawurlencode($pass)], '***', $safeMsg);
            }
            $safeMsg = preg_replace('#://[^@]+@#', '://***@', $safeMsg) ?? $safeMsg;
            error_log('DHISHAN DB ERROR: ' . $safeMsg);

            if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
                json_response(['error' => 'Database connection failed: ' . $safeMsg, 'code' => 'DB_ERROR'], 500);
            }
            http_response_code(500);
            die('Database connection error: ' . htmlspecialchars($safeMsg, ENT_QUOTES, 'UTF-8'));
        }

        return self::$instance;
    }

    public static function ensureSqliteSchema(PDO $db): void {
        $db->exec("
            CREATE TABLE IF NOT EXISTS profiles (
                id TEXT PRIMARY KEY,
                full_name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT,
                role TEXT NOT NULL DEFAULT 'student' CHECK (role IN ('student', 'entry_coordinator', 'event_admin', 'super_admin')),
                created_at TEXT NOT NULL DEFAULT (datetime('now')),
                updated_at TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE IF NOT EXISTS student_profiles (
                id TEXT PRIMARY KEY,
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
                created_at TEXT NOT NULL DEFAULT (datetime('now')),
                updated_at TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE INDEX IF NOT EXISTS idx_sp_norm_roll ON student_profiles (normalized_roll_number);
            CREATE INDEX IF NOT EXISTS idx_sp_norm_mobile ON student_profiles (normalized_mobile_number);
            CREATE INDEX IF NOT EXISTS idx_sp_email ON student_profiles (email);

            CREATE TABLE IF NOT EXISTS events (
                id TEXT PRIMARY KEY,
                event_name TEXT NOT NULL,
                edition TEXT NOT NULL,
                venue TEXT NOT NULL DEFAULT 'Open Theatre, GCEK',
                event_date_label TEXT NOT NULL DEFAULT '09th January 2027',
                total_capacity INTEGER NOT NULL CHECK (total_capacity >= 0),
                confirmed_attendees INTEGER NOT NULL DEFAULT 0 CHECK (confirmed_attendees >= 0 AND confirmed_attendees <= total_capacity),
                registration_status TEXT NOT NULL DEFAULT 'open' CHECK (registration_status IN ('open', 'closed', 'paused')),
                registration_start TEXT,
                registration_end TEXT,
                enforce_unique_mobile INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL DEFAULT (datetime('now')),
                updated_at TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE IF NOT EXISTS bookings (
                id TEXT PRIMARY KEY,
                event_id TEXT NOT NULL REFERENCES events(id) ON DELETE RESTRICT,
                user_id TEXT NOT NULL REFERENCES profiles(id) ON DELETE RESTRICT,
                student_profile_id TEXT NOT NULL UNIQUE REFERENCES student_profiles(id) ON DELETE RESTRICT,
                normalized_roll_number TEXT NOT NULL,
                booking_reference TEXT NOT NULL UNIQUE,
                status TEXT NOT NULL DEFAULT 'confirmed' CHECK (status IN ('confirmed', 'cancelled')),
                idempotency_key TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime('now')),
                cancelled_at TEXT
            );
            CREATE UNIQUE INDEX IF NOT EXISTS uq_bookings_active_event_roll ON bookings (event_id, normalized_roll_number) WHERE status = 'confirmed';
            CREATE UNIQUE INDEX IF NOT EXISTS uq_bookings_user_idempotency ON bookings (user_id, idempotency_key) WHERE idempotency_key IS NOT NULL;
            CREATE INDEX IF NOT EXISTS idx_bookings_user ON bookings (user_id, created_at DESC);

            CREATE TABLE IF NOT EXISTS tickets (
                id TEXT PRIMARY KEY,
                booking_id TEXT NOT NULL UNIQUE REFERENCES bookings(id) ON DELETE RESTRICT,
                ticket_reference TEXT NOT NULL UNIQUE,
                attendee_name_snapshot TEXT NOT NULL,
                attendee_roll_number_snapshot TEXT NOT NULL,
                qr_token_hash TEXT NOT NULL UNIQUE,
                status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'revoked', 'cancelled')),
                checked_in_at TEXT,
                checked_in_by TEXT REFERENCES profiles(id) ON DELETE SET NULL,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE INDEX IF NOT EXISTS idx_tickets_qr_hash ON tickets (qr_token_hash);
            CREATE INDEX IF NOT EXISTS idx_tickets_ref ON tickets (ticket_reference);

            CREATE TABLE IF NOT EXISTS student_roster (
                id TEXT PRIMARY KEY,
                normalized_roll_number TEXT NOT NULL UNIQUE,
                full_name TEXT NOT NULL,
                department TEXT NOT NULL,
                academic_year TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE IF NOT EXISTS admin_audit_logs (
                id TEXT PRIMARY KEY,
                admin_id TEXT REFERENCES profiles(id) ON DELETE SET NULL,
                action TEXT NOT NULL,
                target_type TEXT NOT NULL,
                target_id TEXT NOT NULL,
                metadata TEXT NOT NULL DEFAULT '{}',
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE IF NOT EXISTS event_announcements (
                id TEXT PRIMARY KEY,
                event_id TEXT NOT NULL REFERENCES events(id) ON DELETE CASCADE,
                title TEXT NOT NULL,
                body TEXT NOT NULL,
                priority TEXT NOT NULL DEFAULT 'normal',
                created_by TEXT REFERENCES profiles(id) ON DELETE SET NULL,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE IF NOT EXISTS rate_limits (
                bucket_key TEXT PRIMARY KEY,
                hits INTEGER NOT NULL DEFAULT 1,
                window_start TEXT NOT NULL DEFAULT (datetime('now'))
            );
        ");

        $cols = $db->query("PRAGMA table_info(profiles)")->fetchAll();
        $hasPwHash = false;
        foreach ($cols as $c) {
            if (($c['name'] ?? '') === 'password_hash') {
                $hasPwHash = true;
                break;
            }
        }
        if (!$hasPwHash) {
            $db->exec("ALTER TABLE profiles ADD COLUMN password_hash TEXT");
        }

        $eventId = app_config('default_event_id', 'd2700000-0000-4000-8000-000000002027');
        $stmt = $db->prepare('SELECT COUNT(*) FROM events WHERE id = ?');
        $stmt->execute([$eventId]);
        if ((int)$stmt->fetchColumn() === 0) {
            $ins = $db->prepare("INSERT INTO events (id, event_name, edition, venue, event_date_label, total_capacity, confirmed_attendees, registration_status, enforce_unique_mobile) VALUES (?, ?, ?, ?, ?, ?, 0, 'open', 0)");
            $ins->execute([$eventId, 'DHISHAN — Keynote Talk Series', '2027', 'Open Theatre, GCEK', '09th January 2027', 500]);

            $ann = $db->prepare("INSERT INTO event_announcements (id, event_id, title, body, priority) VALUES (?, ?, ?, ?, 'important')");
            $ann->execute([
                'a2700000-0000-4000-8000-000000000001',
                $eventId,
                'Mandatory Registration & Gate Entry Rules',
                '1. Every student must register individually (1 registration = 1 attendee = 1 ticket). 2. Only one active pass is issued per college roll number. 3. Carry your downloaded QR pass (PNG or PDF) along with your college ID card at Open Theatre, GCEK on 09th January 2027.'
            ]);
        }
    }
}
