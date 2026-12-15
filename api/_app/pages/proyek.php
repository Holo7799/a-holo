<?php
declare(strict_types=1);

/**
 * Halaman 4: Proyek - Holo (terhubung ke Supabase PostgreSQL)
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/supabase.php';
require_once __DIR__ . '/../includes/layout.php';

$lang = current_lang();
$projects = sb_select('projects', ['order' => 'created_at.desc']);

render_page_start('proyek');
?>
<style>
    .empty-projects {
        padding: 64px 24px;
        text-align: center;
        border-top: 1px dashed var(--line);
        border-bottom: 1px dashed var(--line);
    }
    .empty-projects-icon {
        width: 48px;
        height: 48px;
        margin: 0 auto 16px;
        color: #94a3b8;
    }
    .empty-projects h2 {
        font-size: 20px;
        font-weight: 700;
        color: var(--ink);
        margin-bottom: 8px;
    }
    .empty-projects p {
        font-size: 14.5px;
        color: var(--muted);
        max-width: 500px;
        margin: 0 auto;
        line-height: 1.68;
    }
    .proj-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 12px;
        align-items: center;
    }
    .proj-pill {
        font-size: 12px;
        font-weight: 600;
        padding: 4px 11px;
        border-radius: 999px;
        background-color: var(--surface);
        border: 1px solid var(--line);
        color: var(--ink);
    }
    .proj-links {
        display: flex;
        gap: 14px;
        margin-top: 14px;
    }
    .proj-links a {
        font-size: 13.5px;
        font-weight: 600;
        color: var(--accent);
        text-decoration: none;
    }
    .proj-links a:hover { text-decoration: underline; }
</style>

<main class="page-container">
    <div class="page-head">
        <span class="page-kicker">Supabase &middot; <?= e(t('nav_proyek')) ?></span>
        <h1 class="page-title"><?= e(t('proj_title')) ?></h1>
        <p class="page-subtitle"><?= e(t('proj_sub')) ?></p>
        <?php if (is_admin_user()): ?>
            <div style="margin-top:16px;">
                <a class="btn-outline" href="/admin.php?tab=proyek"><?= e(t('admin_manage_btn')) ?></a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($projects)): ?>
        <section class="empty-projects">
            <svg class="empty-projects-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path d="M3 7v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-6l-2-2H5a2 2 0 0 0-2 2z"></path>
            </svg>
            <h2><?= e(t('proj_empty_title')) ?></h2>
            <p><?= e(t('proj_empty_desc')) ?></p>
        </section>
    <?php else: ?>
        <?php foreach ($projects as $idx => $project): ?>
            <?php
            $title = $lang === 'en' && !empty($project['title_en']) ? $project['title_en'] : $project['title_id'];
            $summary = $lang === 'en' && !empty($project['summary_en']) ? $project['summary_en'] : ($project['summary_id'] ?? '');
            $stack = array_filter(array_map('trim', explode(',', (string) ($project['tech_stack'] ?? ''))));
            ?>
            <section class="section-row">
                <div class="section-label">
                    <span class="section-num"><?= str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) ?> &middot; <?= e(strtoupper((string) ($project['status'] ?? 'published'))) ?></span>
                    <h2 class="section-title"><?= e($title) ?></h2>
                </div>
                <div class="section-body">
                    <p><?= nl2br(e($summary)) ?></p>
                    <?php if (!empty($stack)): ?>
                        <div class="proj-meta">
                            <?php foreach ($stack as $tech): ?>
                                <span class="proj-pill"><?= e($tech) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($project['project_url']) || !empty($project['repo_url'])): ?>
                        <div class="proj-links">
                            <?php if (!empty($project['project_url'])): ?>
                                <a href="<?= e($project['project_url']) ?>" target="_blank" rel="noopener noreferrer">Demo &rarr;</a>
                            <?php endif; ?>
                            <?php if (!empty($project['repo_url'])): ?>
                                <a href="<?= e($project['repo_url']) ?>" target="_blank" rel="noopener noreferrer">GitHub &rarr;</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<?php
render_page_end('proyek');
