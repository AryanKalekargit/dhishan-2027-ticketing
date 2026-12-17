<?php
/**
 * DHISHAN — Individual Registration & Digital Ticketing Platform
 * Government College Of Engineering, Karad
 */

if (php_sapi_name() === 'cli-server') {
    $urlPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $filePath = __DIR__ . $urlPath;
    if ($urlPath !== '/' && $urlPath !== '' && file_exists($filePath) && is_file($filePath)) {
        return false;
    }
}

require_once __DIR__ . '/app/helpers.php';
$cfg = app_config();

if ($cfg['app_env'] === 'production' || getenv('VERCEL')) {
    error_reporting(E_ALL & ~E_DEPRECATED);
    ini_set('display_errors', '0');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\Router;
use App\Controllers\PublicController;
use App\Controllers\AuthController;
use App\Controllers\StudentController;
use App\Controllers\AdminController;
use App\Controllers\ScannerController;

if (!headers_sent()) {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(self), microphone=()');
}

Auth::startSession();
CSRF::init();

$router = new Router();

// Public routes
$router->get('/', [PublicController::class, 'home']);
$router->get('/login', [PublicController::class, 'showLogin']);
$router->get('/auth/callback', [PublicController::class, 'authCallback']);
$router->get('/logout', [PublicController::class, 'logout']);
$router->get('/verify', [PublicController::class, 'showVerify']);
$router->get('/api/capacity', [PublicController::class, 'apiCapacity']);
$router->get('/api/verify', [PublicController::class, 'apiPublicVerify']);

// Auth session API
$router->post('/api/auth/register', [AuthController::class, 'registerAccount']);
$router->post('/api/auth/login', [AuthController::class, 'loginAccount']);
$router->post('/api/admin/login', [AuthController::class, 'adminLogin']);
$router->post('/api/auth/session', [AuthController::class, 'createSession']);
$router->post('/api/auth/logout', [AuthController::class, 'logout']);

// Protected Student routes
$router->get('/register', [StudentController::class, 'showRegister']);
$router->get('/dashboard', [StudentController::class, 'showDashboard']);
$router->get('/ticket/{id}', [StudentController::class, 'showTicket']);
$router->get('/api/registrations/check-roll', [StudentController::class, 'apiCheckRoll']);
$router->post('/api/registrations', [StudentController::class, 'apiCreateBooking']);
$router->post('/api/bookings/{id}/cancel', [StudentController::class, 'apiCancelBooking']);
$router->get('/api/tickets/{id}/payload', [StudentController::class, 'apiTicketPayload']);

// Protected Scanner routes
$router->get('/scanner', [ScannerController::class, 'showScanner']);
$router->post('/api/scanner/checkin', [ScannerController::class, 'apiCheckin']);

// Protected Admin routes
$router->get('/admin/login', [AdminController::class, 'showLogin']);
$router->get('/admin', [AdminController::class, 'dashboard']);
$router->get('/admin/roster', [AdminController::class, 'rosterPage']);
$router->get('/admin/audit', [AdminController::class, 'auditPage']);
$router->get('/admin/export/csv', [AdminController::class, 'exportCsv']);
$router->get('/admin/export/excel', [AdminController::class, 'exportXlsx']);

$router->post('/api/admin/event', [AdminController::class, 'apiUpdateEvent']);
$router->post('/api/admin/tickets/{id}/revoke', [AdminController::class, 'apiRevokeTicket']);
$router->post('/api/admin/bookings/{id}/cancel', [AdminController::class, 'apiCancelBooking']);
$router->post('/api/admin/bookings/{id}/delete', [AdminController::class, 'apiDeleteBooking']);
$router->post('/api/admin/bookings/{id}/edit', [AdminController::class, 'apiEditAttendee']);
$router->post('/api/admin/students/{id}/verify', [AdminController::class, 'apiUpdateVerification']);
$router->post('/api/admin/roster/upload', [AdminController::class, 'apiUploadRoster']);
$router->post('/api/admin/roles', [AdminController::class, 'apiUpdateRole']);
$router->post('/api/admin/announcements', [AdminController::class, 'apiCreateAnnouncement']);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
