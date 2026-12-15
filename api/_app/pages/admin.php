<?php
declare(strict_types=1);

/**
 * Mode Tambahan: Halaman Admin Eksklusif Holo (h44o666l555o666@gmail.com)
 * Mengelola Tentang, Prestasi, Pendidikan, Proyek, dan Galeri langsung ke Supabase.
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/supabase.php';
require_once __DIR__ . '/../includes/github.php';
require_once __DIR__ . '/../includes/layout.php';

$config = require __DIR__ . '/../config/app.php';
$lang = current_lang();
$user = current_google_user();
$isAdmin = is_admin_user();

$validTabs = ['tentang', 'prestasi', 'pendidikan', 'proyek', 'galeri', 'pesan'];
$tab = isset($_GET['tab']) ? trim((string) $_GET['tab']) : 'tentang';
if (!in_array($tab, $validTabs, true)) {
    $tab = 'tentang';
}

$flashSuccess = '';
$flashError = '';

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = (string) ($_POST['action'] ?? '');

    if ($act === 'save_about') {
        $res = sb_upsert('about_profile', [[
            'id'          => 1,
            'headline_id' => trim((string) ($_POST['headline_id'] ?? '')),
            'headline_en' => trim((string) ($_POST['headline_en'] ?? '')),
            'bio_id'      => trim((string) ($_POST['bio_id'] ?? '')),
            'bio_en'      => trim((string) ($_POST['bio_en'] ?? '')),
            'focus_id'    => trim((string) ($_POST['focus_id'] ?? '')),
            'focus_en'    => trim((string) ($_POST['focus_en'] ?? '')),
            'updated_at'  => date('c'),
        ]], 'id');
        if ($res['ok']) {
            $flashSuccess = $lang === 'en' ? 'Profile saved to Supabase.' : 'Profil Tentang berhasil disimpan ke Supabase.';
        } else {
            $flashError = $res['error'] ?: 'Gagal menyimpan ke Supabase.';
        }
        $tab = 'tentang';
    } elseif ($act === 'add_achievement') {
        $res = sb_insert('achievements', [
            'year'      => trim((string) ($_POST['year'] ?? '')),
            'title_id'  => trim((string) ($_POST['title_id'] ?? '')),
            'title_en'  => trim((string) ($_POST['title_en'] ?? '')),
            'detail_id' => trim((string) ($_POST['detail_id'] ?? '')),
            'detail_en' => trim((string) ($_POST['detail_en'] ?? '')),
        ]);
        $flashSuccess = $res['ok'] ? 'Prestasi ditambahkan.' : '';
        $flashError = $res['ok'] ? '' : ($res['error'] ?: 'Error');
        $tab = 'prestasi';
    } elseif ($act === 'delete_achievement') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            sb_delete('achievements', 'id=eq.' . $id);
            $flashSuccess = 'Prestasi dihapus.';
        }
        $tab = 'prestasi';
    } elseif ($act === 'add_education') {
        $res = sb_insert('education', [
            'period'      => trim((string) ($_POST['period'] ?? '')),
            'institution' => trim((string) ($_POST['institution'] ?? '')),
            'major_id'    => trim((string) ($_POST['major_id'] ?? '')),
            'major_en'    => trim((string) ($_POST['major_en'] ?? '')),
            'note_id'     => trim((string) ($_POST['note_id'] ?? '')),
            'note_en'     => trim((string) ($_POST['note_en'] ?? '')),
        ]);
        $flashSuccess = $res['ok'] ? 'Pendidikan ditambahkan.' : '';
        $flashError = $res['ok'] ? '' : ($res['error'] ?: 'Error');
        $tab = 'pendidikan';
    } elseif ($act === 'delete_education') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            sb_delete('education', 'id=eq.' . $id);
            $flashSuccess = 'Pendidikan dihapus.';
        }
        $tab = 'pendidikan';
    } elseif ($act === 'add_project') {
        $res = sb_insert('projects', [
            'title_id'    => trim((string) ($_POST['title_id'] ?? '')),
            'title_en'    => trim((string) ($_POST['title_en'] ?? '')),
            'summary_id'  => trim((string) ($_POST['summary_id'] ?? '')),
            'summary_en'  => trim((string) ($_POST['summary_en'] ?? '')),
            'tech_stack'  => trim((string) ($_POST['tech_stack'] ?? '')),
            'status'      => trim((string) ($_POST['status'] ?? 'published')),
            'project_url' => trim((string) ($_POST['project_url'] ?? '')),
            'repo_url'    => trim((string) ($_POST['repo_url'] ?? '')),
        ]);
        $flashSuccess = $res['ok'] ? 'Proyek ditambahkan.' : '';
        $flashError = $res['ok'] ? '' : ($res['error'] ?: 'Error');
        $tab = 'proyek';
    } elseif ($act === 'delete_project') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            sb_delete('projects', 'id=eq.' . $id);
            $flashSuccess = 'Proyek dihapus.';
        }
        $tab = 'proyek';
    } elseif ($act === 'add_gallery') {
        $res = sb_insert('gallery_items', [
            'category'       => trim((string) ($_POST['category'] ?? 'repository')),
            'title_id'       => trim((string) ($_POST['title_id'] ?? '')),
            'title_en'       => trim((string) ($_POST['title_en'] ?? '')),
            'description_id' => trim((string) ($_POST['description_id'] ?? '')),
            'description_en' => trim((string) ($_POST['description_en'] ?? '')),
            'repo_url'       => trim((string) ($_POST['repo_url'] ?? '')),
            'tech_label'     => trim((string) ($_POST['tech_label'] ?? '')),
            'year_label'     => trim((string) ($_POST['year_label'] ?? '')),
        ]);
        $flashSuccess = $res['ok'] ? 'Item galeri ditambahkan.' : '';
        $flashError = $res['ok'] ? '' : ($res['error'] ?: 'Error');
        $tab = 'galeri';
    } elseif ($act === 'sync_github_gallery') {
        $gh = gh_fetch_dashboard_data($config['github_username'], $config['github_token'], true);
        $existing = sb_select('gallery_items', ['select' => 'repo_url', 'category' => 'eq.repository'], true);
        $knownUrls = array_column($existing, 'repo_url');
        $added = 0;
        foreach ($gh['repos'] ?? [] as $repo) {
            $url = (string) ($repo['html_url'] ?? '');
            if ($url !== '' && !in_array($url, $knownUrls, true)) {
                $r = sb_insert('gallery_items', [
                    'category'       => 'repository',
                    'title_id'       => (string) ($repo['name'] ?? 'Repo'),
                    'title_en'       => (string) ($repo['name'] ?? 'Repo'),
                    'description_id' => (string) ($repo['description'] ?? 'Repositori GitHub ' . $config['github_username']),
                    'description_en' => (string) ($repo['description'] ?? 'GitHub repository by ' . $config['github_username']),
                    'repo_url'       => $url,
                    'tech_label'     => (string) ($repo['language'] ?? 'GitHub'),
                    'year_label'     => !empty($repo['created_at']) ? date('Y', strtotime((string) $repo['created_at'])) : date('Y'),
                ]);
                if ($r['ok']) {
                    $added++;
                }
            }
        }
        $flashSuccess = "Sinkronisasi GitHub selesai ({$added} repositori baru ditambahkan).";
        $tab = 'galeri';
    } elseif ($act === 'delete_gallery') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            sb_delete('gallery_items', 'id=eq.' . $id);
            $flashSuccess = 'Item galeri dihapus.';
        }
        $tab = 'galeri';
    }
}

$aboutRow = [];
$achievements = [];
$educationList = [];
$projects = [];
$gallery = [];
$contacts = [];

if ($isAdmin) {
    $aboutRows = sb_select('about_profile', ['id' => 'eq.1', 'limit' => 1], true);
    $aboutRow = $aboutRows[0] ?? [];
    $achievements = sb_select('achievements', ['order' => 'id.desc'], true);
    $educationList = sb_select('education', ['order' => 'id.desc'], true);
    $projects = sb_select('projects', ['order' => 'id.desc'], true);
    $gallery = sb_select('gallery_items', ['order' => 'id.desc'], true);
    $contacts = sb_select('contact_messages', ['order' => 'created_at.desc', 'limit' => 25], true);
}

render_page_start('admin');
?>
<style>
    .admin-gate {
        padding: 40px 28px;
        border: 1px dashed var(--line);
        border-radius: 16px;
        background-color: var(--surface);
        text-align: center;
    }
    .admin-gate h2 { font-size: 20px; font-weight: 700; margin-bottom: 10px; }
    .admin-gate p { font-size: 14.5px; color: var(--muted); max-width: 500px; margin: 0 auto 22px; line-height: 1.65; }

    .tab-bar { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 32px; }
    .tab-pill {
        padding: 8px 16px;
        border-radius: 999px;
        border: 1px solid var(--line);
        background-color: #ffffff;
        color: var(--muted);
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
    }
    .tab-pill.active { background-color: var(--ink); border-color: var(--ink); color: #ffffff; }

    .admin-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 36px;
        align-items: start;
    }
    .admin-form label { display: block; font-size: 13px; font-weight: 600; color: var(--ink); margin-bottom: 6px; }
    .admin-form input,
    .admin-form select,
    .admin-form textarea {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid var(--line);
        border-radius: 10px;
        font-family: inherit;
        font-size: 14px;
        color: var(--ink);
        margin-bottom: 14px;
        outline: none;
    }
    .admin-form textarea { min-height: 92px; resize: vertical; }
    .admin-form input:focus,
    .admin-form textarea:focus { border-color: var(--ink); }

    .admin-list { list-style: none; }
    .admin-list-item {
        padding: 16px 0;
        border-bottom: 1px solid var(--line-soft);
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 14px;
    }
    .btn-del {
        padding: 5px 11px;
        border: 1px solid #fecaca;
        border-radius: 999px;
        background-color: #fef2f2;
        color: #b91c1c;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }

    @media (max-width: 820px) {
        .admin-grid { grid-template-columns: 1fr; }
    }
</style>

<main class="page-container">
    <div class="page-head">
        <span class="page-kicker">Admin Mode &middot; Supabase</span>
        <h1 class="page-title"><?= e(t('admin_title')) ?></h1>
        <p class="page-subtitle"><?= e(t('admin_sub')) ?></p>
    </div>

    <?php if ($user === null): ?>
        <div class="admin-gate">
            <h2><?= e($lang === 'en' ? 'Admin Authentication Required' : 'Autentikasi Admin Diperlukan') ?></h2>
            <p><?= e($lang === 'en' ? 'Only the verified owner Google account can unlock the Admin workspace.' : 'Hanya akun Google resmi pengelola portofolio yang dapat membuka ruang Admin.') ?></p>
            <a class="btn-primary" href="<?= e(google_login_url('/admin.php')) ?>"><?= e(t('login_google')) ?></a>
        </div>
    <?php elseif (!$isAdmin): ?>
        <div class="alert-error">
            <strong>403 &mdash; <?= e($lang === 'en' ? 'Access Denied' : 'Akses Ditolak') ?>:</strong>
            <?= e($lang === 'en'
                ? 'Signed in as ' . $user['email'] . '. Only the portfolio owner account is authorized to access Admin mode.'
                : 'Anda masuk sebagai ' . $user['email'] . '. Halaman Admin hanya dapat diakses oleh akun pengelola portofolio.') ?>
        </div>
    <?php else: ?>
        <?php if ($flashSuccess !== ''): ?>
            <div class="alert-success"><?= e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
            <div class="alert-error"><?= e($flashError) ?></div>
        <?php endif; ?>

        <nav class="tab-bar" aria-label="Tab Admin">
            <a class="tab-pill<?= $tab === 'tentang' ? ' active' : '' ?>" href="/admin.php?tab=tentang"><?= e(t('nav_tentang')) ?></a>
            <a class="tab-pill<?= $tab === 'prestasi' ? ' active' : '' ?>" href="/admin.php?tab=prestasi"><?= e(t('about_ach')) ?></a>
            <a class="tab-pill<?= $tab === 'pendidikan' ? ' active' : '' ?>" href="/admin.php?tab=pendidikan"><?= e(t('about_edu')) ?></a>
            <a class="tab-pill<?= $tab === 'proyek' ? ' active' : '' ?>" href="/admin.php?tab=proyek"><?= e(t('nav_proyek')) ?></a>
            <a class="tab-pill<?= $tab === 'galeri' ? ' active' : '' ?>" href="/admin.php?tab=galeri"><?= e(t('nav_galeri')) ?></a>
            <a class="tab-pill<?= $tab === 'pesan' ? ' active' : '' ?>" href="/admin.php?tab=pesan">Pesan Kontak</a>
        </nav>

        <?php if ($tab === 'tentang'): ?>
            <form class="admin-form" method="POST" action="/admin.php?tab=tentang">
                <input type="hidden" name="action" value="save_about">
                <div class="admin-grid">
                    <div>
                        <label>Bio (Bahasa Indonesia)</label>
                        <textarea name="bio_id"><?= e((string) ($aboutRow['bio_id'] ?? '')) ?></textarea>
                        <label>Fokus Utama (Bahasa Indonesia)</label>
                        <input type="text" name="focus_id" value="<?= e((string) ($aboutRow['focus_id'] ?? '')) ?>">
                    </div>
                    <div>
                        <label>Bio (English)</label>
                        <textarea name="bio_en"><?= e((string) ($aboutRow['bio_en'] ?? '')) ?></textarea>
                        <label>Primary Focus (English)</label>
                        <input type="text" name="focus_en" value="<?= e((string) ($aboutRow['focus_en'] ?? '')) ?>">
                    </div>
                </div>
                <button class="btn-primary" type="submit">Simpan Profil Tentang</button>
            </form>

        <?php elseif ($tab === 'prestasi'): ?>
            <div class="admin-grid">
                <form class="admin-form" method="POST" action="/admin.php?tab=prestasi">
                    <input type="hidden" name="action" value="add_achievement">
                    <label>Tahun *</label>
                    <input type="text" name="year" placeholder="2026" required>
                    <label>Judul Prestasi (ID) *</label>
                    <input type="text" name="title_id" required>
                    <label>Title (EN)</label>
                    <input type="text" name="title_en">
                    <label>Detail (ID)</label>
                    <textarea name="detail_id"></textarea>
                    <label>Detail (EN)</label>
                    <textarea name="detail_en"></textarea>
                    <button class="btn-primary" type="submit">Tambah Prestasi</button>
                </form>
                <ul class="admin-list">
                    <?php foreach ($achievements as $ach): ?>
                        <li class="admin-list-item">
                            <div>
                                <strong><?= e($ach['year']) ?> &mdash; <?= e($ach['title_id']) ?></strong>
                                <div style="font-size:13px;color:var(--muted);margin-top:4px;"><?= e($ach['detail_id']) ?></div>
                            </div>
                            <form method="POST" action="/admin.php?tab=prestasi">
                                <input type="hidden" name="action" value="delete_achievement">
                                <input type="hidden" name="id" value="<?= (int) $ach['id'] ?>">
                                <button class="btn-del" type="submit">Hapus</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

        <?php elseif ($tab === 'pendidikan'): ?>
            <div class="admin-grid">
                <form class="admin-form" method="POST" action="/admin.php?tab=pendidikan">
                    <input type="hidden" name="action" value="add_education">
                    <label>Periode *</label>
                    <input type="text" name="period" placeholder="2024 - Sekarang" required>
                    <label>Institusi / Kampus *</label>
                    <input type="text" name="institution" required>
                    <label>Jurusan / Bidang (ID) *</label>
                    <input type="text" name="major_id" required>
                    <label>Major (EN)</label>
                    <input type="text" name="major_en">
                    <label>Catatan (ID)</label>
                    <textarea name="note_id"></textarea>
                    <label>Note (EN)</label>
                    <textarea name="note_en"></textarea>
                    <button class="btn-primary" type="submit">Tambah Pendidikan</button>
                </form>
                <ul class="admin-list">
                    <?php foreach ($educationList as $edu): ?>
                        <li class="admin-list-item">
                            <div>
                                <strong><?= e($edu['institution']) ?> (<?= e($edu['period']) ?>)</strong>
                                <div style="font-size:13px;color:var(--muted);margin-top:4px;"><?= e($edu['major_id']) ?></div>
                            </div>
                            <form method="POST" action="/admin.php?tab=pendidikan">
                                <input type="hidden" name="action" value="delete_education">
                                <input type="hidden" name="id" value="<?= (int) $edu['id'] ?>">
                                <button class="btn-del" type="submit">Hapus</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

        <?php elseif ($tab === 'proyek'): ?>
            <div class="admin-grid">
                <form class="admin-form" method="POST" action="/admin.php?tab=proyek">
                    <input type="hidden" name="action" value="add_project">
                    <label>Judul Proyek (ID) *</label>
                    <input type="text" name="title_id" required>
                    <label>Project Title (EN)</label>
                    <input type="text" name="title_en">
                    <label>Ringkasan (ID) *</label>
                    <textarea name="summary_id" required></textarea>
                    <label>Summary (EN)</label>
                    <textarea name="summary_en"></textarea>
                    <label>Tech Stack (pisahkan koma)</label>
                    <input type="text" name="tech_stack" placeholder="PHP, Supabase, Vercel">
                    <label>Status</label>
                    <select name="status">
                        <option value="published">Published</option>
                        <option value="completed">Completed</option>
                        <option value="in_progress">In Progress</option>
                        <option value="draft">Draft</option>
                    </select>
                    <label>URL Demo</label>
                    <input type="url" name="project_url" placeholder="https://...">
                    <label>URL GitHub</label>
                    <input type="url" name="repo_url" placeholder="https://github.com/Holo7799/...">
                    <button class="btn-primary" type="submit">Tambah Proyek</button>
                </form>
                <ul class="admin-list">
                    <?php foreach ($projects as $proj): ?>
                        <li class="admin-list-item">
                            <div>
                                <strong><?= e($proj['title_id']) ?></strong>
                                <div style="font-size:12.5px;color:var(--muted);margin-top:4px;"><?= e($proj['status']) ?> &middot; <?= e($proj['tech_stack']) ?></div>
                            </div>
                            <form method="POST" action="/admin.php?tab=proyek">
                                <input type="hidden" name="action" value="delete_project">
                                <input type="hidden" name="id" value="<?= (int) $proj['id'] ?>">
                                <button class="btn-del" type="submit">Hapus</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

        <?php elseif ($tab === 'galeri'): ?>
            <form method="POST" action="/admin.php?tab=galeri" style="margin-bottom:24px;">
                <input type="hidden" name="action" value="sync_github_gallery">
                <button class="btn-outline" type="submit">Tarik Repositori Otomatis dari GitHub @<?= e($config['github_username']) ?></button>
            </form>
            <div class="admin-grid">
                <form class="admin-form" method="POST" action="/admin.php?tab=galeri">
                    <input type="hidden" name="action" value="add_gallery">
                    <label>Kategori *</label>
                    <select name="category">
                        <option value="repository">Repositori GitHub</option>
                        <option value="upcoming">Akan Datang</option>
                        <option value="completed">Sudah Selesai</option>
                    </select>
                    <label>Judul (ID) *</label>
                    <input type="text" name="title_id" required>
                    <label>Title (EN)</label>
                    <input type="text" name="title_en">
                    <label>Deskripsi (ID)</label>
                    <textarea name="description_id"></textarea>
                    <label>Description (EN)</label>
                    <textarea name="description_en"></textarea>
                    <label>URL Repositori GitHub</label>
                    <input type="url" name="repo_url" placeholder="https://github.com/Holo7799/...">
                    <label>Teknologi</label>
                    <input type="text" name="tech_label" placeholder="PHP / Supabase">
                    <label>Tahun / Label Waktu</label>
                    <input type="text" name="year_label" placeholder="2026">
                    <button class="btn-primary" type="submit">Tambah ke Galeri</button>
                </form>
                <ul class="admin-list">
                    <?php foreach ($gallery as $g): ?>
                        <li class="admin-list-item">
                            <div>
                                <strong>[<?= e($g['category']) ?>] <?= e($g['title_id']) ?></strong>
                                <div style="font-size:12.5px;color:var(--muted);margin-top:4px;"><?= e($g['tech_label']) ?></div>
                            </div>
                            <form method="POST" action="/admin.php?tab=galeri">
                                <input type="hidden" name="action" value="delete_gallery">
                                <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                                <button class="btn-del" type="submit">Hapus</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

        <?php elseif ($tab === 'pesan'): ?>
            <ul class="admin-list">
                <?php if (empty($contacts)): ?>
                    <li style="color:var(--muted);font-size:14px;">Belum ada pesan kontak yang masuk.</li>
                <?php else: ?>
                    <?php foreach ($contacts as $c): ?>
                        <li class="admin-list-item">
                            <div>
                                <strong><?= e($c['sender_name']) ?> (<?= e($c['sender_email']) ?>)</strong>
                                <div style="font-size:13.5px;color:var(--ink-soft);margin:6px 0;"><?= nl2br(e($c['explanation'])) ?></div>
                                <?php if (!empty($c['attachment_name'])): ?>
                                    <div style="font-size:12.5px;color:var(--accent);">Lampiran: <?= e($c['attachment_name']) ?> (<?= e($c['attachment_path']) ?>)</div>
                                <?php endif; ?>
                            </div>
                            <span style="font-size:12px;color:var(--muted);"><?= e(date('d M Y H:i', strtotime($c['created_at']))) ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
</main>
<?php
render_page_end('admin');
