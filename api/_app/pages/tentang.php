<?php
declare(strict_types=1);

/**
 * Halaman 3: Tentang - Holo (terhubung ke Supabase PostgreSQL)
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/supabase.php';
require_once __DIR__ . '/../includes/layout.php';

$config = require __DIR__ . '/../config/app.php';
$lang = current_lang();

$profiles = sb_select('about_profile', ['id' => 'eq.1', 'limit' => 1]);
$profile = $profiles[0] ?? null;
$achievements = sb_select('achievements', ['order' => 'year.desc,id.desc']);
$educationList = sb_select('education', ['order' => 'id.desc']);

render_page_start('tentang');
?>
<style>
    .about-profile-box {
        display: flex;
        align-items: flex-start;
        gap: 28px;
    }
    .about-photo {
        width: 128px;
        height: 128px;
        border-radius: 20px;
        object-fit: cover;
        object-position: center 22%;
        border: 1px solid var(--line);
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        flex-shrink: 0;
    }
    .timeline-list { list-style: none; }
    .timeline-item {
        padding: 18px 0;
        border-top: 1px solid var(--line-soft);
        display: grid;
        grid-template-columns: 120px 1fr;
        gap: 20px;
    }
    .timeline-item:first-child { border-top: none; padding-top: 4px; }
    .timeline-year { font-size: 13px; font-weight: 700; color: var(--accent); padding-top: 2px; }
    .timeline-title { font-size: 16px; font-weight: 700; color: var(--ink); margin-bottom: 5px; }
    .timeline-meta { font-size: 13.5px; font-weight: 600; color: var(--ink-soft); margin-bottom: 6px; }
    .timeline-detail { font-size: 14.5px; line-height: 1.7; color: var(--ink-soft); }
    .focus-note {
        margin-top: 14px;
        padding-top: 14px;
        border-top: 1px dashed var(--line);
        font-size: 14.5px;
        color: var(--ink-soft);
    }
    .empty-inline {
        padding: 18px 20px;
        border: 1px dashed var(--line);
        border-radius: 12px;
        background-color: var(--surface);
        font-size: 14px;
        color: var(--muted);
        line-height: 1.65;
    }

    @media (max-width: 640px) {
        .about-profile-box { flex-direction: column; }
        .timeline-item { grid-template-columns: 1fr; gap: 6px; }
    }
</style>

<main class="page-container">
    <div class="page-head">
        <span class="page-kicker">Supabase &middot; <?= e(t('nav_tentang')) ?></span>
        <h1 class="page-title"><?= e(t('about_title')) ?></h1>
        <p class="page-subtitle"><?= e(t('about_sub')) ?></p>
        <?php if (is_admin_user()): ?>
            <div style="margin-top:16px;">
                <a class="btn-outline" href="/admin.php?tab=tentang"><?= e(t('admin_manage_btn')) ?></a>
            </div>
        <?php endif; ?>
    </div>

    <section class="section-row">
        <div class="section-label">
            <span class="section-num">01</span>
            <h2 class="section-title"><?= e(t('about_me')) ?></h2>
        </div>
        <div class="section-body">
            <div class="about-profile-box">
                <img class="about-photo" src="<?= e($config['profile_image']) ?>" alt="Holo">
                <div style="flex:1;">
                    <?php if ($profile !== null && (($profile['bio_id'] ?? '') !== '' || ($profile['bio_en'] ?? '') !== '')): ?>
                        <?php $bio = $lang === 'en' && ($profile['bio_en'] ?? '') !== '' ? $profile['bio_en'] : ($profile['bio_id'] ?? ''); ?>
                        <?php $focus = $lang === 'en' && ($profile['focus_en'] ?? '') !== '' ? $profile['focus_en'] : ($profile['focus_id'] ?? ''); ?>
                        <p><?= nl2br(e($bio)) ?></p>
                        <?php if ($focus !== ''): ?>
                            <p class="focus-note">
                                <strong><?= e(t('about_focus')) ?>:</strong>
                                <?= e($focus) ?>
                            </p>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-inline"><?= e(t('about_empty')) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="section-row">
        <div class="section-label">
            <span class="section-num">02</span>
            <h2 class="section-title"><?= e(t('about_ach')) ?></h2>
        </div>
        <div class="section-body">
            <?php if (empty($achievements)): ?>
                <div class="empty-inline"><?= e(t('about_empty')) ?></div>
            <?php else: ?>
                <ul class="timeline-list">
                    <?php foreach ($achievements as $ach): ?>
                        <?php
                        $title = $lang === 'en' && !empty($ach['title_en']) ? $ach['title_en'] : $ach['title_id'];
                        $detail = $lang === 'en' && !empty($ach['detail_en']) ? $ach['detail_en'] : ($ach['detail_id'] ?? '');
                        ?>
                        <li class="timeline-item">
                            <div class="timeline-year"><?= e($ach['year']) ?></div>
                            <div>
                                <div class="timeline-title"><?= e($title) ?></div>
                                <?php if ($detail !== ''): ?>
                                    <div class="timeline-detail"><?= nl2br(e($detail)) ?></div>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>

    <section class="section-row">
        <div class="section-label">
            <span class="section-num">03</span>
            <h2 class="section-title"><?= e(t('about_edu')) ?></h2>
        </div>
        <div class="section-body">
            <?php if (empty($educationList)): ?>
                <div class="empty-inline"><?= e(t('about_empty')) ?></div>
            <?php else: ?>
                <ul class="timeline-list">
                    <?php foreach ($educationList as $edu): ?>
                        <?php
                        $major = $lang === 'en' && !empty($edu['major_en']) ? $edu['major_en'] : $edu['major_id'];
                        $note = $lang === 'en' && !empty($edu['note_en']) ? $edu['note_en'] : ($edu['note_id'] ?? '');
                        ?>
                        <li class="timeline-item">
                            <div class="timeline-year"><?= e($edu['period']) ?></div>
                            <div>
                                <div class="timeline-title"><?= e($edu['institution']) ?></div>
                                <div class="timeline-meta"><?= e($major) ?></div>
                                <?php if ($note !== ''): ?>
                                    <div class="timeline-detail"><?= nl2br(e($note)) ?></div>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php
render_page_end('tentang');
