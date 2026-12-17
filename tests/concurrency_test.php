<?php
/**
 * DHISHAN 100-Concurrent Registration Stress Test
 * Launches 100 parallel PHP processes simultaneously against a shared database.
 */
putenv('APP_ENV=testing');
putenv('DB_DRIVER=sqlite');
$testDb = __DIR__ . '/tmp_concurrency.sqlite';
@unlink($testDb);
@unlink($testDb . '-wal');
@unlink($testDb . '-shm');
putenv('SQLITE_PATH=' . $testDb);

require_once __DIR__ . '/../app/helpers.php';
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;
    $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});

use App\Models\Database;
use App\Services\BookingService;

$phpBin = PHP_BINARY;
$workerScript = __DIR__ . '/concurrency_worker.php';
$eventId = app_config('default_event_id');

function runParallelBatch(string $phpBin, string $workerScript, string $dbPath, string $mode, int $count): array {
    $procs = [];
    $pipesList = [];
    for ($i = 1; $i <= $count; $i++) {
        $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($workerScript) . ' ' . escapeshellarg($dbPath) . ' ' . escapeshellarg($mode) . ' ' . $i . ' sqlite';
        $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $p = proc_open($cmd, $desc, $pipes);
        fclose($pipes[0]);
        $procs[$i] = $p;
        $pipesList[$i] = $pipes;
    }

    $results = [];
    foreach ($procs as $i => $p) {
        $out = stream_get_contents($pipesList[$i][1]);
        $err = stream_get_contents($pipesList[$i][2]);
        fclose($pipesList[$i][1]);
        fclose($pipesList[$i][2]);
        proc_close($p);
        $decoded = json_decode(trim($out), true);
        $results[] = $decoded ?: ['ok' => false, 'code' => 'ERR', 'raw' => $out . $err];
    }
    return $results;
}

// Scenario A: 100 concurrent users racing for 25 available seats
$db = Database::getConnection();
$db->prepare("UPDATE events SET total_capacity = 25, confirmed_attendees = 0, registration_status = 'open' WHERE id = ?")->execute([$eventId]);
Database::resetConnection();
$db = null;

echo "Running Scenario A: 100 concurrent workers racing for 25 seats...\n";
$resA = runParallelBatch($phpBin, $workerScript, $testDb, 'capacity', 100);
$okA = count(array_filter($resA, fn($r) => !empty($r['ok'])));
$fullA = count(array_filter($resA, fn($r) => ($r['code'] ?? '') === 'CAPACITY_FULL'));
$evA = BookingService::getEventSummary($eventId);
$actualBookingsA = (int)Database::getConnection()->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'")->fetchColumn();

echo "Scenario A -> Succeeded: {$okA}, Capacity Rejected: {$fullA}, Event confirmed_attendees: {$evA['confirmed_attendees']}, DB active rows: {$actualBookingsA}\n";
$passA = ($okA === 25 && $fullA === 75 && $evA['confirmed_attendees'] === 25 && $actualBookingsA === 25);

// Scenario B: 100 concurrent different Google accounts racing with the SAME normalized roll number
Database::resetConnection();
$db = Database::getConnection();
$db->exec('DELETE FROM tickets; DELETE FROM bookings; DELETE FROM student_profiles;');
$db->prepare("UPDATE events SET total_capacity = 500, confirmed_attendees = 0, registration_status = 'open' WHERE id = ?")->execute([$eventId]);
Database::resetConnection();
$db = null;

echo "Running Scenario B: 100 concurrent Google accounts racing with duplicate roll number...\n";
$resB = runParallelBatch($phpBin, $workerScript, $testDb, 'dup_roll', 100);
$okB = count(array_filter($resB, fn($r) => !empty($r['ok'])));
$dupB = count(array_filter($resB, fn($r) => ($r['code'] ?? '') === 'DUPLICATE_ROLL_NUMBER'));
$evB = BookingService::getEventSummary($eventId);
$actualBookingsB = (int)Database::getConnection()->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'")->fetchColumn();

echo "Scenario B -> Succeeded: {$okB}, Duplicate Rejected: {$dupB}, Event confirmed_attendees: {$evB['confirmed_attendees']}, DB active rows: {$actualBookingsB}\n";
$passB = ($okB === 1 && $dupB === 99 && $evB['confirmed_attendees'] === 1 && $actualBookingsB === 1);

Database::resetConnection();
gc_collect_cycles();
@unlink($testDb);
@unlink($testDb . '-wal');
@unlink($testDb . '-shm');

if ($passA && $passB) {
    echo "\nCONCURRENCY PASS: 100-worker capacity & duplicate-roll atomicity verified!\n";
    exit(0);
}
echo "\nCONCURRENCY FAIL\n";
exit(1);
