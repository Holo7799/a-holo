<?php
declare(strict_types=1);

/**
 * Pembaca Metadata Otomatis dari URL Proyek (GitHub / Web) & URL Lokasi Sekolah (Google Maps / Web)
 */

function lr_http_fetch(string $url): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 8,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER     => ['Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7'],
    ]);
    $body = curl_exec($ch);
    $finalUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'ok'        => is_string($body) && $code >= 200 && $code < 400,
        'status'    => $code,
        'final_url' => $finalUrl !== '' ? $finalUrl : $url,
        'body'      => is_string($body) ? $body : '',
    ];
}

function lr_extract_meta(string $html): array
{
    $meta = ['title' => '', 'description' => '', 'site_name' => '', 'keywords' => ''];
    if ($html === '') {
        return $meta;
    }

    if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
        $meta['title'] = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    if (preg_match_all('/<meta\s+[^>]*>/is', $html, $tags)) {
        foreach ($tags[0] as $tag) {
            $name = '';
            $prop = '';
            $content = '';
            if (preg_match('/\bname=["\']([^"\']+)["\']/i', $tag, $nm)) {
                $name = strtolower(trim($nm[1]));
            }
            if (preg_match('/\bproperty=["\']([^"\']+)["\']/i', $tag, $pm)) {
                $prop = strtolower(trim($pm[1]));
            }
            if (preg_match('/\bcontent=["\']([^"\']*)["\']/i', $tag, $cm)) {
                $content = trim(html_entity_decode($cm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
            if ($content === '') {
                continue;
            }
            if ($prop === 'og:title' || ($name === 'twitter:title' && $meta['title'] === '')) {
                $meta['title'] = $content;
            } elseif ($prop === 'og:description' || $name === 'description') {
                if ($meta['description'] === '' || $prop === 'og:description') {
                    $meta['description'] = $content;
                }
            } elseif ($prop === 'og:site_name') {
                $meta['site_name'] = $content;
            } elseif ($name === 'keywords') {
                $meta['keywords'] = $content;
            }
        }
    }

    return $meta;
}

function lr_fetch_project_from_url(string $url): array
{
    $url = trim($url);
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return ['ok' => false, 'error' => 'URL tidak valid.'];
    }

    // 1. Jika URL adalah repositori GitHub
    if (preg_match('#^https?://(?:www\.)?github\.com/([^/]+)/([^/\#?]+)#i', $url, $m)) {
        $owner = $m[1];
        $repo  = preg_replace('/\.git$/i', '', $m[2]);

        $chRepo = curl_init("https://api.github.com/repos/" . rawurlencode($owner) . "/" . rawurlencode($repo));
        curl_setopt_array($chRepo, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_HTTPHEADER     => [
                'User-Agent: HoloPortfolio/1.0',
                'Accept: application/vnd.github+json',
            ],
        ]);
        $repoJson = curl_exec($chRepo);
        $repoCode = (int) curl_getinfo($chRepo, CURLINFO_HTTP_CODE);
        curl_close($chRepo);

        if ($repoCode === 200 && is_string($repoJson)) {
            $data = json_decode($repoJson, true);

            $chLang = curl_init("https://api.github.com/repos/" . rawurlencode($owner) . "/" . rawurlencode($repo) . "/languages");
            curl_setopt_array($chLang, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 5,
                CURLOPT_HTTPHEADER     => ['User-Agent: HoloPortfolio/1.0', 'Accept: application/vnd.github+json'],
            ]);
            $langJson = curl_exec($chLang);
            curl_close($chLang);
            $langs = is_string($langJson) ? array_keys((array) json_decode($langJson, true)) : [];
            if (empty($langs) && !empty($data['language'])) {
                $langs = [(string) $data['language']];
            }
            if (!empty($data['topics']) && is_array($data['topics'])) {
                foreach (array_slice($data['topics'], 0, 4) as $tp) {
                    if (!in_array($tp, $langs, true)) {
                        $langs[] = ucfirst((string) $tp);
                    }
                }
            }

            $prettyTitle = ucwords(str_replace(['-', '_'], ' ', (string) ($data['name'] ?? $repo)));
            $desc = trim((string) ($data['description'] ?? ''));
            if ($desc === '') {
                $desc = "Proyek {$prettyTitle} dari repositori GitHub {$owner}/{$repo}.";
            }

            return [
                'ok'          => true,
                'title_id'    => $prettyTitle,
                'title_en'    => $prettyTitle,
                'summary_id'  => $desc,
                'summary_en'  => $desc,
                'tech_stack'  => implode(', ', array_slice($langs, 0, 8)),
                'repo_url'    => (string) ($data['html_url'] ?? $url),
                'project_url' => trim((string) ($data['homepage'] ?? '')),
                'status'      => 'published',
            ];
        }
    }

    // 2. Jika URL website / demo / platform apa saja
    $res = lr_http_fetch($url);
    $meta = lr_extract_meta($res['body']);
    $host = parse_url($res['final_url'], PHP_URL_HOST) ?: 'Website';

    $title = $meta['title'] !== '' ? $meta['title'] : ucfirst(preg_replace('/^www\./', '', (string) $host));
    $desc  = $meta['description'] !== '' ? $meta['description'] : "Proyek web yang dapat diakses melalui {$res['final_url']}.";

    $techHints = [];
    $lowerHtml = strtolower($res['body']);
    $detectors = [
        'Next.js'      => '_next/static',
        'React'        => 'react',
        'Vue.js'       => 'vue',
        'Tailwind CSS' => 'tailwind',
        'Bootstrap'    => 'bootstrap',
        'Laravel'      => 'laravel',
        'WordPress'    => 'wp-content',
        'PHP'          => '.php',
    ];
    foreach ($detectors as $label => $needle) {
        if (str_contains($lowerHtml, $needle) || str_contains(strtolower($res['final_url']), $needle)) {
            $techHints[] = $label;
        }
    }

    return [
        'ok'          => true,
        'title_id'    => mb_substr($title, 0, 140, 'UTF-8'),
        'title_en'    => mb_substr($title, 0, 140, 'UTF-8'),
        'summary_id'  => mb_substr($desc, 0, 500, 'UTF-8'),
        'summary_en'  => mb_substr($desc, 0, 500, 'UTF-8'),
        'tech_stack'  => implode(', ', array_slice($techHints, 0, 6)),
        'repo_url'    => '',
        'project_url' => $res['final_url'],
        'status'      => 'published',
    ];
}

function lr_fetch_education_from_location(string $url): array
{
    $url = trim($url);
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return ['ok' => false, 'error' => 'Link lokasi tidak valid.'];
    }

    $res = lr_http_fetch($url);
    $finalUrl = $res['final_url'];
    $meta = lr_extract_meta($res['body']);

    $institution = '';
    $addressNote = '';

    // 1. Cek pola URL Google Maps (/maps/place/Nama+Sekolah/@...)
    if (preg_match('#/maps/place/([^/]+)#i', $finalUrl, $pm)) {
        $rawPlace = urldecode(str_replace('+', ' ', $pm[1]));
        $institution = trim(explode(',', $rawPlace)[0]);
    } elseif (preg_match('/[?&]q=([^&]+)/i', $finalUrl, $qm)) {
        $rawQ = urldecode(str_replace('+', ' ', $qm[1]));
        if (!preg_match('/^-?\d+\.\d+,\s*-?\d+\.\d+$/', $rawQ)) {
            $institution = trim(explode(',', $rawQ)[0]);
        }
    }

    // 2. Cek og:title / <title> dari halaman tujuan (Maps atau situs resmi sekolah)
    if ($meta['title'] !== '' && !preg_match('/^Google Maps$/i', $meta['title'])) {
        $cleanTitle = preg_replace('/\s*[-–|·]\s*Google Maps$/i', '', $meta['title']);
        $parts = array_map('trim', explode('·', (string) $cleanTitle));
        if ($institution === '' && !empty($parts[0])) {
            $institution = $parts[0];
        }
        if (count($parts) > 1) {
            $addressNote = implode(', ', array_slice($parts, 1));
        }
    }

    if ($meta['description'] !== '') {
        $descClean = preg_replace('/^Find local businesses.*$/i', '', $meta['description']);
        if ($descClean !== '') {
            $addressNote = $addressNote !== '' ? ($addressNote . ' — ' . $descClean) : $descClean;
        }
    }

    if ($institution === '') {
        $host = parse_url($finalUrl, PHP_URL_HOST) ?: '';
        $institution = $host !== '' ? ucfirst(preg_replace('/^www\./', '', (string) $host)) : 'Institusi Pendidikan';
    }

    // Deteksi jenjang/jurusan dasar dari nama institusi
    $lowerInst = strtolower($institution);
    $majorId = 'Pendidikan Formal';
    $majorEn = 'Formal Education';
    if (str_contains($lowerInst, 'universitas') || str_contains($lowerInst, 'institut') || str_contains($lowerInst, 'politeknik') || str_contains($lowerInst, 'stikom') || str_contains($lowerInst, 'sekolah tinggi')) {
        $majorId = 'Pendidikan Tinggi / Teknik';
        $majorEn = 'Higher Education / Engineering';
    } elseif (str_contains($lowerInst, 'smk')) {
        $majorId = 'Sekolah Menengah Kejuruan';
        $majorEn = 'Vocational High School';
    } elseif (str_contains($lowerInst, 'sma') || str_contains($lowerInst, 'man ')) {
        $majorId = 'Sekolah Menengah Atas';
        $majorEn = 'Senior High School';
    } elseif (str_contains($lowerInst, 'smp') || str_contains($lowerInst, 'mts')) {
        $majorId = 'Sekolah Menengah Pertama';
        $majorEn = 'Junior High School';
    }

    return [
        'ok'           => true,
        'institution'  => mb_substr($institution, 0, 160, 'UTF-8'),
        'major_id'     => $majorId,
        'major_en'     => $majorEn,
        'note_id'      => $addressNote !== '' ? mb_substr($addressNote, 0, 300, 'UTF-8') : 'Terhubung dari tautan lokasi sekolah.',
        'note_en'      => $addressNote !== '' ? mb_substr($addressNote, 0, 300, 'UTF-8') : 'Linked from school location.',
        'location_url' => $finalUrl,
    ];
}
