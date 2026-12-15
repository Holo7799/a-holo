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
    'site_icon'       => '/Dataset/Icon-Website-Holo.png',
    'profile_image'   => '/Dataset/Profil-Saya_Holo.jpg',
    'whatsapp_number' => env_val('WHATSAPP_NUMBER', '6287775201580'),
    'whatsapp_url'    => 'https://wa.me/6287775201580',
    'contact_email'   => env_val('CONTACT_EMAIL', 'senimansetia2@gmail.com'),

    'socials' => [
        'tiktok'    => env_val('SOCIAL_TIKTOK', 'http://tiktok.com/@a_holo.holo'),
        'instagram' => env_val('SOCIAL_INSTAGRAM', 'https://www.instagram.com/a_holo.holo?cnvx=cjE5Z3d0Y29nY3pv'),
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
