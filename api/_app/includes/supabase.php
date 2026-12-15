<?php
declare(strict_types=1);

/**
 * Klien REST API & Storage Supabase berbasis PHP cURL murni.
 * Menggunakan secret key khusus di server (tidak pernah dikirim ke browser).
 */

function sb_config(): array
{
    $cfg = require __DIR__ . '/../config/app.php';
    return $cfg['supabase'];
}

function sb_is_configured(bool $requireSecret = false): bool
{
    $sb = sb_config();
    if ($sb['url'] === '') {
        return false;
    }
    if ($requireSecret) {
        return $sb['secret_key'] !== '';
    }
    return $sb['secret_key'] !== '' || $sb['publishable_key'] !== '';
}

function sb_request(string $method, string $endpoint, ?array $body = null, array $extraHeaders = [], bool $useSecret = true): array
{
    $sb = sb_config();
    $apiKey = $useSecret && $sb['secret_key'] !== '' ? $sb['secret_key'] : $sb['publishable_key'];

    if ($sb['url'] === '' || $apiKey === '') {
        return ['ok' => false, 'status' => 500, 'data' => null, 'error' => 'Supabase API key not configured.'];
    }

    $url = $sb['url'] . $endpoint;
    $headers = [
        'apikey: ' . $apiKey,
        'Content-Type: application/json',
        'Accept: application/json',
        'User-Agent: HoloPortfolio-PHP/1.0',
    ];
    foreach ($extraHeaders as $h) {
        $headers[] = $h;
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_HTTPHEADER     => $headers,
    ]);

    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'status' => 0, 'data' => null, 'error' => $err];
    }

    $decoded = $raw !== '' ? json_decode($raw, true) : [];
    $ok = $status >= 200 && $status < 300;

    return [
        'ok'     => $ok,
        'status' => $status,
        'data'   => is_array($decoded) ? $decoded : [],
        'error'  => $ok ? '' : ($decoded['message'] ?? $decoded['error'] ?? ('HTTP ' . $status)),
    ];
}

function sb_select(string $table, array $params = [], bool $useSecret = false): array
{
    $qs = http_build_query($params);
    $endpoint = '/rest/v1/' . rawurlencode($table) . ($qs !== '' ? '?' . $qs : '');
    $res = sb_request('GET', $endpoint, null, [], $useSecret);
    return ($res['ok'] && is_array($res['data'])) ? $res['data'] : [];
}

function sb_insert(string $table, array $data): array
{
    return sb_request('POST', '/rest/v1/' . rawurlencode($table), $data, ['Prefer: return=representation'], true);
}

function sb_upsert(string $table, array $data, string $onConflict): array
{
    $endpoint = '/rest/v1/' . rawurlencode($table) . '?on_conflict=' . urlencode($onConflict);
    return sb_request('POST', $endpoint, $data, [
        'Prefer: resolution=merge-duplicates,return=representation',
    ], true);
}

function sb_update(string $table, string $filterQuery, array $data): array
{
    $endpoint = '/rest/v1/' . rawurlencode($table) . '?' . $filterQuery;
    return sb_request('PATCH', $endpoint, $data, ['Prefer: return=representation'], true);
}

function sb_delete(string $table, string $filterQuery): array
{
    $endpoint = '/rest/v1/' . rawurlencode($table) . '?' . $filterQuery;
    return sb_request('DELETE', $endpoint, null, ['Prefer: return=representation'], true);
}

function sb_upload_storage(string $bucket, string $objectPath, string $tmpFilePath, string $mimeType): array
{
    $sb = sb_config();
    if ($sb['url'] === '' || $sb['secret_key'] === '') {
        return ['ok' => false, 'error' => 'Supabase secret key not configured for Storage upload.'];
    }

    $bytes = file_get_contents($tmpFilePath);
    if ($bytes === false) {
        return ['ok' => false, 'error' => 'Unable to read temporary uploaded file.'];
    }

    $segments = array_map('rawurlencode', explode('/', ltrim($objectPath, '/')));
    $encodedPath = implode('/', $segments);
    $url = $sb['url'] . '/storage/v1/object/' . rawurlencode($bucket) . '/' . $encodedPath;

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => 'POST',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_POSTFIELDS     => $bytes,
        CURLOPT_HTTPHEADER     => [
            'apikey: ' . $sb['secret_key'],
            'Content-Type: ' . $mimeType,
            'x-upsert: true',
            'User-Agent: HoloPortfolio-PHP/1.0',
        ],
    ]);

    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'error' => $err];
    }

    $ok = $status >= 200 && $status < 300;
    return [
        'ok'   => $ok,
        'path' => $bucket . '/' . ltrim($objectPath, '/'),
        'error' => $ok ? '' : $raw,
    ];
}
