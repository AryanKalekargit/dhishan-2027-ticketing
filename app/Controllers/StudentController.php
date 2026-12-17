<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\RateLimiter;
use App\Services\BookingService;

class StudentController {
    public function showRegister(): void {
        $user = Auth::requireAuth(false);
        $event = BookingService::getEventSummary();
        $departments = app_config('departments', []);
        $academicYears = app_config('academic_years', []);
        $countryCodes = app_config('country_codes', []);
        $title = "Individual Registration — DHISHAN'27";
        require __DIR__ . '/../../views/student/register.php';
    }

    public function showDashboard(): void {
        $user = Auth::requireAuth(false);
        $event = BookingService::getEventSummary();
        $registrations = BookingService::getUserRegistrations($user['id']);
        $announcements = BookingService::getAnnouncements();
        $title = "Student Dashboard — DHISHAN'27";
        require __DIR__ . '/../../views/student/dashboard.php';
    }

    public function showTicket(array $params): void {
        $user = Auth::requireAuth(false);
        $ticketId = (string)($params['id'] ?? '');
        $isAdmin = in_array($user['role'], ['super_admin', 'event_admin'], true);
        $res = BookingService::getAuthorizedTicketPayload($ticketId, $user['id'], $isAdmin);
        if (!$res['ok']) {
            http_response_code($res['status'] ?? 403);
            $errorMessage = $res['message'];
            $title = 'Ticket Unavailable — DHISHAN';
            require __DIR__ . '/../../views/public/unauthorized.php';
            return;
        }
        $ticket = $res['ticket'];
        $title = 'Digital Pass ' . $ticket['ticket_reference'] . ' — DHISHAN';
        require __DIR__ . '/../../views/student/ticket_view.php';
    }

    public function apiCheckRoll(): void {
        $user = Auth::requireAuth(true);
        if (!RateLimiter::check('check_roll:' . $user['id'] . ':' . client_ip(), 60, 60)) {
            json_response(['error' => 'Too many roll checks. Please slow down.'], 429);
        }
        $eventId = trim((string)($_GET['event_id'] ?? app_config('default_event_id')));
        $roll = (string)($_GET['roll_number'] ?? '');
        json_response(BookingService::checkRollAvailability($eventId, $roll));
    }

    public function apiCreateBooking(): void {
        $user = Auth::requireAuth(true);
        CSRF::requireValid();

        if (!RateLimiter::check('create_booking_ip:' . client_ip(), 15, 600) || !RateLimiter::check('create_booking:' . $user['id'], 10, 60)) {
            json_response(['error' => 'Too many booking attempts. Please wait a few minutes.', 'code' => 'RATE_LIMITED'], 429);
        }

        $body = request_json_body();
        $eventId = trim((string)($body['event_id'] ?? app_config('default_event_id')));
        $idempotencyKey = isset($body['idempotency_key']) ? (string)$body['idempotency_key'] : ($_SERVER['HTTP_X_IDEMPOTENCY_KEY'] ?? null);

        $result = BookingService::createIndividualBooking($user['id'], $eventId, $body, $idempotencyKey);
        if (!$result['ok']) {
            json_response($result, $result['status'] ?? 400);
        }

        json_response($result, $result['status'] ?? 201);
    }

    public function apiCancelBooking(array $params): void {
        $user = Auth::requireAuth(true);
        CSRF::requireValid();

        if (!RateLimiter::check('cancel_booking:' . $user['id'], 10, 300)) {
            json_response(['ok' => false, 'message' => 'Too many cancellation requests. Please wait a few minutes.'], 429);
        }

        $bookingId = (string)($params['id'] ?? '');
        $isAdmin = in_array($user['role'], ['super_admin', 'event_admin'], true);
        $res = BookingService::cancelBooking($bookingId, $user['id'], $isAdmin);
        if (!$res['ok']) {
            json_response($res, $res['status'] ?? 400);
        }
        json_response($res);
    }

    public function apiTicketPayload(array $params): void {
        $user = Auth::requireAuth(true);
        $ticketId = (string)($params['id'] ?? '');
        $isAdmin = in_array($user['role'], ['super_admin', 'event_admin'], true);
        $res = BookingService::getAuthorizedTicketPayload($ticketId, $user['id'], $isAdmin);
        if (!$res['ok']) {
            json_response(['error' => $res['message']], $res['status'] ?? 403);
        }
        json_response($res);
    }
}
