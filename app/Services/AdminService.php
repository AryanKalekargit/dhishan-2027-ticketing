<?php
namespace App\Services;

use App\Core\Validator;
use App\Models\Database;
use PDO;

class AdminService {
    public static function logAudit(string $adminId, string $action, string $targetType, string $targetId, array $metadata = []): void {
        $db = Database::getConnection();
        $json = json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
        if (Database::driver() === 'pgsql') {
            $stmt = $db->prepare('INSERT INTO admin_audit_logs (admin_id, action, target_type, target_id, metadata) VALUES (?, ?, ?, ?, ?::jsonb)');
            $stmt->execute([$adminId, $action, $targetType, $targetId, $json]);
            return;
        }
        $stmt = $db->prepare('INSERT INTO admin_audit_logs (id, admin_id, action, target_type, target_id, metadata) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([uuid_v4(), $adminId, $action, $targetType, $targetId, $json]);
    }

    public static function getMetrics(string $eventId): array {
        $db = Database::getConnection();
        $ev = BookingService::getEventSummary($eventId);
        if (!$ev) {
            return [];
        }

        $countsStmt = $db->prepare("
            SELECT
                COUNT(*) AS total_registrations,
                SUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_registrations,
                SUM(CASE WHEN b.status = 'confirmed' AND t.checked_in_at IS NOT NULL THEN 1 ELSE 0 END) AS checked_in_attendees,
                SUM(CASE WHEN b.status = 'confirmed' AND sp.verification_status = 'pending' THEN 1 ELSE 0 END) AS pending_verification,
                SUM(CASE WHEN b.status = 'confirmed' AND sp.verification_status = 'mismatch' THEN 1 ELSE 0 END) AS mismatch_verification,
                SUM(CASE WHEN b.status = 'confirmed' AND sp.verification_status = 'verified' THEN 1 ELSE 0 END) AS verified_attendees
            FROM bookings b
            JOIN student_profiles sp ON sp.id = b.student_profile_id
            JOIN tickets t ON t.booking_id = b.id
            WHERE b.event_id = ?
        ");
        $countsStmt->execute([$eventId]);
        $c = $countsStmt->fetch() ?: [];

        return [
            'total_capacity' => $ev['total_capacity'],
            'confirmed_attendees' => $ev['confirmed_attendees'],
            'available_capacity' => $ev['remaining_capacity'],
            'occupancy_percentage' => $ev['occupancy_percentage'],
            'registration_status' => $ev['registration_status'],
            'total_registrations' => (int)($c['total_registrations'] ?? 0),
            'cancelled_registrations' => (int)($c['cancelled_registrations'] ?? 0),
            'checked_in_attendees' => (int)($c['checked_in_attendees'] ?? 0),
            'pending_verification' => (int)($c['pending_verification'] ?? 0),
            'mismatch_verification' => (int)($c['mismatch_verification'] ?? 0),
            'verified_attendees' => (int)($c['verified_attendees'] ?? 0),
        ];
    }

    public static function searchRegistrations(string $eventId, array $filters, int $page = 1, int $perPage = 25): array {
        $db = Database::getConnection();
        $isPgsql = Database::driver() === 'pgsql';
        $likeOp = $isPgsql ? 'ILIKE' : 'LIKE';

        $where = ['b.event_id = ?'];
        $params = [$eventId];

        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $term = '%' . $q . '%';
            $where[] = "(sp.full_name {$likeOp} ? OR sp.roll_number {$likeOp} ? OR sp.normalized_roll_number {$likeOp} ? OR sp.email {$likeOp} ? OR sp.mobile_number {$likeOp} ? OR sp.normalized_mobile_number {$likeOp} ? OR b.booking_reference {$likeOp} ? OR t.ticket_reference {$likeOp} ?)";
            array_push($params, $term, $term, $term, $term, $term, $term, $term, $term);
        }

        if (!empty($filters['department'])) {
            $where[] = 'sp.department = ?';
            $params[] = $filters['department'];
        }
        if (!empty($filters['academic_year'])) {
            $where[] = 'sp.academic_year = ?';
            $params[] = $filters['academic_year'];
        }
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'revoked') {
                $where[] = "t.status = 'revoked'";
            } elseif ($filters['status'] === 'checked_in') {
                $where[] = 't.checked_in_at IS NOT NULL';
            } else {
                $where[] = 'b.status = ?';
                $params[] = $filters['status'];
            }
        }
        if (!empty($filters['verification_status'])) {
            $where[] = 'sp.verification_status = ?';
            $params[] = $filters['verification_status'];
        }

        $whereSql = implode(' AND ', $where);
        $baseFrom = "
            FROM bookings b
            JOIN student_profiles sp ON sp.id = b.student_profile_id
            JOIN tickets t ON t.booking_id = b.id
            JOIN profiles p ON p.id = b.user_id
            WHERE {$whereSql}
        ";

        $countStmt = $db->prepare("SELECT COUNT(*) {$baseFrom}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $page = max(1, $page);
        $perPage = max(1, min(200, $perPage));
        $offset = ($page - 1) * $perPage;

        $sql = "
            SELECT
                b.id AS booking_id,
                b.booking_reference,
                b.status AS booking_status,
                b.created_at,
                b.cancelled_at,
                p.email AS submitter_google_email,
                p.full_name AS submitter_name,
                sp.id AS student_profile_id,
                sp.full_name,
                sp.roll_number,
                sp.normalized_roll_number,
                sp.department,
                sp.academic_year,
                sp.email,
                sp.country_code,
                sp.mobile_number,
                sp.normalized_mobile_number,
                sp.verification_status,
                t.id AS ticket_id,
                t.ticket_reference,
                t.status AS ticket_status,
                t.checked_in_at
            {$baseFrom}
            ORDER BY b.created_at DESC
            LIMIT {$perPage} OFFSET {$offset}
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return [
            'rows' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public static function getAllForExport(string $eventId, array $filters): array {
        $res = self::searchRegistrations($eventId, $filters, 1, 10000);
        return $res['rows'];
    }

    public static function revokeTicket(string $ticketId, string $adminId, string $reason): array {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, ticket_reference, status FROM tickets WHERE id = ? LIMIT 1');
        $stmt->execute([$ticketId]);
        $t = $stmt->fetch();
        if (!$t) {
            return ['ok' => false, 'message' => 'Ticket not found.'];
        }
        $upd = $db->prepare("UPDATE tickets SET status = 'revoked' WHERE id = ?");
        $upd->execute([$ticketId]);
        self::logAudit($adminId, 'REVOKE_TICKET', 'ticket', $ticketId, ['ticket_reference' => $t['ticket_reference'], 'reason' => $reason]);
        return ['ok' => true, 'message' => 'Ticket revoked successfully.'];
    }

    /**
     * Super Admin only: Permanently removes a mistaken booking + ticket + student_profile
     * so the student can register fresh with the same roll number and restores capacity if confirmed.
     */
    public static function deleteBookingRecord(string $bookingId, string $superAdminId, string $reason = ''): array {
        $db = Database::getConnection();
        $driver = Database::driver();
        $reason = trim($reason) !== '' ? trim($reason) : 'Removed mistaken registration by Super Admin';

        try {
            if ($driver === 'pgsql') {
                $stmt = $db->prepare('SELECT * FROM delete_individual_booking(?, ?)');
                $stmt->execute([$bookingId, $superAdminId]);
                $res = $stmt->fetch();
                if (!$res) {
                    return ['ok' => false, 'status' => 404, 'message' => 'Registration record not found.'];
                }
                self::logAudit($superAdminId, 'DELETE_BOOKING', 'booking', $bookingId, [
                    'roll_number' => $res['roll_number'] ?? '',
                    'full_name' => $res['full_name'] ?? '',
                    'ticket_reference' => $res['ticket_reference'] ?? '',
                    'booking_reference' => $res['booking_reference'] ?? '',
                    'previous_status' => $res['previous_status'] ?? '',
                    'reason' => $reason,
                ]);
                return [
                    'ok' => true,
                    'status' => 200,
                    'deleted_booking_id' => $res['deleted_booking_id'],
                    'confirmed_attendees' => (int)$res['confirmed_attendees'],
                    'total_capacity' => (int)$res['total_capacity'],
                    'message' => "Deleted record for {$res['roll_number']}. Student can now register a new pass.",
                ];
            }

            $db->exec('BEGIN IMMEDIATE');
            try {
                $bStmt = $db->prepare('SELECT * FROM bookings WHERE id = ? LIMIT 1');
                $bStmt->execute([$bookingId]);
                $b = $bStmt->fetch();
                if (!$b) {
                    throw new \RuntimeException('BOOKING_NOT_FOUND');
                }

                $spStmt = $db->prepare('SELECT roll_number, full_name FROM student_profiles WHERE id = ? LIMIT 1');
                $spStmt->execute([$b['student_profile_id']]);
                $sp = $spStmt->fetch() ?: ['roll_number' => $b['normalized_roll_number'], 'full_name' => ''];

                $tStmt = $db->prepare('SELECT ticket_reference FROM tickets WHERE booking_id = ? LIMIT 1');
                $tStmt->execute([$bookingId]);
                $tRef = (string)($tStmt->fetchColumn() ?: '');

                $db->prepare('DELETE FROM tickets WHERE booking_id = ?')->execute([$bookingId]);
                $db->prepare('DELETE FROM bookings WHERE id = ?')->execute([$bookingId]);
                $db->prepare('DELETE FROM student_profiles WHERE id = ?')->execute([$b['student_profile_id']]);

                if ($b['status'] === 'confirmed') {
                    $db->prepare("UPDATE events SET confirmed_attendees = MAX(0, confirmed_attendees - 1), updated_at = datetime('now') WHERE id = ?")
                        ->execute([$b['event_id']]);
                }

                $evStmt = $db->prepare('SELECT confirmed_attendees, total_capacity FROM events WHERE id = ?');
                $evStmt->execute([$b['event_id']]);
                $ev = $evStmt->fetch();
                $db->exec('COMMIT');

                self::logAudit($superAdminId, 'DELETE_BOOKING', 'booking', $bookingId, [
                    'roll_number' => $sp['roll_number'],
                    'full_name' => $sp['full_name'],
                    'ticket_reference' => $tRef,
                    'booking_reference' => $b['booking_reference'],
                    'previous_status' => $b['status'],
                    'reason' => $reason,
                ]);

                return [
                    'ok' => true,
                    'status' => 200,
                    'deleted_booking_id' => $bookingId,
                    'confirmed_attendees' => (int)$ev['confirmed_attendees'],
                    'total_capacity' => (int)$ev['total_capacity'],
                    'message' => "Deleted record for {$sp['roll_number']}. Student can now register a new pass.",
                ];
            } catch (\Throwable $inner) {
                $db->exec('ROLLBACK');
                throw $inner;
            }
        } catch (\Throwable $e) {
            if (strpos($e->getMessage(), 'BOOKING_NOT_FOUND') !== false) {
                return ['ok' => false, 'status' => 404, 'message' => 'Registration record not found.'];
            }
            return ['ok' => false, 'status' => 500, 'message' => 'Delete failed: ' . $e->getMessage()];
        }
    }

    public static function updateAttendeeProfile(string $bookingId, array $input, string $adminId, string $reason): array {
        $validation = Validator::validateRegistrationInput($input);
        if (!$validation['valid']) {
            return ['ok' => false, 'errors' => $validation['errors'], 'message' => 'Invalid attendee fields.'];
        }
        $data = $validation['data'];
        $db = Database::getConnection();

        $bStmt = $db->prepare('SELECT id, event_id, student_profile_id, normalized_roll_number, status FROM bookings WHERE id = ? LIMIT 1');
        $bStmt->execute([$bookingId]);
        $booking = $bStmt->fetch();
        if (!$booking) {
            return ['ok' => false, 'message' => 'Booking not found.'];
        }

        // Prevent changing roll number to one already holding an active booking
        if ($booking['status'] === 'confirmed' && $data['normalized_roll_number'] !== $booking['normalized_roll_number']) {
            $dup = $db->prepare("SELECT 1 FROM bookings WHERE event_id = ? AND normalized_roll_number = ? AND status = 'confirmed' AND id <> ? LIMIT 1");
            $dup->execute([$booking['event_id'], $data['normalized_roll_number'], $bookingId]);
            if ($dup->fetchColumn()) {
                return ['ok' => false, 'message' => 'Target roll number already holds an active ticket for this event.'];
            }
        }

        $db->beginTransaction();
        try {
            $db->prepare('
                UPDATE student_profiles
                SET full_name = ?, roll_number = ?, normalized_roll_number = ?,
                    department = ?, academic_year = ?, email = ?,
                    country_code = ?, mobile_number = ?, normalized_mobile_number = ?
                WHERE id = ?
            ')->execute([
                $data['full_name'], $data['roll_number'], $data['normalized_roll_number'],
                $data['department'], $data['academic_year'], $data['email'],
                $data['country_code'], $data['mobile_number'], $data['normalized_mobile_number'],
                $booking['student_profile_id'],
            ]);

            $db->prepare('UPDATE bookings SET normalized_roll_number = ? WHERE id = ?')
                ->execute([$data['normalized_roll_number'], $bookingId]);

            $db->prepare('UPDATE tickets SET attendee_name_snapshot = ?, attendee_roll_number_snapshot = ? WHERE booking_id = ?')
                ->execute([$data['full_name'], $data['roll_number'], $bookingId]);

            self::logAudit($adminId, 'EDIT_ATTENDEE', 'booking', $bookingId, [
                'reason' => $reason,
                'old_roll' => $booking['normalized_roll_number'],
                'new_roll' => $data['normalized_roll_number'],
            ]);
            $db->commit();
            return ['ok' => true, 'message' => 'Attendee details updated and audited.'];
        } catch (\Throwable $e) {
            $db->rollBack();
            return ['ok' => false, 'message' => 'Update failed: ' . $e->getMessage()];
        }
    }

    public static function updateVerificationStatus(string $studentProfileId, string $status, string $adminId, string $notes = ''): array {
        if (!in_array($status, ['verified', 'pending', 'mismatch', 'rejected'], true)) {
            return ['ok' => false, 'message' => 'Invalid verification status.'];
        }
        $db = Database::getConnection();
        $db->prepare('UPDATE student_profiles SET verification_status = ? WHERE id = ?')->execute([$status, $studentProfileId]);
        self::logAudit($adminId, 'REVIEW_VERIFICATION', 'student_profile', $studentProfileId, ['status' => $status, 'notes' => $notes]);
        return ['ok' => true, 'message' => "Verification status updated to {$status}."];
    }

    public static function updateEventSettings(string $eventId, array $input, string $adminId): array {
        $db = Database::getConnection();
        $ev = BookingService::getEventSummary($eventId);
        if (!$ev) {
            return ['ok' => false, 'message' => 'Event not found.'];
        }

        $incrementBy = isset($input['increment_by']) ? (int)$input['increment_by'] : 0;
        if ($incrementBy > 0) {
            $totalCap = $ev['total_capacity'] + $incrementBy;
        } else {
            $totalCap = (int)($input['total_capacity'] ?? $ev['total_capacity']);
        }
        if ($totalCap < $ev['confirmed_attendees']) {
            return ['ok' => false, 'message' => "Capacity cannot be lower than current confirmed attendees ({$ev['confirmed_attendees']})."];
        }
        $regStatus = (string)($input['registration_status'] ?? $ev['registration_status']);
        if (!in_array($regStatus, ['open', 'closed', 'paused'], true)) {
            return ['ok' => false, 'message' => 'Invalid registration status.'];
        }
        $uniqueMobile = array_key_exists('enforce_unique_mobile', $input)
            ? !empty($input['enforce_unique_mobile'])
            : (bool)$ev['enforce_unique_mobile'];

        if (Database::driver() === 'pgsql') {
            $upd = $db->prepare('UPDATE events SET total_capacity = ?, registration_status = ?, enforce_unique_mobile = ?, updated_at = NOW() WHERE id = ?');
            $upd->execute([$totalCap, $regStatus, $uniqueMobile ? 'true' : 'false', $eventId]);
        } else {
            $upd = $db->prepare("UPDATE events SET total_capacity = ?, registration_status = ?, enforce_unique_mobile = ?, updated_at = datetime('now') WHERE id = ?");
            $upd->execute([$totalCap, $regStatus, $uniqueMobile ? 1 : 0, $eventId]);
        }

        self::logAudit($adminId, 'UPDATE_EVENT_SETTINGS', 'event', $eventId, [
            'previous_capacity' => $ev['total_capacity'],
            'total_capacity' => $totalCap,
            'registration_status' => $regStatus,
            'enforce_unique_mobile' => $uniqueMobile,
        ]);
        $updated = BookingService::getEventSummary($eventId);
        return ['ok' => true, 'message' => "Event capacity updated to {$totalCap} seats.", 'event' => $updated];
    }

    public static function importRosterCsv(string $csvContent, string $adminId): array {
        $lines = preg_split("/\r\n|\n|\r/", trim($csvContent));
        if (!$lines || count($lines) < 2) {
            return ['ok' => false, 'message' => 'CSV must contain a header row and at least one student row.'];
        }

        $header = str_getcsv(array_shift($lines));
        $map = [];
        foreach ($header as $idx => $col) {
            $norm = strtolower(trim((string)$col));
            $map[$norm] = $idx;
        }

        $rollIdx = $map['roll_number'] ?? ($map['roll no'] ?? ($map['roll'] ?? null));
        $nameIdx = $map['full_name'] ?? ($map['student_name'] ?? ($map['name'] ?? null));
        $deptIdx = $map['department'] ?? ($map['branch'] ?? null);
        $yearIdx = $map['academic_year'] ?? ($map['year'] ?? null);

        if ($rollIdx === null || $nameIdx === null || $deptIdx === null || $yearIdx === null) {
            return ['ok' => false, 'message' => 'CSV headers must include: roll_number, full_name (or student_name), department, academic_year.'];
        }

        $db = Database::getConnection();
        $isPgsql = Database::driver() === 'pgsql';
        $imported = 0;
        $skipped = 0;

        $db->beginTransaction();
        try {
            $sql = $isPgsql
                ? 'INSERT INTO student_roster (normalized_roll_number, full_name, department, academic_year) VALUES (?, ?, ?, ?) ON CONFLICT (normalized_roll_number) DO UPDATE SET full_name = EXCLUDED.full_name, department = EXCLUDED.department, academic_year = EXCLUDED.academic_year'
                : 'INSERT OR REPLACE INTO student_roster (id, normalized_roll_number, full_name, department, academic_year) VALUES (?, ?, ?, ?, ?)';
            $stmt = $db->prepare($sql);

            foreach ($lines as $line) {
                if (trim($line) === '') {
                    continue;
                }
                $cols = str_getcsv($line);
                $rollCheck = Validator::normalizeRollNumber((string)($cols[$rollIdx] ?? ''));
                $fullName = trim((string)($cols[$nameIdx] ?? ''));
                $dept = trim((string)($cols[$deptIdx] ?? ''));
                $year = trim((string)($cols[$yearIdx] ?? ''));

                if (!$rollCheck['valid'] || $fullName === '' || $dept === '' || $year === '') {
                    $skipped++;
                    continue;
                }

                if ($isPgsql) {
                    $stmt->execute([$rollCheck['normalized'], $fullName, $dept, $year]);
                } else {
                    $stmt->execute([uuid_v4(), $rollCheck['normalized'], $fullName, $dept, $year]);
                }
                $imported++;
            }

            // Reconcile existing student_profiles against updated roster
            $profiles = $db->query('SELECT id, normalized_roll_number, full_name, department, academic_year FROM student_profiles')->fetchAll();
            $rosterRows = $db->query('SELECT normalized_roll_number, full_name, department, academic_year FROM student_roster')->fetchAll();
            $rosterByRoll = [];
            foreach ($rosterRows as $r) {
                $rosterByRoll[$r['normalized_roll_number']] = $r;
            }

            $updStmt = $db->prepare('UPDATE student_profiles SET verification_status = ? WHERE id = ?');
            foreach ($profiles as $sp) {
                $r = $rosterByRoll[$sp['normalized_roll_number']] ?? null;
                if (!$r) {
                    continue;
                }
                $match = strtolower(trim($r['full_name'])) === strtolower(trim($sp['full_name']))
                    && strtolower(trim($r['department'])) === strtolower(trim($sp['department']))
                    && strtolower(trim($r['academic_year'])) === strtolower(trim($sp['academic_year']));
                $updStmt->execute([$match ? 'verified' : 'mismatch', $sp['id']]);
            }

            self::logAudit($adminId, 'IMPORT_ROSTER', 'student_roster', 'bulk', ['imported' => $imported, 'skipped' => $skipped]);
            $db->commit();
            return ['ok' => true, 'imported' => $imported, 'skipped' => $skipped, 'message' => "Imported {$imported} roster records ({$skipped} skipped) and reconciled registrations."];
        } catch (\Throwable $e) {
            $db->rollBack();
            return ['ok' => false, 'message' => 'Roster import failed: ' . $e->getMessage()];
        }
    }

    public static function getRosterSummary(): array {
        $db = Database::getConnection();
        $total = (int)$db->query('SELECT COUNT(*) FROM student_roster')->fetchColumn();
        $sample = $db->query('SELECT normalized_roll_number, full_name, department, academic_year FROM student_roster ORDER BY created_at DESC LIMIT 20')->fetchAll();
        return ['total' => $total, 'recent' => $sample];
    }

    public static function getAuditLogs(int $limit = 60): array {
        $db = Database::getConnection();
        $stmt = $db->prepare('
            SELECT l.id, l.action, l.target_type, l.target_id, l.metadata, l.created_at, p.email AS admin_email, p.full_name AS admin_name
            FROM admin_audit_logs l
            LEFT JOIN profiles p ON p.id = l.admin_id
            ORDER BY l.created_at DESC
            LIMIT ?
        ');
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public static function listStaffProfiles(): array {
        $db = Database::getConnection();
        return $db->query('SELECT id, full_name, email, role, created_at FROM profiles ORDER BY created_at DESC LIMIT 100')->fetchAll();
    }

    public static function updateUserRole(string $targetUserId, string $newRole, string $superAdminId): array {
        if (!in_array($newRole, ['student', 'entry_coordinator', 'event_admin', 'super_admin'], true)) {
            return ['ok' => false, 'message' => 'Invalid role.'];
        }
        $db = Database::getConnection();
        $db->prepare('UPDATE profiles SET role = ? WHERE id = ?')->execute([$newRole, $targetUserId]);
        self::logAudit($superAdminId, 'UPDATE_ROLE', 'profile', $targetUserId, ['new_role' => $newRole]);
        return ['ok' => true, 'message' => 'User role updated.'];
    }

    public static function createAnnouncement(string $eventId, string $title, string $body, string $priority, string $adminId): array {
        $title = trim($title);
        $body = trim($body);
        if ($title === '' || $body === '') {
            return ['ok' => false, 'message' => 'Announcement title and message are required.'];
        }
        $priority = in_array($priority, ['normal', 'important'], true) ? $priority : 'normal';
        $db = Database::getConnection();
        $id = uuid_v4();
        $db->prepare('INSERT INTO event_announcements (id, event_id, title, body, priority, created_by) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$id, $eventId, $title, $body, $priority, $adminId]);
        self::logAudit($adminId, 'CREATE_ANNOUNCEMENT', 'announcement', $id, ['title' => $title]);
        return ['ok' => true, 'message' => 'Announcement published.'];
    }
}
