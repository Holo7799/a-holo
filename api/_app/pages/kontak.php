<?php
declare(strict_types=1);

/**
 * Halaman 8: Kontak - Holo
 * Ikon warna-warni TikTok, Instagram, GitHub + Form Chat Langsung ke WhatsApp (Wajib Login Google)
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/supabase.php';
require_once __DIR__ . '/../includes/layout.php';

$config = require __DIR__ . '/../config/app.php';
$lang = current_lang();
$user = current_google_user();

$error = '';
$submittedData = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($user === null) {
        header('Location: ' . google_login_url('/kontak.php'));
        exit;
    }

    $senderName  = trim((string) ($_POST['sender_name'] ?? ''));
    $senderEmail = trim((string) ($_POST['sender_email'] ?? ''));
    $explanation = trim((string) ($_POST['explanation'] ?? ''));

    if ($senderName === '' || !filter_var($senderEmail, FILTER_VALIDATE_EMAIL) || $explanation === '') {
        $error = $lang === 'en'
            ? 'Fields marked with * (Name, Email, Explanation) are required.'
            : 'Kolom bertanda * (Nama, Email, Penjelasan) wajib diisi dengan benar.';
    } else {
        $attachmentName = '';
        $attachmentPath = '';

        if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['attachment']['error'] !== UPLOAD_ERR_OK) {
                $error = $lang === 'en' ? 'File upload failed.' : 'Gagal mengunggah file lampiran.';
            } else {
                $origName = basename((string) $_FILES['attachment']['name']);
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                $allowedExt = ['doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx'];

                if (!in_array($ext, $allowedExt, true)) {
                    $error = $lang === 'en'
                        ? 'Allowed formats: .docx, .ppt/.pptx, and .xls/.xlsx only.'
                        : 'Format file yang diperbolehkan hanya .docx, .ppt/.pptx, dan .xls/.xlsx.';
                } else {
                    $safeName = date('Ymd_His') . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
                    $mime = mime_content_type($_FILES['attachment']['tmp_name']) ?: 'application/octet-stream';
                    $up = sb_upload_storage($config['supabase']['bucket'], $safeName, $_FILES['attachment']['tmp_name'], $mime);
                    if ($up['ok']) {
                        $attachmentName = $origName;
                        $attachmentPath = $up['path'];
                    } else {
                        $error = $lang === 'en'
                            ? 'Failed to upload file to Supabase Storage.'
                            : 'Gagal mengunggah lampiran ke Supabase Storage.';
                    }
                }
            }
        }

        if ($error === '') {
            $ins = sb_insert('contact_messages', [
                'google_email'    => $user['email'],
                'sender_name'     => $senderName,
                'sender_email'    => $senderEmail,
                'explanation'     => $explanation,
                'attachment_name' => $attachmentName,
                'attachment_path' => $attachmentPath,
            ]);

            if (!$ins['ok']) {
                $error = $lang === 'en'
                    ? 'Unable to save contact message: ' . ($ins['error'] ?? 'Supabase error')
                    : 'Gagal menyimpan pesan ke Supabase: ' . ($ins['error'] ?? 'Error');
            } else {
                $waText = "Halo Holo,\nNama: {$senderName}\nEmail: {$senderEmail}\nPenjelasan: {$explanation}"
                    . ($attachmentName !== '' ? "\nLampiran: {$attachmentName}" : '');
                $waNumber = preg_replace('/[^0-9]/', '', (string) $config['whatsapp_number']);
                $waLink = $waNumber !== '' ? ('https://wa.me/' . $waNumber . '?text=' . rawurlencode($waText)) : '';

                $submittedData = [
                    'name'       => $senderName,
                    'email'      => $senderEmail,
                    'attachment' => $attachmentName,
                    'wa_link'    => $waLink,
                ];
            }
        }
    }
}

render_page_start('kontak');
?>
<style>
    .social-strip { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; }
    .social-icon-item {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        padding: 10px 18px 10px 10px;
        border: 1px solid var(--line);
        border-radius: 999px;
        text-decoration: none;
        color: var(--ink);
        font-size: 14.5px;
        font-weight: 600;
        background-color: #ffffff;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .social-icon-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.08);
    }
    .social-badge {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
    }
    .badge-tiktok {
        background-color: #010101;
        box-shadow: -2px -1px 0 #25F4EE, 2px 1px 0 #FE2C55;
    }
    .badge-ig {
        background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285AEB 90%);
    }
    .badge-github { background-color: #181717; }

    .wa-form { max-width: 620px; }
    .form-field { margin-bottom: 18px; }
    .form-field label { display: block; font-size: 13.5px; font-weight: 600; color: var(--ink); margin-bottom: 7px; }
    .req { color: #dc2626; }
    .form-field input[type="text"],
    .form-field input[type="email"],
    .form-field textarea {
        width: 100%;
        padding: 11px 14px;
        border: 1px solid var(--line);
        border-radius: 10px;
        font-family: inherit;
        font-size: 14.5px;
        color: var(--ink);
        outline: none;
    }
    .form-field input:focus,
    .form-field textarea:focus { border-color: var(--ink); }
    .form-field textarea { min-height: 115px; resize: vertical; }

    .login-gate {
        padding: 24px 26px;
        border: 1px dashed var(--line);
        border-radius: 14px;
        background-color: var(--surface);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }
    .login-gate p { font-size: 14px; color: var(--ink-soft); max-width: 480px; line-height: 1.65; }
</style>

<main class="page-container">
    <div class="page-head">
        <span class="page-kicker"><?= e(t('nav_kontak')) ?> &middot; Holo</span>
        <h1 class="page-title"><?= e(t('contact_title')) ?></h1>
        <p class="page-subtitle"><?= e(t('contact_sub')) ?></p>
    </div>

    <section class="section-row">
        <div class="section-label">
            <span class="section-num">01</span>
            <h2 class="section-title"><?= e(t('contact_social')) ?></h2>
        </div>
        <div class="section-body">
            <div class="social-strip">
                <a class="social-icon-item" href="<?= !empty($config['socials']['tiktok']) ? e($config['socials']['tiktok']) : '#tiktok' ?>"<?= !empty($config['socials']['tiktok']) ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                    <span class="social-badge badge-tiktok" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1v-3.5a6.37 6.37 0 0 0-.79-.05A6.34 6.34 0 0 0 3.15 15a6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.34-6.34V8.87a8.28 8.28 0 0 0 4.76 1.5V6.92a4.83 4.83 0 0 1-1-.23z"/>
                        </svg>
                    </span>
                    <span>TikTok</span>
                </a>

                <a class="social-icon-item" href="<?= !empty($config['socials']['instagram']) ? e($config['socials']['instagram']) : '#instagram' ?>"<?= !empty($config['socials']['instagram']) ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                    <span class="social-badge badge-ig" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                            <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                        </svg>
                    </span>
                    <span>Instagram</span>
                </a>

                <a class="social-icon-item" href="<?= e($config['socials']['github']) ?>" target="_blank" rel="noopener noreferrer">
                    <span class="social-badge badge-github" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 0C5.37 0 0 5.37 0 12c0 5.3 3.44 9.8 8.21 11.39.6.11.82-.26.82-.58v-2.03c-3.34.73-4.04-1.61-4.04-1.61-.55-1.39-1.34-1.76-1.34-1.76-1.09-.75.08-.73.08-.73 1.21.08 1.85 1.24 1.85 1.24 1.07 1.84 2.81 1.31 3.5 1 .11-.78.42-1.31.76-1.61-2.67-.3-5.47-1.33-5.47-5.93 0-1.31.47-2.38 1.24-3.22-.12-.3-.54-1.52.12-3.18 0 0 1.01-.32 3.3 1.23a11.5 11.5 0 0 1 6 0c2.29-1.55 3.3-1.23 3.3-1.23.66 1.66.24 2.88.12 3.18.77.84 1.24 1.91 1.24 3.22 0 4.61-2.8 5.63-5.48 5.92.43.37.81 1.1.81 2.22v3.29c0 .32.22.7.82.58C20.56 21.8 24 17.3 24 12c0-6.63-5.37-12-12-12z"/>
                        </svg>
                    </span>
                    <span>GitHub</span>
                </a>
            </div>
        </div>
    </section>

    <section class="section-row">
        <div class="section-label">
            <span class="section-num">02</span>
            <h2 class="section-title"><?= e(t('contact_wa_title')) ?></h2>
        </div>
        <div class="section-body">
            <?php if ($error !== ''): ?>
                <div class="alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($submittedData !== null): ?>
                <div class="alert-success">
                    <strong><?= e($lang === 'en' ? 'Message saved to Supabase!' : 'Data pesan tersimpan di Supabase!') ?></strong><br>
                    <?= e($lang === 'en' ? 'Sender:' : 'Pengirim:') ?> <?= e($submittedData['name']) ?> (<?= e($submittedData['email']) ?>)
                    <?php if ($submittedData['attachment'] !== ''): ?>
                        <br><?= e($lang === 'en' ? 'Attachment:' : 'Lampiran:') ?> <?= e($submittedData['attachment']) ?>
                    <?php endif; ?>
                    <br><br>
                    <?php if ($submittedData['wa_link'] !== ''): ?>
                        <a class="btn-primary" href="<?= e($submittedData['wa_link']) ?>" target="_blank" rel="noopener noreferrer">
                            <?= e($lang === 'en' ? 'Open WhatsApp Chat' : 'Lanjut ke WhatsApp') ?>
                        </a>
                    <?php else: ?>
                        <span style="font-size:13px;">
                            <?= e($lang === 'en'
                                ? 'WhatsApp number is currently kept empty (WHATSAPP_NUMBER env). Once added, this will open WhatsApp directly.'
                                : 'Nomor WhatsApp saat ini sengaja dikosongkan. Setelah diisi di environment variable WHATSAPP_NUMBER, tombol akan langsung menuju WhatsApp.') ?>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($user === null): ?>
                <div class="login-gate">
                    <p><?= e(t('contact_wa_login')) ?></p>
                    <a class="btn-primary" href="<?= e(google_login_url('/kontak.php')) ?>">
                        <?= e(t('login_google')) ?>
                    </a>
                </div>
            <?php else: ?>
                <form class="wa-form" method="POST" action="/kontak.php" enctype="multipart/form-data">
                    <div class="form-field">
                        <label for="sender_name"><?= e(t('contact_name')) ?> <span class="req">*</span></label>
                        <input id="sender_name" type="text" name="sender_name" value="<?= e($user['name']) ?>" required>
                    </div>

                    <div class="form-field">
                        <label for="sender_email"><?= e(t('contact_email')) ?> <span class="req">*</span></label>
                        <input id="sender_email" type="email" name="sender_email" value="<?= e($user['email']) ?>" required>
                    </div>

                    <div class="form-field">
                        <label for="explanation"><?= e(t('contact_explain')) ?> <span class="req">*</span></label>
                        <textarea id="explanation" name="explanation" required></textarea>
                    </div>

                    <div class="form-field">
                        <label for="attachment"><?= e(t('contact_file')) ?></label>
                        <input id="attachment" type="file" name="attachment" accept=".doc,.docx,.ppt,.pptx,.xls,.xlsx">
                    </div>

                    <button class="btn-primary" type="submit"><?= e(t('contact_submit')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php
render_page_end('kontak');
