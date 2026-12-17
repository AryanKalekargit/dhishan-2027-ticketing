<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Services\BookingService;
use App\Services\ScannerService;

class PublicController {
    public function home(): void {
        $user = Auth::user();
        $event = BookingService::getEventSummary();
        $announcements = BookingService::getAnnouncements();
        $title = "DHISHAN — Keynote Talk Series | Aavishkar'27";
        require __DIR__ . '/../../views/public/home.php';
    }

    public function showLogin(): void {
        $user = Auth::user();
        if ($user) {
            $next = $_GET['next'] ?? '/dashboard';
            if (strpos($next, '/') !== 0 || strpos($next, '//') === 0) {
                $next = '/dashboard';
            }
            redirect_to($next);
        }
        $next = $_GET['next'] ?? '/register';
        if (strpos($next, '/') !== 0 || strpos($next, '//') === 0) {
            $next = '/register';
        }
        $mode = ($_GET['mode'] ?? 'register') === 'login' ? 'login' : 'register';
        $title = 'Sign In or Create Account — DHISHAN';
        require __DIR__ . '/../../views/public/login.php';
    }

    public function authCallback(): void {
        $title = 'Completing Google Sign-In — DHISHAN';
        require __DIR__ . '/../../views/public/auth_callback.php';
    }

    public function logout(): void {
        Auth::logout();
        redirect_to('/');
    }

    public function showVerify(): void {
        $user = Auth::user();
        $ref = strtoupper(trim((string)($_GET['ref'] ?? '')));
        $result = null;
        if ($ref !== '' && $ref !== 'DH27-') {
            if (\App\Core\RateLimiter::check('pub_verify:' . client_ip(), 30, 60)) {
                $result = ScannerService::publicVerifyStatus($ref);
            } else {
                $result = ['valid' => false, 'status' => 'RATE_LIMITED', 'message' => 'Too many verification requests. Please wait a minute.'];
            }
        }
        $title = 'Verify Pass Authenticity — DHISHAN';
        require __DIR__ . '/../../views/public/verify.php';
    }

    public function apiCapacity(): void {
        $event = BookingService::getEventSummary();
        if (!$event) {
            json_response(['error' => 'Event not found.'], 404);
        }
        if (!headers_sent()) {
            http_response_code(200);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }
        echo json_encode([
            'event_id' => $event['id'],
            'event_name' => $event['event_name'],
            'edition' => $event['edition'],
            'total_capacity' => $event['total_capacity'],
            'confirmed_attendees' => $event['confirmed_attendees'],
            'remaining_capacity' => $event['remaining_capacity'],
            'occupancy_percentage' => $event['occupancy_percentage'],
            'registration_status' => $event['registration_status'],
            'updated_at' => $event['updated_at'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function apiPublicVerify(): void {
        if (!\App\Core\RateLimiter::check('pub_verify:' . client_ip(), 30, 60)) {
            json_response(['valid' => false, 'status' => 'RATE_LIMITED', 'message' => 'Too many verification requests.'], 429);
        }
        $ref = trim((string)($_GET['ref'] ?? ''));
        json_response(ScannerService::publicVerifyStatus($ref));
    }
}
