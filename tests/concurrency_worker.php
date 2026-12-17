<?php
/**
 * Worker subprocess for 100-concurrency simulation tests.
 */
$dbPath = $argv[1] ?? '';
$mode = $argv[2] ?? 'capacity';
$idx = (int)($argv[3] ?? 1);
$driver = $argv[4] ?? 'sqlite';

putenv('APP_ENV=testing');
if ($driver === 'sqlite') {
    putenv('DB_DRIVER=sqlite');
    putenv('SQLITE_PATH=' . $dbPath);
} else {
    putenv('DB_DRIVER=pgsql');
}
putenv('QR_SIGNING_SECRET=concurrency-test-secret-key-2027');

require_once __DIR__ . '/../app/helpers.php';
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;
    $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});

use App\Core\Auth;
use App\Services\BookingService;

$eventId = app_config('default_event_id');
$userId = uuid_v4();
$user = Auth::upsertAndLoginUser([
    'id' => $userId,
    'email' => "concurrent_{$mode}_{$idx}@gmail.com",
    'full_name' => "Concurrent User {$idx}",
]);

$roll = ($mode === 'dup_roll')
    ? (($idx % 2 === 0) ? '2520-9999' : '2520 9999')
    : sprintf('2520%04d', $idx);

$letters = '';
$n = $idx;
while ($n > 0) {
    $n--;
    $letters = chr(65 + ($n % 26)) . $letters;
    $n = intdiv($n, 26);
}

$res = BookingService::createIndividualBooking($user['id'], $eventId, [
    'full_name' => "Student {$letters}",
    'roll_number' => $roll,
    'department' => 'Computer Science & Engineering',
    'academic_year' => 'Second Year',
    'email' => "student_{$idx}@gcek.edu",
    'country_code' => '+91',
    'mobile_number' => '9860171767',
]);

echo json_encode(['ok' => $res['ok'], 'code' => $res['code'] ?? 'OK']) . "\n";
