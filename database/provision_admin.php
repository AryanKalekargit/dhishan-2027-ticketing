<?php
/**
 * CLI helper to create or update a password for an admin account.
 * Usage: php database/provision_admin.php <email> <password> [full_name]
 */
if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}

$email = strtolower(trim((string)($argv[1] ?? '')));
$password = (string)($argv[2] ?? '');
$name = trim((string)($argv[3] ?? 'DHISHAN Admin'));

if ($email === '' || $password === '') {
    fwrite(STDERR, "Usage: php database/provision_admin.php <email> <password> [full_name]\n");
    exit(1);
}

require_once __DIR__ . '/../app/helpers.php';
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;
    $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});

use App\Core\Validator;
use App\Models\Database;

$ec = Validator::validateEmail($email);
if (!$ec['valid']) {
    fwrite(STDERR, $ec['error'] . "\n");
    exit(1);
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters.\n");
    exit(1);
}

$db = Database::getConnection();
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $db->prepare('SELECT id FROM profiles WHERE LOWER(email) = ? LIMIT 1');
$stmt->execute([$ec['value']]);
$row = $stmt->fetch();

if ($row) {
    $db->prepare("UPDATE profiles SET full_name = ?, password_hash = ?, role = 'super_admin' WHERE id = ?")
        ->execute([$name, $hash, $row['id']]);
    echo "Updated super_admin account: {$ec['value']}\n";
} else {
    $db->prepare("INSERT INTO profiles (id, full_name, email, password_hash, role) VALUES (?, ?, ?, ?, 'super_admin')")
        ->execute([uuid_v4(), $name, $ec['value'], $hash]);
    echo "Provisioned super_admin account: {$ec['value']}\n";
}
