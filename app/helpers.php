<?php

function app_config(?string $key = null, $default = null) {
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/../config/app.php';
    }
    if ($key === null) {
        return $cfg;
    }
    return $cfg[$key] ?? $default;
}

function base_path(): string {
    static $prefix = null;
    if ($prefix !== null) {
        return $prefix;
    }
    if (getenv('VERCEL') || php_sapi_name() === 'cli-server') {
        $prefix = '';
        return $prefix;
    }
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $dir = str_replace('\\', '/', dirname($scriptName));
    if (substr($dir, -4) === '/api') {
        $dir = substr($dir, 0, -4);
    }
    if ($dir === '/' || $dir === '.' || $dir === '') {
        $prefix = '';
    } else {
        $prefix = rtrim($dir, '/');
    }
    return $prefix;
}

function url_for(string $path = '/'): string {
    $path = '/' . ltrim($path, '/');
    return base_path() . ($path === '/' ? '/' : $path);
}

function full_url(string $path = '/'): string {
    $configured = app_config('app_url', '');
    $rel = url_for($path);
    if ($configured !== '') {
        $parsed = parse_url($configured);
        $scheme = $parsed['scheme'] ?? 'https';
        $host = $parsed['host'] ?? '';
        $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';
        if ($host !== '') {
            return "{$scheme}://{$host}{$port}{$rel}";
        }
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return "{$scheme}://{$host}{$rel}";
}

function e(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_response(array $data, int $status = 200): void {
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function redirect_to(string $path): void {
    $target = (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0)
        ? $path
        : url_for($path);
    if (!headers_sent()) {
        header('Location: ' . $target);
    }
    exit;
}

function uuid_v4(): string {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function base64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function client_ip(): string {
    $vercelIp = $_SERVER['HTTP_X_VERCEL_FORWARDED_FOR'] ?? '';
    if ($vercelIp !== '') {
        $parts = explode(',', $vercelIp);
        return trim($parts[0]);
    }
    $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if ($forwarded !== '') {
        $parts = explode(',', $forwarded);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function request_json_body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}

function mask_email(string $email): string {
    if (!strpos($email, '@')) {
        return '***';
    }
    [$local, $domain] = explode('@', $email, 2);
    $keep = substr($local, 0, min(2, strlen($local)));
    return $keep . '***@' . $domain;
}

function department_short_label(string $department): string {
    $clean = trim($department);
    if ($clean === '') {
        return '';
    }
    $map = app_config('department_short_map', []);
    $key = strtolower($clean);
    return $map[$key] ?? $clean;
}
