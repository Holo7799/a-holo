<?php
declare(strict_types=1);

/**
 * Mode Admin Eksklusif Holo (h44o666l555o666@gmail.com)
 * - Proyek: auto-read metadata dari link GitHub atau link apa saja
 * - Prestasi: upload file apa saja ke Supabase Storage
 * - Pendidikan: auto-read data sekolah dari link lokasi
 * - Galeri: hanya Akan Datang & Sudah Selesai (tanpa Repositori)
 * - Chat Publik: moderasi lengkap (hapus, blokir/buka blokir, sematkan)
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/supabase.php';
require_once __DIR__ . '/../includes/link_reader.php';
require_once __DIR__ . '/../includes/layout.php';

$config = require __DIR__ . '/../config/app.php';
$lang = current_lang();
$user = current_google_user();
$isAdmin = is_admin_user();

// Endpoint AJAX Admin untuk membaca link Proyek / Lokasi Sekolah atau unduh lampiran kontak
if ($isAdmin && isset($_GET['ajax'])) {
    $ajaxType = (string) $_GET['ajax'];
    if ($ajaxType === 'download_contact') {
        $cid = (int) ($_GET['id'] ?? 0);
        if ($cid > 0) {
            $rows = sb_select('contact_messages', ['select' => 'attachment_path', 'id' => 'eq.' . $cid, 'limit' => 1], true);
            $rawPath = (string) ($rows[0]['attachment_path'] ?? '');
            $bucket = (string) $config['supabase']['bucket'];
            $cleanPath = ltrim(preg_replace('#^' . preg_quote($bucket, '#') . '/#', '', $rawPath) ?? $rawPath, '/');
            if ($cleanPath !== '') {
                $signed = sb_create_signed_url($bucket, $cleanPath, 3600);
                if ($signed !== '') {
                    header('Location: ' . $signed);
                    exit;
                }
            }
        }
        http_response_code(404);
        echo 'Lampiran tidak ditemukan.';
        exit;
    }

    header('Content-Type: application/json; charset=UTF-8');
    $targetUrl = trim((string) ($_GET['url'] ?? ''));

    if ($ajaxType === 'fetch_project') {
        echo json_encode(lr_fetch_project_from_url($targetUrl), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    if ($ajaxType === 'fetch_location') {
        echo json_encode(lr_fetch_education_from_location($targetUrl), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    echo json_encode(['ok' => false, 'error' => 'Aksi tidak dikenal.']);
    exit;
}

$validTabs = ['tentang', 'prestasi', 'pendidikan', 'proyek', 'galeri', 'chat', 'pesan'];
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
            $flashSuccess = 'Profil Tentang berhasil disimpan.';
        } else {
            $flashError = $res['error'] ?: 'Gagal menyimpan perubahan.';
        }
        $tab = 'tentang';
    } elseif ($act === 'add_achievement') {
        $year = trim((string) ($_POST['year'] ?? date('Y')));
        $titleId = trim((string) ($_POST['title_id'] ?? ''));
        $titleEn = trim((string) ($_POST['title_en'] ?? ''));
        $detailId = trim((string) ($_POST['detail_id'] ?? ''));
        $detailEn = trim((string) ($_POST['detail_en'] ?? ''));
        $fileName = '';
        $fileUrl = '';

        if (!empty($_FILES['achievement_file']['name']) && $_FILES['achievement_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['achievement_file']['error'] !== UPLOAD_ERR_OK) {
                $flashError = 'Gagal mengunggah file prestasi (pastikan ukuran file di bawah 4 MB).';
            } else {
                $origName = basename((string) $_FILES['achievement_file']['name']);
                $safeName = 'ach_' . date('Ymd_His') . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
                $mime = (string) ($_FILES['achievement_file']['type'] ?: 'application/octet-stream');
                $up = sb_upload_storage('portfolio-files', $safeName, $_FILES['achievement_file']['tmp_name'], $mime);
                if ($up['ok']) {
                    $fileName = $origName;
                    $fileUrl = $up['public_url'];
                } else {
                    $flashError = 'Gagal mengunggah file ke penyimpanan: ' . ($up['error'] ?? '');
                }
            }
        }

        if ($titleId === '' && $fileName !== '') {
            $titleId = pathinfo($fileName, PATHINFO_FILENAME);
        }

        if ($flashError === '') {
            if ($titleId === '') {
                $flashError = 'Isi judul prestasi atau unggah file terlebih dahulu.';
            } else {
                $res = sb_insert('achievements', [
                    'year'      => $year !== '' ? $year : date('Y'),
                    'title_id'  => $titleId,
                    'title_en'  => $titleEn !== '' ? $titleEn : $titleId,
                    'detail_id' => $detailId,
                    'detail_en' => $detailEn !== '' ? $detailEn : $detailId,
                    'file_name' => $fileName,
                    'file_url'  => $fileUrl,
                ]);
                $flashSuccess = $res['ok'] ? 'Prestasi & lampiran berhasil ditambahkan.' : '';
                $flashError = $res['ok'] ? '' : ($res['error'] ?: 'Gagal menyimpan prestasi.');
            }
        }
        $tab = 'prestasi';
    } elseif ($act === 'delete_achievement') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            sb_delete('achievements', 'id=eq.' . $id);
            $flashSuccess = 'Prestasi dihapus.';
        }
        $tab = 'prestasi';
    } elseif ($act === 'add_education') {
        $locUrl = trim((string) ($_POST['location_url'] ?? ''));
        $period = trim((string) ($_POST['period'] ?? ''));
        $institution = trim((string) ($_POST['institution'] ?? ''));
        $majorId = trim((string) ($_POST['major_id'] ?? ''));
        $majorEn = trim((string) ($_POST['major_en'] ?? ''));
        $noteId = trim((string) ($_POST['note_id'] ?? ''));
        $noteEn = trim((string) ($_POST['note_en'] ?? ''));

        if ($locUrl !== '' && $institution === '') {
            $parsed = lr_fetch_education_from_location($locUrl);
            if ($parsed['ok']) {
                $institution = $parsed['institution'];
                if ($majorId === '') $majorId = $parsed['major_id'];
                if ($majorEn === '') $majorEn = $parsed['major_en'];
                if ($noteId === '')  $noteId  = $parsed['note_id'];
                if ($noteEn === '')  $noteEn  = $parsed['note_en'];
                $locUrl = $parsed['location_url'];
            }
        }

        if ($institution === '') {
            $flashError = 'Masukkan link lokasi sekolah atau nama institusi.';
        } else {
            $res = sb_insert('education', [
                'period'       => $period !== '' ? $period : date('Y'),
                'institution'  => $institution,
                'major_id'     => $majorId !== '' ? $majorId : 'Pendidikan',
                'major_en'     => $majorEn !== '' ? $majorEn : ($majorId !== '' ? $majorId : 'Education'),
                'note_id'      => $noteId,
                'note_en'      => $noteEn !== '' ? $noteEn : $noteId,
                'location_url' => $locUrl,
            ]);
            $flashSuccess = $res['ok'] ? 'Riwayat pendidikan berhasil disimpan.' : '';
            $flashError = $res['ok'] ? '' : ($res['error'] ?: 'Error');
        }
        $tab = 'pendidikan';
    } elseif ($act === 'delete_education') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            sb_delete('education', 'id=eq.' . $id);
            $flashSuccess = 'Pendidikan dihapus.';
        }
        $tab = 'pendidikan';
    } elseif ($act === 'add_project') {
        $sourceLink = trim((string) ($_POST['source_link'] ?? ''));
        $titleId = trim((string) ($_POST['title_id'] ?? ''));
        $titleEn = trim((string) ($_POST['title_en'] ?? ''));
        $summaryId = trim((string) ($_POST['summary_id'] ?? ''));
        $summaryEn = trim((string) ($_POST['summary_en'] ?? ''));
        $techStack = trim((string) ($_POST['tech_stack'] ?? ''));
        $status = trim((string) ($_POST['status'] ?? 'published'));
        $projectUrl = trim((string) ($_POST['project_url'] ?? ''));
        $repoUrl = trim((string) ($_POST['repo_url'] ?? ''));

        if ($sourceLink !== '' && ($titleId === '' || $summaryId === '')) {
            $parsed = lr_fetch_project_from_url($sourceLink);
            if ($parsed['ok']) {
                if ($titleId === '')    $titleId    = $parsed['title_id'];
                if ($titleEn === '')    $titleEn    = $parsed['title_en'];
                if ($summaryId === '')  $summaryId  = $parsed['summary_id'];
                if ($summaryEn === '')  $summaryEn  = $parsed['summary_en'];
                if ($techStack === '')  $techStack  = $parsed['tech_stack'];
                if ($repoUrl === '')    $repoUrl    = $parsed['repo_url'];
                if ($projectUrl === '') $projectUrl = $parsed['project_url'];
            }
        }

        if ($titleId === '') {
            $flashError = 'Tempel link GitHub/proyek atau isi judul proyek terlebih dahulu.';
        } else {
            $res = sb_insert('projects', [
                'title_id'    => $titleId,
                'title_en'    => $titleEn !== '' ? $titleEn : $titleId,
                'summary_id'  => $summaryId !== '' ? $summaryId : $titleId,
                'summary_en'  => $summaryEn !== '' ? $summaryEn : ($summaryId !== '' ? $summaryId : $titleId),
                'tech_stack'  => $techStack,
                'status'      => $status,
                'project_url' => $projectUrl,
                'repo_url'    => $repoUrl,
            ]);
            $flashSuccess = $res['ok'] ? 'Proyek berhasil disimpan dari link.' : '';
            $flashError = $res['ok'] ? '' : ($res['error'] ?: 'Error');
        }
        $tab = 'proyek';
    } elseif ($act === 'delete_project') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            sb_delete('projects', 'id=eq.' . $id);
            $flashSuccess = 'Proyek dihapus.';
        }
        $tab = 'proyek';
    } elseif ($act === 'add_gallery') {
        $cat = trim((string) ($_POST['category'] ?? 'completed'));
        if (!in_array($cat, ['upcoming', 'completed'], true)) {
            $cat = 'completed';
        }
        $res = sb_insert('gallery_items', [
            'category'       => $cat,
            'title_id'       => trim((string) ($_POST['title_id'] ?? '')),
            'title_en'       => trim((string) ($_POST['title_en'] ?? '')),
            'description_id' => trim((string) ($_POST['description_id'] ?? '')),
            'description_en' => trim((string) ($_POST['description_en'] ?? '')),
            'repo_url'       => trim((string) ($_POST['repo_url'] ?? '')),
            'tech_label'     => trim((string) ($_POST['tech_label'] ?? '')),
            'year_label'     => trim((string) ($_POST['year_label'] ?? '')),
        ]);
        $flashSuccess = $res['ok'] ? 'Item galeri berhasil ditambahkan.' : '';
        $flashError = $res['ok'] ? '' : ($res['error'] ?: 'Error');
        $tab = 'galeri';
    } elseif ($act === 'delete_gallery') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            sb_delete('gallery_items', 'id=eq.' . $id);
            $flashSuccess = 'Item galeri dihapus.';
        }
        $tab = 'galeri';
    } elseif ($act === 'unblock_user') {
        $email = trim((string) ($_POST['email'] ?? ''));
        if ($email !== '') {
            sb_delete('blocked_users', 'email=eq.' . rawurlencode($email));
            $flashSuccess = "Blokir akun {$email} berhasil dibuka.";
        }
        $tab = 'chat';
    } elseif ($act === 'delete_chat') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            sb_delete('public_chats', 'id=eq.' . $id);
            $flashSuccess = 'Pesan chat dihapus.';
        }
        $tab = 'chat';
    } elseif ($act === 'toggle_pin_chat') {
        $id = (int) ($_POST['id'] ?? 0);
        $pin = ($_POST['pin'] ?? '1') === '1';
        if ($id > 0) {
            sb_update('public_chats', 'id=eq.' . $id, ['is_pinned' => $pin]);
            $flashSuccess = $pin ? 'Pesan disematkan.' : 'Sematan pesan dilepas.';
        }
        $tab = 'chat';
    } elseif ($act === 'edit_contact') {
        $id = (int) ($_POST['id'] ?? 0);
        $senderName = trim((string) ($_POST['sender_name'] ?? ''));
        $senderEmail = trim((string) ($_POST['sender_email'] ?? ''));
        $explanation = trim((string) ($_POST['explanation'] ?? ''));
        if ($id > 0 && $senderName !== '' && filter_var($senderEmail, FILTER_VALIDATE_EMAIL) && $explanation !== '') {
            $res = sb_update('contact_messages', 'id=eq.' . $id, [
                'sender_name'  => $senderName,
                'sender_email' => $senderEmail,
                'explanation'  => $explanation,
            ]);
            if ($res['ok']) {
                $flashSuccess = 'Pesan kontak berhasil diperbarui.';
            } else {
                $flashError = $res['error'] ?: 'Gagal memperbarui pesan kontak.';
            }
        } else {
            $flashError = 'Nama, email valid, dan isi pesan kontak wajib diisi.';
        }
        $tab = 'pesan';
    } elseif ($act === 'delete_contact') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $existing = sb_select('contact_messages', ['select' => 'attachment_path', 'id' => 'eq.' . $id, 'limit' => 1], true);
            $attPath = (string) ($existing[0]['attachment_path'] ?? '');
            $delRes = sb_delete('contact_messages', 'id=eq.' . $id);
            if ($delRes['ok']) {
                if ($attPath !== '') {
                    sb_delete_storage($config['supabase']['bucket'], $attPath);
                }
                $flashSuccess = 'Pesan kontak berhasil dihapus.';
            } else {
                $flashError = $delRes['error'] ?: 'Gagal menghapus pesan kontak.';
            }
        }
        $tab = 'pesan';
    }
}

$aboutRow = [];
$achievements = [];
$educationList = [];
$projects = [];
$gallery = [];
$contacts = [];
$chats = [];
$blockedUsers = [];

// Hanya muat data tab yang aktif agar perpindahan antar tab Admin super cepat
if ($isAdmin) {
    if ($tab === 'tentang') {
        $aboutRows = sb_select('about_profile', ['id' => 'eq.1', 'limit' => 1], true);
        $aboutRow = $aboutRows[0] ?? [];
    } elseif ($tab === 'prestasi') {
        $achievements = sb_select('achievements', ['order' => 'id.desc'], true);
    } elseif ($tab === 'pendidikan') {
        $educationList = sb_select('education', ['order' => 'id.desc'], true);
    } elseif ($tab === 'proyek') {
        $projects = sb_select('projects', ['order' => 'id.desc'], true);
    } elseif ($tab === 'galeri') {
        $gallery = sb_select('gallery_items', ['category' => 'in.(upcoming,completed)', 'order' => 'id.desc'], true);
    } elseif ($tab === 'chat') {
        $chatMulti = sb_select_multi([
            'chats'   => ['table' => 'public_chats', 'params' => ['order' => 'is_pinned.desc,created_at.desc', 'limit' => 30]],
            'blocked' => ['table' => 'blocked_users', 'params' => ['order' => 'created_at.desc']],
        ], true);
        $chats = $chatMulti['chats'] ?? [];
        $blockedUsers = $chatMulti['blocked'] ?? [];
    } elseif ($tab === 'pesan') {
        $contacts = sb_select('contact_messages', ['order' => 'created_at.desc', 'limit' => 50], true);
    }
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
        grid-template-columns: 1.1fr 0.9fr;
        gap: 36px;
        align-items: start;
    }
    .smart-fetch-box {
        padding: 16px;
        border: 1px dashed #93c5fd;
        border-radius: 12px;
        background-color: #f8fbff;
        margin-bottom: 18px;
    }
    .smart-fetch-row {
        display: flex;
        gap: 8px;
        align-items: center;
    }
    .smart-fetch-row input {
        margin-bottom: 0 !important;
        flex: 1;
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
        background-color: #ffffff;
    }
    .admin-form textarea { min-height: 86px; resize: vertical; }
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
    .btn-mini {
        padding: 5px 11px;
        border: 1px solid var(--line);
        border-radius: 999px;
        background-color: #ffffff;
        color: var(--ink);
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }
    .contact-item-wrap {
        padding: 16px 0;
        border-bottom: 1px solid var(--line-soft);
    }
    .contact-row-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 14px;
    }
    .contact-row-right {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
    }
    .contact-inline-box {
        display: none;
        margin-top: 12px;
        padding: 16px;
        border: 1px solid var(--line);
        border-radius: 12px;
        background-color: var(--surface);
    }
    .contact-inline-box.open { display: block; }
    .contact-detail-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 10px 18px;
        margin-bottom: 12px;
        font-size: 13px;
    }
    .contact-detail-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: var(--muted);
        display: block;
        margin-bottom: 2px;
    }
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }

    @media (max-width: 820px) {
        .admin-grid { grid-template-columns: 1fr; }
        .smart-fetch-row { flex-direction: column; align-items: stretch; }
    }
</style>

<main class="page-container">
    <div class="page-head">
        <span class="page-kicker">Admin Studio</span>
        <h1 class="page-title"><?= e(t('admin_title')) ?></h1>
        <p class="page-subtitle"><?= e(t('admin_sub')) ?></p>
    </div>

    <?php if ($user === null): ?>
        <div class="admin-gate">
            <h2><?= e($lang === 'en' ? 'Admin Authentication Required' : 'Autentikasi Admin Diperlukan') ?></h2>
            <p><?= e($lang === 'en' ? 'Sign in with the registered owner Google account to access Admin Studio.' : 'Masuk menggunakan akun Google resmi pengelola untuk mengakses halaman Admin.') ?></p>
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
            <a class="tab-pill<?= $tab === 'chat' ? ' active' : '' ?>" href="/admin.php?tab=chat"><?= e(t('nav_chat')) ?></a>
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
                <form class="admin-form" method="POST" action="/admin.php?tab=prestasi" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add_achievement">
                    <label>Tahun</label>
                    <input type="text" name="year" value="<?= date('Y') ?>" placeholder="2026">
                    <label>Unggah File Bukti / Sertifikat / Dokumen (Bebas format apa saja)</label>
                    <input type="file" name="achievement_file">
                    <label>Judul Prestasi (ID)</label>
                    <input type="text" name="title_id" placeholder="Otomatis dari nama file jika dikosongkan">
                    <label>Title (EN)</label>
                    <input type="text" name="title_en">
                    <label>Detail (ID)</label>
                    <textarea name="detail_id"></textarea>
                    <label>Detail (EN)</label>
                    <textarea name="detail_en"></textarea>
                    <button class="btn-primary" type="submit">Simpan Prestasi &amp; File</button>
                </form>
                <ul class="admin-list">
                    <?php foreach ($achievements as $ach): ?>
                        <li class="admin-list-item">
                            <div>
                                <strong><?= e($ach['year']) ?> &mdash; <?= e($ach['title_id']) ?></strong>
                                <div style="font-size:13px;color:var(--muted);margin-top:4px;"><?= e($ach['detail_id']) ?></div>
                                <?php if (!empty($ach['file_url'])): ?>
                                    <a href="<?= e($ach['file_url']) ?>" target="_blank" rel="noopener noreferrer" style="font-size:12.5px;color:var(--accent);display:inline-block;margin-top:4px;">
                                        &#128206; <?= e($ach['file_name'] ?: 'Lampiran') ?>
                                    </a>
                                <?php endif; ?>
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
                    <div class="smart-fetch-box">
                        <label for="edu_loc_input">Link Lokasi Sekolah (Google Maps / Website Sekolah) &mdash; Baca Otomatis</label>
                        <div class="smart-fetch-row">
                            <input id="edu_loc_input" type="url" name="location_url" placeholder="https://maps.app.goo.gl/... atau link lokasi sekolah">
                            <button id="btn-fetch-loc" class="btn-outline" type="button">Baca Lokasi</button>
                        </div>
                        <small id="loc-status" style="display:block;margin-top:6px;font-size:12px;color:var(--muted);">
                            Tempel link lokasi, data sekolah terisi otomatis atau langsung klik Simpan.
                        </small>
                    </div>
                    <label>Periode</label>
                    <input id="edu_period" type="text" name="period" placeholder="2024 - Sekarang">
                    <label>Institusi / Sekolah / Kampus</label>
                    <input id="edu_inst" type="text" name="institution" placeholder="Terisi otomatis dari link lokasi">
                    <label>Jurusan / Jenjang (ID)</label>
                    <input id="edu_major_id" type="text" name="major_id" placeholder="Terisi otomatis">
                    <label>Major (EN)</label>
                    <input id="edu_major_en" type="text" name="major_en">
                    <label>Catatan / Alamat (ID)</label>
                    <textarea id="edu_note_id" name="note_id"></textarea>
                    <label>Note (EN)</label>
                    <textarea id="edu_note_en" name="note_en"></textarea>
                    <button class="btn-primary" type="submit">Simpan Riwayat Pendidikan</button>
                </form>
                <ul class="admin-list">
                    <?php foreach ($educationList as $edu): ?>
                        <li class="admin-list-item">
                            <div>
                                <strong><?= e($edu['institution']) ?> (<?= e($edu['period']) ?>)</strong>
                                <div style="font-size:13px;color:var(--muted);margin-top:4px;"><?= e($edu['major_id']) ?></div>
                                <?php if (!empty($edu['location_url'])): ?>
                                    <a href="<?= e($edu['location_url']) ?>" target="_blank" rel="noopener noreferrer" style="font-size:12.5px;color:var(--accent);display:inline-block;margin-top:4px;">&#128205; Link Lokasi</a>
                                <?php endif; ?>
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

            <script>
            (function () {
                const btn = document.getElementById('btn-fetch-loc');
                const urlInput = document.getElementById('edu_loc_input');
                const statusEl = document.getElementById('loc-status');
                if (!btn || !urlInput) return;

                async function readLoc() {
                    const u = urlInput.value.trim();
                    if (!u) return;
                    statusEl.textContent = 'Membaca informasi lokasi sekolah...';
                    try {
                        const res = await fetch('/admin.php?ajax=fetch_location&url=' + encodeURIComponent(u));
                        const d = await res.json();
                        if (d && d.ok) {
                            document.getElementById('edu_inst').value = d.institution || '';
                            document.getElementById('edu_major_id').value = d.major_id || '';
                            document.getElementById('edu_major_en').value = d.major_en || '';
                            document.getElementById('edu_note_id').value = d.note_id || '';
                            document.getElementById('edu_note_en').value = d.note_en || '';
                            statusEl.textContent = 'Berhasil membaca lokasi: ' + d.institution;
                        } else {
                            statusEl.textContent = (d && d.error) ? d.error : 'Gagal membaca link.';
                        }
                    } catch (e) {
                        statusEl.textContent = 'Terjadi kesalahan saat membaca link lokasi.';
                    }
                }
                btn.addEventListener('click', readLoc);
                urlInput.addEventListener('change', readLoc);
            })();
            </script>

        <?php elseif ($tab === 'proyek'): ?>
            <div class="admin-grid">
                <form class="admin-form" method="POST" action="/admin.php?tab=proyek">
                    <input type="hidden" name="action" value="add_project">
                    <div class="smart-fetch-box">
                        <label for="proj_source_link">Link GitHub atau Link Proyek Apa Saja &mdash; Baca Otomatis</label>
                        <div class="smart-fetch-row">
                            <input id="proj_source_link" type="url" name="source_link" placeholder="https://github.com/Holo7799/... atau link website proyek">
                            <button id="btn-fetch-proj" class="btn-outline" type="button">Baca Isi Link</button>
                        </div>
                        <small id="proj-status" style="display:block;margin-top:6px;font-size:12px;color:var(--muted);">
                            Cukup tempel link, semua judul, deskripsi, dan tech stack otomatis terbaca.
                        </small>
                    </div>

                    <label>Judul Proyek (ID)</label>
                    <input id="proj_title_id" type="text" name="title_id" placeholder="Terisi otomatis dari link">
                    <label>Project Title (EN)</label>
                    <input id="proj_title_en" type="text" name="title_en">
                    <label>Ringkasan (ID)</label>
                    <textarea id="proj_summary_id" name="summary_id" placeholder="Terisi otomatis dari link"></textarea>
                    <label>Summary (EN)</label>
                    <textarea id="proj_summary_en" name="summary_en"></textarea>
                    <label>Tech Stack (pisahkan koma)</label>
                    <input id="proj_tech" type="text" name="tech_stack" placeholder="Terisi otomatis">
                    <label>Status</label>
                    <select name="status">
                        <option value="published">Published</option>
                        <option value="completed">Completed</option>
                        <option value="in_progress">In Progress</option>
                        <option value="draft">Draft</option>
                    </select>
                    <label>URL Demo / Website</label>
                    <input id="proj_url" type="url" name="project_url" placeholder="https://...">
                    <label>URL GitHub</label>
                    <input id="proj_repo" type="url" name="repo_url" placeholder="https://github.com/Holo7799/...">
                    <button class="btn-primary" type="submit">Simpan Proyek</button>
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

            <script>
            (function () {
                const btn = document.getElementById('btn-fetch-proj');
                const urlInput = document.getElementById('proj_source_link');
                const statusEl = document.getElementById('proj-status');
                if (!btn || !urlInput) return;

                async function readProj() {
                    const u = urlInput.value.trim();
                    if (!u) return;
                    statusEl.textContent = 'Sedang membaca isi link...';
                    try {
                        const res = await fetch('/admin.php?ajax=fetch_project&url=' + encodeURIComponent(u));
                        const d = await res.json();
                        if (d && d.ok) {
                            document.getElementById('proj_title_id').value = d.title_id || '';
                            document.getElementById('proj_title_en').value = d.title_en || '';
                            document.getElementById('proj_summary_id').value = d.summary_id || '';
                            document.getElementById('proj_summary_en').value = d.summary_en || '';
                            document.getElementById('proj_tech').value = d.tech_stack || '';
                            document.getElementById('proj_url').value = d.project_url || '';
                            document.getElementById('proj_repo').value = d.repo_url || '';
                            statusEl.textContent = 'Berhasil membaca link: ' + d.title_id;
                        } else {
                            statusEl.textContent = (d && d.error) ? d.error : 'Gagal membaca link.';
                        }
                    } catch (e) {
                        statusEl.textContent = 'Terjadi kesalahan saat membaca link.';
                    }
                }
                btn.addEventListener('click', readProj);
                urlInput.addEventListener('change', readProj);
            })();
            </script>

        <?php elseif ($tab === 'galeri'): ?>
            <div class="admin-grid">
                <form class="admin-form" method="POST" action="/admin.php?tab=galeri">
                    <input type="hidden" name="action" value="add_gallery">
                    <label>Kategori *</label>
                    <select name="category">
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
                    <label>URL Karya / Demo</label>
                    <input type="url" name="repo_url" placeholder="https://...">
                    <label>Teknologi</label>
                    <input type="text" name="tech_label" placeholder="PHP / Web">
                    <label>Tahun / Label Waktu</label>
                    <input type="text" name="year_label" placeholder="2026">
                    <button class="btn-primary" type="submit">Tambah ke Galeri</button>
                </form>
                <ul class="admin-list">
                    <?php foreach ($gallery as $g): ?>
                        <li class="admin-list-item">
                            <div>
                                <strong>[<?= e($g['category'] === 'upcoming' ? 'Akan Datang' : 'Sudah Selesai') ?>] <?= e($g['title_id']) ?></strong>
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

        <?php elseif ($tab === 'chat'): ?>
            <div class="admin-grid">
                <div>
                    <h3 style="font-size:16px;margin-bottom:14px;">Moderasi Pesan Chat Publik</h3>
                    <ul class="admin-list">
                        <?php foreach ($chats as $c): ?>
                            <li class="admin-list-item">
                                <div>
                                    <strong><?= e($c['user_name']) ?></strong>
                                    <?php if (!empty($c['is_pinned'])): ?>
                                        <span style="font-size:11px;font-weight:700;color:var(--accent);margin-left:6px;">&#128204; Disematkan</span>
                                    <?php endif; ?>
                                    <div style="font-size:12.5px;color:var(--muted);"><?= e($c['user_email']) ?></div>
                                    <div style="font-size:13.5px;color:var(--ink-soft);margin-top:6px;"><?= e($c['message']) ?></div>
                                </div>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <form method="POST" action="/admin.php?tab=chat">
                                        <input type="hidden" name="action" value="toggle_pin_chat">
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <input type="hidden" name="pin" value="<?= !empty($c['is_pinned']) ? '0' : '1' ?>">
                                        <button class="btn-mini" type="submit"><?= !empty($c['is_pinned']) ? 'Lepas' : 'Sematkan' ?></button>
                                    </form>
                                    <form method="POST" action="/admin.php?tab=chat">
                                        <input type="hidden" name="action" value="delete_chat">
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <button class="btn-del" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div>
                    <h3 style="font-size:16px;margin-bottom:14px;">Akun yang Diblokir (<?= count($blockedUsers) ?>)</h3>
                    <ul class="admin-list">
                        <?php if (empty($blockedUsers)): ?>
                            <li style="color:var(--muted);font-size:13.5px;">Tidak ada akun yang sedang diblokir.</li>
                        <?php else: ?>
                            <?php foreach ($blockedUsers as $bu): ?>
                                <li class="admin-list-item">
                                    <div>
                                        <strong><?= e($bu['user_name'] ?: $bu['email']) ?></strong>
                                        <div style="font-size:12.5px;color:var(--muted);"><?= e($bu['email']) ?></div>
                                    </div>
                                    <form method="POST" action="/admin.php?tab=chat">
                                        <input type="hidden" name="action" value="unblock_user">
                                        <input type="hidden" name="email" value="<?= e($bu['email']) ?>">
                                        <button class="btn-mini" type="submit">Buka Blokir</button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

        <?php elseif ($tab === 'pesan'): ?>
            <ul class="admin-list" id="admin-contacts-list">
                <?php if (empty($contacts)): ?>
                    <li style="color:var(--muted);font-size:14px;">Belum ada pesan kontak yang masuk.</li>
                <?php else: ?>
                    <?php foreach ($contacts as $c): ?>
                        <?php
                        $cid = (int) $c['id'];
                        $createdLabel = !empty($c['created_at']) ? date('d M Y H:i', strtotime((string) $c['created_at'])) : '-';
                        ?>
                        <li class="contact-item-wrap" id="contact-row-<?= $cid ?>">
                            <div class="contact-row-top">
                                <div style="min-width:0;flex:1;">
                                    <strong><?= e((string) $c['sender_name']) ?> (<?= e((string) $c['sender_email']) ?>)</strong>
                                    <div style="font-size:13.5px;color:var(--ink-soft);margin:6px 0;word-break:break-word;"><?= nl2br(e((string) $c['explanation'])) ?></div>
                                    <?php if (!empty($c['attachment_name'])): ?>
                                        <div style="font-size:12.5px;">
                                            <a href="/admin.php?ajax=download_contact&amp;id=<?= $cid ?>" target="_blank" rel="noopener noreferrer" style="color:var(--accent);font-weight:600;text-decoration:none;">
                                                Lampiran: <?= e((string) $c['attachment_name']) ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="contact-row-right">
                                    <span style="font-size:12px;color:var(--muted);white-space:nowrap;"><?= e($createdLabel) ?></span>
                                    <div class="kebab-wrap">
                                        <button class="kebab-btn" type="button" data-kebab-toggle aria-haspopup="true" aria-expanded="false" aria-label="Menu kontrol pesan">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <circle cx="12" cy="5" r="2"></circle>
                                                <circle cx="12" cy="12" r="2"></circle>
                                                <circle cx="12" cy="19" r="2"></circle>
                                            </svg>
                                        </button>
                                        <div class="kebab-menu" role="menu">
                                            <button class="kebab-item" type="button" data-close-kebab onclick="toggleContactPanel('contact-view-<?= $cid ?>')">
                                                Lihat Detail
                                            </button>
                                            <button class="kebab-item" type="button" data-close-kebab onclick="toggleContactPanel('contact-edit-<?= $cid ?>')">
                                                Edit Pesan
                                            </button>
                                            <div class="kebab-sep"></div>
                                            <form method="POST" action="/admin.php?tab=pesan" data-async-admin="1" data-confirm="Hapus pesan kontak dari <?= e((string) $c['sender_name']) ?>?">
                                                <input type="hidden" name="action" value="delete_contact">
                                                <input type="hidden" name="id" value="<?= $cid ?>">
                                                <button class="kebab-item danger" type="submit" data-close-kebab>Hapus Pesan</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Panel Lihat Detail Pesan Kontak -->
                            <div id="contact-view-<?= $cid ?>" class="contact-inline-box">
                                <div class="contact-detail-grid">
                                    <div>
                                        <span class="contact-detail-label">Nama Pengirim</span>
                                        <span><?= e((string) $c['sender_name']) ?></span>
                                    </div>
                                    <div>
                                        <span class="contact-detail-label">Email Pengirim</span>
                                        <span><?= e((string) $c['sender_email']) ?></span>
                                    </div>
                                    <div>
                                        <span class="contact-detail-label">Akun Google Login</span>
                                        <span><?= e((string) ($c['google_email'] ?? '-')) ?></span>
                                    </div>
                                    <div>
                                        <span class="contact-detail-label">Waktu Diterima</span>
                                        <span><?= e($createdLabel) ?></span>
                                    </div>
                                </div>
                                <div style="margin-bottom:12px;">
                                    <span class="contact-detail-label">Isi Pesan Lengkap</span>
                                    <div style="font-size:13.5px;color:var(--ink);line-height:1.65;white-space:pre-wrap;background:#ffffff;border:1px solid var(--line);border-radius:10px;padding:10px 12px;margin-top:4px;"><?= e((string) $c['explanation']) ?></div>
                                </div>
                                <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:space-between;align-items:center;">
                                    <div>
                                        <?php if (!empty($c['attachment_name'])): ?>
                                            <a class="btn-outline" style="padding:6px 14px;font-size:12.5px;" href="/admin.php?ajax=download_contact&amp;id=<?= $cid ?>" target="_blank" rel="noopener noreferrer">
                                                Unduh Lampiran (<?= e((string) $c['attachment_name']) ?>)
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    <button class="btn-mini" type="button" onclick="toggleContactPanel('contact-view-<?= $cid ?>')">Tutup Detail</button>
                                </div>
                            </div>

                            <!-- Form Edit Pesan Kontak -->
                            <form id="contact-edit-<?= $cid ?>" class="contact-inline-box admin-form" method="POST" action="/admin.php?tab=pesan" data-async-admin="1">
                                <input type="hidden" name="action" value="edit_contact">
                                <input type="hidden" name="id" value="<?= $cid ?>">
                                <label>Nama Pengirim *</label>
                                <input type="text" name="sender_name" value="<?= e((string) $c['sender_name']) ?>" required>
                                <label>Email Pengirim *</label>
                                <input type="email" name="sender_email" value="<?= e((string) $c['sender_email']) ?>" required>
                                <label>Isi / Penjelasan Pesan *</label>
                                <textarea name="explanation" required><?= e((string) $c['explanation']) ?></textarea>
                                <div style="display:flex;gap:8px;justify-content:flex-end;">
                                    <button class="btn-outline" style="padding:7px 16px;font-size:13px;" type="button" onclick="toggleContactPanel('contact-edit-<?= $cid ?>')">Batal</button>
                                    <button class="btn-primary" style="padding:7px 18px;font-size:13px;" type="submit">Simpan Perubahan</button>
                                </div>
                            </form>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>

            <script>
            function toggleContactPanel(id) {
                const el = document.getElementById(id);
                if (!el) return;
                const willOpen = !el.classList.contains('open');
                document.querySelectorAll('.contact-inline-box.open').forEach(box => box.classList.remove('open'));
                if (willOpen) el.classList.add('open');
            }
            (function () {
                const listEl = document.getElementById('admin-contacts-list');
                if (!listEl) return;
                listEl.addEventListener('submit', async function (ev) {
                    const form = ev.target && ev.target.closest ? ev.target.closest('form[data-async-admin]') : null;
                    if (!form) return;
                    const cMsg = form.getAttribute('data-confirm');
                    if (cMsg && !window.confirm(cMsg)) {
                        ev.preventDefault();
                        return;
                    }
                    if (!window.fetch || !window.__holoApplyHtml) return;
                    ev.preventDefault();
                    const btn = form.querySelector('button[type="submit"]');
                    if (btn) btn.disabled = true;
                    if (window.__holoClearCache) window.__holoClearCache();
                    try {
                        const res = await fetch('/admin.php?tab=pesan', {
                            method: 'POST',
                            body: new FormData(form),
                            credentials: 'same-origin'
                        });
                        const html = await res.text();
                        window.__holoApplyHtml(html, '/admin.php?tab=pesan');
                    } catch (e) {
                        form.submit();
                    }
                });
            })();
            </script>
        <?php endif; ?>
    <?php endif; ?>
</main>
<?php
render_page_end('admin');
