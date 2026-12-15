<?php
declare(strict_types=1);

/**
 * Halaman 2: Beranda Profesional - Holo
 * Menampilkan sapaan utama, foto profil terbaru, serta semua skill Frontend & Backend berbentuk ikon.
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$config = require __DIR__ . '/../config/app.php';
$profileImage = $config['profile_image'];

$frontendSkills = [
    [
        'name'  => 'HTML5',
        'color' => '#E34F26',
        'bg'    => '#FFF5F2',
        'svg'   => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 2l1.6 17.9L12 22l7.4-2.1L21 2H3zm14.3 5.8H8.6l.2 2.4h8.3l-.6 6.8-4.5 1.3-4.5-1.3-.3-3.5h2.3l.2 1.8 2.3.6 2.3-.6.3-2.9H6.8L6.2 5.4h11.3l-.2 2.4z"/></svg>',
    ],
    [
        'name'  => 'CSS3',
        'color' => '#1572B6',
        'bg'    => '#EFF6FF',
        'svg'   => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 2l1.6 17.9L12 22l7.4-2.1L21 2H3zm14.2 5.7l-.3 3.2-.6 6.1-4.3 1.2-4.3-1.2-.3-3.3h2.3l.2 1.7 2.1.6 2.1-.6.2-2.6H7.2l-.2-2.3h7.9l.2-2.3H6.7l-.2-2.3h11l-.3 1.8z"/></svg>',
    ],
    [
        'name'  => 'JavaScript',
        'color' => '#CA8A04',
        'bg'    => '#FEFCE8',
        'svg'   => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 3h18v18H3V3zm9.9 13.7c0 1.4-.8 2.1-2 2.1-.9 0-1.5-.4-1.9-1.1l1.1-.7c.2.4.4.6.8.6s.6-.2.6-.7v-4h1.4v3.8zm5.3-.5c0 1.6-1 2.6-2.8 2.6-1.4 0-2.4-.7-2.8-1.6l1.2-.7c.3.6.8 1 1.6 1 .7 0 1.2-.3 1.2-.9 0-.6-.5-.9-1.4-1.3l-.5-.2c-1.3-.5-2.1-1.2-2.1-2.6 0-1.3 1-2.3 2.6-2.3 1.1 0 1.9.4 2.5 1.4l-1.2.8c-.3-.5-.6-.7-1.2-.7-.5 0-.9.3-.9.7 0 .5.3.8 1.2 1.1l.5.2c1.5.6 2.3 1.3 2.3 2.7z"/></svg>',
    ],
    [
        'name'  => 'TypeScript',
        'color' => '#3178C6',
        'bg'    => '#EFF6FF',
        'svg'   => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 3h18v18H3V3zm8.2 9.4h-2v6.4H7.6v-6.4h-2V11h5.6v1.4zm6.4 4.1c0 1.5-1 2.4-2.7 2.4-1.3 0-2.2-.5-2.7-1.4l1.2-.7c.3.6.8.9 1.5.9s1.1-.3 1.1-.8-.4-.8-1.3-1.1l-.5-.2c-1.2-.5-1.9-1.1-1.9-2.4 0-1.2 1-2.1 2.4-2.1 1.1 0 1.9.4 2.4 1.2l-1.1.7c-.3-.4-.6-.6-1.2-.6-.5 0-.8.3-.8.6 0 .5.3.7 1.1 1l.5.2c1.4.5 2 1.2 2 2.3z"/></svg>',
    ],
    [
        'name'  => 'Tailwind CSS',
        'color' => '#0891B2',
        'bg'    => '#ECFEFF',
        'svg'   => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 6c-2.7 0-4.3 1.3-5 4 1-1.3 2.2-1.8 3.5-1.5.8.2 1.3.8 1.9 1.4 1 1 2.1 2.1 4.6 2.1 2.7 0 4.3-1.3 5-4-1 1.3-2.2 1.8-3.5 1.5-.8-.2-1.3-.8-1.9-1.4C15.6 7.1 14.5 6 12 6zM7 12c-2.7 0-4.3 1.3-5 4 1-1.3 2.2-1.8 3.5-1.5.8.2 1.3.8 1.9 1.4 1 1 2.1 2.1 4.6 2.1 2.7 0 4.3-1.3 5-4-1 1.3-2.2 1.8-3.5 1.5-.8-.2-1.3-.8-1.9-1.4C10.6 13.1 9.5 12 7 12z"/></svg>',
    ],
    [
        'name'  => 'Bootstrap',
        'color' => '#7952B3',
        'bg'    => '#F5F3FF',
        'svg'   => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M6.5 4h11A2.5 2.5 0 0 1 20 6.5v11a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5v-11A2.5 2.5 0 0 1 6.5 4zm2.4 4v8h3.7c1.8 0 3-.9 3-2.3 0-1-.6-1.8-1.5-2 .7-.3 1.2-1 1.2-1.8 0-1.2-1-1.9-2.7-1.9H8.9zm1.8 1.4h1.6c.8 0 1.3.3 1.3.9s-.5 1-1.3 1h-1.6V9.4zm0 3.2h1.8c.9 0 1.4.4 1.4 1.1s-.5 1-1.4 1h-1.8v-2.1z"/></svg>',
    ],
    [
        'name'  => 'React',
        'color' => '#0284C7',
        'bg'    => '#F0F9FF',
        'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="2.1" fill="currentColor"/><ellipse cx="12" cy="12" rx="9" ry="3.8"/><ellipse cx="12" cy="12" rx="9" ry="3.8" transform="rotate(60 12 12)"/><ellipse cx="12" cy="12" rx="9" ry="3.8" transform="rotate(120 12 12)"/></svg>',
    ],
    [
        'name'  => 'Vue.js',
        'color' => '#10B981',
        'bg'    => '#ECFDF5',
        'svg'   => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M2 4h4l6 10.4L18 4h4L12 21 2 4zm5.6 0H10l2 3.5L14 4h2.4L12 11.6 7.6 4z"/></svg>',
    ],
];

$backendSkills = [
    [
        'name'  => 'PHP',
        'color' => '#4F46E5',
        'bg'    => '#EEF2FF',
        'svg'   => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 5C6.5 5 2 8.1 2 12s4.5 7 10 7 10-3.1 10-7-4.5-7-10-7zm-4.1 8.8H6.5l.4-2.1H5.6l-.4 2.1H3.8l1-5.2h1.4l-.3 1.7h1.3l.3-1.7h1.4l-1 5.2zm4.8-.1c-.4.4-1 .6-1.8.6H9.5l-.4 1.8H7.7l1-5.3h2.1c1 0 1.7.3 2 .9.3.6.2 1.4-.1 2zm5.5.1h-1.4l.4-2.1h-1.3l-.4 2.1h-1.4l1-5.2h1.4l-.3 1.7h1.3l.3-1.7h1.4l-1 5.2z"/></svg>',
    ],
    [
        'name'  => 'Laravel',
        'color' => '#EF4444',
        'bg'    => '#FEF2F2',
        'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"><path d="M4 7l4-2.3L12 7v4.6l-4 2.3-4-2.3V7z"/><path d="M12 11.6l4-2.3 4 2.3v4.6l-4 2.3-4-2.3v-4.6z"/><path d="M8 13.9v4.6l4 2.3 4-2.3"/></svg>',
    ],
    [
        'name'  => 'Node.js',
        'color' => '#16A34A',
        'bg'    => '#F0FDF4',
        'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M12 2.5l8.2 4.7v9.6L12 21.5l-8.2-4.7V7.2L12 2.5z"/><path d="M9.5 14.5c0 1 .9 1.6 2.5 1.6s2.5-.6 2.5-1.6c0-1.2-1.2-1.4-2.5-1.7-1.3-.3-2.5-.5-2.5-1.7 0-1 .9-1.6 2.5-1.6 1.4 0 2.3.5 2.4 1.3"/></svg>',
    ],
    [
        'name'  => 'Python',
        'color' => '#2563EB',
        'bg'    => '#EFF6FF',
        'svg'   => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M11.9 3C8.8 3 9 4.3 9 4.3V6h3v.6H7.2S4.5 6.3 4.5 9.6c0 3.3 2.4 3.2 2.4 3.2h1.4v-1.6s-.1-2.4 2.3-2.4h3.9s2.2 0 2.2-2.1V4.6S17 3 11.9 3zm-1.4 1.4a.6.6 0 1 1 0 1.2.6.6 0 0 1 0-1.2zM12.1 21c3.1 0 2.9-1.3 2.9-1.3V18h-3v-.6h4.8s2.7.3 2.7-3c0-3.3-2.4-3.2-2.4-3.2h-1.4v1.6s.1 2.4-2.3 2.4H9.5s-2.2 0-2.2 2.1v2.1S7 21 12.1 21zm1.4-1.4a.6.6 0 1 1 0-1.2.6.6 0 0 1 0 1.2z"/></svg>',
    ],
    [
        'name'  => 'MySQL',
        'color' => '#0369A1',
        'bg'    => '#F0F9FF',
        'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><ellipse cx="12" cy="6" rx="7" ry="2.8"/><path d="M5 6v6c0 1.5 3.1 2.8 7 2.8s7-1.3 7-2.8V6"/><path d="M5 12v6c0 1.5 3.1 2.8 7 2.8s7-1.3 7-2.8v-6"/></svg>',
    ],
    [
        'name'  => 'PostgreSQL',
        'color' => '#336791',
        'bg'    => '#EFF6FF',
        'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3c4.2 0 7 2.4 7 6.2 0 2.5-1 4.6-2.4 5.9-.5.5-.6 1.2-.6 2.1 0 1.5-.9 2.8-2.2 2.8-1 0-1.8-.8-1.8-2.1v-4"/><path d="M12 3C7.8 3 5 5.4 5 9.2c0 2.6 1.1 4.7 2.7 6"/><circle cx="9.5" cy="8.5" r="0.9" fill="currentColor"/><circle cx="14.5" cy="8.5" r="0.9" fill="currentColor"/></svg>',
    ],
    [
        'name'  => 'REST API',
        'color' => '#059669',
        'bg'    => '#ECFDF5',
        'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polyline points="8 8 4 12 8 16"/><polyline points="16 8 20 12 16 16"/><line x1="14" y1="6" x2="10" y2="18"/></svg>',
    ],
    [
        'name'  => 'Git & GitHub',
        'color' => '#1E293B',
        'bg'    => '#F1F5F9',
        'svg'   => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-3.16 19.49c.5.09.68-.22.68-.48v-1.7c-2.78.6-3.37-1.34-3.37-1.34-.45-1.15-1.11-1.46-1.11-1.46-.91-.62.07-.61.07-.61 1 .07 1.53 1.03 1.53 1.03.89 1.53 2.34 1.09 2.91.83.09-.65.35-1.09.63-1.34-2.22-.25-4.56-1.11-4.56-4.95 0-1.09.39-1.99 1.03-2.69-.1-.25-.45-1.27.1-2.65 0 0 .84-.27 2.75 1.03a9.6 9.6 0 0 1 5 0c1.91-1.3 2.75-1.03 2.75-1.03.55 1.38.2 2.4.1 2.65.64.7 1.03 1.6 1.03 2.69 0 3.85-2.34 4.7-4.57 4.94.36.31.68.92.68 1.85v2.75c0 .27.18.58.69.48A10 10 0 0 0 12 2z"/></svg>',
    ],
];

render_page_start('beranda');
?>
<style>
    .hero-grid {
        display: grid;
        grid-template-columns: 1fr 245px;
        gap: 48px;
        align-items: center;
        padding-bottom: 56px;
        border-bottom: 1px solid var(--line);
    }

    .hero-status {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--emerald);
        background-color: #ecfdf5;
        padding: 5px 13px;
        border-radius: 999px;
        margin-bottom: 20px;
    }
    .status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: var(--emerald);
    }

    .hero-title {
        font-size: clamp(2.15rem, 4.6vw, 3.25rem);
        font-weight: 800;
        letter-spacing: -1.5px;
        line-height: 1.12;
        color: var(--ink);
        margin-bottom: 18px;
    }
    .hero-title span {
        display: block;
        margin-top: 8px;
        font-size: clamp(1.15rem, 2.2vw, 1.48rem);
        color: var(--ink-soft);
        font-weight: 500;
        letter-spacing: -0.4px;
        line-height: 1.38;
    }

    .hero-lead {
        font-size: 16px;
        line-height: 1.78;
        color: var(--ink-soft);
        max-width: 620px;
        margin-bottom: 28px;
    }

    .hero-cta-row {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .hero-portrait-wrap {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
    }
    .hero-portrait {
        width: 232px;
        height: 232px;
        border-radius: 50%;
        object-fit: cover;
        object-position: 48% 36%;
        border: 3px solid #ffffff;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.14), 0 0 0 1px var(--line);
    }

    /* Skill Section dengan Ikon Bahasa Frontend & Backend */
    .skills-section {
        padding-top: 52px;
    }
    .skills-head {
        margin-bottom: 34px;
    }
    .skills-kicker {
        display: inline-block;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: var(--accent);
        margin-bottom: 8px;
    }
    .skills-title {
        font-size: 26px;
        font-weight: 800;
        letter-spacing: -0.6px;
        color: var(--ink);
        margin-bottom: 10px;
    }
    .skills-lead {
        font-size: 15.5px;
        color: var(--ink-soft);
        line-height: 1.7;
        max-width: 680px;
    }

    .skill-block {
        margin-bottom: 36px;
    }
    .skill-block:last-child {
        margin-bottom: 0;
    }
    .skill-block-label {
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.6px;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 18px;
    }

    .icon-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
        gap: 16px 24px;
        align-items: center;
    }
    .skill-icon-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 6px 4px;
        min-width: 0;
        transition: transform 0.16s ease;
    }
    .skill-icon-item:hover {
        transform: translateY(-3px);
    }
    .skill-emblem {
        width: 46px;
        height: 46px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .skill-emblem svg {
        width: 24px;
        height: 24px;
    }
    .skill-label {
        font-size: 14.5px;
        font-weight: 600;
        color: var(--ink);
    }

    @media (max-width: 820px) {
        .hero-grid { grid-template-columns: 1fr; gap: 28px; }
        .hero-portrait-wrap { align-items: flex-start; order: -1; }
        .hero-portrait { width: 156px; height: 156px; }
    }

    @media (max-width: 520px) {
        .hero-cta-row { flex-direction: column; }
        .hero-cta-row .btn-primary,
        .hero-cta-row .btn-outline { width: 100%; }
        .icon-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 14px; }
        .skill-emblem { width: 40px; height: 40px; border-radius: 12px; }
        .skill-emblem svg { width: 20px; height: 20px; }
        .skill-label { font-size: 13.5px; }
    }
</style>

<main class="page-container">
    <section class="hero-grid">
        <div>
            <div class="hero-status">
                <span class="status-dot" aria-hidden="true"></span>
                <span><?= e(t('hero_badge')) ?></span>
            </div>
            <h1 class="hero-title">
                <?= e(t('hero_greeting')) ?>
                <span><?= e(t('hero_sub')) ?></span>
            </h1>
            <p class="hero-lead"><?= e(t('hero_lead')) ?></p>

            <div class="hero-cta-row">
                <a class="btn-primary" href="/proyek.php"><?= e(t('hero_cta_projects')) ?></a>
                <a class="btn-outline" href="/kontak.php"><?= e(t('hero_cta_contact')) ?></a>
            </div>
        </div>

        <div class="hero-portrait-wrap">
            <img class="hero-portrait" src="<?= e($profileImage) ?>" alt="Holo">
        </div>
    </section>

    <section id="skill" class="skills-section">
        <div class="skills-head">
            <span class="skills-kicker">Tech Stack</span>
            <h2 class="skills-title"><?= e(t('sec_skill')) ?></h2>
            <p class="skills-lead"><?= e(t('sec_skill_lead')) ?></p>
        </div>

        <div class="skill-block">
            <h3 class="skill-block-label"><?= e(t('skill_fe_title')) ?></h3>
            <div class="icon-grid">
                <?php foreach ($frontendSkills as $sk): ?>
                    <div class="skill-icon-item">
                        <span class="skill-emblem" style="color:<?= e($sk['color']) ?>;background-color:<?= e($sk['bg']) ?>;" aria-hidden="true">
                            <?= $sk['svg'] ?>
                        </span>
                        <span class="skill-label"><?= e($sk['name']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="skill-block">
            <h3 class="skill-block-label"><?= e(t('skill_be_title')) ?></h3>
            <div class="icon-grid">
                <?php foreach ($backendSkills as $sk): ?>
                    <div class="skill-icon-item">
                        <span class="skill-emblem" style="color:<?= e($sk['color']) ?>;background-color:<?= e($sk['bg']) ?>;" aria-hidden="true">
                            <?= $sk['svg'] ?>
                        </span>
                        <span class="skill-label"><?= e($sk['name']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>
<?php
render_page_end('beranda');
