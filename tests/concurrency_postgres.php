<?php
/**
 * Optional Live Supabase PostgreSQL 100-Concurrency Test Runner
 * Run only when DATABASE_URL is configured against a staging/test Supabase database.
 */
require_once __DIR__ . '/../app/helpers.php';
$dbUrl = env_val('DATABASE_URL', '');
if ($dbUrl === '') {
    echo "SKIPPED: DATABASE_URL is not configured. Configure a staging PostgreSQL DATABASE_URL in .env to run live Postgres concurrency tests.\n";
    exit(0);
}

echo "DATABASE_URL detected. Running 100 parallel PHP workers against PostgreSQL...\n";
$phpBin = PHP_BINARY;
$workerScript = __DIR__ . '/concurrency_worker.php';

$procs = [];
$pipesList = [];
for ($i = 1; $i <= 100; $i++) {
    $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($workerScript) . ' "" capacity ' . $i . ' pgsql';
    $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $p = proc_open($cmd, $desc, $pipes);
    fclose($pipes[0]);
    $procs[$i] = $p;
    $pipesList[$i] = $pipes;
}
$ok = 0;
foreach ($procs as $i => $p) {
    $out = stream_get_contents($pipesList[$i][1]);
    fclose($pipesList[$i][1]);
    fclose($pipesList[$i][2]);
    proc_close($p);
    $d = json_decode(trim($out), true);
    if (!empty($d['ok'])) $ok++;
}
echo "Live PostgreSQL 100-worker run completed. Succeeded: {$ok}/100\n";
