<?php
namespace App\Services;

use App\Models\Database;

class ScannerService {
    public static function verifyAndCheckin(string $eventId, ?string $qrToken, ?string $ticketReference, string $staffId): array {
        $db = Database::getConnection();
        $driver = Database::driver();

        $tokenHash = ($qrToken !== null && trim($qrToken) !== '') ? TicketCrypto::hashToken($qrToken) : '';
        $ref = ($ticketReference !== null && trim($ticketReference) !== '') ? strtoupper(trim($ticketReference)) : '';

        if ($tokenHash === '' && $ref === '') {
            return ['result_code' => 'INVALID', 'message' => 'No QR token or ticket reference provided.'];
        }

        if ($driver === 'pgsql') {
            $stmt = $db->prepare('SELECT * FROM verify_and_checkin_ticket(?, ?, ?, ?)');
            $stmt->execute([$eventId, $tokenHash !== '' ? $tokenHash : null, $ref !== '' ? $ref : null, $staffId]);
            $row = $stmt->fetch();
            return self::formatScanResponse($row ?: ['result_code' => 'INVALID']);
        }

        $db->exec('BEGIN IMMEDIATE');
        try {
            if ($tokenHash !== '') {
                $stmt = $db->prepare('SELECT * FROM tickets WHERE qr_token_hash = ? LIMIT 1');
                $stmt->execute([$tokenHash]);
            } else {
                $stmt = $db->prepare('SELECT * FROM tickets WHERE UPPER(ticket_reference) = ? LIMIT 1');
                $stmt->execute([$ref]);
            }
            $ticket = $stmt->fetch();

            if (!$ticket) {
                $db->exec('COMMIT');
                return self::formatScanResponse(['result_code' => 'INVALID']);
            }

            $bStmt = $db->prepare('SELECT * FROM bookings WHERE id = ? LIMIT 1');
            $bStmt->execute([$ticket['booking_id']]);
            $booking = $bStmt->fetch();
            if (!$booking || $booking['event_id'] !== $eventId) {
                $db->exec('COMMIT');
                return self::formatScanResponse(['result_code' => 'INVALID']);
            }

            $spStmt = $db->prepare('SELECT department, academic_year FROM student_profiles WHERE id = ? LIMIT 1');
            $spStmt->execute([$booking['student_profile_id']]);
            $sp = $spStmt->fetch() ?: ['department' => '', 'academic_year' => ''];

            if ($ticket['status'] === 'revoked' || $ticket['status'] === 'cancelled' || $booking['status'] === 'cancelled') {
                $db->exec('COMMIT');
                return self::formatScanResponse([
                    'result_code' => 'REVOKED',
                    'ticket_id' => $ticket['id'],
                    'ticket_reference' => $ticket['ticket_reference'],
                    'attendee_name' => $ticket['attendee_name_snapshot'],
                    'roll_number' => $ticket['attendee_roll_number_snapshot'],
                    'department' => $sp['department'],
                    'academic_year' => $sp['academic_year'],
                    'checked_in_at' => $ticket['checked_in_at'],
                ]);
            }

            if (!empty($ticket['checked_in_at'])) {
                $db->exec('COMMIT');
                return self::formatScanResponse([
                    'result_code' => 'ALREADY_SCANNED',
                    'ticket_id' => $ticket['id'],
                    'ticket_reference' => $ticket['ticket_reference'],
                    'attendee_name' => $ticket['attendee_name_snapshot'],
                    'roll_number' => $ticket['attendee_roll_number_snapshot'],
                    'department' => $sp['department'],
                    'academic_year' => $sp['academic_year'],
                    'checked_in_at' => $ticket['checked_in_at'],
                ]);
            }

            $now = gmdate('Y-m-d H:i:s');
            $upd = $db->prepare('UPDATE tickets SET checked_in_at = ?, checked_in_by = ? WHERE id = ? AND checked_in_at IS NULL');
            $upd->execute([$now, $staffId, $ticket['id']]);
            $db->exec('COMMIT');

            return self::formatScanResponse([
                'result_code' => 'VALID',
                'ticket_id' => $ticket['id'],
                'ticket_reference' => $ticket['ticket_reference'],
                'attendee_name' => $ticket['attendee_name_snapshot'],
                'roll_number' => $ticket['attendee_roll_number_snapshot'],
                'department' => $sp['department'],
                'academic_year' => $sp['academic_year'],
                'checked_in_at' => $now,
            ]);
        } catch (\Throwable $e) {
            $db->exec('ROLLBACK');
            return ['result_code' => 'INVALID', 'message' => 'Verification error.'];
        }
    }

    private static function formatScanResponse(array $row): array {
        $code = $row['result_code'] ?? 'INVALID';
        $messages = [
            'VALID' => 'Valid pass! Attendee checked in successfully.',
            'ALREADY_SCANNED' => 'Duplicate entry blocked — this pass was already scanned.',
            'REVOKED' => 'Entry denied — this pass has been revoked or cancelled.',
            'INVALID' => 'Invalid pass — QR token or ticket reference not recognized.',
        ];
        return [
            'result_code' => $code,
            'message' => $messages[$code] ?? $messages['INVALID'],
            'ticket_id' => $row['ticket_id'] ?? null,
            'ticket_reference' => $row['ticket_reference'] ?? null,
            'attendee_name' => $row['attendee_name'] ?? null,
            'roll_number' => $row['roll_number'] ?? null,
            'department' => $row['department'] ?? null,
            'academic_year' => $row['academic_year'] ?? null,
            'checked_in_at' => $row['checked_in_at'] ?? null,
        ];
    }

    /**
     * Public non-PII authenticity check (never exposes phone, email, or personal info).
     */
    public static function publicVerifyStatus(string $ticketReference): array {
        $ref = strtoupper(trim($ticketReference));
        if ($ref === '') {
            return ['valid' => false, 'status' => 'INVALID', 'message' => 'Enter a ticket reference (e.g. DH27-XXXXXX).'];
        }
        $db = Database::getConnection();
        $stmt = $db->prepare('
            SELECT t.ticket_reference, t.status AS ticket_status, t.checked_in_at, b.status AS booking_status, e.event_name, e.edition
            FROM tickets t
            JOIN bookings b ON b.id = t.booking_id
            JOIN events e ON e.id = b.event_id
            WHERE UPPER(t.ticket_reference) = ?
            LIMIT 1
        ');
        $stmt->execute([$ref]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['valid' => false, 'status' => 'INVALID', 'message' => 'Ticket reference not found.'];
        }
        if ($row['ticket_status'] !== 'active' || $row['booking_status'] !== 'confirmed') {
            return [
                'valid' => false,
                'status' => 'REVOKED',
                'ticket_reference' => $row['ticket_reference'],
                'event_name' => $row['event_name'],
                'message' => 'This ticket is revoked or cancelled.',
            ];
        }
        return [
            'valid' => true,
            'status' => $row['checked_in_at'] ? 'CHECKED_IN' : 'ACTIVE',
            'ticket_reference' => $row['ticket_reference'],
            'event_name' => $row['event_name'] . ' (' . $row['edition'] . ')',
            'message' => $row['checked_in_at'] ? 'Authentic pass (already checked in at gate).' : 'Authentic active pass.',
        ];
    }
}
