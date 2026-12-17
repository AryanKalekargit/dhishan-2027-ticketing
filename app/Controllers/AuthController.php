<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\RateLimiter;

class AuthController {
    public function registerAccount(): void {
        CSRF::requireValid();
        if (!RateLimiter::check('auth_register:' . client_ip(), 8, 900)) {
            json_response(['error' => 'Too many account creation attempts from this network. Please wait 15 minutes.'], 429);
        }

        $body = request_json_body();
        $res = Auth::registerWithEmailPassword(
            (string)($body['full_name'] ?? ''),
            (string)($body['email'] ?? ''),
            (string)($body['password'] ?? '')
        );

        if (!$res['ok']) {
            json_response([
                'ok' => false,
                'error' => $res['error'],
                'code' => $res['code'] ?? 'AUTH_ERROR',
            ], $res['status'] ?? 400);
        }

        json_response([
            'ok' => true,
            'user' => $res['user'],
            'csrf_token' => CSRF::token(),
        ], 201);
    }

    public function loginAccount(): void {
        CSRF::requireValid();
        if (!RateLimiter::check('auth_login:' . client_ip(), 30, 60)) {
            json_response(['error' => 'Too many sign-in attempts. Please wait a minute.'], 429);
        }

        $body = request_json_body();
        $res = Auth::loginWithEmailPassword(
            (string)($body['email'] ?? ''),
            (string)($body['password'] ?? '')
        );

        if (!$res['ok']) {
            json_response([
                'ok' => false,
                'error' => $res['error'],
            ], $res['status'] ?? 401);
        }

        json_response([
            'ok' => true,
            'user' => $res['user'],
            'csrf_token' => CSRF::token(),
        ]);
    }

    public function adminLogin(): void {
        CSRF::requireValid();
        if (!RateLimiter::check('admin_login:' . client_ip(), 5, 300)) {
            json_response(['ok' => false, 'error' => 'Too many admin login attempts. Please wait 5 minutes.'], 429);
        }

        $body = request_json_body();
        $res = Auth::loginAdminWithEmailPassword(
            (string)($body['email'] ?? ''),
            (string)($body['password'] ?? '')
        );

        if (!$res['ok']) {
            json_response([
                'ok' => false,
                'error' => $res['error'],
            ], $res['status'] ?? 401);
        }

        json_response([
            'ok' => true,
            'user' => $res['user'],
            'csrf_token' => CSRF::token(),
        ]);
    }

    public function createSession(): void {
        CSRF::requireValid();
        if (!RateLimiter::check('auth_session:' . client_ip(), 30, 60)) {
            json_response(['error' => 'Too many sign-in attempts. Please wait a moment.'], 429);
        }

        $body = request_json_body();
        $accessToken = trim((string)($body['access_token'] ?? ''));
        if ($accessToken === '') {
            json_response(['error' => 'Missing OAuth access token.'], 400);
        }

        $verified = Auth::verifySupabaseAccessToken($accessToken);
        if (!$verified['ok']) {
            json_response(['error' => $verified['error']], 401);
        }

        $profile = Auth::upsertAndLoginUser($verified['user']);
        json_response([
            'ok' => true,
            'user' => $profile,
            'csrf_token' => CSRF::token(),
        ]);
    }

    public function logout(): void {
        CSRF::requireValid();
        Auth::logout();
        json_response(['ok' => true]);
    }
}
