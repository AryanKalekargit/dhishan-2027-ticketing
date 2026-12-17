<?php
namespace App\Core;

class CSRF {
    private const COOKIE_NAME = 'DHISHAN_CSRF';

    private static function secret(): string {
        $secret = app_config('qr_signing_secret', '');
        if ($secret === '') {
            $secret = 'dhishan-dev-local-ephemeral-secret-key-2027';
        }
        return hash('sha256', 'csrf|' . $secret, true);
    }

    private static function sign(string $nonce): string {
        $sig = hash_hmac('sha256', $nonce, self::secret(), true);
        return $nonce . '.' . base64url_encode($sig);
    }

    private static function verifySignedToken(?string $token): bool {
        if ($token === null || strpos($token, '.') === false) {
            return false;
        }
        [$nonce, $sig] = explode('.', $token, 2);
        if (strlen($nonce) < 16 || $sig === '') {
            return false;
        }
        $expected = self::sign($nonce);
        return hash_equals($expected, $token);
    }

    public static function init(): void {
        if (PHP_SAPI === 'cli') {
            if (empty($_SESSION['csrf_token'])) {
                $_SESSION['csrf_token'] = self::sign(bin2hex(random_bytes(16)));
            }
            return;
        }

        $cookieVal = $_COOKIE[self::COOKIE_NAME] ?? '';
        if (self::verifySignedToken($cookieVal)) {
            $_SESSION['csrf_token'] = $cookieVal;
            return;
        }

        if (!empty($_SESSION['csrf_token']) && self::verifySignedToken($_SESSION['csrf_token'])) {
            $token = $_SESSION['csrf_token'];
        } else {
            $token = self::sign(bin2hex(random_bytes(16)));
            $_SESSION['csrf_token'] = $token;
        }

        if (!headers_sent()) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            setcookie(self::COOKIE_NAME, $token, [
                'expires' => time() + 86400 * 7,
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $_COOKIE[self::COOKIE_NAME] = $token;
        }
    }

    public static function token(): string {
        self::init();
        return $_SESSION['csrf_token'] ?? '';
    }

    public static function verify(?string $provided): bool {
        if ($provided === null || $provided === '' || !self::verifySignedToken($provided)) {
            return false;
        }
        $cookieVal = $_COOKIE[self::COOKIE_NAME] ?? ($_SESSION['csrf_token'] ?? '');
        if ($cookieVal === '') {
            return false;
        }
        return hash_equals($cookieVal, $provided);
    }

    public static function requireValid(?string $provided = null): void {
        $token = $provided ?? ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));
        if (!self::verify($token)) {
            if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
                json_response(['error' => 'Invalid or expired security token. Refresh and retry.', 'code' => 'CSRF_INVALID'], 403);
            }
            http_response_code(403);
            die('Security verification failed (CSRF). Please refresh and try again.');
        }
    }
}
