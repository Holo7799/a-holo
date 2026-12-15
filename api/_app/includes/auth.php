<?php
declare(strict_types=1);

/**
 * Autentikasi Akun Google menggunakan Cookie HttpOnly bertanda tangan HMAC
 * agar berjalan konsisten di Vercel Serverless Functions maupun localhost.
 */

const HOLO_AUTH_COOKIE = 'holo_auth';

function auth_app_secret(): string
{
    $cfg = require __DIR__ . '/../config/app.php';
    return $cfg['app_secret'];
}

function auth_admin_email(): string
{
    $cfg = require __DIR__ . '/../config/app.php';
    return mb_strtolower(trim($cfg['admin_email']), 'UTF-8');
}

function set_google_session_cookie(array $user): void
{
    $payload = [
        'sub'    => (string) ($user['sub'] ?? ''),
        'name'   => (string) ($user['name'] ?? 'Google User'),
        'email'  => (string) ($user['email'] ?? ''),
        'avatar' => (string) ($user['avatar'] ?? ''),
        'exp'    => time() + (86400 * 7),
    ];

    $encoded = rtrim(strtr(base64_encode((string) json_encode($payload, JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
    $sig = hash_hmac('sha256', $encoded, auth_app_secret());
    $token = $encoded . '.' . $sig;

    $_COOKIE[HOLO_AUTH_COOKIE] = $token;
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    if (!headers_sent()) {
        setcookie(HOLO_AUTH_COOKIE, $token, [
            'expires'  => $payload['exp'],
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

function clear_google_session_cookie(): void
{
    unset($_COOKIE[HOLO_AUTH_COOKIE]);
    if (!headers_sent()) {
        setcookie(HOLO_AUTH_COOKIE, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

function current_google_user(): ?array
{
    static $cached = false;
    static $user = null;
    if ($cached) {
        return $user;
    }
    $cached = true;

    $raw = $_COOKIE[HOLO_AUTH_COOKIE] ?? '';
    if (!is_string($raw) || $raw === '' || !str_contains($raw, '.')) {
        return null;
    }

    [$encoded, $sig] = explode('.', $raw, 2);
    $expected = hash_hmac('sha256', $encoded, auth_app_secret());
    if (!hash_equals($expected, $sig)) {
        return null;
    }

    $b64 = strtr($encoded, '-_', '+/');
    $pad = strlen($b64) % 4;
    if ($pad > 0) {
        $b64 .= str_repeat('=', 4 - $pad);
    }
    $json = base64_decode($b64, true);
    if ($json === false) {
        return null;
    }

    $data = json_decode($json, true);
    if (!is_array($data) || empty($data['email']) || (int) ($data['exp'] ?? 0) < time()) {
        return null;
    }

    $user = $data;
    return $user;
}

function is_google_logged_in(): bool
{
    return current_google_user() !== null;
}

function is_admin_user(): bool
{
    $user = current_google_user();
    if ($user === null) {
        return false;
    }
    return mb_strtolower(trim((string) $user['email']), 'UTF-8') === auth_admin_email();
}

function google_login_url(?string $redirectTo = null): string
{
    $target = $redirectTo ?? ($_SERVER['REQUEST_URI'] ?? '/beranda.php');
    return '/auth_google.php?redirect=' . urlencode($target);
}

function google_logout_url(?string $redirectTo = null): string
{
    $target = $redirectTo ?? ($_SERVER['REQUEST_URI'] ?? '/beranda.php');
    return '/auth_google.php?action=logout&redirect=' . urlencode($target);
}
