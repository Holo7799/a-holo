<?php
declare(strict_types=1);

/**
 * Front-controller utama untuk Vercel PHP Serverless Runtime.
 */

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$route = trim($uriPath, '/');
$route = preg_replace('/\.php$/i', '', $route);

if ($route === '' || $route === 'index') {
    $route = 'index';
} elseif ($route === 'home') {
    $route = 'beranda';
}

$allowedPages = [
    'index',
    'beranda',
    'tentang',
    'proyek',
    'galeri',
    'dasbor',
    'chat',
    'kontak',
    'admin',
    'auth_google',
    'privasi',
];

if (!in_array($route, $allowedPages, true)) {
    http_response_code(404);
    $route = 'index';
}

require __DIR__ . '/_app/pages/' . $route . '.php';
