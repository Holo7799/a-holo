<?php
declare(strict_types=1);

/**
 * Halaman 8: Kontak - Holo
 * - Media sosial berwarna sesuai aplikasi (TikTok, Instagram, GitHub)
 * - Pengiriman pesan jasa 1-klik ke WhatsApp (6287775201580) atau Email (senimansetia2@gmail.com)
 * - Upload lampiran langsung dari browser ke Supabase Storage (PDF, DOCX, PNG, JPEG, JPG hingga 25 MB)
 *   agar terbebas dari batas payload serverless Vercel (413 FUNCTION_PAYLOAD_TOO_LARGE).
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/supabase.php';
require_once __DIR__ . '/../includes/layout.php';

$config = require __DIR__ . '/../config/app.php';
$lang = current_lang();
$user = current_google_user();

const HOLO_CONTACT_MAX_BYTES = 26214400; // 25 MB

function contact_allowed_mimes(): array
{
    return [
        'pdf'  => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'png'  => 'image/png',
        'jpeg' => 'image/jpeg',
        'jpg'  => 'image/jpeg',
    ];
}

function contact_user_prefix(string $email): string
{
    return 'u_' . substr(hash('sha256', mb_strtolower(trim($email), 'UTF-8')), 0, 12);
}

function contact_build_channel_urls(array $config, string $lang, string $senderName, string $senderEmail, string $explanation, string $attachmentName, string $attachmentUrl): array
{
    $briefBody = "Halo Holo,\nNama: {$senderName}\nEmail: {$senderEmail}\nKebutuhan: {$explanation}";
    if ($attachmentName !== '') {
        $briefBody .= "\nLampiran File: {$attachmentName}";
        if ($attachmentUrl !== '') {
            $briefBody .= "\nUnduh File (berlaku 7 hari): {$attachmentUrl}";
        }
    }

    $mailTo = (string) $config['contact_email'];
    $mailSubject = ($lang === 'en' ? 'Project Inquiry from ' : 'Pesan Jasa dari ') . $senderName;

    $mailtoUrl = 'mailto:' . rawurlencode($mailTo)
        . '?subject=' . rawurlencode($mailSubject)
        . '&body=' . rawurlencode($briefBody);

    $gmailUrl = 'https://mail.google.com/mail/?view=cm&fs=1'
        . '&to=' . rawurlencode($mailTo)
        . '&su=' . rawurlencode($mailSubject)
        . '&body=' . rawurlencode($briefBody);

    $waNumber = preg_replace('/[^0-9]/', '', (string) $config['whatsapp_number']);
    $waUrl = 'https://wa.me/' . $waNumber . '?text=' . rawurlencode($briefBody);

    return [
        'whatsapp' => $waUrl,
        'gmail'    => $gmailUrl,
        'mailto'   => $mailtoUrl,
    ];
}

// Endpoint AJAX: 1) Minta Signed Upload URL langsung ke Supabase, 2) Simpan inquiry & dapatkan URL redirect
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json; charset=UTF-8');
    $ajaxType = (string) $_GET['ajax'];

    if ($user === null) {
        http_response_code(401);
        echo json_encode([
            'ok'       => false,
            'error'    => $lang === 'en' ? 'Please sign in with Google first.' : 'Silakan masuk dengan Google terlebih dahulu.',
            'loginUrl' => google_login_url('/kontak.php'),
        ], JSON_UNESCAPED_SLASHES);
        exit;
    }

    $allowed = contact_allowed_mimes();
    $bucket = (string) $config['supabase']['bucket'];
    $userPrefix = contact_user_prefix((string) $user['email']);

    if ($ajaxType === 'sign_upload' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $rawJson = file_get_contents('php://input');
        $input = is_string($rawJson) && $rawJson !== '' ? (json_decode($rawJson, true) ?: $_POST) : $_POST;

        $origName = basename(trim((string) ($input['filename'] ?? '')));
        $fileSize = (int) ($input['size'] ?? 0);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if ($origName === '' || !isset($allowed[$ext])) {
            http_response_code(400);
            echo json_encode([
                'ok'    => false,
                'error' => $lang === 'en'
                    ? 'Allowed formats only: PDF, DOCX, PNG, JPEG, JPG.'
                    : 'Format file yang diperbolehkan hanya PDF, DOCX, PNG, JPEG, dan JPG.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($fileSize <= 0 || $fileSize > HOLO_CONTACT_MAX_BYTES) {
            http_response_code(400);
            echo json_encode([
                'ok'    => false,
                'error' => $lang === 'en'
                    ? 'File must be between 1 byte and 25 MB.'
                    : 'Ukuran file harus lebih dari 0 dan maksimal 25 MB.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $safeBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName) ?: ('file.' . $ext);
        $objectPath = $userPrefix . '/' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '_' . $safeBase;
        $signed = sb_create_signed_upload_url($bucket, $objectPath);

        if (!$signed['ok']) {
            http_response_code(500);
            echo json_encode([
                'ok'    => false,
                'error' => ($lang === 'en' ? 'Unable to prepare upload: ' : 'Gagal menyiapkan upload: ') . ($signed['error'] ?? ''),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode([
            'ok'              => true,
            'signedUploadUrl' => $signed['signed_url'],
            'objectPath'      => $signed['object_path'],
            'storagePath'     => $signed['path'],
            'mimeType'        => $allowed[$ext],
            'cleanName'       => $origName,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($ajaxType === 'submit_inquiry' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $rawJson = file_get_contents('php://input');
        $input = is_string($rawJson) && $rawJson !== '' ? (json_decode($rawJson, true) ?: $_POST) : $_POST;

        $senderName  = trim((string) ($input['sender_name'] ?? ''));
        $senderEmail = trim((string) ($input['sender_email'] ?? ''));
        $explanation = trim((string) ($input['explanation'] ?? ''));
        $channel     = ($input['send_channel'] ?? 'whatsapp') === 'email' ? 'email' : 'whatsapp';
        $uploadedName = basename(trim((string) ($input['uploaded_name'] ?? '')));
        $uploadedPath = ltrim(trim((string) ($input['uploaded_path'] ?? '')), '/');

        if ($senderName === '' || !filter_var($senderEmail, FILTER_VALIDATE_EMAIL) || $explanation === '') {
            http_response_code(400);
            echo json_encode([
                'ok'    => false,
                'error' => $lang === 'en'
                    ? 'Fields marked with * (Name, Email, Explanation) are required.'
                    : 'Kolom bertanda * (Nama, Email, Penjelasan) wajib diisi dengan benar.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $attachmentName = '';
        $attachmentPath = '';
        $attachmentUrl  = '';

        if ($uploadedPath !== '') {
            $ext = strtolower(pathinfo($uploadedPath, PATHINFO_EXTENSION));
            if (!str_starts_with($uploadedPath, $userPrefix . '/') || !isset($allowed[$ext]) || str_contains($uploadedPath, '..')) {
                http_response_code(400);
                echo json_encode([
                    'ok'    => false,
                    'error' => $lang === 'en' ? 'Invalid uploaded file reference.' : 'Referensi file lampiran tidak valid.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $attachmentUrl = sb_create_signed_url($bucket, $uploadedPath, 604800);
            if ($attachmentUrl === '') {
                http_response_code(400);
                echo json_encode([
                    'ok'    => false,
                    'error' => $lang === 'en'
                        ? 'Uploaded file was not found in storage. Please attach and send again.'
                        : 'File yang diunggah belum masuk ke penyimpanan. Silakan pilih file lalu kirim ulang.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $attachmentName = $uploadedName !== '' ? $uploadedName : basename($uploadedPath);
            $attachmentPath = $bucket . '/' . $uploadedPath;
        }

        $ins = sb_insert('contact_messages', [
            'google_email'    => $user['email'],
            'sender_name'     => $senderName,
            'sender_email'    => $senderEmail,
            'explanation'     => "[{$channel}] " . $explanation . ($attachmentUrl !== '' ? "\nFile: {$attachmentUrl}" : ''),
            'attachment_name' => $attachmentName,
            'attachment_path' => $attachmentPath,
        ]);

        if (!$ins['ok']) {
            http_response_code(500);
            echo json_encode([
                'ok'    => false,
                'error' => $lang === 'en'
                    ? 'Unable to save inquiry right now. Please try again.'
                    : 'Belum dapat memproses pesan saat ini. Silakan coba lagi.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $urls = contact_build_channel_urls($config, $lang, $senderName, $senderEmail, $explanation, $attachmentName, $attachmentUrl);
        echo json_encode([
            'ok'             => true,
            'channel'        => $channel,
            'whatsappUrl'    => $urls['whatsapp'],
            'gmailUrl'       => $urls['gmail'],
            'mailtoUrl'      => $urls['mailto'],
            'attachmentName' => $attachmentName,
            'attachmentUrl'  => $attachmentUrl,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Aksi tidak dikenal.']);
    exit;
}

$error = '';

// Fallback POST standar (jika browser tanpa JS) tetap mendukung [pdf, docx, png, jpeg, jpg]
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
        $allowed = contact_allowed_mimes();

        if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
            $errCode = (int) $_FILES['attachment']['error'];
            if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
                $error = $lang === 'en'
                    ? 'Attachment is too large for direct form upload.'
                    : 'Ukuran file terlalu besar untuk unggahan langsung.';
            } elseif ($errCode !== UPLOAD_ERR_OK) {
                $error = $lang === 'en'
                    ? 'Failed to receive uploaded file (code ' . $errCode . ').'
                    : 'Gagal membaca file yang diunggah (kode ' . $errCode . ').';
            } else {
                $origName = basename((string) $_FILES['attachment']['name']);
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

                if (!isset($allowed[$ext])) {
                    $error = $lang === 'en'
                        ? 'Allowed formats only: PDF, DOCX, PNG, JPEG, JPG.'
                        : 'Format file yang diperbolehkan hanya PDF, DOCX, PNG, JPEG, dan JPG.';
                } else {
                    $userPrefix = contact_user_prefix((string) $user['email']);
                    $safeName = $userPrefix . '/' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
                    $up = sb_upload_storage($config['supabase']['bucket'], $safeName, $_FILES['attachment']['tmp_name'], $allowed[$ext]);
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
                $urls = contact_build_channel_urls($config, $lang, $senderName, $senderEmail, $explanation, $attachmentName, $attachmentUrl);
                header('Location: ' . ($channel === 'email' ? $urls['gmail'] : $urls['whatsapp']));
                exit;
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

    .file-note {
        margin-top: 6px;
        font-size: 12px;
        color: var(--muted);
    }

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
    .btn-wa:disabled,
    .btn-primary:disabled {
        opacity: 0.65;
        cursor: wait;
        transform: none;
    }

    .contact-status-box {
        display: none;
        margin-bottom: 18px;
        padding: 13px 16px;
        border-radius: 12px;
        font-size: 13.5px;
        line-height: 1.55;
    }
    .contact-status-box.open { display: block; }
    .contact-status-box.info {
        background-color: var(--accent-soft);
        border: 1px solid #bfdbfe;
        color: #1e40af;
    }
    .contact-status-box.err {
        background-color: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
    }
    .contact-status-box.ok {
        background-color: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
    }
    .upload-progress-track {
        height: 6px;
        border-radius: 999px;
        background-color: rgba(37, 99, 235, 0.15);
        overflow: hidden;
        margin-top: 8px;
        display: none;
    }
    .upload-progress-bar {
        height: 100%;
        width: 0%;
        background-color: var(--accent);
        transition: width 0.12s linear;
    }
    .fallback-links {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 10px;
    }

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

            <div id="contact-status-box" class="contact-status-box" role="status" aria-live="polite">
                <div id="contact-status-text"></div>
                <div id="upload-progress-track" class="upload-progress-track">
                    <div id="upload-progress-bar" class="upload-progress-bar"></div>
                </div>
                <div id="contact-fallback-links" class="fallback-links" style="display:none;"></div>
            </div>

            <?php if ($user === null): ?>
                <div class="login-gate">
                    <p><?= e(t('contact_wa_login')) ?></p>
                    <a class="btn-primary" href="<?= e(google_login_url('/kontak.php')) ?>">
                        <?= e(t('login_google')) ?>
                    </a>
                </div>
            <?php else: ?>
                <form id="holo-contact-form" class="wa-form" method="POST" action="/kontak.php" enctype="multipart/form-data">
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
                        <input id="attachment" type="file" name="attachment" accept=".pdf,.docx,.png,.jpeg,.jpg,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,image/png,image/jpeg">
                        <div class="file-note" id="file-picked-note">
                            <?= e($lang === 'en' ? 'Accepted formats: PDF, DOCX, PNG, JPEG, JPG (max 25 MB).' : 'Hanya menerima format: PDF, DOCX, PNG, JPEG, JPG (maks. 25 MB).') ?>
                        </div>
                    </div>

                    <div class="send-options">
                        <button class="btn-wa" type="submit" name="send_channel" value="whatsapp" data-channel="whatsapp">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12.03 2a9.97 9.97 0 0 0-8.46 15.27L2 22l4.87-1.54A9.97 9.97 0 1 0 12.03 2zm5.79 14.12c-.24.69-1.42 1.31-1.97 1.39-.51.07-1.15.1-1.86-.12-.43-.14-.98-.32-1.69-.63-2.98-1.29-4.93-4.29-5.08-4.49-.15-.2-1.21-1.61-1.21-3.07 0-1.46.76-2.18 1.03-2.48.27-.3.59-.38.79-.38h.57c.18 0 .43-.07.67.51.25.6.85 2.07.92 2.22.07.15.12.33.02.53-.1.2-.15.33-.3.51-.15.18-.32.4-.45.54-.15.15-.31.32-.13.62.18.3.8 1.32 1.72 2.14 1.18 1.05 2.18 1.38 2.49 1.53.3.15.48.13.66-.07.18-.2.76-.89.96-1.19.2-.3.4-.25.67-.15.28.1 1.75.83 2.05.98.3.15.5.22.57.35.07.13.07.74-.17 1.43z"/>
                            </svg>
                            <span><?= e(t('contact_send_wa')) ?></span>
                        </button>

                        <button class="btn-primary" type="submit" name="send_channel" value="email" data-channel="email">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                            <span><?= e(t('contact_send_email')) ?></span>
                        </button>
                    </div>
                </form>

                <script>
                (function () {
                    const ALLOWED_EXTS = ['pdf', 'docx', 'png', 'jpeg', 'jpg'];
                    const MAX_BYTES = <?= HOLO_CONTACT_MAX_BYTES ?>;
                    const isEn = <?= json_encode($lang === 'en') ?>;

                    const form = document.getElementById('holo-contact-form');
                    const fileInput = document.getElementById('attachment');
                    const fileNote = document.getElementById('file-picked-note');
                    const statusBox = document.getElementById('contact-status-box');
                    const statusText = document.getElementById('contact-status-text');
                    const progTrack = document.getElementById('upload-progress-track');
                    const progBar = document.getElementById('upload-progress-bar');
                    const fallbackEl = document.getElementById('contact-fallback-links');
                    if (!form) return;

                    let activeChannel = 'whatsapp';
                    form.querySelectorAll('button[data-channel]').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            activeChannel = btn.getAttribute('data-channel') || 'whatsapp';
                        });
                    });

                    function setStatus(type, msg, showProgress, progressPct) {
                        statusBox.className = 'contact-status-box open ' + type;
                        statusText.textContent = msg;
                        progTrack.style.display = showProgress ? 'block' : 'none';
                        if (typeof progressPct === 'number') {
                            progBar.style.width = Math.max(0, Math.min(100, progressPct)) + '%';
                        }
                        if (type !== 'ok') {
                            fallbackEl.style.display = 'none';
                            fallbackEl.innerHTML = '';
                        }
                    }

                    function validateFile(file) {
                        if (!file) return null;
                        const name = file.name || '';
                        const dotIdx = name.lastIndexOf('.');
                        const ext = dotIdx >= 0 ? name.slice(dotIdx + 1).toLowerCase() : '';
                        if (!ALLOWED_EXTS.includes(ext)) {
                            return isEn
                                ? 'Only PDF, DOCX, PNG, JPEG, and JPG files are allowed.'
                                : 'Format file tidak didukung. Hanya boleh PDF, DOCX, PNG, JPEG, atau JPG.';
                        }
                        if (file.size <= 0 || file.size > MAX_BYTES) {
                            return isEn
                                ? 'File size must be under 25 MB.'
                                : 'Ukuran file harus kurang dari 25 MB.';
                        }
                        return null;
                    }

                    if (fileInput) {
                        fileInput.addEventListener('change', function () {
                            const f = fileInput.files && fileInput.files[0];
                            if (!f) {
                                fileNote.textContent = isEn
                                    ? 'Accepted formats: PDF, DOCX, PNG, JPEG, JPG (max 25 MB).'
                                    : 'Hanya menerima format: PDF, DOCX, PNG, JPEG, JPG (maks. 25 MB).';
                                return;
                            }
                            const err = validateFile(f);
                            if (err) {
                                setStatus('err', err, false, 0);
                                fileInput.value = '';
                                return;
                            }
                            const mb = (f.size / (1024 * 1024)).toFixed(2);
                            fileNote.textContent = (isEn ? 'Selected: ' : 'File siap diunggah: ') + f.name + ' (' + mb + ' MB)';
                            statusBox.className = 'contact-status-box';
                        });
                    }

                    function uploadDirectToSupabase(signedUrl, file, mimeType) {
                        return new Promise(function (resolve, reject) {
                            const xhr = new XMLHttpRequest();
                            xhr.open('PUT', signedUrl, true);
                            xhr.setRequestHeader('Content-Type', mimeType);
                            xhr.upload.onprogress = function (e) {
                                if (e.lengthComputable) {
                                    const pct = Math.round((e.loaded / e.total) * 100);
                                    setStatus('info', (isEn ? 'Uploading attachment... ' : 'Mengunggah lampiran... ') + pct + '%', true, pct);
                                }
                            };
                            xhr.onload = function () {
                                if (xhr.status >= 200 && xhr.status < 300) {
                                    resolve();
                                } else {
                                    reject(new Error((isEn ? 'Storage upload failed HTTP ' : 'Upload ke penyimpanan gagal HTTP ') + xhr.status));
                                }
                            };
                            xhr.onerror = function () {
                                reject(new Error(isEn ? 'Network error while uploading file.' : 'Koneksi terputus saat mengunggah file.'));
                            };
                            xhr.send(file);
                        });
                    }

                    form.addEventListener('submit', async function (ev) {
                        ev.preventDefault();

                        const submitter = ev.submitter;
                        const channel = (submitter && submitter.getAttribute('data-channel')) || activeChannel || 'whatsapp';
                        const senderName = (form.querySelector('[name="sender_name"]').value || '').trim();
                        const senderEmail = (form.querySelector('[name="sender_email"]').value || '').trim();
                        const explanation = (form.querySelector('[name="explanation"]').value || '').trim();
                        const file = fileInput && fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;

                        if (!senderName || !senderEmail || !explanation) {
                            setStatus('err', isEn ? 'Please fill all required fields (*).' : 'Mohon lengkapi semua kolom bertanda *.', false, 0);
                            return;
                        }

                        const fileErr = validateFile(file);
                        if (fileErr) {
                            setStatus('err', fileErr, false, 0);
                            return;
                        }

                        const buttons = form.querySelectorAll('button[type="submit"]');
                        buttons.forEach(function (b) { b.disabled = true; });

                        let uploadedName = '';
                        let uploadedPath = '';

                        try {
                            if (file) {
                                setStatus('info', isEn ? 'Preparing secure upload...' : 'Menyiapkan pengunggahan file...', true, 5);
                                const signRes = await fetch('/kontak.php?ajax=sign_upload', {
                                    method: 'POST',
                                    credentials: 'same-origin',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({ filename: file.name, size: file.size })
                                });
                                const signData = await signRes.json();
                                if (signRes.status === 401 && signData.loginUrl) {
                                    window.location.href = signData.loginUrl;
                                    return;
                                }
                                if (!signRes.ok || !signData.ok) {
                                    throw new Error(signData.error || 'Gagal menyiapkan upload.');
                                }

                                await uploadDirectToSupabase(signData.signedUploadUrl, file, signData.mimeType);
                                uploadedName = signData.cleanName || file.name;
                                uploadedPath = signData.objectPath;
                            }

                            setStatus('info', isEn ? 'Sending inquiry...' : 'Menyimpan & menyiapkan pengiriman...', false, 100);
                            const submitRes = await fetch('/kontak.php?ajax=submit_inquiry', {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    sender_name: senderName,
                                    sender_email: senderEmail,
                                    explanation: explanation,
                                    send_channel: channel,
                                    uploaded_name: uploadedName,
                                    uploaded_path: uploadedPath
                                })
                            });
                            const submitData = await submitRes.json();
                            if (submitRes.status === 401 && submitData.loginUrl) {
                                window.location.href = submitData.loginUrl;
                                return;
                            }
                            if (!submitRes.ok || !submitData.ok) {
                                throw new Error(submitData.error || 'Gagal mengirim pesan.');
                            }

                            const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
                            const targetUrl = channel === 'email'
                                ? (isMobile ? submitData.mailtoUrl : submitData.gmailUrl)
                                : submitData.whatsappUrl;

                            setStatus('ok', isEn
                                ? 'Saved! Opening ' + (channel === 'email' ? 'Email' : 'WhatsApp') + '...'
                                : 'Pesan & lampiran berhasil disiapkan! Membuka ' + (channel === 'email' ? 'Email' : 'WhatsApp') + '...', false, 100);

                            fallbackEl.innerHTML = '';
                            if (channel === 'email') {
                                const aApp = document.createElement('a');
                                aApp.className = 'btn-primary';
                                aApp.style.cssText = 'padding:7px 14px;font-size:12.5px;';
                                aApp.href = submitData.mailtoUrl;
                                aApp.textContent = isEn ? 'Open Email App' : 'Buka Aplikasi Email';
                                const aWeb = document.createElement('a');
                                aWeb.className = 'btn-outline';
                                aWeb.style.cssText = 'padding:7px 14px;font-size:12.5px;';
                                aWeb.href = submitData.gmailUrl;
                                aWeb.target = '_blank';
                                aWeb.rel = 'noopener noreferrer';
                                aWeb.textContent = 'Gmail Web';
                                fallbackEl.appendChild(aApp);
                                fallbackEl.appendChild(aWeb);
                            } else {
                                const aWa = document.createElement('a');
                                aWa.className = 'btn-wa';
                                aWa.style.cssText = 'padding:7px 14px;font-size:12.5px;';
                                aWa.href = submitData.whatsappUrl;
                                aWa.textContent = isEn ? 'Open WhatsApp Now' : 'Buka WhatsApp';
                                fallbackEl.appendChild(aWa);
                            }
                            fallbackEl.style.display = 'flex';

                            buttons.forEach(function (b) { b.disabled = false; });
                            window.location.href = targetUrl;
                        } catch (err) {
                            setStatus('err', (err && err.message) ? err.message : (isEn ? 'Failed to send.' : 'Gagal mengirim pesan.'), false, 0);
                            buttons.forEach(function (b) { b.disabled = false; });
                        }
                    });
                })();
                </script>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php
render_page_end('kontak');
