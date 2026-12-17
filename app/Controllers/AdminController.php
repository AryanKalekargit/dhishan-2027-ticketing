<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\CSRF;
use App\Services\AdminService;
use App\Services\BookingService;
use App\Services\ExportService;

class AdminController {
    private function currentFilters(): array {
        return [
            'q' => trim((string)($_GET['q'] ?? '')),
            'department' => trim((string)($_GET['department'] ?? '')),
            'academic_year' => trim((string)($_GET['academic_year'] ?? '')),
            'status' => trim((string)($_GET['status'] ?? '')),
            'verification_status' => trim((string)($_GET['verification_status'] ?? '')),
        ];
    }

    public function showLogin(): void {
        if (Auth::isAdminManager()) {
            redirect_to('/admin');
        }
        $user = Auth::user();
        $title = 'Admin Portal Sign In — DHISHAN';
        require __DIR__ . '/../../views/admin/login.php';
    }

    public function dashboard(): void {
        $user = Auth::requireAdmin(false);
        $event = BookingService::getEventSummary();
        $eventId = $event['id'];
        $metrics = AdminService::getMetrics($eventId);
        $filters = $this->currentFilters();
        $page = max(1, (int)($_GET['page'] ?? 1));
        $listing = AdminService::searchRegistrations($eventId, $filters, $page, 25);
        $departments = app_config('departments', []);
        $academicYears = app_config('academic_years', []);
        $countryCodes = app_config('country_codes', []);
        $title = 'Admin Console — DHISHAN';
        require __DIR__ . '/../../views/admin/dashboard.php';
    }

    public function rosterPage(): void {
        $user = Auth::requireAdmin(false);
        $event = BookingService::getEventSummary();
        $rosterSummary = AdminService::getRosterSummary();
        $mismatches = AdminService::searchRegistrations($event['id'], ['verification_status' => 'mismatch'], 1, 100);
        $pending = AdminService::searchRegistrations($event['id'], ['verification_status' => 'pending'], 1, 100);
        $title = 'Student Verification Roster — DHISHAN Admin';
        require __DIR__ . '/../../views/admin/roster.php';
    }

    public function auditPage(): void {
        $user = Auth::requireAdmin(false);
        $event = BookingService::getEventSummary();
        $auditLogs = AdminService::getAuditLogs(80);
        $announcements = BookingService::getAnnouncements($event['id']);
        $staff = Auth::isSuperAdmin() ? AdminService::listStaffProfiles() : [];
        $title = 'Audit Logs & Governance — DHISHAN Admin';
        require __DIR__ . '/../../views/admin/audit.php';
    }

    public function apiUpdateEvent(): void {
        $user = Auth::requireSuperAdmin(true);
        CSRF::requireValid();
        $body = request_json_body();
        $eventId = trim((string)($body['event_id'] ?? app_config('default_event_id')));
        $res = AdminService::updateEventSettings($eventId, $body, $user['id']);
        json_response($res, $res['ok'] ? 200 : 400);
    }

    public function apiRevokeTicket(array $params): void {
        $user = Auth::requireAdmin(true);
        CSRF::requireValid();
        $body = request_json_body();
        $reason = trim((string)($body['reason'] ?? 'Revoked by administrator'));
        $res = AdminService::revokeTicket((string)($params['id'] ?? ''), $user['id'], $reason);
        json_response($res, $res['ok'] ? 200 : 404);
    }

    public function apiCancelBooking(array $params): void {
        $user = Auth::requireAdmin(true);
        CSRF::requireValid();
        $res = BookingService::cancelBooking((string)($params['id'] ?? ''), $user['id'], true);
        json_response($res, $res['ok'] ? 200 : ($res['status'] ?? 400));
    }

    public function apiDeleteBooking(array $params): void {
        $user = Auth::requireSuperAdmin(true);
        CSRF::requireValid();
        $body = request_json_body();
        $reason = trim((string)($body['reason'] ?? 'Mistaken registration deleted by Super Admin'));
        $res = AdminService::deleteBookingRecord((string)($params['id'] ?? ''), $user['id'], $reason);
        json_response($res, $res['ok'] ? 200 : ($res['status'] ?? 400));
    }

    public function apiEditAttendee(array $params): void {
        $user = Auth::requireAdmin(true);
        CSRF::requireValid();
        $body = request_json_body();
        $reason = trim((string)($body['reason'] ?? 'Admin attendee correction'));
        $res = AdminService::updateAttendeeProfile((string)($params['id'] ?? ''), $body, $user['id'], $reason);
        json_response($res, $res['ok'] ? 200 : 422);
    }

    public function apiUpdateVerification(array $params): void {
        $user = Auth::requireAdmin(true);
        CSRF::requireValid();
        $body = request_json_body();
        $status = (string)($body['verification_status'] ?? '');
        $notes = (string)($body['notes'] ?? '');
        $res = AdminService::updateVerificationStatus((string)($params['id'] ?? ''), $status, $user['id'], $notes);
        json_response($res, $res['ok'] ? 200 : 400);
    }

    public function apiUploadRoster(): void {
        $user = Auth::requireAdmin(true);
        CSRF::requireValid();
        $csvContent = '';
        if (!empty($_FILES['roster_csv']['tmp_name']) && is_uploaded_file($_FILES['roster_csv']['tmp_name'])) {
            $csvContent = file_get_contents($_FILES['roster_csv']['tmp_name']) ?: '';
        } else {
            $body = request_json_body();
            $csvContent = (string)($body['csv_content'] ?? '');
        }
        if (trim($csvContent) === '') {
            json_response(['ok' => false, 'message' => 'Please upload a CSV file or paste CSV data.'], 400);
        }
        $res = AdminService::importRosterCsv($csvContent, $user['id']);
        json_response($res, $res['ok'] ? 200 : 422);
    }

    public function apiUpdateRole(): void {
        $user = Auth::requireSuperAdmin(true);
        CSRF::requireValid();
        $body = request_json_body();
        $targetId = (string)($body['user_id'] ?? '');
        $role = (string)($body['role'] ?? '');
        $res = AdminService::updateUserRole($targetId, $role, $user['id']);
        json_response($res, $res['ok'] ? 200 : 400);
    }

    public function apiCreateAnnouncement(): void {
        $user = Auth::requireAdmin(true);
        CSRF::requireValid();
        $body = request_json_body();
        $eventId = trim((string)($body['event_id'] ?? app_config('default_event_id')));
        $res = AdminService::createAnnouncement(
            $eventId,
            (string)($body['title'] ?? ''),
            (string)($body['body'] ?? ''),
            (string)($body['priority'] ?? 'normal'),
            $user['id']
        );
        json_response($res, $res['ok'] ? 201 : 400);
    }

    public function exportCsv(): void {
        $user = Auth::requireAdmin(false);
        $eventId = app_config('default_event_id');
        $filters = $this->currentFilters();
        $rows = AdminService::getAllForExport($eventId, $filters);
        AdminService::logAudit($user['id'], 'EXPORT_CSV', 'registrations', 'filtered', ['count' => count($rows)]);
        ExportService::streamCsv($rows, 'DHISHAN_2027_Registrations_' . date('Ymd_His') . '.csv');
    }

    public function exportXlsx(): void {
        $user = Auth::requireAdmin(false);
        $eventId = app_config('default_event_id');
        $filters = $this->currentFilters();
        $rows = AdminService::getAllForExport($eventId, $filters);
        AdminService::logAudit($user['id'], 'EXPORT_EXCEL', 'registrations', 'filtered', ['count' => count($rows)]);
        ExportService::streamXlsx($rows, 'DHISHAN_2027_Registrations_' . date('Ymd_His') . '.xlsx');
    }
}
