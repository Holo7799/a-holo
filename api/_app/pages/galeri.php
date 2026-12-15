<?php
declare(strict_types=1);

/**
 * Halaman 5: Galeri - Holo (Repositori GitHub, Akan Datang, Sudah Selesai)
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/supabase.php';
require_once __DIR__ . '/../includes/layout.php';

$lang = current_lang();

$validTabs = ['all', 'repository', 'upcoming', 'completed'];
$tab = isset($_GET['tab']) ? trim((string) $_GET['tab']) : 'all';
if (!in_array($tab, $validTabs, true)) {
    $tab = 'all';
}

$params = ['order' => 'id.desc'];
if ($tab !== 'all') {
    $params['category'] = 'eq.' . $tab;
}
$items = sb_select('gallery_items', $params);

function gallery_badge_label(string $cat): string
{
    return match ($cat) {
        'repository' => t('gal_repo'),
        'upcoming'   => t('gal_upcoming'),
        'completed'  => t('gal_completed'),
        default      => $cat,
    };
}

render_page_start('galeri');
?>
<style>
    .tab-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 36px;
    }
    .tab-pill {
        padding: 8px 18px;
        border-radius: 999px;
        border: 1px solid var(--line);
        background-color: #ffffff;
        color: var(--muted);
        font-size: 13.5px;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .tab-pill:hover { border-color: var(--ink); color: var(--ink); }
    .tab-pill.active { background-color: var(--ink); border-color: var(--ink); color: #ffffff; }

    .gallery-list { list-style: none; }
    .gallery-row {
        display: grid;
        grid-template-columns: 165px 1fr auto;
        gap: 24px;
        align-items: start;
        padding: 28px 0;
        border-top: 1px solid var(--line);
    }
    .gallery-row:last-child { border-bottom: 1px solid var(--line); }

    .gal-cat {
        display: inline-block;
        font-size: 12px;
        font-weight: 700;
        padding: 4px 11px;
        border-radius: 999px;
    }
    .gal-cat.cat-repository { background-color: #eef2ff; color: #3730a3; }
    .gal-cat.cat-upcoming   { background-color: #fff7ed; color: #9a3412; }
    .gal-cat.cat-completed  { background-color: #ecfdf5; color: #065f46; }

    .gal-year { display: block; margin-top: 8px; font-size: 12.5px; color: var(--muted); }
    .gal-title { font-size: 19px; font-weight: 700; color: var(--ink); margin-bottom: 8px; }
    .gal-desc { font-size: 14.5px; line-height: 1.68; color: var(--ink-soft); margin-bottom: 10px; }
    .gal-tech { font-size: 12.5px; font-weight: 600; color: var(--muted); }
    .gal-action { text-align: right; padding-top: 4px; }

    .empty-inline {
        padding: 36px 24px;
        text-align: center;
        border: 1px dashed var(--line);
        border-radius: 14px;
        background-color: var(--surface);
        font-size: 14.5px;
        color: var(--muted);
    }

    @media (max-width: 720px) {
        .gallery-row { grid-template-columns: 1fr; gap: 12px; }
        .gal-action { text-align: left; }
    }
</style>

<main class="page-container">
    <div class="page-head">
        <span class="page-kicker">Supabase &middot; <?= e(t('nav_galeri')) ?></span>
        <h1 class="page-title"><?= e(t('gal_title')) ?></h1>
        <p class="page-subtitle"><?= e(t('gal_sub')) ?></p>
        <?php if (is_admin_user()): ?>
            <div style="margin-top:16px;">
                <a class="btn-outline" href="/admin.php?tab=galeri"><?= e(t('admin_manage_btn')) ?></a>
            </div>
        <?php endif; ?>
    </div>

    <nav class="tab-bar" aria-label="Filter Galeri">
        <a class="tab-pill<?= $tab === 'all' ? ' active' : '' ?>" href="/galeri.php?tab=all"><?= e(t('gal_all')) ?></a>
        <a class="tab-pill<?= $tab === 'repository' ? ' active' : '' ?>" href="/galeri.php?tab=repository"><?= e(t('gal_repo')) ?></a>
        <a class="tab-pill<?= $tab === 'upcoming' ? ' active' : '' ?>" href="/galeri.php?tab=upcoming"><?= e(t('gal_upcoming')) ?></a>
        <a class="tab-pill<?= $tab === 'completed' ? ' active' : '' ?>" href="/galeri.php?tab=completed"><?= e(t('gal_completed')) ?></a>
    </nav>

    <?php if (empty($items)): ?>
        <div class="empty-inline"><?= e(t('gal_empty')) ?></div>
    <?php else: ?>
        <ul class="gallery-list">
            <?php foreach ($items as $item): ?>
                <?php
                $title = $lang === 'en' && !empty($item['title_en']) ? $item['title_en'] : $item['title_id'];
                $desc  = $lang === 'en' && !empty($item['description_en']) ? $item['description_en'] : ($item['description_id'] ?? '');
                ?>
                <li class="gallery-row">
                    <div>
                        <span class="gal-cat cat-<?= e($item['category']) ?>">
                            <?= e(gallery_badge_label($item['category'])) ?>
                        </span>
                        <?php if (!empty($item['year_label'])): ?>
                            <span class="gal-year"><?= e($item['year_label']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h2 class="gal-title"><?= e($title) ?></h2>
                        <?php if ($desc !== ''): ?>
                            <p class="gal-desc"><?= nl2br(e($desc)) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($item['tech_label'])): ?>
                            <span class="gal-tech"><?= e($item['tech_label']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="gal-action">
                        <?php if (!empty($item['repo_url'])): ?>
                            <a class="btn-outline" href="<?= e($item['repo_url']) ?>" target="_blank" rel="noopener noreferrer">
                                <?= e(t('gal_repo_open')) ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>
<?php
render_page_end('galeri');
