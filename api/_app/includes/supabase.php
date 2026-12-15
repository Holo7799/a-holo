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

function sb_request(string $method, string $endpoint, array|object|null $body = null, array $extraHeaders = [], bool $useSecret = true): array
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
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        CURLOPT_ENCODING       => '',
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT        => 10,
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

/**
 * Jalankan beberapa query SELECT secara paralel melalui curl_multi agar respon jauh lebih cepat.
 * Format $queries: ['key' => ['table' => 'nama_tabel', 'params' => [...]], ...]
 */
function sb_select_multi(array $queries, bool $useSecret = false): array
{
    if ($queries === []) {
        return [];
    }

    $sb = sb_config();
    $apiKey = $useSecret && $sb['secret_key'] !== '' ? $sb['secret_key'] : $sb['publishable_key'];
    if ($sb['url'] === '' || $apiKey === '') {
        return array_fill_keys(array_keys($queries), []);
    }

    $headers = [
        'apikey: ' . $apiKey,
        'Accept: application/json',
        'User-Agent: HoloPortfolio-PHP/1.0',
    ];

    $mh = curl_multi_init();
    $handles = [];
    $results = [];

    foreach ($queries as $key => $q) {
        $table = (string) ($q['table'] ?? '');
        $params = is_array($q['params'] ?? null) ? $q['params'] : [];
        $qs = http_build_query($params);
        $url = $sb['url'] . '/rest/v1/' . rawurlencode($table) . ($qs !== '' ? '?' . $qs : '');

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_ENCODING       => '',
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => $headers,
        ]);
        curl_multi_add_handle($mh, $ch);
        $handles[$key] = $ch;
    }

    do {
        $status = curl_multi_exec($mh, $active);
        if ($active) {
            curl_multi_select($mh, 0.2);
        }
    } while ($active && $status === CURLM_OK);

    foreach ($handles as $key => $ch) {
        $raw = curl_multi_getcontent($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        if (is_string($raw) && $raw !== '' && $code >= 200 && $code < 300) {
            $decoded = json_decode($raw, true);
            $results[$key] = is_array($decoded) ? $decoded : [];
        } else {
            $results[$key] = [];
        }
    }

    curl_multi_close($mh);
    return $results;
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
        'object_path' => ltrim($objectPath, '/'),
        'public_url'  => $sb['url'] . '/storage/v1/object/public/' . rawurlencode($bucket) . '/' . $encodedPath,
        'error' => $ok ? '' : $raw,
    ];
}

function sb_create_signed_upload_url(string $bucket, string $objectPath): array
{
    $sb = sb_config();
    $segments = array_map('rawurlencode', explode('/', ltrim($objectPath, '/')));
    $encodedPath = implode('/', $segments);
    $res = sb_request(
        'POST',
        '/storage/v1/object/upload/sign/' . rawurlencode($bucket) . '/' . $encodedPath,
        (object) [],
        ['x-upsert: true'],
        true
    );
    if ($res['ok'] && !empty($res['data']['url'])) {
        $rel = (string) $res['data']['url'];
        $full = str_starts_with($rel, 'http')
            ? $rel
            : $sb['url'] . '/storage/v1' . (str_starts_with($rel, '/') ? $rel : '/' . $rel);
        return [
            'ok'          => true,
            'signed_url'  => $full,
            'object_path' => ltrim($objectPath, '/'),
            'path'        => $bucket . '/' . ltrim($objectPath, '/'),
        ];
    }
    return ['ok' => false, 'error' => $res['error'] ?? 'Failed to create signed upload URL.'];
}

function sb_create_signed_url(string $bucket, string $objectPath, int $expiresIn = 604800): string
{
    $sb = sb_config();
    $segments = array_map('rawurlencode', explode('/', ltrim($objectPath, '/')));
    $encodedPath = implode('/', $segments);
    $res = sb_request(
        'POST',
        '/storage/v1/object/sign/' . rawurlencode($bucket) . '/' . $encodedPath,
        ['expiresIn' => $expiresIn],
        [],
        true
    );
    if ($res['ok'] && !empty($res['data']['signedURL'])) {
        $signed = (string) $res['data']['signedURL'];
        if (str_starts_with($signed, '/')) {
            return $sb['url'] . '/storage/v1' . (str_starts_with($signed, '/object/') ? $signed : str_replace('/storage/v1', '', $signed));
        }
        return $signed;
    }
    return '';
}

function sb_delete_storage(string $bucket, string $objectPath): bool
{
    $sb = sb_config();
    $cleanPath = ltrim(preg_replace('#^' . preg_quote($bucket, '#') . '/#', '', $objectPath) ?? $objectPath, '/');
    if ($sb['url'] === '' || $sb['secret_key'] === '' || $cleanPath === '') {
        return false;
    }
    $res = sb_request(
        'DELETE',
        '/storage/v1/object/' . rawurlencode($bucket),
        ['prefixes' => [$cleanPath]],
        ['Authorization: Bearer ' . $sb['secret_key']],
        true
    );
    return $res['ok'];
}
