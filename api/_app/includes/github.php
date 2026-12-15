<?php
declare(strict_types=1);

/**
 * Layanan Integrasi Otomatis GitHub API & Grafik Kontribusi (Paralel curl_multi agar super cepat)
 */

function gh_http_multi_get(array $requests): array
{
    $mh = curl_multi_init();
    $handles = [];
    $results = [];

    foreach ($requests as $key => $req) {
        $url = $req['url'];
        $expectJson = $req['json'] ?? true;
        $token = $req['token'] ?? '';

        $headers = [
            'User-Agent: HoloPortfolio-Dashboard/1.0',
            $expectJson ? 'Accept: application/vnd.github+json' : 'Accept: text/html',
        ];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER     => $headers,
        ]);
        curl_multi_add_handle($mh, $ch);
        $handles[$key] = ['ch' => $ch, 'json' => $expectJson];
    }

    do {
        $status = curl_multi_exec($mh, $active);
        if ($active) {
            curl_multi_select($mh, 0.2);
        }
    } while ($active && $status === CURLM_OK);

    foreach ($handles as $key => $info) {
        $ch = $info['ch'];
        $raw = curl_multi_getcontent($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        if ($raw === false || $raw === null || $code < 200 || $code >= 300) {
            $results[$key] = null;
        } else {
            $results[$key] = $info['json'] ? json_decode($raw, true) : $raw;
        }
    }

    curl_multi_close($mh);
    return $results;
}

function gh_http_get(string $url, bool $expectJson = true, string $token = ''): mixed
{
    $res = gh_http_multi_get(['single' => ['url' => $url, 'json' => $expectJson, 'token' => $token]]);
    return $res['single'] ?? null;
}

function gh_parse_contributions_html(string $html): array
{
    $datesById = [];
    if (preg_match_all('/<td[^>]*\bdata-date="(\d{4}-\d{2}-\d{2})"[^>]*\bid="([^"]+)"[^>]*>/i', $html, $m1, PREG_SET_ORDER)) {
        foreach ($m1 as $m) {
            $datesById[$m[2]] = $m[1];
        }
    }
    if (preg_match_all('/<td[^>]*\bid="([^"]+)"[^>]*\bdata-date="(\d{4}-\d{2}-\d{2})"[^>]*>/i', $html, $m2, PREG_SET_ORDER)) {
        foreach ($m2 as $m) {
            $datesById[$m[1]] = $m[2];
        }
    }

    $countsByDate = [];
    foreach ($datesById as $d) {
        $countsByDate[$d] = 0;
    }

    if (preg_match_all('/<tool-tip[^>]*\bfor="([^"]+)"[^>]*>(.*?)<\/tool-tip>/is', $html, $tips, PREG_SET_ORDER)) {
        foreach ($tips as $tip) {
            $id = $tip[1];
            if (!isset($datesById[$id])) {
                continue;
            }
            $date = $datesById[$id];
            $text = trim(strip_tags($tip[2]));
            if (preg_match('/^(\d+)\s+contribution/i', $text, $num)) {
                $countsByDate[$date] = (int) $num[1];
            } else {
                $countsByDate[$date] = 0;
            }
        }
    }

    ksort($countsByDate);
    return $countsByDate;
}

function gh_fetch_dashboard_data(string $username, string $token = '', bool $forceRefresh = false): array
{
    $cacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'holo_gh_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $username) . '.json';
    if (!$forceRefresh && is_file($cacheFile) && (time() - filemtime($cacheFile)) < 600) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($cached) && isset($cached['user'])) {
            return $cached;
        }
    }

    $currentYear = (int) date('Y');
    $baseReq = [
        'user'   => ['url' => 'https://api.github.com/users/' . rawurlencode($username), 'json' => true, 'token' => $token],
        'repos'  => ['url' => 'https://api.github.com/users/' . rawurlencode($username) . '/repos?per_page=100&sort=updated', 'json' => true, 'token' => $token],
        'events' => ['url' => 'https://api.github.com/users/' . rawurlencode($username) . '/events/public?per_page=100', 'json' => true, 'token' => $token],
        'c_curr' => ['url' => 'https://github.com/users/' . rawurlencode($username) . "/contributions?from={$currentYear}-01-01&to={$currentYear}-12-31", 'json' => false, 'token' => ''],
    ];
    $batch = gh_http_multi_get($baseReq);

    $user = is_array($batch['user']) && !empty($batch['user']['login'])
        ? $batch['user']
        : [
            'login'        => $username,
            'public_repos' => 0,
            'followers'    => 0,
            'created_at'   => date('c'),
            'html_url'     => 'https://github.com/' . $username,
        ];

    $repos = is_array($batch['repos']) ? $batch['repos'] : [];
    $events = is_array($batch['events']) ? $batch['events'] : [];

    $createdYear = !empty($user['created_at']) ? (int) date('Y', strtotime((string) $user['created_at'])) : $currentYear;
    $startYear = max($createdYear, $currentYear - 4);

    $extraContribReqs = [];
    for ($yr = $startYear; $yr < $currentYear; $yr++) {
        $extraContribReqs['c_' . $yr] = [
            'url'   => 'https://github.com/users/' . rawurlencode($username) . "/contributions?from={$yr}-01-01&to={$yr}-12-31",
            'json'  => false,
            'token' => '',
        ];
    }
    $extraBatch = !empty($extraContribReqs) ? gh_http_multi_get($extraContribReqs) : [];

    $dailyContributions = [];
    $yearlyTotals = [];

    for ($yr = $startYear; $yr <= $currentYear; $yr++) {
        $html = $yr === $currentYear ? ($batch['c_curr'] ?? null) : ($extraBatch['c_' . $yr] ?? null);
        $yearMap = is_string($html) ? gh_parse_contributions_html($html) : [];
        $yrSum = 0;
        foreach ($yearMap as $d => $cnt) {
            if (str_starts_with($d, (string) $yr . '-')) {
                $dailyContributions[$d] = $cnt;
                $yrSum += $cnt;
            }
        }
        $yearlyTotals[(string) $yr] = $yrSum;
    }

    $payload = [
        'fetched_at'    => date('Y-m-d H:i:s'),
        'user'          => $user,
        'repos'         => $repos,
        'events'        => $events,
        'contributions' => $dailyContributions,
        'yearly'        => $yearlyTotals,
    ];

    @file_put_contents($cacheFile, json_encode($payload, JSON_UNESCAPED_SLASHES));
    return $payload;
}
