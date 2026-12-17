<?php
namespace App\Core;

use App\Models\Database;

class Auth {
    private const AUTH_COOKIE = 'DHISHAN_AUTH';

    private static function authSecret(): string {
        $secret = app_config('qr_signing_secret', '');
        if ($secret === '') {
            $secret = 'dhishan-dev-local-ephemeral-secret-key-2027';
        }
        return hash('sha256', 'auth_cookie|' . $secret, true);
    }

    private static function writeSignedAuthCookie(string $userId): void {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        $exp = time() + 86400 * 7;
        $payload = base64url_encode(json_encode(['uid' => $userId, 'exp' => $exp]));
        $sig = base64url_encode(hash_hmac('sha256', $payload, self::authSecret(), true));
        $token = $payload . '.' . $sig;
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        setcookie(self::AUTH_COOKIE, $token, [
            'expires' => $exp,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::AUTH_COOKIE] = $token;
    }

    private static function readSignedAuthCookieUserId(): ?string {
        $raw = $_COOKIE[self::AUTH_COOKIE] ?? '';
        if ($raw === '' || strpos($raw, '.') === false) {
            return null;
        }
        [$payload, $sig] = explode('.', $raw, 2);
        $expectedSig = base64url_encode(hash_hmac('sha256', $payload, self::authSecret(), true));
        if (!hash_equals($expectedSig, $sig)) {
            return null;
        }
        $decoded = json_decode(base64_decode(strtr($payload, '-_', '+/')), true);
        if (!is_array($decoded) || empty($decoded['uid']) || empty($decoded['exp'])) {
            return null;
        }
        if ((int)$decoded['exp'] < time()) {
            return null;
        }
        return (string)$decoded['uid'];
    }

    private static function establishSession(array $profile): void {
        if (PHP_SAPI !== 'cli') {
            self::startSession();
            @session_regenerate_id(true);
            $_SESSION['user'] = $profile;
            self::writeSignedAuthCookie((string)$profile['id']);
            CSRF::init();
        }
    }

    public static function startSession(): void {
        if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') {
            return;
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        session_name('DHISHAN_SESS');
        session_set_cookie_params([
            'lifetime' => 86400 * 7,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        @session_start();
    }

    public static function user(): ?array {
        self::startSession();
        $userId = $_SESSION['user']['id'] ?? self::readSignedAuthCookieUserId();
        if (empty($userId)) {
            return null;
        }
        // Always refresh role from DB across all serverless containers
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare('SELECT id, full_name, email, role FROM profiles WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $row = $stmt->fetch();
            if (!$row) {
                return null;
            }
            $_SESSION['user'] = $row;
            return $row;
        } catch (\Throwable $e) {
            return $_SESSION['user'] ?? null;
        }
    }

    public static function check(): bool {
        return self::user() !== null;
    }

    public static function role(): string {
        $u = self::user();
        return $u['role'] ?? 'guest';
    }

    public static function isAdminManager(): bool {
        $u = self::user();
        if (!$u) {
            return false;
        }
        $allowedEmails = app_config('admin_seed_emails', []);
        return in_array($u['role'], ['super_admin', 'event_admin'], true)
            && in_array(strtolower((string)$u['email']), $allowedEmails, true);
    }

    public static function isSuperAdmin(): bool {
        $u = self::user();
        if (!$u) {
            return false;
        }
        $allowedEmails = app_config('admin_seed_emails', []);
        return $u['role'] === 'super_admin'
            && in_array(strtolower((string)$u['email']), $allowedEmails, true);
    }

    public static function isScannerStaff(): bool {
        return in_array(self::role(), ['super_admin', 'event_admin', 'entry_coordinator'], true);
    }

    /**
     * Verify a Supabase OAuth access token server-side via Supabase GoTrue API.
     */
    public static function verifySupabaseAccessToken(string $accessToken): array {
        $supabaseUrl = app_config('supabase_url', '');
        $supabaseAnon = app_config('supabase_anon_key', '');
        if ($supabaseUrl === '' || $supabaseAnon === '') {
            return ['ok' => false, 'error' => 'Supabase OAuth is not configured on the server.'];
        }

        $ch = curl_init($supabaseUrl . '/auth/v1/user');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'apikey: ' . $supabaseAnon,
                'Authorization: Bearer ' . $accessToken,
                'Accept: application/json',
            ],
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($body === false || $status !== 200) {
            return ['ok' => false, 'error' => 'Google session verification failed' . ($curlErr ? ': ' . $curlErr : '.')];
        }

        $data = json_decode($body, true);
        if (!is_array($data) || empty($data['id']) || empty($data['email'])) {
            return ['ok' => false, 'error' => 'Invalid user identity returned by authentication provider.'];
        }

        $emailVerified = !empty($data['email_confirmed_at'])
            || !empty($data['user_metadata']['email_verified'])
            || (($data['app_metadata']['provider'] ?? '') === 'google');

        if (!$emailVerified) {
            return ['ok' => false, 'error' => 'A verified Google email address is required.'];
        }

        $fullName = trim((string)($data['user_metadata']['full_name'] ?? ($data['user_metadata']['name'] ?? explode('@', $data['email'])[0])));

        return [
            'ok' => true,
            'user' => [
                'id' => (string)$data['id'],
                'email' => strtolower(trim((string)$data['email'])),
                'full_name' => $fullName !== '' ? $fullName : 'Student',
            ],
        ];
    }

    public static function registerWithEmailPassword(string $fullNameRaw, string $emailRaw, string $password): array {
        $nameCheck = Validator::validateFullName($fullNameRaw);
        if (!$nameCheck['valid']) {
            return ['ok' => false, 'status' => 422, 'error' => $nameCheck['error']];
        }
        $emailCheck = Validator::validateEmail($emailRaw);
        if (!$emailCheck['valid']) {
            return ['ok' => false, 'status' => 422, 'error' => $emailCheck['error']];
        }
        if (strlen($password) < 8 || strlen($password) > 128) {
            return ['ok' => false, 'status' => 422, 'error' => 'Password must be between 8 and 128 characters.'];
        }

        $email = $emailCheck['value'];
        $name = $nameCheck['value'];

        $seedAdmins = app_config('admin_seed_emails', []);
        if (in_array($email, $seedAdmins, true)) {
            return [
                'ok' => false,
                'status' => 403,
                'error' => 'This email is reserved for administrators and cannot be registered here.',
            ];
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id FROM profiles WHERE LOWER(email) = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['ok' => false, 'status' => 409, 'error' => 'An account with this email already exists. Please sign in instead.'];
        }

        $id = uuid_v4();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $role = 'student';
        $ins = $db->prepare('INSERT INTO profiles (id, full_name, email, password_hash, role) VALUES (?, ?, ?, ?, ?)');
        $ins->execute([$id, $name, $email, $hash, $role]);

        $profile = [
            'id' => $id,
            'full_name' => $name,
            'email' => $email,
            'role' => $role,
        ];

        self::establishSession($profile);
        return ['ok' => true, 'user' => $profile];
    }

    public static function loginWithEmailPassword(string $emailRaw, string $password): array {
        $emailCheck = Validator::validateEmail($emailRaw);
        if (!$emailCheck['valid'] || $password === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Please enter a valid email address and password.'];
        }

        $email = $emailCheck['value'];
        $seedAdmins = app_config('admin_seed_emails', []);
        if (in_array($email, $seedAdmins, true)) {
            return ['ok' => false, 'status' => 403, 'error' => 'Administrators must sign in through the dedicated Admin Login page.'];
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, full_name, email, password_hash, role FROM profiles WHERE LOWER(email) = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row || empty($row['password_hash']) || !password_verify($password, $row['password_hash'])) {
            return ['ok' => false, 'status' => 401, 'error' => 'Invalid email address or password.'];
        }

        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare('UPDATE profiles SET password_hash = ? WHERE id = ?')->execute([$newHash, $row['id']]);
        }

        $profile = [
            'id' => $row['id'],
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'role' => $row['role'],
        ];

        self::establishSession($profile);
        return ['ok' => true, 'user' => $profile];
    }

    public static function loginAdminWithEmailPassword(string $emailRaw, string $password): array {
        $emailCheck = Validator::validateEmail($emailRaw);
        if (!$emailCheck['valid'] || $password === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Please enter a valid administrator email and password.'];
        }

        $email = $emailCheck['value'];
        $allowedAdmins = app_config('admin_seed_emails', []);
        if (!in_array($email, $allowedAdmins, true)) {
            return ['ok' => false, 'status' => 403, 'error' => 'Access denied. Only authorized DHISHAN administrators can sign in here.'];
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, full_name, email, password_hash, role FROM profiles WHERE LOWER(email) = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row || empty($row['password_hash']) || !password_verify($password, $row['password_hash'])) {
            return ['ok' => false, 'status' => 401, 'error' => 'Invalid administrator email or password.'];
        }

        $role = $row['role'];
        if (!in_array($role, ['super_admin', 'event_admin'], true)) {
            $role = 'super_admin';
            $db->prepare('UPDATE profiles SET role = ? WHERE id = ?')->execute([$role, $row['id']]);
        }

        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare('UPDATE profiles SET password_hash = ? WHERE id = ?')->execute([$newHash, $row['id']]);
        }

        $profile = [
            'id' => $row['id'],
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'role' => $role,
        ];

        self::establishSession($profile);
        return ['ok' => true, 'user' => $profile];
    }

    public static function upsertAndLoginUser(array $identity): array {
        $db = Database::getConnection();
        $id = $identity['id'];
        $email = strtolower(trim($identity['email']));
        $name = trim($identity['full_name']);

        $seedAdmins = app_config('admin_seed_emails', []);
        $defaultRole = in_array($email, $seedAdmins, true) ? 'super_admin' : 'student';

        $stmt = $db->prepare('SELECT id, full_name, email, role FROM profiles WHERE id = ? OR LOWER(email) = ? LIMIT 1');
        $stmt->execute([$id, $email]);
        $existing = $stmt->fetch();

        if ($existing) {
            $role = $existing['role'];
            if (in_array($email, $seedAdmins, true) && $role !== 'super_admin') {
                $role = 'super_admin';
            }
            $upd = $db->prepare('UPDATE profiles SET full_name = ?, role = ? WHERE id = ?');
            $upd->execute([$name, $role, $existing['id']]);
            $profile = [
                'id' => $existing['id'],
                'full_name' => $name,
                'email' => $existing['email'],
                'role' => $role,
            ];
        } else {
            $ins = $db->prepare('INSERT INTO profiles (id, full_name, email, role) VALUES (?, ?, ?, ?)');
            $ins->execute([$id, $name, $email, $defaultRole]);
            $profile = [
                'id' => $id,
                'full_name' => $name,
                'email' => $email,
                'role' => $defaultRole,
            ];
        }

        self::establishSession($profile);
        return $profile;
    }

    public static function logout(): void {
        if (PHP_SAPI === 'cli') {
            $_SESSION = [];
            return;
        }
        self::startSession();
        $_SESSION = [];
        if (!headers_sent()) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            setcookie(self::AUTH_COOKIE, '', [
                'expires' => time() - 42000,
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        unset($_COOKIE[self::AUTH_COOKIE]);
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        @session_destroy();
    }

    public static function requireAuth(bool $json = false): array {
        $u = self::user();
        if (!$u) {
            if ($json) {
                json_response(['error' => 'Please sign in to continue.', 'code' => 'UNAUTHENTICATED'], 401);
            }
            $next = $_SERVER['REQUEST_URI'] ?? '/dashboard';
            redirect_to('/login?next=' . urlencode($next));
        }
        return $u;
    }

    public static function requireAdmin(bool $json = false): array {
        $u = self::user();
        if (!$u) {
            if ($json) {
                json_response(['error' => 'Administrator login required.', 'code' => 'UNAUTHENTICATED'], 401);
            }
            redirect_to('/admin/login');
        }
        $allowedEmails = app_config('admin_seed_emails', []);
        if (
            !in_array($u['role'], ['super_admin', 'event_admin'], true)
            || !in_array(strtolower((string)$u['email']), $allowedEmails, true)
        ) {
            if ($json) {
                json_response(['error' => 'Administrator permissions required.', 'code' => 'FORBIDDEN'], 403);
            }
            if ($u['role'] === 'entry_coordinator') {
                redirect_to('/scanner');
            }
            http_response_code(403);
            require __DIR__ . '/../../views/public/unauthorized.php';
            exit;
        }
        return $u;
    }

    public static function requireSuperAdmin(bool $json = false): array {
        $u = self::requireAdmin($json);
        if ($u['role'] !== 'super_admin') {
            if ($json) {
                json_response(['error' => 'Super Admin permissions required.', 'code' => 'FORBIDDEN'], 403);
            }
            http_response_code(403);
            require __DIR__ . '/../../views/public/unauthorized.php';
            exit;
        }
        return $u;
    }

    public static function requireScannerStaff(bool $json = false): array {
        $u = self::requireAuth($json);
        if (!in_array($u['role'], ['super_admin', 'event_admin', 'entry_coordinator'], true)) {
            if ($json) {
                json_response(['error' => 'Entry coordinator permissions required.', 'code' => 'FORBIDDEN'], 403);
            }
            http_response_code(403);
            require __DIR__ . '/../../views/public/unauthorized.php';
            exit;
        }
        return $u;
    }
}
