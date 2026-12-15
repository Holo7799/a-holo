<?php
declare(strict_types=1);

/**
 * Komponen Tata Letak Profesional Portofolio Holo
 */

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function render_page_start(string $activeNav = ''): void
{
    $lang = current_lang();
    $user = current_google_user();
    $isAdmin = is_admin_user();

    $navItems = [
        ['key' => 'beranda', 'href' => '/beranda.php', 'label' => t('nav_beranda')],
        ['key' => 'tentang', 'href' => '/tentang.php', 'label' => t('nav_tentang')],
        ['key' => 'proyek',  'href' => '/proyek.php',  'label' => t('nav_proyek')],
        ['key' => 'galeri',  'href' => '/galeri.php',  'label' => t('nav_galeri')],
        ['key' => 'dasbor',  'href' => '/dasbor.php',  'label' => t('nav_dasbor')],
    ];
    if ($isAdmin) {
        $navItems[] = ['key' => 'admin', 'href' => '/admin.php', 'label' => t('nav_admin')];
    }
    ?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Holo</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%230f172a'/%3E%3Ctext x='50%25' y='54%25' dominant-baseline='middle' text-anchor='middle' fill='%23ffffff' font-family='Arial,sans-serif' font-weight='700' font-size='36'%3EH%3C/text%3E%3C/svg%3E">
    <style>
        :root {
            --bg: #ffffff;
            --surface: #f8fafc;
            --ink: #0f172a;
            --ink-soft: #475569;
            --muted: #64748b;
            --line: #e2e8f0;
            --line-soft: #f1f5f9;
            --accent: #2563eb;
            --accent-soft: #eff6ff;
            --emerald: #059669;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-color: var(--bg);
            color: var(--ink);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Inter, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        /* Header Sticky Minimalis Profesional */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 60;
            background-color: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--line-soft);
        }
        .topbar-inner {
            max-width: 1120px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 28px;
        }
        .topbar-left {
            display: flex;
            align-items: center;
            gap: 28px;
        }
        .brand-mark {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -1.1px;
            color: var(--ink);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .brand-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: var(--accent);
        }
        .topbar-nav {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        .topbar-nav a {
            font-size: 13.5px;
            font-weight: 500;
            color: var(--muted);
            text-decoration: none;
            padding: 4px 0;
            border-bottom: 2px solid transparent;
            transition: color 0.15s ease, border-color 0.15s ease;
        }
        .topbar-nav a:hover { color: var(--ink); }
        .topbar-nav a.active {
            color: var(--ink);
            font-weight: 600;
            border-bottom-color: var(--ink);
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .mini-search {
            width: 195px;
            height: 36px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0 12px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background-color: var(--surface);
            transition: background-color 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        }
        .mini-search:focus-within,
        .mini-search:hover {
            background-color: #ffffff;
            border-color: #cbd5e1;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        }
        .mini-search svg { width: 14px; height: 14px; color: #94a3b8; flex-shrink: 0; }
        .mini-search input {
            width: 100%; border: none; outline: none; background: transparent;
            font-size: 13px; color: var(--ink);
        }
        .mini-search input::placeholder { color: #94a3b8; }

        /* Penerjemah ID / EN */
        .lang-switch {
            display: inline-flex;
            align-items: center;
            border: 1px solid var(--line);
            border-radius: 999px;
            padding: 2px;
            background-color: var(--surface);
        }
        .lang-switch a {
            font-size: 11.5px;
            font-weight: 600;
            padding: 4px 9px;
            border-radius: 999px;
            text-decoration: none;
            color: var(--muted);
            transition: all 0.15s ease;
        }
        .lang-switch a.active {
            background-color: var(--ink);
            color: #ffffff;
        }

        /* Tombol Login Google */
        .google-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 36px;
            padding: 0 13px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background-color: #ffffff;
            color: var(--ink);
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            white-space: nowrap;
            transition: box-shadow 0.15s ease, background-color 0.15s ease;
        }
        .google-chip:hover {
            background-color: var(--surface);
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
        }
        .google-avatar {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            object-fit: cover;
            background-color: var(--ink);
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .logout-link {
            font-size: 15px;
            color: var(--muted);
            text-decoration: none;
            padding-left: 2px;
            line-height: 1;
        }
        .logout-link:hover { color: #dc2626; }

        /* Mobile Quick Nav Bar */
        .mobile-nav-strip {
            display: none;
            overflow-x: auto;
            gap: 16px;
            padding: 8px 20px 10px;
            border-top: 1px solid var(--line-soft);
        }
        .mobile-nav-strip a {
            font-size: 13px;
            font-weight: 500;
            color: var(--muted);
            text-decoration: none;
            white-space: nowrap;
        }
        .mobile-nav-strip a.active { color: var(--ink); font-weight: 700; }

        /* Kontainer Halaman */
        .page-container {
            flex: 1;
            width: 100%;
            max-width: 1000px;
            margin: 0 auto;
            padding: 56px 28px 110px;
        }
        .page-head {
            padding-bottom: 32px;
            border-bottom: 1px solid var(--line);
            margin-bottom: 40px;
        }
        .page-kicker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--accent);
            margin-bottom: 12px;
        }
        .page-title {
            font-size: clamp(2rem, 4.4vw, 3rem);
            font-weight: 800;
            letter-spacing: -1.3px;
            color: var(--ink);
            line-height: 1.12;
            margin-bottom: 12px;
        }
        .page-subtitle {
            font-size: 16px;
            color: var(--ink-soft);
            line-height: 1.65;
            max-width: 700px;
        }

        /* Editorial Section (Tanpa Kartu) */
        .section-row {
            display: grid;
            grid-template-columns: 240px 1fr;
            gap: 36px;
            padding: 48px 0;
            border-bottom: 1px solid var(--line);
        }
        .section-row:last-of-type { border-bottom: none; }
        .section-label { display: flex; flex-direction: column; gap: 6px; }
        .section-num { font-size: 12px; font-weight: 700; letter-spacing: 1.3px; color: var(--accent); }
        .section-title { font-size: 21px; font-weight: 700; letter-spacing: -0.4px; color: var(--ink); line-height: 1.3; }
        .section-body p { font-size: 15.5px; line-height: 1.8; color: var(--ink-soft); margin-bottom: 14px; }
        .section-body p:last-child { margin-bottom: 0; }

        /* Tombol */
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 22px;
            border: none;
            border-radius: 999px;
            background-color: var(--ink);
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.15s ease, transform 0.15s ease;
        }
        .btn-primary:hover { background-color: #1e293b; transform: translateY(-1px); }

        .btn-outline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 9px 18px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background-color: #ffffff;
            color: var(--ink);
            font-size: 13.5px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .btn-outline:hover { background-color: var(--surface); border-color: #cbd5e1; }

        .alert-success {
            padding: 14px 18px;
            border-radius: 12px;
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 14px;
            margin-bottom: 24px;
            line-height: 1.6;
        }
        .alert-error {
            padding: 14px 18px;
            border-radius: 12px;
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 14px;
            margin-bottom: 24px;
            line-height: 1.6;
        }

        /* Footer Profesional */
        .site-footer {
            border-top: 1px solid var(--line-soft);
            background-color: #ffffff;
        }
        .footer-inner {
            max-width: 1120px;
            margin: 0 auto;
            padding: 24px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            font-size: 13px;
            color: var(--muted);
        }
        .footer-links {
            display: flex;
            gap: 18px;
            flex-wrap: wrap;
        }
        .footer-links a {
            color: var(--muted);
            text-decoration: none;
        }
        .footer-links a:hover { color: var(--ink); }

        /* 3 Ikon Mengambang Kanan Bawah: Admin, Chat Publik & Kontak */
        .floating-dock {
            position: fixed;
            right: 26px;
            bottom: 26px;
            z-index: 100;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 11px;
        }
        .fab-item {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        .fab-tooltip {
            padding: 7px 13px;
            border-radius: 999px;
            background-color: var(--ink);
            color: #ffffff;
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
            opacity: 0;
            transform: translateX(6px);
            pointer-events: none;
            transition: opacity 0.18s ease, transform 0.18s ease;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.16);
        }
        .fab-item:hover .fab-tooltip,
        .fab-item.active .fab-tooltip {
            opacity: 1;
            transform: translateX(0);
        }
        .fab-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #ffffff;
            color: var(--ink);
            border: 1px solid var(--line);
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.11);
            transition: transform 0.18s ease, background-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
        }
        .fab-item:hover .fab-circle,
        .fab-item.active .fab-circle {
            background-color: var(--ink);
            color: #ffffff;
            border-color: var(--ink);
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.22);
        }
        .fab-item.fab-admin .fab-circle {
            border-color: #cbd5e1;
        }
        .fab-item.fab-admin:hover .fab-circle,
        .fab-item.fab-admin.active .fab-circle {
            background-color: var(--accent);
            border-color: var(--accent);
        }
        .fab-circle svg { width: 21px; height: 21px; }

        @media (max-width: 900px) {
            .topbar-inner { padding: 12px 20px; }
            .topbar-nav { display: none; }
            .mini-search { display: none; }
            .mobile-nav-strip { display: flex; }
            .page-container { padding: 36px 20px 110px; }
            .section-row { grid-template-columns: 1fr; gap: 14px; padding: 32px 0; }
            .floating-dock { right: 16px; bottom: 16px; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="topbar-left">
                <a class="brand-mark" href="/index.php">
                    <span>Holo</span>
                    <span class="brand-dot" aria-hidden="true"></span>
                </a>
                <nav class="topbar-nav" aria-label="Navigasi Utama">
                    <?php foreach ($navItems as $item): ?>
                        <a class="<?= $activeNav === $item['key'] ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
                            <?= e($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>

            <div class="topbar-right">
                <form class="mini-search" action="/index.php" method="GET" role="search">
                    <svg focusable="false" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="currentColor" d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"></path>
                    </svg>
                    <input type="text" name="q" placeholder="<?= e(t('search_mini_ph')) ?>" aria-label="<?= e(t('search_mini_ph')) ?>" autocomplete="off">
                </form>

                <div class="lang-switch" aria-label="Language">
                    <a class="<?= $lang === 'id' ? 'active' : '' ?>" href="<?= e(lang_switch_url('id')) ?>">ID</a>
                    <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="<?= e(lang_switch_url('en')) ?>">EN</a>
                </div>

                <?php if ($user !== null): ?>
                    <div class="google-chip">
                        <?php if (!empty($user['avatar'])): ?>
                            <img class="google-avatar" src="<?= e($user['avatar']) ?>" alt="<?= e($user['name']) ?>">
                        <?php else: ?>
                            <span class="google-avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
                        <?php endif; ?>
                        <span><?= e($user['name']) ?></span>
                        <a class="logout-link" href="<?= e(google_logout_url()) ?>" title="<?= e(t('logout')) ?>">&times;</a>
                    </div>
                <?php else: ?>
                    <a class="google-chip" href="<?= e(google_login_url()) ?>">
                        <svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
                        </svg>
                        <span><?= e(t('login_google')) ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <nav class="mobile-nav-strip" aria-label="Navigasi Mobile">
            <?php foreach ($navItems as $item): ?>
                <a class="<?= $activeNav === $item['key'] ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </header>
    <?php
}

function render_page_end(string $activeNav = ''): void
{
    $lang = current_lang();
    ?>
    <footer class="site-footer">
        <div class="footer-inner">
            <span>&copy; <?= date('Y') ?> <strong>Holo</strong> &mdash; <?= e(t('footer_tagline')) ?></span>
            <div class="footer-links">
                <a href="/beranda.php"><?= e(t('nav_beranda')) ?></a>
                <a href="/tentang.php"><?= e(t('nav_tentang')) ?></a>
                <a href="/proyek.php"><?= e(t('nav_proyek')) ?></a>
                <a href="/galeri.php"><?= e(t('nav_galeri')) ?></a>
                <a href="/dasbor.php"><?= e(t('nav_dasbor')) ?></a>
                <a href="/privasi.php"><?= e($lang === 'en' ? 'Privacy' : 'Privasi') ?></a>
            </div>
        </div>
    </footer>

    <!-- Ikon Mengambang Kanan Bawah: Admin, Chat Publik & Kontak -->
    <aside class="floating-dock" aria-label="Akses Cepat">
        <a class="fab-item fab-admin<?= $activeNav === 'admin' ? ' active' : '' ?>" href="/admin.php" aria-label="<?= e(t('nav_admin')) ?>" title="<?= e(t('nav_admin')) ?>">
            <span class="fab-tooltip"><?= e(t('nav_admin')) ?></span>
            <span class="fab-circle">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    <path d="M9.5 12l1.8 1.8L15 10"></path>
                </svg>
            </span>
        </a>

        <a class="fab-item<?= $activeNav === 'chat' ? ' active' : '' ?>" href="/chat.php" aria-label="<?= e(t('nav_chat')) ?>" title="<?= e(t('nav_chat')) ?>">
            <span class="fab-tooltip"><?= e(t('nav_chat')) ?></span>
            <span class="fab-circle">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
            </span>
        </a>

        <a class="fab-item<?= $activeNav === 'kontak' ? ' active' : '' ?>" href="/kontak.php" aria-label="<?= e(t('nav_kontak')) ?>" title="<?= e(t('nav_kontak')) ?>">
            <span class="fab-tooltip"><?= e(t('nav_kontak')) ?></span>
            <span class="fab-circle">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                    <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
            </span>
        </a>
    </aside>
</body>
</html>
    <?php
}
