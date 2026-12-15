<?php
declare(strict_types=1);

/**
 * Halaman 8: Kontak - Holo
 * - Media sosial berwarna sesuai aplikasi (TikTok, Instagram, GitHub)
 * - Pengiriman pesan jasa 1-klik ke WhatsApp (6287775201580) atau Email (senimansetia2@gmail.com)
 * - Perbaikan penuh unggah lampiran (.docx, .ppt/.pptx, .xls/.xlsx) dengan tautan unduh langsung
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/supabase.php';
require_once __DIR__ . '/../includes/layout.php';

$config = require __DIR__ . '/../config/app.php';
$lang = current_lang();
$user = current_google_user();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($user === null) {
        header('Location: ' . google_login_url('/kontak.php'));
        exit;
    }

    $senderName  = trim((string) ($_POST['sender_name'] ?? ''));
    $senderEmail = trim((string) ($_POST['sender_email'] ?? ''));
    $explanation = trim((string) ($_POST['explanation'] ?? ''));
    $channel     = ($_POST['send_channel'] ?? 'whatsapp') === 'email' ? 'email' : 'whatsapp';

    if ($senderName === '' || !filter_var($senderEmail, FILTER_VALIDATE_EMAIL) || $explanation === '') {
        $error = $lang === 'en'
            ? 'Fields marked with * (Name, Email, Explanation) are required.'
            : 'Kolom bertanda * (Nama, Email, Penjelasan) wajib diisi dengan benar.';
    } else {
        $attachmentName = '';
        $attachmentPath = '';
        $attachmentUrl  = '';

        if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
            $errCode = (int) $_FILES['attachment']['error'];
            if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
                $error = $lang === 'en'
                    ? 'Attachment is too large. Maximum file size is 4 MB.'
                    : 'Ukuran file terlalu besar. Maksimal ukuran lampiran adalah 4 MB.';
            } elseif ($errCode !== UPLOAD_ERR_OK) {
                $error = $lang === 'en'
                    ? 'Failed to receive uploaded file (code ' . $errCode . ').'
                    : 'Gagal membaca file yang diunggah (kode ' . $errCode . ').';
            } else {
                $origName = basename((string) $_FILES['attachment']['name']);
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                $mimeMap = [
                    'doc'  => 'application/msword',
                    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'ppt'  => 'application/vnd.ms-powerpoint',
                    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                    'xls'  => 'application/vnd.ms-excel',
                    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ];

                if (!isset($mimeMap[$ext])) {
                    $error = $lang === 'en'
                        ? 'Allowed formats: .doc/.docx, .ppt/.pptx, and .xls/.xlsx only.'
                        : 'Format file yang diperbolehkan hanya .doc/.docx, .ppt/.pptx, dan .xls/.xlsx.';
                } else {
                    $safeName = date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
                    $up = sb_upload_storage($config['supabase']['bucket'], $safeName, $_FILES['attachment']['tmp_name'], $mimeMap[$ext]);
                    if ($up['ok']) {
                        $attachmentName = $origName;
                        $attachmentPath = $up['path'];
                        $attachmentUrl  = sb_create_signed_url($config['supabase']['bucket'], $safeName, 604800);
                    } else {
                        $error = $lang === 'en'
                            ? 'Failed to store attachment: ' . ($up['error'] ?? '')
                            : 'Gagal menyimpan file lampiran: ' . ($up['error'] ?? '');
                    }
                }
            }
        }

        if ($error === '') {
            $ins = sb_insert('contact_messages', [
                'google_email'    => $user['email'],
                'sender_name'     => $senderName,
                'sender_email'    => $senderEmail,
                'explanation'     => "[{$channel}] " . $explanation . ($attachmentUrl !== '' ? "\nFile: {$attachmentUrl}" : ''),
                'attachment_name' => $attachmentName,
                'attachment_path' => $attachmentPath,
            ]);

            if (!$ins['ok']) {
                $error = $lang === 'en'
                    ? 'Unable to save inquiry right now. Please try again.'
                    : 'Belum dapat memproses pesan saat ini. Silakan coba lagi.';
            } else {
                $briefBody = "Halo Holo,\nNama: {$senderName}\nEmail: {$senderEmail}\nKebutuhan: {$explanation}";
                if ($attachmentName !== '') {
                    $briefBody .= "\nLampiran Dokumen: {$attachmentName}";
                    if ($attachmentUrl !== '') {
                        $briefBody .= "\nUnduh File (berlaku 7 hari): {$attachmentUrl}";
                    }
                }

                if ($channel === 'email') {
                    $mailTo = (string) $config['contact_email'];
                    $mailSubject = ($lang === 'en' ? 'Project Inquiry from ' : 'Pesan Jasa dari ') . $senderName;
                    $gmailComposeUrl = 'https://mail.google.com/mail/?view=cm&fs=1'
                        . '&to=' . rawurlencode($mailTo)
                        . '&su=' . rawurlencode($mailSubject)
                        . '&body=' . rawurlencode($briefBody);
                    header('Location: ' . $gmailComposeUrl);
                    exit;
                } else {
                    $waNumber = preg_replace('/[^0-9]/', '', (string) $config['whatsapp_number']);
                    $waUrl = 'https://wa.me/' . $waNumber . '?text=' . rawurlencode($briefBody);
                    header('Location: ' . $waUrl);
                    exit;
                }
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

    .wa-form { max-width: 640px; }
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
    .form-field input[type="file"] {
        width: 100%;
        max-width: 100%;
        font-size: 13.5px;
    }
    .form-field textarea { min-height: 120px; resize: vertical; }

    .send-options {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 8px;
    }
    .btn-wa {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 11px 22px;
        border: none;
        border-radius: 999px;
        background-color: #16a34a;
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 0.15s ease, transform 0.15s ease;
    }
    .btn-wa:hover { background-color: #15803d; transform: translateY(-1px); }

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

    @media (max-width: 520px) {
        .send-options { flex-direction: column; }
        .send-options .btn-wa,
        .send-options .btn-primary { width: 100%; justify-content: center; }
        .social-strip { gap: 10px; }
    }
</style>

<main class="page-container">
    <div class="page-head">
        <span class="page-kicker"><?= e(t('contact_kicker')) ?></span>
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
                <a class="social-icon-item" href="<?= e($config['socials']['tiktok']) ?>" target="_blank" rel="noopener noreferrer">
                    <span class="social-badge badge-tiktok" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1v-3.5a6.37 6.37 0 0 0-.79-.05A6.34 6.34 0 0 0 3.15 15a6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.34-6.34V8.87a8.28 8.28 0 0 0 4.76 1.5V6.92a4.83 4.83 0 0 1-1-.23z"/>
                        </svg>
                    </span>
                    <span>TikTok</span>
                </a>

                <a class="social-icon-item" href="<?= e($config['socials']['instagram']) ?>" target="_blank" rel="noopener noreferrer">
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
                        <input id="sender_name" type="text" name="sender_name" value="<?= e((string) ($_POST['sender_name'] ?? $user['name'])) ?>" required>
                    </div>

                    <div class="form-field">
                        <label for="sender_email"><?= e(t('contact_email')) ?> <span class="req">*</span></label>
                        <input id="sender_email" type="email" name="sender_email" value="<?= e((string) ($_POST['sender_email'] ?? $user['email'])) ?>" required>
                    </div>

                    <div class="form-field">
                        <label for="explanation"><?= e(t('contact_explain')) ?> <span class="req">*</span></label>
                        <textarea id="explanation" name="explanation" placeholder="<?= e($lang === 'en' ? 'Tell me about your timeline, goals, or technical needs...' : 'Jelaskan kebutuhan proyek, estimasi waktu, atau hal yang ingin didiskusikan...') ?>" required><?= e((string) ($_POST['explanation'] ?? '')) ?></textarea>
                    </div>

                    <div class="form-field">
                        <label for="attachment"><?= e(t('contact_file')) ?></label>
                        <input id="attachment" type="file" name="attachment" accept=".doc,.docx,.ppt,.pptx,.xls,.xlsx">
                    </div>

                    <div class="send-options">
                        <button class="btn-wa" type="submit" name="send_channel" value="whatsapp">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12.03 2a9.97 9.97 0 0 0-8.46 15.27L2 22l4.87-1.54A9.97 9.97 0 1 0 12.03 2zm5.79 14.12c-.24.69-1.42 1.31-1.97 1.39-.51.07-1.15.1-1.86-.12-.43-.14-.98-.32-1.69-.63-2.98-1.29-4.93-4.29-5.08-4.49-.15-.2-1.21-1.61-1.21-3.07 0-1.46.76-2.18 1.03-2.48.27-.3.59-.38.79-.38h.57c.18 0 .43-.07.67.51.25.6.85 2.07.92 2.22.07.15.12.33.02.53-.1.2-.15.33-.3.51-.15.18-.32.4-.45.54-.15.15-.31.32-.13.62.18.3.8 1.32 1.72 2.14 1.18 1.05 2.18 1.38 2.49 1.53.3.15.48.13.66-.07.18-.2.76-.89.96-1.19.2-.3.4-.25.67-.15.28.1 1.75.83 2.05.98.3.15.5.22.57.35.07.13.07.74-.17 1.43z"/>
                            </svg>
                            <span><?= e(t('contact_send_wa')) ?></span>
                        </button>

                        <button class="btn-primary" type="submit" name="send_channel" value="email">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                            <span><?= e(t('contact_send_email')) ?></span>
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php
render_page_end('kontak');
