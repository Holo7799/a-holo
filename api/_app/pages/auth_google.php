<?php
declare(strict_types=1);

/**
 * Autentikasi Google OAuth 2.0 langsung (tanpa halaman form ketik manual)
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/supabase.php';

$config = require __DIR__ . '/../config/app.php';
$oauth = $config['google_oauth'];

function safe_local_redirect(string $raw): string
{
    if ($raw === '' || str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, '//')) {
        return '/beranda.php';
    }
    return str_starts_with($raw, '/') ? $raw : '/' . $raw;
}

$redirect = safe_local_redirect((string) ($_GET['redirect'] ?? '/beranda.php'));

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    clear_google_session_cookie();
    header('Location: ' . $redirect);
    exit;
}

if (empty($oauth['client_id']) || empty($oauth['client_secret'])) {
    http_response_code(503);
    echo 'Google OAuth Client ID & Secret belum dikonfigurasi pada environment.';
    exit;
}

// Callback dari Google OAuth
if (isset($_GET['callback']) && isset($_GET['code'])) {
    $stateRaw = (string) ($_GET['state'] ?? '');
    $stateCookie = (string) ($_COOKIE['holo_oauth_state'] ?? '');
    $targetAfterLogin = '/beranda.php';

    if ($stateCookie !== '' && str_contains($stateCookie, '|')) {
        [$expectedNonce, $savedRedirect] = explode('|', $stateCookie, 2);
        if (hash_equals($expectedNonce, $stateRaw)) {
            $targetAfterLogin = safe_local_redirect($savedRedirect);
        }
    }

    if (!headers_sent()) {
        setcookie('holo_oauth_state', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    }

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_POSTFIELDS     => http_build_query([
            'code'          => (string) $_GET['code'],
            'client_id'     => $oauth['client_id'],
            'client_secret' => $oauth['client_secret'],
            'redirect_uri'  => $oauth['redirect_uri'],
            'grant_type'    => 'authorization_code',
        ]),
    ]);
    $tokenJson = curl_exec($ch);
    curl_close($ch);

    $tokenData = json_decode((string) $tokenJson, true);
    if (!empty($tokenData['access_token'])) {
        $chInfo = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
        curl_setopt_array($chInfo, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $tokenData['access_token']],
        ]);
        $infoJson = curl_exec($chInfo);
        curl_close($chInfo);

        $info = json_decode((string) $infoJson, true);
        if (!empty($info['email'])) {
            $userData = [
                'sub'    => (string) ($info['sub'] ?? $info['email']),
                'name'   => (string) ($info['name'] ?? $info['email']),
                'email'  => (string) $info['email'],
                'avatar' => (string) ($info['picture'] ?? ''),
            ];

            if (sb_is_configured(true)) {
                sb_upsert('google_users', [[
                    'google_sub' => $userData['sub'],
                    'name'       => $userData['name'],
                    'email'      => $userData['email'],
                    'avatar_url' => $userData['avatar'],
                    'last_login' => date('c'),
                ]], 'google_sub');
            }

            set_google_session_cookie($userData);

            // Jika akun Admin resmi login dari tombol umum, langsung arahkan ke halaman Admin
            $isAdminLogin = mb_strtolower($userData['email'], 'UTF-8') === mb_strtolower((string) $config['admin_email'], 'UTF-8');
            $stayOnVisitorForm = in_array($targetAfterLogin, ['/chat.php', '/kontak.php'], true);
            if ($isAdminLogin && !$stayOnVisitorForm) {
                header('Location: /admin.php');
                exit;
            }

            header('Location: ' . $targetAfterLogin);
            exit;
        }
    }

    header('Location: /beranda.php?auth_error=1');
    exit;
}

// Redirect langsung ke Google Account Chooser / OAuth Consent
$nonce = bin2hex(random_bytes(16));
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
if (!headers_sent()) {
    setcookie('holo_oauth_state', $nonce . '|' . $redirect, [
        'expires'  => time() + 600,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
    'client_id'     => $oauth['client_id'],
    'redirect_uri'  => $oauth['redirect_uri'],
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'state'         => $nonce,
    'prompt'        => 'select_account',
]);
header('Location: ' . $authUrl);
exit;
