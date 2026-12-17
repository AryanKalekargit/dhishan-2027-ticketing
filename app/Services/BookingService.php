<?php
namespace App\Services;

use App\Core\Validator;
use App\Models\Database;
use PDO;

class BookingService {
    public static function getEventSummary(?string $eventId = null): ?array {
        $db = Database::getConnection();
        $id = $eventId ?: app_config('default_event_id');
        $stmt = $db->prepare('SELECT id, event_name, edition, venue, event_date_label, total_capacity, confirmed_attendees, registration_status, registration_start, registration_end, enforce_unique_mobile, updated_at FROM events WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $ev = $stmt->fetch();
        if (!$ev) {
            return null;
        }
        $total = (int)$ev['total_capacity'];
        $confirmed = (int)$ev['confirmed_attendees'];
        $remaining = max(0, $total - $confirmed);
        $occupancy = $total > 0 ? round(($confirmed / $total) * 100, 1) : 0.0;

        $ev['total_capacity'] = $total;
        $ev['confirmed_attendees'] = $confirmed;
        $ev['remaining_capacity'] = $remaining;
        $ev['occupancy_percentage'] = $occupancy;
        $ev['enforce_unique_mobile'] = (bool)$ev['enforce_unique_mobile'];
        return $ev;
    }

    public static function checkRollAvailability(string $eventId, string $rawRoll): array {
        $roll = Validator::normalizeRollNumber($rawRoll);
        if (!$roll['valid']) {
            return ['available' => false, 'reason' => 'invalid_format', 'message' => $roll['error']];
        }
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT 1 FROM bookings WHERE event_id = ? AND normalized_roll_number = ? AND status = 'confirmed' LIMIT 1");
        $stmt->execute([$eventId, $roll['normalized']]);
        $exists = (bool)$stmt->fetchColumn();

        if ($exists) {
            return [
                'available' => false,
                'reason' => 'already_registered',
                'normalized_roll_number' => $roll['normalized'],
                'message' => 'This college roll number already holds an active ticket for DHISHAN 2027.',
            ];
        }

        return [
            'available' => true,
            'normalized_roll_number' => $roll['normalized'],
            'message' => 'Roll number is available for registration.',
        ];
    }

    private static function generateReference(string $prefix): string {
        $num = random_int(100000, 999999);
        return $prefix . '-' . $num;
    }

    public static function createIndividualBooking(string $userId, string $eventId, array $input, ?string $idempotencyKey = null): array {
        $validation = Validator::validateRegistrationInput($input);
        if (!$validation['valid']) {
            return [
                'ok' => false,
                'status' => 422,
                'code' => 'VALIDATION_ERROR',
                'message' => 'Please correct the highlighted fields.',
                'errors' => $validation['errors'],
            ];
        }

        $data = $validation['data'];
        $db = Database::getConnection();
        $driver = Database::driver();

        $bookingRef = self::generateReference('DHB');
        $ticketId = uuid_v4();
        $ticketRef = self::generateReference('DH27');
        $tokenPair = TicketCrypto::generateToken($ticketId, $ticketRef);

        try {
            if ($driver === 'pgsql') {
                $stmt = $db->prepare('SELECT * FROM create_individual_booking(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    $eventId,
                    $userId,
                    $data['full_name'],
                    $data['roll_number'],
                    $data['normalized_roll_number'],
                    $data['email'],
                    $data['country_code'],
                    $data['mobile_number'],
                    $data['normalized_mobile_number'],
                    $data['department'],
                    $data['academic_year'],
                    $idempotencyKey ?: '',
                    $bookingRef,
                    $ticketId,
                    $ticketRef,
                    $tokenPair['token_hash'],
                ]);
                $res = $stmt->fetch();
                return [
                    'ok' => true,
                    'status' => 201,
                    'booking_id' => $res['booking_id'],
                    'booking_reference' => $res['booking_reference'],
                    'ticket_id' => $res['ticket_id'],
                    'ticket_reference' => $res['ticket_reference'],
                    'verification_status' => $res['verification_status'],
                    'confirmed_attendees' => (int)$res['confirmed_attendees'],
                    'total_capacity' => (int)$res['total_capacity'],
                    'idempotent_replay' => (bool)$res['idempotent_replay'],
                ];
            }

            // SQLite atomic transaction matching PostgreSQL RPC semantics
            $db->exec('BEGIN IMMEDIATE');
            try {
                if ($idempotencyKey !== null && trim($idempotencyKey) !== '') {
                    $idemStmt = $db->prepare("
                        SELECT b.id AS booking_id, b.booking_reference, t.id AS ticket_id, t.ticket_reference,
                               sp.verification_status
                        FROM bookings b
                        JOIN tickets t ON t.booking_id = b.id
                        JOIN student_profiles sp ON sp.id = b.student_profile_id
                        WHERE b.user_id = ? AND b.idempotency_key = ?
                        LIMIT 1
                    ");
                    $idemStmt->execute([$userId, trim($idempotencyKey)]);
                    $existing = $idemStmt->fetch();
                    if ($existing) {
                        $evStmt = $db->prepare('SELECT confirmed_attendees, total_capacity FROM events WHERE id = ?');
                        $evStmt->execute([$eventId]);
                        $evRow = $evStmt->fetch();
                        $db->exec('COMMIT');
                        return [
                            'ok' => true,
                            'status' => 200,
                            'booking_id' => $existing['booking_id'],
                            'booking_reference' => $existing['booking_reference'],
                            'ticket_id' => $existing['ticket_id'],
                            'ticket_reference' => $existing['ticket_reference'],
                            'verification_status' => $existing['verification_status'],
                            'confirmed_attendees' => (int)$evRow['confirmed_attendees'],
                            'total_capacity' => (int)$evRow['total_capacity'],
                            'idempotent_replay' => true,
                        ];
                    }
                }

                $evStmt = $db->prepare('SELECT * FROM events WHERE id = ? LIMIT 1');
                $evStmt->execute([$eventId]);
                $event = $evStmt->fetch();
                if (!$event) {
                    throw new \RuntimeException('EVENT_NOT_FOUND');
                }
                if ($event['registration_status'] !== 'open') {
                    throw new \RuntimeException('REGISTRATION_CLOSED');
                }
                $nowTs = time();
                if (!empty($event['registration_start']) && $nowTs < strtotime($event['registration_start'])) {
                    throw new \RuntimeException('REGISTRATION_NOT_STARTED');
                }
                if (!empty($event['registration_end']) && $nowTs > strtotime($event['registration_end'])) {
                    throw new \RuntimeException('REGISTRATION_CLOSED');
                }
                if ((int)$event['confirmed_attendees'] >= (int)$event['total_capacity']) {
                    throw new \RuntimeException('CAPACITY_FULL');
                }

                $dupStmt = $db->prepare("SELECT 1 FROM bookings WHERE event_id = ? AND normalized_roll_number = ? AND status = 'confirmed' LIMIT 1");
                $dupStmt->execute([$eventId, $data['normalized_roll_number']]);
                if ($dupStmt->fetchColumn()) {
                    throw new \RuntimeException('DUPLICATE_ROLL_NUMBER');
                }

                if ((int)$event['enforce_unique_mobile'] === 1) {
                    $mobStmt = $db->prepare("
                        SELECT 1 FROM bookings b
                        JOIN student_profiles sp ON sp.id = b.student_profile_id
                        WHERE b.event_id = ? AND b.status = 'confirmed' AND sp.normalized_mobile_number = ?
                        LIMIT 1
                    ");
                    $mobStmt->execute([$eventId, $data['normalized_mobile_number']]);
                    if ($mobStmt->fetchColumn()) {
                        throw new \RuntimeException('DUPLICATE_MOBILE_POLICY');
                    }
                }

                // Roster check
                $verification = 'pending';
                $rStmt = $db->prepare('SELECT * FROM student_roster WHERE normalized_roll_number = ? LIMIT 1');
                $rStmt->execute([$data['normalized_roll_number']]);
                $roster = $rStmt->fetch();
                if ($roster) {
                    if (
                        strtolower(trim($roster['full_name'])) === strtolower($data['full_name'])
                        && strtolower(trim($roster['department'])) === strtolower($data['department'])
                        && strtolower(trim($roster['academic_year'])) === strtolower($data['academic_year'])
                    ) {
                        $verification = 'verified';
                    } else {
                        $verification = 'mismatch';
                    }
                }

                $studentId = uuid_v4();
                $bookingId = uuid_v4();

                $spIns = $db->prepare('
                    INSERT INTO student_profiles (
                        id, roll_number, normalized_roll_number, full_name, email,
                        country_code, mobile_number, normalized_mobile_number,
                        department, academic_year, verification_status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $spIns->execute([
                    $studentId, $data['roll_number'], $data['normalized_roll_number'], $data['full_name'], $data['email'],
                    $data['country_code'], $data['mobile_number'], $data['normalized_mobile_number'],
                    $data['department'], $data['academic_year'], $verification,
                ]);

                $bIns = $db->prepare("
                    INSERT INTO bookings (
                        id, event_id, user_id, student_profile_id, normalized_roll_number,
                        booking_reference, status, idempotency_key
                    ) VALUES (?, ?, ?, ?, ?, ?, 'confirmed', ?)
                ");
                $bIns->execute([
                    $bookingId, $eventId, $userId, $studentId, $data['normalized_roll_number'],
                    $bookingRef, ($idempotencyKey !== null && trim($idempotencyKey) !== '') ? trim($idempotencyKey) : null,
                ]);

                $tIns = $db->prepare("
                    INSERT INTO tickets (
                        id, booking_id, ticket_reference,
                        attendee_name_snapshot, attendee_roll_number_snapshot,
                        qr_token_hash, status
                    ) VALUES (?, ?, ?, ?, ?, ?, 'active')
                ");
                $tIns->execute([
                    $ticketId, $bookingId, $ticketRef,
                    $data['full_name'], $data['roll_number'],
                    $tokenPair['token_hash'],
                ]);

                $evUpd = $db->prepare('UPDATE events SET confirmed_attendees = confirmed_attendees + 1, updated_at = datetime(\'now\') WHERE id = ? AND confirmed_attendees < total_capacity');
                $evUpd->execute([$eventId]);
                if ($evUpd->rowCount() !== 1) {
                    throw new \RuntimeException('CAPACITY_FULL');
                }

                $evAfter = $db->prepare('SELECT confirmed_attendees, total_capacity FROM events WHERE id = ?');
                $evAfter->execute([$eventId]);
                $afterRow = $evAfter->fetch();

                $db->exec('COMMIT');

                return [
                    'ok' => true,
                    'status' => 201,
                    'booking_id' => $bookingId,
                    'booking_reference' => $bookingRef,
                    'ticket_id' => $ticketId,
                    'ticket_reference' => $ticketRef,
                    'verification_status' => $verification,
                    'confirmed_attendees' => (int)$afterRow['confirmed_attendees'],
                    'total_capacity' => (int)$afterRow['total_capacity'],
                    'idempotent_replay' => false,
                ];
            } catch (\Throwable $inner) {
                $db->exec('ROLLBACK');
                throw $inner;
            }
        } catch (\Throwable $e) {
            return self::mapBookingException($e);
        }
    }

    private static function mapBookingException(\Throwable $e): array {
        $msg = $e->getMessage();
        if (strpos($msg, 'DUPLICATE_ROLL_NUMBER') !== false || strpos($msg, 'uq_bookings_active_event_roll') !== false) {
            return [
                'ok' => false,
                'status' => 409,
                'code' => 'DUPLICATE_ROLL_NUMBER',
                'message' => 'This college roll number is already registered for an active DHISHAN pass.',
            ];
        }
        if (strpos($msg, 'CAPACITY_FULL') !== false || strpos($msg, 'events_check') !== false) {
            return [
                'ok' => false,
                'status' => 409,
                'code' => 'CAPACITY_FULL',
                'message' => 'Event capacity has been reached. No seats are currently remaining.',
            ];
        }
        if (strpos($msg, 'REGISTRATION_CLOSED') !== false || strpos($msg, 'REGISTRATION_NOT_STARTED') !== false) {
            return [
                'ok' => false,
                'status' => 403,
                'code' => 'REGISTRATION_CLOSED',
                'message' => 'Registration for DHISHAN 2027 is currently closed.',
            ];
        }
        if (strpos($msg, 'DUPLICATE_MOBILE_POLICY') !== false) {
            return [
                'ok' => false,
                'status' => 409,
                'code' => 'DUPLICATE_MOBILE_POLICY',
                'message' => 'An active registration already uses this mobile number under the current event policy.',
            ];
        }
        if (strpos($msg, 'EVENT_NOT_FOUND') !== false) {
            return [
                'ok' => false,
                'status' => 404,
                'code' => 'EVENT_NOT_FOUND',
                'message' => 'Event record not found.',
            ];
        }
        return [
            'ok' => false,
            'status' => 500,
            'code' => 'BOOKING_FAILED',
            'message' => 'Unable to complete registration right now. Please try again.',
        ];
    }

    public static function cancelBooking(string $bookingId, string $actorId, bool $isAdmin = false): array {
        $db = Database::getConnection();
        $driver = Database::driver();

        try {
            if ($driver === 'pgsql') {
                $stmt = $db->prepare('SELECT * FROM cancel_individual_booking(?, ?, ?)');
                $stmt->execute([$bookingId, $actorId, $isAdmin ? 'true' : 'false']);
                $res = $stmt->fetch();
                if ($isAdmin) {
                    AdminService::logAudit($actorId, 'CANCEL_BOOKING', 'booking', $bookingId, []);
                }
                return [
                    'ok' => true,
                    'booking_id' => $res['booking_id'],
                    'confirmed_attendees' => (int)$res['confirmed_attendees'],
                    'total_capacity' => (int)$res['total_capacity'],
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
                if (!$isAdmin && $b['user_id'] !== $actorId) {
                    throw new \RuntimeException('FORBIDDEN');
                }
                if ($b['status'] === 'cancelled') {
                    throw new \RuntimeException('ALREADY_CANCELLED');
                }
                if (!$isAdmin) {
                    $chkT = $db->prepare('SELECT checked_in_at FROM tickets WHERE booking_id = ? LIMIT 1');
                    $chkT->execute([$bookingId]);
                    if ($chkT->fetchColumn()) {
                        throw new \RuntimeException('ALREADY_CHECKED_IN');
                    }
                }

                $db->prepare("UPDATE bookings SET status = 'cancelled', cancelled_at = datetime('now') WHERE id = ?")->execute([$bookingId]);
                $db->prepare("UPDATE tickets SET status = 'cancelled' WHERE booking_id = ?")->execute([$bookingId]);
                $db->prepare("UPDATE events SET confirmed_attendees = MAX(0, confirmed_attendees - 1), updated_at = datetime('now') WHERE id = ?")->execute([$b['event_id']]);

                $evStmt = $db->prepare('SELECT confirmed_attendees, total_capacity FROM events WHERE id = ?');
                $evStmt->execute([$b['event_id']]);
                $ev = $evStmt->fetch();
                $db->exec('COMMIT');

                if ($isAdmin) {
                    AdminService::logAudit($actorId, 'CANCEL_BOOKING', 'booking', $bookingId, ['roll_number' => $b['normalized_roll_number']]);
                }

                return [
                    'ok' => true,
                    'booking_id' => $bookingId,
                    'confirmed_attendees' => (int)$ev['confirmed_attendees'],
                    'total_capacity' => (int)$ev['total_capacity'],
                ];
            } catch (\Throwable $inner) {
                $db->exec('ROLLBACK');
                throw $inner;
            }
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (strpos($msg, 'FORBIDDEN') !== false) {
                return ['ok' => false, 'status' => 403, 'message' => 'You do not have permission to cancel this registration.'];
            }
            if (strpos($msg, 'ALREADY_CHECKED_IN') !== false) {
                return ['ok' => false, 'status' => 409, 'message' => 'Cannot cancel a pass that has already been checked in at the gate.'];
            }
            if (strpos($msg, 'ALREADY_CANCELLED') !== false) {
                return ['ok' => false, 'status' => 409, 'message' => 'This booking is already cancelled.'];
            }
            if (strpos($msg, 'BOOKING_NOT_FOUND') !== false) {
                return ['ok' => false, 'status' => 404, 'message' => 'Booking not found.'];
            }
            return ['ok' => false, 'status' => 500, 'message' => 'Cancellation failed.'];
        }
    }

    public static function getUserRegistrations(string $userId): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT
                b.id AS booking_id,
                b.booking_reference,
                b.status AS booking_status,
                b.created_at AS booked_at,
                b.cancelled_at,
                e.id AS event_id,
                e.event_name,
                e.edition,
                e.venue,
                e.event_date_label,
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
            FROM bookings b
            JOIN events e ON e.id = b.event_id
            JOIN student_profiles sp ON sp.id = b.student_profile_id
            JOIN tickets t ON t.booking_id = b.id
            WHERE b.user_id = ?
            ORDER BY b.created_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function getAuthorizedTicketPayload(string $ticketId, string $actorId, bool $isAdmin = false): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT
                t.id AS ticket_id,
                t.ticket_reference,
                t.attendee_name_snapshot,
                t.attendee_roll_number_snapshot,
                t.qr_token_hash,
                t.status AS ticket_status,
                t.checked_in_at,
                t.created_at,
                b.id AS booking_id,
                b.user_id,
                b.booking_reference,
                b.status AS booking_status,
                e.event_name,
                e.edition,
                e.venue,
                e.event_date_label,
                sp.department,
                sp.academic_year,
                sp.country_code,
                sp.mobile_number,
                sp.normalized_mobile_number,
                sp.verification_status
            FROM tickets t
            JOIN bookings b ON b.id = t.booking_id
            JOIN events e ON e.id = b.event_id
            JOIN student_profiles sp ON sp.id = b.student_profile_id
            WHERE t.id = ?
            LIMIT 1
        ");
        $stmt->execute([$ticketId]);
        $row = $stmt->fetch();

        if (!$row) {
            return ['ok' => false, 'status' => 404, 'message' => 'Ticket not found.'];
        }
        if (!$isAdmin && $row['user_id'] !== $actorId) {
            return ['ok' => false, 'status' => 403, 'message' => 'Access denied. You can only access tickets from your own registrations.'];
        }
        if ($row['ticket_status'] !== 'active' || $row['booking_status'] !== 'confirmed') {
            return ['ok' => false, 'status' => 409, 'message' => 'This ticket is cancelled or revoked and cannot be downloaded.', 'ticket_status' => $row['ticket_status']];
        }

        $qrToken = TicketCrypto::deriveVerifiedTokenForOwner($row['ticket_id'], $row['ticket_reference'], $row['qr_token_hash']);
        if ($qrToken === null) {
            return ['ok' => false, 'status' => 500, 'message' => 'Ticket cryptographic verification mismatch.'];
        }

        return [
            'ok' => true,
            'ticket' => [
                'ticket_id' => $row['ticket_id'],
                'ticket_reference' => $row['ticket_reference'],
                'booking_reference' => $row['booking_reference'],
                'event_name' => $row['event_name'],
                'edition' => $row['edition'],
                'venue' => $row['venue'],
                'event_date_label' => $row['event_date_label'],
                'college_name' => app_config('college_name'),
                'college_subtitle' => app_config('college_subtitle'),
                'attendee_name' => $row['attendee_name_snapshot'],
                'roll_number' => $row['attendee_roll_number_snapshot'],
                'department' => $row['department'],
                'branch_short' => department_short_label((string)$row['department']),
                'academic_year' => $row['academic_year'],
                'phone_number' => $row['mobile_number'],
                'country_code' => $row['country_code'],
                'normalized_mobile_number' => $row['normalized_mobile_number'],
                'status' => $row['checked_in_at'] ? 'CHECKED IN' : 'CONFIRMED',
                'verification_status' => strtoupper($row['verification_status']),
                'qr_token' => $qrToken,
            ],
        ];
    }

    public static function getAnnouncements(?string $eventId = null): array {
        $db = Database::getConnection();
        $id = $eventId ?: app_config('default_event_id');
        $stmt = $db->prepare('SELECT id, title, body, priority, created_at FROM event_announcements WHERE event_id = ? ORDER BY created_at DESC LIMIT 10');
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }
}
