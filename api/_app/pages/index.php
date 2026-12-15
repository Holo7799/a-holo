<?php
declare(strict_types=1);

/**
 * Halaman 1: Pencarian Utama - Holo
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';

$cfg = require __DIR__ . '/../config/app.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$lang = current_lang();

$portfolioIndex = [
    [
        'title'   => $lang === 'en' ? 'Home — Holo Portfolio' : 'Beranda — Portofolio Holo',
        'url'     => 'a-holo.my.id/beranda',
        'href'    => '/beranda.php',
        'snippet' => $lang === 'en'
            ? 'Welcome greeting, profile portrait, and full frontend & backend technology skills.'
            : 'Sapaan utama, foto profil, serta daftar lengkap keahlian frontend dan backend yang dikuasai.',
        'tags'    => ['beranda', 'home', 'holo', 'profil', 'skill', 'keahlian', 'pengenalan', 'teknik'],
    ],
    [
        'title'   => $lang === 'en' ? 'About Holo — Background, Achievements & Education' : 'Tentang Holo — Profil, Prestasi & Pendidikan',
        'url'     => 'a-holo.my.id/tentang',
        'href'    => '/tentang.php',
        'snippet' => $lang === 'en'
            ? 'Personal journey, verified achievements, and engineering education background.'
            : 'Perjalanan berkarya, rekam jejak prestasi, dan latar belakang pendidikan Holo.',
        'tags'    => ['tentang', 'about', 'prestasi', 'pendidikan', 'profil', 'achievements', 'education'],
    ],
    [
        'title'   => $lang === 'en' ? 'Projects — Case Studies & Builds' : 'Proyek — Studi Kasus & Hasil Karya',
        'url'     => 'a-holo.my.id/proyek',
        'href'    => '/proyek.php',
        'snippet' => $lang === 'en'
            ? 'Curated digital products and engineering solutions designed by Holo.'
            : 'Kumpulan karya pilihan dan solusi digital yang dirancang untuk berbagai kebutuhan.',
        'tags'    => ['proyek', 'project', 'projects', 'karya'],
    ],
    [
        'title'   => $lang === 'en' ? 'Gallery — Repositories & Releases' : 'Galeri — Repositori & Karya',
        'url'     => 'a-holo.my.id/galeri',
        'href'    => '/galeri.php',
        'snippet' => $lang === 'en'
            ? 'Browse open repositories, upcoming initiatives, and completed builds.'
            : 'Jelajahi repositori terbuka, proyek akan datang, dan karya yang sudah selesai.',
        'tags'    => ['galeri', 'gallery', 'repositori', 'repository', 'github', 'akan datang', 'selesai'],
    ],
    [
        'title'   => $lang === 'en' ? 'Dashboard — Activity Calendar & Consistency' : 'Dasbor — Kalender Aktivitas & Produktivitas',
        'url'     => 'a-holo.my.id/dasbor',
        'href'    => '/dasbor.php',
        'snippet' => $lang === 'en'
            ? 'Daily, calendar, monthly, and yearly view of coding consistency.'
            : 'Tampilan konsistensi berkarya dalam kalender aktivitas, data harian, bulanan, dan tahunan.',
        'tags'    => ['dasbor', 'dashboard', 'kalender', 'harian', 'bulanan', 'tahunan', 'aktivitas'],
    ],
    [
        'title'   => $lang === 'en' ? 'Public Chat — Community & Reviews' : 'Chat Publik — Diskusi & Apresiasi',
        'url'     => 'a-holo.my.id/chat',
        'href'    => '/chat.php',
        'snippet' => $lang === 'en'
            ? 'Ask questions, discuss projects, and share performance feedback.'
            : 'Ruang terbuka untuk bertanya, berdiskusi, dan memberi penilaian kinerja.',
        'tags'    => ['chat', 'chat publik', 'public chat', 'diskusi', 'komentar', 'nilai', 'rating'],
    ],
    [
        'title'   => $lang === 'en' ? 'Contact — WhatsApp, Email & Social Channels' : 'Kontak — WhatsApp, Email & Media Sosial',
        'url'     => 'a-holo.my.id/kontak',
        'href'    => '/kontak.php',
        'snippet' => $lang === 'en'
            ? 'Connect via TikTok, Instagram, GitHub, or send project inquiries to WhatsApp or Email.'
            : 'Terhubung melalui TikTok, Instagram, GitHub, atau pesan jasa langsung via WhatsApp dan Email.',
        'tags'    => ['kontak', 'contact', 'whatsapp', 'email', 'tiktok', 'instagram', 'ig', 'github'],
    ],
];

if (is_admin_user()) {
    $portfolioIndex[] = [
        'title'   => $lang === 'en' ? 'Admin Studio — Portfolio Manager' : 'Ruang Admin — Pengelola Konten',
        'url'     => 'a-holo.my.id/admin',
        'href'    => '/admin.php',
        'snippet' => $lang === 'en'
            ? 'Manage About, Achievements, Education, Projects, and Gallery content.'
            : 'Kelola konten Tentang, Prestasi, Pendidikan, Proyek, dan Galeri portofolio.',
        'tags'    => ['admin', 'kelola', 'pengaturan'],
    ];
}

$query = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$isSearching = $query !== '';
$results = [];

if ($isSearching) {
    $keyword = mb_strtolower($query, 'UTF-8');

    if ($keyword === 'beranda' || $keyword === 'home') {
        header('Location: /beranda.php');
        exit;
    }

    foreach ($portfolioIndex as $item) {
        $haystack = mb_strtolower(
            $item['title'] . ' ' . $item['snippet'] . ' ' . implode(' ', $item['tags']),
            'UTF-8'
        );
        if (mb_strpos($haystack, $keyword, 0, 'UTF-8') !== false) {
            $results[] = $item;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portofolio resmi Holo — Web Developer &amp; Engineering Builder.">
    <title>Holo</title>
    <link rel="icon" type="image/png" href="<?= e($cfg['site_icon']) ?>">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        a, button, input { touch-action: manipulation; -webkit-tap-highlight-color: transparent; }
        html, body {
            height: 100%;
            background-color: #ffffff;
            color: #202124;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Inter, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .top-corner {
            position: fixed;
            top: 18px;
            right: 24px;
            z-index: 20;
        }
        .lang-switch {
            display: inline-flex;
            align-items: center;
            border: 1px solid #e2e8f0;
            border-radius: 999px;
            padding: 2px;
            background-color: #ffffff;
        }
        .lang-switch a {
            font-size: 12px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 999px;
            text-decoration: none;
            color: #64748b;
        }
        .lang-switch a.active {
            background-color: #0f172a;
            color: #ffffff;
        }

        .home-wrapper {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px 20px 10vh;
        }

        .brand-logo {
            font-size: clamp(3.6rem, 8vw, 5.25rem);
            font-weight: 700;
            letter-spacing: -2.8px;
            color: #0f172a;
            line-height: 1;
            margin-bottom: 28px;
            user-select: none;
            text-decoration: none;
        }

        .search-form {
            width: 100%;
            max-width: 584px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .search-box {
            width: 100%;
            height: 48px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 18px;
            background-color: #ffffff;
            border: 1px solid #dfe1e5;
            border-radius: 24px;
            transition: box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .search-box:hover,
        .search-box:focus-within {
            border-color: rgba(223, 225, 229, 0);
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.16);
        }

        .search-icon {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
            color: #9aa0a6;
        }

        .search-input {
            flex: 1;
            height: 100%;
            border: none;
            outline: none;
            background: transparent;
            font-size: 16px;
            color: #202124;
        }
        .search-input::placeholder { color: #9aa0a6; }

        /* Hasil Pencarian */
        .results-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 18px;
            padding: 18px 32px;
            border-bottom: 1px solid #f1f5f9;
            background-color: #ffffff;
        }
        .results-header-left {
            display: flex;
            align-items: center;
            gap: 24px;
            flex: 1;
            min-width: 260px;
        }
        .results-brand {
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -1.2px;
            color: #0f172a;
            text-decoration: none;
        }
        .results-search-form {
            flex: 1;
            max-width: 580px;
        }
        .results-main {
            max-width: 700px;
            margin-left: 112px;
            padding: 22px 24px 64px;
        }
        .results-stats {
            font-size: 13.5px;
            color: #64748b;
            margin-bottom: 24px;
        }
        .result-item { margin-bottom: 28px; }
        .result-url { font-size: 12.5px; color: #475569; margin-bottom: 4px; }
        .result-title {
            display: inline-block;
            font-size: 20px;
            font-weight: 500;
            color: #1a0dab;
            margin-bottom: 6px;
            line-height: 1.3;
            text-decoration: none;
        }
        .result-title:hover { text-decoration: underline; }
        .result-snippet { font-size: 14px; color: #475569; line-height: 1.6; }

        .empty-state { font-size: 15px; color: #334155; line-height: 1.7; }
        .empty-state p { margin-bottom: 8px; }

        @media (max-width: 768px) {
            .results-header { padding: 16px 20px; }
            .results-main { margin-left: 0; padding: 18px 20px 48px; }
        }
    </style>
</head>
<body>
<?php if (!$isSearching): ?>
    <div class="top-corner">
        <div class="lang-switch" aria-label="Language">
            <a class="<?= $lang === 'id' ? 'active' : '' ?>" href="<?= e(lang_switch_url('id')) ?>">ID</a>
            <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="<?= e(lang_switch_url('en')) ?>">EN</a>
        </div>
    </div>

    <main class="home-wrapper">
        <div class="brand-logo">Holo</div>

        <form class="search-form" action="/index.php" method="GET" role="search">
            <div class="search-box">
                <svg class="search-icon" focusable="false" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="currentColor" d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"></path>
                </svg>
                <input
                    class="search-input"
                    type="text"
                    name="q"
                    placeholder="<?= e(t('search_placeholder')) ?>"
                    aria-label="<?= e(t('search_placeholder')) ?>"
                    autofocus
                    autocomplete="off"
                >
            </div>
        </form>
    </main>
<?php else: ?>
    <header class="results-header">
        <div class="results-header-left">
            <a class="results-brand" href="/index.php">Holo</a>
            <form class="results-search-form" action="/index.php" method="GET" role="search">
                <div class="search-box">
                    <svg class="search-icon" focusable="false" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="currentColor" d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"></path>
                    </svg>
                    <input
                        class="search-input"
                        type="text"
                        name="q"
                        value="<?= e($query) ?>"
                        placeholder="<?= e(t('search_placeholder')) ?>"
                        aria-label="<?= e(t('search_placeholder')) ?>"
                        autocomplete="off"
                    >
                </div>
            </form>
        </div>

        <div class="lang-switch" aria-label="Language">
            <a class="<?= $lang === 'id' ? 'active' : '' ?>" href="<?= e(lang_switch_url('id')) ?>">ID</a>
            <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="<?= e(lang_switch_url('en')) ?>">EN</a>
        </div>
    </header>

    <main class="results-main">
        <p class="results-stats">
            <?= e(t('search_found')) ?> <?= count($results) ?> <?= e(t('search_results_for')) ?> &ldquo;<?= e($query) ?>&rdquo;
        </p>

        <?php if (!empty($results)): ?>
            <?php foreach ($results as $item): ?>
                <article class="result-item">
                    <div class="result-url"><?= e($item['url']) ?></div>
                    <a class="result-title" href="<?= e($item['href']) ?>"><?= e($item['title']) ?></a>
                    <p class="result-snippet"><?= e($item['snippet']) ?></p>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <p><?= e(t('search_not_found')) ?> <strong><?= e($query) ?></strong> <?= e(t('search_not_found2')) ?></p>
                <p><?= e(t('search_tip_1')) ?></p>
            </div>
        <?php endif; ?>
    </main>
<?php endif; ?>
</body>
</html>
