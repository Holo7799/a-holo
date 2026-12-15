<?php
declare(strict_types=1);

/**
 * Konfigurasi Aplikasi Portofolio Holo
 */

require_once __DIR__ . '/../includes/env.php';

if (!function_exists('current_base_url')) {
    function current_base_url(): string
    {
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            ? 'https'
            : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
        return $proto . '://' . $host;
    }
}

return [
    'brand_name'      => 'Holo',
    'admin_email'     => 'h44o666l555o666@gmail.com',
    'github_username' => env_val('GITHUB_USERNAME', 'Holo7799'),
    'github_token'    => env_val('GITHUB_TOKEN', ''),
    'profile_image'   => '/Dataset/Profil.jpg',
    'whatsapp_number' => env_val('WHATSAPP_NUMBER', ''),

    'socials' => [
        'tiktok'    => env_val('SOCIAL_TIKTOK', ''),
        'instagram' => env_val('SOCIAL_INSTAGRAM', ''),
        'github'    => env_val('SOCIAL_GITHUB', 'https://github.com/Holo7799'),
    ],

    'supabase' => [
        'url'             => rtrim(env_val('SUPABASE_URL', 'https://xpdbjouzhxjwjdqyqvvp.supabase.co'), '/'),
        'publishable_key' => env_val('SUPABASE_PUBLISHABLE_KEY', 'sb_publishable_GS80jk3ZqF-fqdI8fEvCWA_UDurITjD'),
        'secret_key'      => env_val('SUPABASE_SECRET_KEY', ''),
        'bucket'          => env_val('SUPABASE_BUCKET', 'contact-attachments'),
    ],

    'google_oauth' => [
        'client_id'     => env_val('GOOGLE_CLIENT_ID', ''),
        'client_secret' => env_val('GOOGLE_CLIENT_SECRET', ''),
        'redirect_uri'  => env_val('GOOGLE_REDIRECT_URI', current_base_url() . '/auth_google.php?callback=1'),
    ],

    'app_secret' => env_val('APP_SECRET', 'holo-local-dev-secret-change-in-prod-9f2c8a41'),
];
