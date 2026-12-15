<?php
declare(strict_types=1);

/**
 * Layanan Integrasi Otomatis GitHub API & Grafik Kontribusi untuk Dasbor
 */

function gh_http_get(string $url, bool $expectJson = true, string $token = ''): mixed
{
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
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER     => $headers,
    ]);
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $status < 200 || $status >= 300) {
        return null;
    }
    return $expectJson ? json_decode($raw, true) : $raw;
}

function gh_parse_contributions_html(string $html): array
{
    $datesById = [];
    if (preg_match_all('/<td[^>]*\bdata-date="(\d{4}-\d{2}-\d{2})"[^>]*\bid="([^"]+)"[^>]*>/i', $html, $m1, PREG_SET_ORDER)) {
        foreach ($m1 as $m) {
            $datesById[$m[2]] = $m[1];
        }
    }
    // Juga dukung urutan atribut terbalik (id sebelum data-date)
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
    if (!$forceRefresh && is_file($cacheFile) && (time() - filemtime($cacheFile)) < 180) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($cached) && isset($cached['user'])) {
            return $cached;
        }
    }

    $user = gh_http_get('https://api.github.com/users/' . rawurlencode($username), true, $token);
    if (!is_array($user) || empty($user['login'])) {
        $user = [
            'login'        => $username,
            'public_repos' => 0,
            'followers'    => 0,
            'created_at'   => date('c'),
            'html_url'     => 'https://github.com/' . $username,
        ];
    }

    $repos = gh_http_get('https://api.github.com/users/' . rawurlencode($username) . '/repos?per_page=100&sort=updated', true, $token);
    if (!is_array($repos)) {
        $repos = [];
    }

    $events = gh_http_get('https://api.github.com/users/' . rawurlencode($username) . '/events/public?per_page=100', true, $token);
    if (!is_array($events)) {
        $events = [];
    }

    $currentYear = (int) date('Y');
    $createdYear = !empty($user['created_at']) ? (int) date('Y', strtotime((string) $user['created_at'])) : $currentYear;
    $startYear = max($createdYear, $currentYear - 4);

    $dailyContributions = [];
    $yearlyTotals = [];

    for ($yr = $startYear; $yr <= $currentYear; $yr++) {
        $from = sprintf('%04d-01-01', $yr);
        $to   = sprintf('%04d-12-31', $yr);
        $html = gh_http_get("https://github.com/users/" . rawurlencode($username) . "/contributions?from={$from}&to={$to}", false, '');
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
