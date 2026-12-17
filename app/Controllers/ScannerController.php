<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\RateLimiter;
use App\Services\BookingService;
use App\Services\ScannerService;

class ScannerController {
    public function showScanner(): void {
        $user = Auth::requireScannerStaff(false);
        $event = BookingService::getEventSummary();
        $title = 'Gate QR Entry Scanner — DHISHAN';
        require __DIR__ . '/../../views/scanner/index.php';
    }

    public function apiCheckin(): void {
        $user = Auth::requireScannerStaff(true);
        CSRF::requireValid();

        if (!RateLimiter::check('scanner:' . $user['id'], 180, 60)) {
            json_response(['result_code' => 'INVALID', 'message' => 'Scanner rate limit reached.'], 429);
        }

        $body = request_json_body();
        $eventId = trim((string)($body['event_id'] ?? app_config('default_event_id')));
        $qrToken = isset($body['qr_token']) ? (string)$body['qr_token'] : null;
        $ticketRef = isset($body['ticket_reference']) ? (string)$body['ticket_reference'] : null;

        $res = ScannerService::verifyAndCheckin($eventId, $qrToken, $ticketRef, $user['id']);
        json_response($res);
    }
}
