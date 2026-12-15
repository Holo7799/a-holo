<?php
declare(strict_types=1);

/**
 * Halaman 2: Beranda Profesional - Holo
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$config = require __DIR__ . '/../config/app.php';
$profileImage = $config['profile_image'];

$skillCategories = [
    [
        'title' => t('skill_cat_1'),
        'desc'  => t('skill_cat_1_desc'),
        'tags'  => ['PHP 8.x', 'REST API', 'OAuth 2.0', 'HMAC Auth', 'Serverless Runtime'],
    ],
    [
        'title' => t('skill_cat_2'),
        'desc'  => t('skill_cat_2_desc'),
        'tags'  => ['Supabase', 'PostgreSQL', 'Row Level Security', 'SQLite', 'MySQL'],
    ],
    [
        'title' => t('skill_cat_3'),
        'desc'  => t('skill_cat_3_desc'),
        'tags'  => ['HTML5', 'CSS3 Grid & Flex', 'SVG Charts', 'Responsive UI/UX', 'Bilingual ID/EN'],
    ],
    [
        'title' => t('skill_cat_4'),
        'desc'  => t('skill_cat_4_desc'),
        'tags'  => ['Git & GitHub', 'Vercel Cloud', 'DNS Routing', 'ESP32 / IoT', 'System Analysis'],
    ],
];

$ecosystem = [
    ['num' => '01', 'title' => t('wf_1_title'), 'desc' => t('wf_1_desc'), 'href' => '/dasbor.php'],
    ['num' => '02', 'title' => t('wf_2_title'), 'desc' => t('wf_2_desc'), 'href' => '/tentang.php'],
    ['num' => '03', 'title' => t('wf_3_title'), 'desc' => t('wf_3_desc'), 'href' => '/chat.php'],
];

render_page_start('beranda');
?>
<style>
    .hero-grid {
        display: grid;
        grid-template-columns: 1fr 240px;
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
        padding: 5px 12px;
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
        font-size: clamp(1.15rem, 2.2vw, 1.5rem);
        color: var(--ink-soft);
        font-weight: 500;
        letter-spacing: -0.4px;
        line-height: 1.38;
    }

    .hero-lead {
        font-size: 16px;
        line-height: 1.75;
        color: var(--ink-soft);
        max-width: 610px;
        margin-bottom: 26px;
    }

    .hero-cta-row {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 30px;
    }

    .hero-meta {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, auto));
        gap: 24px;
        padding-top: 22px;
        border-top: 1px solid var(--line-soft);
        font-size: 12.5px;
        color: var(--muted);
    }
    .hero-meta strong {
        display: block;
        font-size: 14px;
        color: var(--ink);
        font-weight: 600;
        margin-top: 3px;
    }

    .hero-portrait-wrap {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 12px;
    }
    .hero-portrait {
        width: 228px;
        height: 228px;
        border-radius: 50%;
        object-fit: cover;
        object-position: center 22%;
        border: 3px solid #ffffff;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.12), 0 0 0 1px var(--line);
    }

    /* Skill Rows Tanpa Kartu */
    .skill-group-list {
        list-style: none;
    }
    .skill-group-item {
        padding: 22px 0;
        border-top: 1px solid var(--line-soft);
    }
    .skill-group-item:first-child {
        border-top: none;
        padding-top: 4px;
    }
    .skill-group-title {
        font-size: 16.5px;
        font-weight: 700;
        color: var(--ink);
        margin-bottom: 6px;
    }
    .skill-group-desc {
        font-size: 14.5px;
        line-height: 1.65;
        color: var(--ink-soft);
        margin-bottom: 12px;
    }
    .skill-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .skill-pill {
        font-size: 12px;
        font-weight: 600;
        color: var(--ink);
        background-color: var(--surface);
        border: 1px solid var(--line);
        padding: 4px 11px;
        border-radius: 999px;
    }

    /* Ekosistem Baris Terbuka */
    .eco-list {
        list-style: none;
    }
    .eco-item {
        display: grid;
        grid-template-columns: 44px 1fr auto;
        align-items: center;
        gap: 16px;
        padding: 18px 0;
        border-top: 1px solid var(--line-soft);
    }
    .eco-item:first-child { border-top: none; padding-top: 4px; }
    .eco-num {
        font-size: 12px;
        font-weight: 700;
        color: var(--accent);
    }
    .eco-title {
        font-size: 15.5px;
        font-weight: 600;
        color: var(--ink);
        margin-bottom: 3px;
    }
    .eco-desc {
        font-size: 13.5px;
        color: var(--muted);
        line-height: 1.55;
    }
    .eco-link {
        font-size: 13px;
        font-weight: 600;
        color: var(--accent);
        text-decoration: none;
        white-space: nowrap;
    }
    .eco-link:hover { text-decoration: underline; }

    @media (max-width: 820px) {
        .hero-grid { grid-template-columns: 1fr; gap: 28px; }
        .hero-portrait-wrap { align-items: flex-start; order: -1; }
        .hero-portrait { width: 150px; height: 150px; }
        .hero-meta { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .eco-item { grid-template-columns: 1fr; gap: 6px; }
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
                <a class="btn-outline" href="/tentang.php"><?= e(t('hero_cta_about')) ?></a>
            </div>

            <div class="hero-meta">
                <div>
                    <?= e(t('meta_alias')) ?>
                    <strong>Holo</strong>
                </div>
                <div>
                    <?= e(t('meta_field')) ?>
                    <strong><?= e(t('meta_field_val')) ?></strong>
                </div>
                <div>
                    <?= e(t('meta_lang')) ?>
                    <strong>PHP 8+</strong>
                </div>
                <div>
                    <?= e(t('meta_platform')) ?>
                    <strong>Supabase &middot; Vercel</strong>
                </div>
            </div>
        </div>

        <div class="hero-portrait-wrap">
            <img class="hero-portrait" src="<?= e($profileImage) ?>" alt="Holo">
        </div>
    </section>

    <section id="pengenalan" class="section-row">
        <div class="section-label">
            <span class="section-num">01</span>
            <h2 class="section-title"><?= e(t('sec_intro')) ?></h2>
        </div>
        <div class="section-body">
            <p><?= e(t('intro_p1')) ?></p>
            <p><?= e(t('intro_p2')) ?></p>
        </div>
    </section>

    <section id="skill" class="section-row">
        <div class="section-label">
            <span class="section-num">02</span>
            <h2 class="section-title"><?= e(t('sec_skill')) ?></h2>
        </div>
        <div class="section-body">
            <ul class="skill-group-list">
                <?php foreach ($skillCategories as $cat): ?>
                    <li class="skill-group-item">
                        <h3 class="skill-group-title"><?= e($cat['title']) ?></h3>
                        <p class="skill-group-desc"><?= e($cat['desc']) ?></p>
                        <div class="skill-tags">
                            <?php foreach ($cat['tags'] as $tag): ?>
                                <span class="skill-pill"><?= e($tag) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <section id="ekosistem" class="section-row">
        <div class="section-label">
            <span class="section-num">03</span>
            <h2 class="section-title"><?= e(t('sec_workflow')) ?></h2>
        </div>
        <div class="section-body">
            <ul class="eco-list">
                <?php foreach ($ecosystem as $eco): ?>
                    <li class="eco-item">
                        <span class="eco-num"><?= e($eco['num']) ?></span>
                        <div>
                            <div class="eco-title"><?= e($eco['title']) ?></div>
                            <div class="eco-desc"><?= e($eco['desc']) ?></div>
                        </div>
                        <a class="eco-link" href="<?= e($eco['href']) ?>">&rarr;</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
</main>
<?php
render_page_end('beranda');
