<?php
declare(strict_types=1);

/**
 * Komponen Tata Letak Profesional & Responsif Portofolio Holo
 */

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function render_page_start(string $activeNav = ''): void
{
    $cfg = require __DIR__ . '/../config/app.php';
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
    <meta name="description" content="Portofolio resmi Holo — Web Developer &amp; Engineering Builder.">
    <title>Holo</title>
    <link rel="icon" type="image/png" href="<?= e($cfg['site_icon']) ?>">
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
            --emerald: #047857;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        a, button, input, select, textarea {
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }
        a:active, button:active {
            transform: scale(0.97);
            transition: transform 0.06s ease;
        }
        #nav-progress {
            position: fixed;
            top: 0;
            left: 0;
            height: 2.5px;
            width: 0;
            background: linear-gradient(90deg, #2563eb, #3b82f6);
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: width 0.25s ease, opacity 0.15s ease;
        }
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-color: var(--bg);
            color: var(--ink);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Inter, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
            overflow-x: clip;
        }

        /* Header Sticky Responsif */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 60;
            background-color: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--line-soft);
        }
        .topbar-inner {
            max-width: 1180px;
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
            min-width: 0;
        }
        .brand-mark {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -1.1px;
            color: var(--ink);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: default;
            user-select: none;
            flex-shrink: 0;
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
            white-space: nowrap;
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
            flex-shrink: 0;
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
            flex-shrink: 0;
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
            max-width: 210px;
            transition: box-shadow 0.15s ease, background-color 0.15s ease;
        }
        .google-chip:hover {
            background-color: var(--surface);
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
        }
        .google-user-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: inherit;
            text-decoration: none;
            min-width: 0;
        }
        .google-name {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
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
            flex-shrink: 0;
        }
        .logout-link {
            font-size: 15px;
            color: var(--muted);
            text-decoration: none;
            padding-left: 4px;
            line-height: 1;
            flex-shrink: 0;
        }
        .logout-link:hover { color: #dc2626; }

        /* Mobile Quick Nav Bar */
        .mobile-nav-strip {
            display: none;
            overflow-x: auto;
            scrollbar-width: none;
            gap: 18px;
            padding: 9px 20px 11px;
            border-top: 1px solid var(--line-soft);
        }
        .mobile-nav-strip::-webkit-scrollbar { display: none; }
        .mobile-nav-strip a {
            font-size: 13px;
            font-weight: 500;
            color: var(--muted);
            text-decoration: none;
            white-space: nowrap;
            padding-bottom: 2px;
            border-bottom: 2px solid transparent;
        }
        .mobile-nav-strip a.active {
            color: var(--ink);
            font-weight: 700;
            border-bottom-color: var(--ink);
        }

        /* Kontainer Halaman Responsif (Layar Kecil hingga Besar) */
        .page-container {
            flex: 1;
            width: 100%;
            max-width: 1080px;
            margin: 0 auto;
            padding: clamp(32px, 5vw, 60px) clamp(18px, 4vw, 36px) 110px;
        }
        .page-head {
            padding-bottom: 30px;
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
            font-size: clamp(1.85rem, 4.2vw, 3rem);
            font-weight: 800;
            letter-spacing: -1.3px;
            color: var(--ink);
            line-height: 1.14;
            margin-bottom: 12px;
        }
        .page-subtitle {
            font-size: clamp(14.5px, 1.8vw, 16.5px);
            color: var(--ink-soft);
            line-height: 1.68;
            max-width: 720px;
        }

        /* Editorial Section */
        .section-row {
            display: grid;
            grid-template-columns: minmax(180px, 240px) minmax(0, 1fr);
            gap: 36px;
            padding: 44px 0;
            border-bottom: 1px solid var(--line);
        }
        .section-row:last-of-type { border-bottom: none; }
        .section-label { display: flex; flex-direction: column; gap: 6px; }
        .section-num { font-size: 12px; font-weight: 700; letter-spacing: 1.3px; color: var(--accent); }
        .section-title { font-size: 21px; font-weight: 700; letter-spacing: -0.4px; color: var(--ink); line-height: 1.3; }
        .section-body { min-width: 0; }
        .section-body p { font-size: 15.5px; line-height: 1.8; color: var(--ink-soft); margin-bottom: 14px; }
        .section-body p:last-child { margin-bottom: 0; }

        /* Tombol */
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 22px;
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
            padding: 10px 20px;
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
            line-height: 1.65;
        }
        .alert-error {
            padding: 14px 18px;
            border-radius: 12px;
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 14px;
            margin-bottom: 24px;
            line-height: 1.65;
        }

        /* Footer Sederhana */
        .site-footer {
            border-top: 1px solid var(--line-soft);
            background-color: #ffffff;
        }
        .footer-inner {
            max-width: 1180px;
            margin: 0 auto;
            padding: 22px 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            color: var(--muted);
        }

        /* 2 Ikon Mengambang Kanan Bawah: Chat Publik & Kontak */
        .floating-dock {
            position: fixed;
            right: 24px;
            bottom: 24px;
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
        .fab-circle svg { width: 21px; height: 21px; }

        @media (min-width: 1440px) {
            .page-container { max-width: 1160px; }
        }

        @media (max-width: 960px) {
            .mini-search { display: none; }
        }

        @media (max-width: 820px) {
            .topbar-inner { padding: 12px 16px; gap: 10px; }
            .topbar-nav { display: none; }
            .mobile-nav-strip { display: flex; padding: 8px 16px 10px; }
            .section-row { grid-template-columns: 1fr; gap: 14px; padding: 30px 0; }
            .floating-dock { right: 12px; bottom: 12px; gap: 8px; }
            .fab-circle { width: 42px; height: 42px; }
            .fab-circle svg { width: 18px; height: 18px; }
            .fab-tooltip { display: none; }
        }

        @media (max-width: 480px) {
            .brand-mark { font-size: 21px; }
            .topbar-right { gap: 6px; }
            .google-chip { padding: 0 10px; height: 34px; font-size: 12px; max-width: 138px; }
            .login-text-full { display: none; }
            .login-text-short { display: inline; }
            .lang-switch a { padding: 4px 7px; font-size: 11px; }
            .page-container { padding: 28px 16px 96px; }
        }

        @media (min-width: 481px) {
            .login-text-short { display: none; }
        }
    </style>
</head>
<body>
    <div id="nav-progress" aria-hidden="true"></div>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="topbar-left">
                <span class="brand-mark">
                    <span>Holo</span>
                    <span class="brand-dot" aria-hidden="true"></span>
                </span>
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
                        <?php if ($isAdmin): ?>
                            <a class="google-user-link" href="/admin.php" title="<?= e(t('nav_admin')) ?>">
                        <?php endif; ?>
                        <?php if (!empty($user['avatar'])): ?>
                            <img class="google-avatar" src="<?= e($user['avatar']) ?>" alt="<?= e($user['name']) ?>">
                        <?php else: ?>
                            <span class="google-avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
                        <?php endif; ?>
                        <span class="google-name"><?= e($user['name']) ?></span>
                        <?php if ($isAdmin): ?>
                            </a>
                        <?php endif; ?>
                        <a class="logout-link" href="<?= e(google_logout_url()) ?>" title="<?= e(t('logout')) ?>">&times;</a>
                    </div>
                <?php else: ?>
                    <a class="google-chip" href="<?= e(google_login_url()) ?>">
                        <svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true" style="flex-shrink:0;">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
                        </svg>
                        <span class="login-text-full"><?= e(t('login_google')) ?></span>
                        <span class="login-text-short">Google</span>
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
    ?>
    <footer class="site-footer">
        <div class="footer-inner">
            <span>&copy; <?= date('Y') ?> <strong>Holo</strong></span>
        </div>
    </footer>

    <!-- Ikon Mengambang Kanan Bawah: Chat Publik & Kontak -->
    <aside class="floating-dock" aria-label="<?= e(t('nav_chat') . ' & ' . t('nav_kontak')) ?>">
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

    <script>
    (function () {
        const prefetched = new Set();
        const bar = document.getElementById('nav-progress');

        function canPrefetch(a) {
            if (!a || !a.href) return false;
            if (a.target === '_blank' || a.hasAttribute('download')) return false;
            if (a.classList.contains('cal-nav-btn')) return false;
            try {
                const u = new URL(a.href, window.location.origin);
                if (u.origin !== window.location.origin) return false;
                if (u.pathname.includes('auth_google') || u.search.includes('action=logout') || u.search.includes('refresh=1')) return false;
                return u.pathname + u.search;
            } catch (e) {
                return false;
            }
        }

        function doPrefetch(urlPath) {
            if (!urlPath || prefetched.has(urlPath)) return;
            prefetched.add(urlPath);
            const link = document.createElement('link');
            link.rel = 'prefetch';
            link.as = 'document';
            link.href = urlPath;
            document.head.appendChild(link);
        }

        document.addEventListener('pointerenter', function (ev) {
            const a = ev.target && ev.target.closest ? ev.target.closest('a') : null;
            const path = canPrefetch(a);
            if (path) doPrefetch(path);
        }, true);

        document.addEventListener('touchstart', function (ev) {
            const a = ev.target && ev.target.closest ? ev.target.closest('a') : null;
            const path = canPrefetch(a);
            if (path) doPrefetch(path);
        }, { passive: true, capture: true });

        document.addEventListener('click', function (ev) {
            if (ev.defaultPrevented || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
            const a = ev.target && ev.target.closest ? ev.target.closest('a') : null;
            if (!a || !a.href || a.target === '_blank' || a.classList.contains('cal-nav-btn')) return;
            if (a.getAttribute('href').startsWith('#')) return;
            if (bar) {
                bar.style.opacity = '1';
                bar.style.width = '70%';
            }
        });

        window.addEventListener('pageshow', function () {
            if (bar) {
                bar.style.opacity = '0';
                bar.style.width = '0';
            }
        });
    })();
    </script>
</body>
</html>
    <?php
}
