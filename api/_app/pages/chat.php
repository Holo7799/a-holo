<?php
declare(strict_types=1);

/**
 * Halaman 7: Chat Publik ala WhatsApp - Holo
 * - Balasan berantai tak terbatas langsung di tempat pesan berada (inline reply)
 * - Kutipan pesan (quote preview), reaksi emoji, edit pesan sendiri, pencarian & filter
 * - Kontrol penuh Admin: hapus pesan, sematkan/lepas sematan, blokir & buka blokir akun
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/supabase.php';
require_once __DIR__ . '/../includes/layout.php';

$config = require __DIR__ . '/../config/app.php';
$lang = current_lang();
$user = current_google_user();
$isAdmin = is_admin_user();

$error = '';
$success = '';

$blockedRows = [];
$allChats = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $blockedRows = sb_select('blocked_users', ['order' => 'created_at.desc'], true);
} else {
    $multiChat = sb_select_multi([
        'blocked' => ['table' => 'blocked_users', 'params' => ['order' => 'created_at.desc']],
        'chats'   => [
            'table'  => 'public_chats',
            'params' => [
                'select' => 'id,parent_id,user_name,user_email,user_avatar,category,rating,message,is_pinned,is_edited,reactions,created_at',
                'order'  => 'created_at.asc,id.asc',
            ],
        ],
    ], true);
    $blockedRows = $multiChat['blocked'] ?? [];
    $allChats = $multiChat['chats'] ?? [];
}

$blockedEmails = [];
foreach ($blockedRows as $br) {
    $blockedEmails[mb_strtolower((string) $br['email'], 'UTF-8')] = $br;
}
$isCurrentUserBlocked = $user !== null && isset($blockedEmails[mb_strtolower((string) $user['email'], 'UTF-8')]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($user === null) {
        header('Location: ' . google_login_url('/chat.php'));
        exit;
    }

    $action = (string) ($_POST['action'] ?? 'send_message');

    // Aksi Khusus Admin
    if (in_array($action, ['admin_delete', 'admin_pin', 'admin_block', 'admin_unblock'], true)) {
        if (!$isAdmin) {
            $error = 'Akses ditolak: aksi moderasi khusus Admin.';
        } else {
            if ($action === 'admin_delete') {
                $id = (int) ($_POST['msg_id'] ?? 0);
                if ($id > 0) {
                    sb_delete('public_chats', 'id=eq.' . $id);
                }
                header('Location: /chat.php');
                exit;
            } elseif ($action === 'admin_pin') {
                $id = (int) ($_POST['msg_id'] ?? 0);
                $pin = ($_POST['pin'] ?? '1') === '1';
                if ($id > 0) {
                    sb_update('public_chats', 'id=eq.' . $id, ['is_pinned' => $pin]);
                }
                header('Location: /chat.php');
                exit;
            } elseif ($action === 'admin_block') {
                $targetEmail = trim((string) ($_POST['target_email'] ?? ''));
                $targetName  = trim((string) ($_POST['target_name'] ?? ''));
                $reason      = trim((string) ($_POST['reason'] ?? 'Melanggar aturan chat publik'));
                if ($targetEmail !== '' && mb_strtolower($targetEmail, 'UTF-8') !== mb_strtolower((string) $config['admin_email'], 'UTF-8')) {
                    sb_upsert('blocked_users', [[
                        'email'      => mb_strtolower($targetEmail, 'UTF-8'),
                        'user_name'  => $targetName,
                        'reason'     => $reason,
                        'blocked_by' => $user['email'],
                    ]], 'email');
                }
                header('Location: /chat.php?moderated=blocked');
                exit;
            } elseif ($action === 'admin_unblock') {
                $targetEmail = trim((string) ($_POST['target_email'] ?? ''));
                if ($targetEmail !== '') {
                    sb_delete('blocked_users', 'email=eq.' . rawurlencode(mb_strtolower($targetEmail, 'UTF-8')));
                }
                header('Location: /chat.php?moderated=unblocked');
                exit;
            }
        }
    } elseif ($isCurrentUserBlocked) {
        $error = $lang === 'en'
            ? 'Your account has been blocked by the administrator from posting in Public Chat.'
            : 'Akun Anda saat ini diblokir oleh Admin sehingga tidak dapat mengirim pesan atau reaksi.';
    } elseif ($action === 'react') {
        $id = (int) ($_POST['msg_id'] ?? 0);
        $emoji = trim((string) ($_POST['emoji'] ?? ''));
        $allowedEmojis = ['👍', '❤️', '🔥', '👏', '😂'];
        if ($id > 0 && in_array($emoji, $allowedEmojis, true)) {
            $rows = sb_select('public_chats', ['select' => 'id,reactions', 'id' => 'eq.' . $id, 'limit' => 1], true);
            if (!empty($rows[0])) {
                $reactions = is_array($rows[0]['reactions']) ? $rows[0]['reactions'] : (json_decode((string) $rows[0]['reactions'], true) ?: []);
                $list = isset($reactions[$emoji]) && is_array($reactions[$emoji]) ? $reactions[$emoji] : [];
                $myEmail = mb_strtolower((string) $user['email'], 'UTF-8');
                if (in_array($myEmail, $list, true)) {
                    $list = array_values(array_diff($list, [$myEmail]));
                } else {
                    $list[] = $myEmail;
                }
                if (empty($list)) {
                    unset($reactions[$emoji]);
                } else {
                    $reactions[$emoji] = $list;
                }
                sb_update('public_chats', 'id=eq.' . $id, [
                    'reactions' => empty($reactions) ? (object) [] : $reactions,
                ]);
            }
        }
        header('Location: /chat.php#msg-' . $id);
        exit;
    } elseif ($action === 'edit_own') {
        $id = (int) ($_POST['msg_id'] ?? 0);
        $newText = trim((string) ($_POST['message'] ?? ''));
        if ($id > 0 && $newText !== '') {
            $rows = sb_select('public_chats', ['select' => 'id,user_email', 'id' => 'eq.' . $id, 'limit' => 1], true);
            if (!empty($rows[0]) && (mb_strtolower((string) $rows[0]['user_email'], 'UTF-8') === mb_strtolower((string) $user['email'], 'UTF-8') || $isAdmin)) {
                sb_update('public_chats', 'id=eq.' . $id, [
                    'message'    => $newText,
                    'is_edited'  => true,
                    'updated_at' => date('c'),
                ]);
            }
        }
        header('Location: /chat.php#msg-' . $id);
        exit;
    } elseif ($action === 'delete_own') {
        $id = (int) ($_POST['msg_id'] ?? 0);
        if ($id > 0) {
            $rows = sb_select('public_chats', ['select' => 'id,user_email', 'id' => 'eq.' . $id, 'limit' => 1], true);
            if (!empty($rows[0]) && (mb_strtolower((string) $rows[0]['user_email'], 'UTF-8') === mb_strtolower((string) $user['email'], 'UTF-8') || $isAdmin)) {
                sb_delete('public_chats', 'id=eq.' . $id);
            }
        }
        header('Location: /chat.php');
        exit;
    } else {
        // Kirim pesan baru atau balasan langsung di tempat (bisa berkali-kali ke pesan mana saja)
        $category = trim((string) ($_POST['category'] ?? 'diskusi'));
        if (!in_array($category, ['diskusi', 'pertanyaan', 'nilai_kinerja'], true)) {
            $category = 'diskusi';
        }
        $message = trim((string) ($_POST['message'] ?? ''));
        $parentId = isset($_POST['parent_id']) && (int) $_POST['parent_id'] > 0 ? (int) $_POST['parent_id'] : null;

        $rating = null;
        if ($category === 'nilai_kinerja' && $parentId === null) {
            $r = (int) ($_POST['rating'] ?? 5);
            $rating = max(1, min(5, $r));
        }

        if ($message === '') {
            $error = $lang === 'en' ? 'Message cannot be empty.' : 'Pesan tidak boleh kosong.';
        } else {
            $res = sb_insert('public_chats', [
                'parent_id'   => $parentId,
                'user_name'   => $user['name'],
                'user_email'  => $user['email'],
                'user_avatar' => $user['avatar'] ?? '',
                'category'    => $category,
                'rating'      => $rating,
                'message'     => $message,
            ]);

            if (!$res['ok']) {
                $error = $lang === 'en'
                    ? 'Unable to send message right now.'
                    : 'Belum dapat mengirim pesan saat ini. Silakan coba lagi.';
            } else {
                $newId = (int) ($res['data'][0]['id'] ?? 0);
                header('Location: /chat.php' . ($newId > 0 ? '#msg-' . $newId : ''));
                exit;
            }
        }
    }
}

$filterCat = isset($_GET['cat']) ? trim((string) $_GET['cat']) : 'all';
if (!in_array($filterCat, ['all', 'diskusi', 'pertanyaan', 'nilai_kinerja'], true)) {
    $filterCat = 'all';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $allChats = sb_select('public_chats', [
        'select' => 'id,parent_id,user_name,user_email,user_avatar,category,rating,message,is_pinned,is_edited,reactions,created_at',
        'order'  => 'created_at.asc,id.asc',
    ], true);
}

$totalMsgs = count($allChats);
$ratingSum = 0;
$ratingCnt = 0;
$chatsById = [];
$pinnedChats = [];

foreach ($allChats as $row) {
    $chatsById[(int) $row['id']] = $row;
    if ($row['rating'] !== null) {
        $ratingSum += (int) $row['rating'];
        $ratingCnt++;
    }
    if (!empty($row['is_pinned'])) {
        $pinnedChats[] = $row;
    }
}

// Tampilkan pesan terbaru di bawah seperti WhatsApp (atau urut kronologis dengan scroll ke terbaru)
$visibleChats = [];
foreach ($allChats as $row) {
    if ($filterCat !== 'all' && $row['category'] !== $filterCat) {
        continue;
    }
    $visibleChats[] = $row;
}

function chat_category_label(string $cat, string $lang): string
{
    return match ($cat) {
        'pertanyaan'    => $lang === 'en' ? 'Question' : 'Pertanyaan',
        'nilai_kinerja' => $lang === 'en' ? 'Performance Rating' : 'Nilai Kinerja',
        default         => $lang === 'en' ? 'Discussion' : 'Diskusi',
    };
}

$myEmailLower = $user !== null ? mb_strtolower((string) $user['email'], 'UTF-8') : '';
$adminEmailLower = mb_strtolower((string) $config['admin_email'], 'UTF-8');
$emojiChoices = ['👍', '❤️', '🔥', '👏', '😂'];

render_page_start('chat');
?>
<style>
    .chat-stats {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding-bottom: 22px;
        border-bottom: 1px solid var(--line);
        margin-bottom: 24px;
    }
    .chat-metrics {
        display: flex;
        flex-wrap: wrap;
        gap: 36px;
    }
    .chat-stat-label { font-size: 12px; color: var(--muted); margin-bottom: 3px; }
    .chat-stat-val { font-size: 24px; font-weight: 800; color: var(--ink); letter-spacing: -0.5px; }

    .chat-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 20px;
    }
    .chat-filters {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .filter-pill {
        padding: 6px 14px;
        border-radius: 999px;
        border: 1px solid var(--line);
        background-color: #ffffff;
        color: var(--muted);
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
    }
    .filter-pill.active { background-color: var(--ink); border-color: var(--ink); color: #ffffff; }
    .chat-search-input {
        height: 34px;
        padding: 0 14px;
        border: 1px solid var(--line);
        border-radius: 999px;
        font-size: 13px;
        color: var(--ink);
        outline: none;
        width: 220px;
    }
    .chat-search-input:focus { border-color: var(--ink); }

    /* Banner Pesan Disematkan (Pinned) ala WhatsApp */
    .pinned-banner {
        padding: 12px 16px;
        border-left: 3px solid var(--accent);
        background-color: #f8fbff;
        border-radius: 0 12px 12px 0;
        margin-bottom: 20px;
    }
    .pinned-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: 13px;
        padding: 4px 0;
    }
    .pinned-item a {
        color: var(--ink);
        text-decoration: none;
        flex: 1;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* Panel Admin Blokir Akun */
    .admin-mod-panel {
        margin-bottom: 22px;
        padding: 14px 18px;
        border: 1px solid var(--line);
        border-radius: 14px;
        background-color: var(--surface);
    }
    .admin-mod-panel summary {
        cursor: pointer;
        font-size: 13.5px;
        font-weight: 700;
        color: var(--ink);
    }
    .blocked-list {
        margin-top: 12px;
        list-style: none;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .blocked-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: 13px;
        padding: 8px 12px;
        background-color: #ffffff;
        border: 1px solid var(--line-soft);
        border-radius: 10px;
    }

    /* Area Obrolan ala WhatsApp */
    .wa-chat-stream {
        display: flex;
        flex-direction: column;
        gap: 14px;
        padding: 20px 18px;
        background-color: #f8fafc;
        border: 1px solid var(--line);
        border-radius: 18px;
        margin-bottom: 24px;
        max-height: 640px;
        overflow-y: auto;
    }

    .bubble-wrap {
        display: flex;
        flex-direction: column;
        max-width: 78%;
        align-self: flex-start;
    }
    .bubble-wrap.mine {
        align-self: flex-end;
    }

    .bubble {
        padding: 12px 15px;
        border-radius: 16px;
        background-color: #ffffff;
        border: 1px solid var(--line);
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .bubble-wrap.mine .bubble {
        background-color: #eff6ff;
        border-color: #bfdbfe;
    }

    .bubble-top {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
        margin-bottom: 6px;
    }
    .bubble-name {
        font-size: 13px;
        font-weight: 700;
        color: var(--ink);
    }
    .badge-admin {
        font-size: 10.5px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 999px;
        background-color: var(--ink);
        color: #ffffff;
    }
    .chat-cat {
        font-size: 10.5px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 999px;
        background-color: var(--surface);
        color: var(--ink-soft);
    }
    .chat-cat.nilai_kinerja { background-color: #fef3c7; color: #92400e; }
    .chat-cat.pertanyaan    { background-color: #dbeafe; color: #1d4ed8; }
    .chat-stars { color: #f59e0b; font-size: 12.5px; }

    /* Kutipan Balasan ala WhatsApp */
    .quote-box {
        display: block;
        padding: 7px 10px;
        margin-bottom: 8px;
        border-left: 3px solid var(--accent);
        background-color: rgba(15, 23, 42, 0.04);
        border-radius: 6px;
        text-decoration: none;
        font-size: 12px;
        color: var(--ink-soft);
    }
    .quote-box strong {
        display: block;
        color: var(--accent);
        margin-bottom: 2px;
    }

    .bubble-text {
        font-size: 14.5px;
        line-height: 1.6;
        color: var(--ink);
        word-break: break-word;
    }

    .bubble-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 8px;
    }
    .bubble-time {
        font-size: 11px;
        color: var(--muted);
    }

    .reaction-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 5px;
        margin-top: 8px;
    }
    .react-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border: 1px solid var(--line);
        border-radius: 999px;
        background-color: #ffffff;
        font-size: 12px;
        cursor: pointer;
        color: var(--ink-soft);
    }
    .react-btn.active {
        background-color: #dbeafe;
        border-color: #93c5fd;
        color: #1d4ed8;
        font-weight: 700;
    }

    .bubble-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: 8px;
        padding-top: 6px;
        border-top: 1px dashed var(--line-soft);
    }
    .act-link {
        border: none;
        background: none;
        padding: 0;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        color: var(--muted);
        cursor: pointer;
    }
    .act-link:hover { color: var(--ink); text-decoration: underline; }
    .act-link.danger:hover { color: #dc2626; }

    /* Form Balasan Inline langsung di tempat pesan berada */
    .inline-composer {
        margin-top: 8px;
        padding: 10px 12px;
        border-radius: 12px;
        background-color: #ffffff;
        border: 1px solid var(--line);
        display: none;
    }
    .inline-composer.open { display: block; }
    .inline-composer textarea {
        width: 100%;
        min-height: 62px;
        padding: 8px 10px;
        border: 1px solid var(--line);
        border-radius: 8px;
        font-family: inherit;
        font-size: 13.5px;
        margin-bottom: 8px;
        outline: none;
        resize: vertical;
    }
    .inline-composer textarea:focus { border-color: var(--ink); }

    /* Composer Utama di Bawah Stream (ala WhatsApp) */
    .main-composer {
        padding: 18px;
        border: 1px solid var(--line);
        border-radius: 16px;
        background-color: #ffffff;
    }
    .composer-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 12px;
    }
    .composer-row select {
        padding: 8px 12px;
        border: 1px solid var(--line);
        border-radius: 10px;
        font-family: inherit;
        font-size: 13.5px;
        background-color: #ffffff;
    }
    .composer-send-row {
        display: flex;
        gap: 10px;
        align-items: flex-end;
    }
    .composer-send-row textarea {
        flex: 1;
        min-height: 52px;
        max-height: 150px;
        padding: 12px 14px;
        border: 1px solid var(--line);
        border-radius: 14px;
        font-family: inherit;
        font-size: 14.5px;
        outline: none;
        resize: vertical;
    }
    .composer-send-row textarea:focus { border-color: var(--ink); }

    .login-gate {
        padding: 24px 26px;
        border: 1px dashed var(--line);
        border-radius: 16px;
        background-color: var(--surface);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }
    .login-gate p { font-size: 14.5px; color: var(--ink-soft); max-width: 580px; line-height: 1.65; }

    @media (max-width: 640px) {
        .wa-chat-stream { padding: 14px 10px; max-height: 540px; }
        .bubble-wrap { max-width: 92%; }
        .chat-search-input { width: 100%; }
        .composer-send-row { flex-direction: column; align-items: stretch; }
        .composer-send-row .btn-primary { width: 100%; }
    }
</style>

<main class="page-container">
    <div class="page-head">
        <span class="page-kicker"><?= e(t('chat_kicker')) ?></span>
        <h1 class="page-title"><?= e(t('chat_title')) ?></h1>
        <p class="page-subtitle"><?= e(t('chat_sub')) ?></p>
    </div>

    <section class="chat-stats">
        <div class="chat-metrics">
            <div>
                <div class="chat-stat-label"><?= e(t('chat_avg_rating')) ?></div>
                <div class="chat-stat-val">
                    <?= $ratingCnt > 0 ? number_format($ratingSum / $ratingCnt, 1) . ' / 5.0' : '- / 5.0' ?>
                </div>
            </div>
            <div>
                <div class="chat-stat-label"><?= e(t('chat_total_msg')) ?></div>
                <div class="chat-stat-val"><?= $totalMsgs ?></div>
            </div>
        </div>
    </section>

    <?php if ($error !== ''): ?>
        <div class="alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
        <details class="admin-mod-panel">
            <summary>&#128737; Kontrol Moderasi Admin (<?= count($blockedRows) ?> Akun Diblokir)</summary>
            <?php if (empty($blockedRows)): ?>
                <p style="font-size:13px;color:var(--muted);margin-top:10px;">Belum ada akun pengunjung yang diblokir.</p>
            <?php else: ?>
                <ul class="blocked-list">
                    <?php foreach ($blockedRows as $bu): ?>
                        <li class="blocked-row">
                            <span><strong><?= e($bu['user_name'] ?: $bu['email']) ?></strong> (<?= e($bu['email']) ?>)</span>
                            <form method="POST" action="/chat.php">
                                <input type="hidden" name="action" value="admin_unblock">
                                <input type="hidden" name="target_email" value="<?= e($bu['email']) ?>">
                                <button class="btn-outline" style="padding:5px 12px;font-size:12px;" type="submit">Buka Blokir</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </details>
    <?php endif; ?>

    <div class="chat-toolbar">
        <nav class="chat-filters" aria-label="Filter Chat">
            <a class="filter-pill<?= $filterCat === 'all' ? ' active' : '' ?>" href="/chat.php?cat=all"><?= e($lang === 'en' ? 'All' : 'Semua') ?></a>
            <a class="filter-pill<?= $filterCat === 'diskusi' ? ' active' : '' ?>" href="/chat.php?cat=diskusi"><?= e(chat_category_label('diskusi', $lang)) ?></a>
            <a class="filter-pill<?= $filterCat === 'pertanyaan' ? ' active' : '' ?>" href="/chat.php?cat=pertanyaan"><?= e(chat_category_label('pertanyaan', $lang)) ?></a>
            <a class="filter-pill<?= $filterCat === 'nilai_kinerja' ? ' active' : '' ?>" href="/chat.php?cat=nilai_kinerja"><?= e(chat_category_label('nilai_kinerja', $lang)) ?></a>
        </nav>
        <input id="chat-filter-search" class="chat-search-input" type="text" placeholder="<?= e($lang === 'en' ? 'Search messages...' : 'Cari isi obrolan...') ?>">
    </div>

    <?php if (!empty($pinnedChats)): ?>
        <div class="pinned-banner" aria-label="Pesan Disematkan">
            <?php foreach ($pinnedChats as $pc): ?>
                <div class="pinned-item">
                    <a href="#msg-<?= (int) $pc['id'] ?>">
                        &#128204; <strong><?= e($pc['user_name']) ?>:</strong> <?= e($pc['message']) ?>
                    </a>
                    <?php if ($isAdmin): ?>
                        <form method="POST" action="/chat.php" style="display:inline;">
                            <input type="hidden" name="action" value="admin_pin">
                            <input type="hidden" name="msg_id" value="<?= (int) $pc['id'] ?>">
                            <input type="hidden" name="pin" value="0">
                            <button class="act-link" type="submit">Lepas</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div id="wa-chat-stream" class="wa-chat-stream">
        <?php if (empty($visibleChats)): ?>
            <p style="color:var(--muted);font-size:14.5px;text-align:center;padding:28px 0;">
                <?= e($lang === 'en' ? 'No messages yet. Start the conversation below!' : 'Belum ada percakapan. Mulai obrolan di kolom bawah!') ?>
            </p>
        <?php else: ?>
            <?php foreach ($visibleChats as $msg): ?>
                <?php
                $msgId = (int) $msg['id'];
                $senderEmailLower = mb_strtolower((string) ($msg['user_email'] ?? ''), 'UTF-8');
                $isMine = $myEmailLower !== '' && $senderEmailLower === $myEmailLower;
                $isSenderAdmin = $senderEmailLower === $adminEmailLower;
                $isSenderBlocked = isset($blockedEmails[$senderEmailLower]);
                $parentMsg = !empty($msg['parent_id']) ? ($chatsById[(int) $msg['parent_id']] ?? null) : null;
                $reactions = is_array($msg['reactions']) ? $msg['reactions'] : (json_decode((string) ($msg['reactions'] ?? '{}'), true) ?: []);
                ?>
                <div id="msg-<?= $msgId ?>" class="bubble-wrap<?= $isMine ? ' mine' : '' ?>" data-search="<?= e(mb_strtolower($msg['user_name'] . ' ' . $msg['message'], 'UTF-8')) ?>">
                    <div class="bubble">
                        <div class="bubble-top">
                            <span class="bubble-name"><?= e($msg['user_name']) ?></span>
                            <?php if ($isSenderAdmin): ?>
                                <span class="badge-admin">Admin</span>
                            <?php endif; ?>
                            <span class="chat-cat <?= e($msg['category']) ?>"><?= e(chat_category_label($msg['category'], $lang)) ?></span>
                            <?php if ($msg['rating'] !== null): ?>
                                <span class="chat-stars" title="<?= (int) $msg['rating'] ?>/5">
                                    <?= str_repeat('★', (int) $msg['rating']) . str_repeat('☆', 5 - (int) $msg['rating']) ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($msg['is_pinned'])): ?>
                                <span style="font-size:11px;color:var(--accent);font-weight:700;">&#128204;</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($parentMsg !== null): ?>
                            <a class="quote-box" href="#msg-<?= (int) $parentMsg['id'] ?>">
                                <strong><?= e($parentMsg['user_name']) ?></strong>
                                <span><?= e(mb_strimwidth((string) $parentMsg['message'], 0, 90, '...')) ?></span>
                            </a>
                        <?php endif; ?>

                        <div class="bubble-text"><?= nl2br(e($msg['message'])) ?></div>

                        <div class="bubble-meta">
                            <span class="bubble-time">
                                <?= e(date('d M Y H:i', strtotime($msg['created_at']))) ?>
                                <?= !empty($msg['is_edited']) ? ' &middot; ' . e($lang === 'en' ? 'edited' : 'diedit') : '' ?>
                            </span>
                        </div>

                        <!-- Reaksi Emoji ala WhatsApp -->
                        <div class="reaction-bar">
                            <?php foreach ($emojiChoices as $em): ?>
                                <?php
                                $usersReacted = isset($reactions[$em]) && is_array($reactions[$em]) ? $reactions[$em] : [];
                                $cnt = count($usersReacted);
                                $iReacted = $myEmailLower !== '' && in_array($myEmailLower, $usersReacted, true);
                                ?>
                                <?php if ($cnt > 0 || ($user !== null && !$isCurrentUserBlocked)): ?>
                                    <form method="POST" action="/chat.php" data-async-chat="react" style="display:inline;">
                                        <input type="hidden" name="action" value="react">
                                        <input type="hidden" name="msg_id" value="<?= $msgId ?>">
                                        <input type="hidden" name="emoji" value="<?= e($em) ?>">
                                        <button class="react-btn<?= $iReacted ? ' active' : '' ?>" type="submit" title="Reaksi">
                                            <span><?= e($em) ?></span>
                                            <?php if ($cnt > 0): ?><span class="react-count"><?= $cnt ?></span><?php endif; ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>

                        <?php
                        $canEditDel = $isMine && !$isCurrentUserBlocked;
                        $hasKebabItems = $canEditDel || $isAdmin;
                        ?>
                        <!-- Tombol Aksi Pesan: Balas + Menu Titik Tiga Rapi -->
                        <?php if (($user !== null && !$isCurrentUserBlocked) || $hasKebabItems): ?>
                            <div class="bubble-actions">
                                <?php if ($user !== null && !$isCurrentUserBlocked): ?>
                                    <button class="act-link" type="button" onclick="toggleBox('reply-box-<?= $msgId ?>')"><?= e(t('chat_reply')) ?></button>
                                <?php else: ?>
                                    <span></span>
                                <?php endif; ?>

                                <?php if ($hasKebabItems): ?>
                                    <div class="kebab-wrap">
                                        <button class="kebab-btn" type="button" data-kebab-toggle aria-haspopup="true" aria-expanded="false" aria-label="Menu opsi pesan">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <circle cx="12" cy="5" r="2"></circle>
                                                <circle cx="12" cy="12" r="2"></circle>
                                                <circle cx="12" cy="19" r="2"></circle>
                                            </svg>
                                        </button>
                                        <div class="kebab-menu<?= $isMine ? '' : ' align-left' ?>" role="menu">
                                            <?php if ($canEditDel): ?>
                                                <button class="kebab-item" type="button" data-close-kebab onclick="toggleBox('edit-box-<?= $msgId ?>')">
                                                    <?= e($lang === 'en' ? 'Edit Message' : 'Edit Pesan') ?>
                                                </button>
                                                <form method="POST" action="/chat.php" data-async-chat="keep" data-confirm="<?= e($lang === 'en' ? 'Delete this message?' : 'Hapus pesan ini?') ?>">
                                                    <input type="hidden" name="action" value="delete_own">
                                                    <input type="hidden" name="msg_id" value="<?= $msgId ?>">
                                                    <button class="kebab-item danger" type="submit" data-close-kebab>
                                                        <?= e($lang === 'en' ? 'Delete Message' : 'Hapus Pesan') ?>
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if ($isAdmin): ?>
                                                <?php if ($canEditDel): ?>
                                                    <div class="kebab-sep"></div>
                                                <?php endif; ?>
                                                <form method="POST" action="/chat.php" data-async-chat="keep">
                                                    <input type="hidden" name="action" value="admin_pin">
                                                    <input type="hidden" name="msg_id" value="<?= $msgId ?>">
                                                    <input type="hidden" name="pin" value="<?= !empty($msg['is_pinned']) ? '0' : '1' ?>">
                                                    <button class="kebab-item" type="submit" data-close-kebab>
                                                        <?= !empty($msg['is_pinned']) ? 'Lepas Sematan' : 'Sematkan' ?>
                                                    </button>
                                                </form>

                                                <?php if (!$isMine): ?>
                                                    <form method="POST" action="/chat.php" data-async-chat="keep" data-confirm="Hapus pesan dari <?= e($msg['user_name']) ?>?">
                                                        <input type="hidden" name="action" value="admin_delete">
                                                        <input type="hidden" name="msg_id" value="<?= $msgId ?>">
                                                        <button class="kebab-item danger" type="submit" data-close-kebab>Hapus (Admin)</button>
                                                    </form>
                                                <?php endif; ?>

                                                <?php if (!$isSenderAdmin): ?>
                                                    <?php if ($isSenderBlocked): ?>
                                                        <form method="POST" action="/chat.php" data-async-chat="keep">
                                                            <input type="hidden" name="action" value="admin_unblock">
                                                            <input type="hidden" name="target_email" value="<?= e($msg['user_email']) ?>">
                                                            <button class="kebab-item" type="submit" data-close-kebab>Buka Blokir</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form method="POST" action="/chat.php" data-async-chat="keep" data-confirm="Blokir akun <?= e($msg['user_email']) ?> dari Chat Publik?">
                                                            <input type="hidden" name="action" value="admin_block">
                                                            <input type="hidden" name="target_email" value="<?= e($msg['user_email']) ?>">
                                                            <input type="hidden" name="target_name" value="<?= e($msg['user_name']) ?>">
                                                            <button class="kebab-item danger" type="submit" data-close-kebab>Blokir Akun</button>
                                                        </form>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Kotak Balas Langsung di Tempat Pesan Berada (Inline Reply) -->
                    <?php if ($user !== null && !$isCurrentUserBlocked): ?>
                        <form id="reply-box-<?= $msgId ?>" class="inline-composer" method="POST" action="/chat.php" data-async-chat="bottom">
                            <input type="hidden" name="action" value="send_message">
                            <input type="hidden" name="parent_id" value="<?= $msgId ?>">
                            <input type="hidden" name="category" value="<?= e($msg['category']) ?>">
                            <textarea name="message" placeholder="<?= e($lang === 'en' ? 'Reply directly to ' . $msg['user_name'] . '...' : 'Balas langsung ke ' . $msg['user_name'] . '...') ?>" required></textarea>
                            <div style="display:flex;gap:8px;justify-content:flex-end;">
                                <button class="btn-outline" style="padding:6px 14px;font-size:12.5px;" type="button" onclick="toggleBox('reply-box-<?= $msgId ?>')"><?= e($lang === 'en' ? 'Cancel' : 'Batal') ?></button>
                                <button class="btn-primary" style="padding:6px 16px;font-size:12.5px;" type="submit"><?= e(t('chat_send')) ?></button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <!-- Kotak Edit Pesan Sendiri -->
                    <?php if ($isMine && !$isCurrentUserBlocked): ?>
                        <form id="edit-box-<?= $msgId ?>" class="inline-composer" method="POST" action="/chat.php" data-async-chat="keep">
                            <input type="hidden" name="action" value="edit_own">
                            <input type="hidden" name="msg_id" value="<?= $msgId ?>">
                            <textarea name="message" required><?= e($msg['message']) ?></textarea>
                            <div style="display:flex;gap:8px;justify-content:flex-end;">
                                <button class="btn-outline" style="padding:6px 14px;font-size:12.5px;" type="button" onclick="toggleBox('edit-box-<?= $msgId ?>')"><?= e($lang === 'en' ? 'Cancel' : 'Batal') ?></button>
                                <button class="btn-primary" style="padding:6px 16px;font-size:12.5px;" type="submit"><?= e($lang === 'en' ? 'Save' : 'Simpan') ?></button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Composer Utama di Bawah Stream Obrolan -->
    <?php if ($user === null): ?>
        <div class="login-gate">
            <p><?= e(t('chat_login_req')) ?></p>
            <a class="btn-primary" href="<?= e(google_login_url('/chat.php')) ?>">
                <?= e(t('login_google')) ?>
            </a>
        </div>
    <?php elseif ($isCurrentUserBlocked): ?>
        <div class="alert-error">
            <?= e($lang === 'en'
                ? 'Your account (' . $user['email'] . ') has been restricted by the administrator from posting in Public Chat.'
                : 'Akun Anda (' . $user['email'] . ') telah diblokir oleh Admin sehingga tidak dapat mengirim pesan di Chat Publik.') ?>
        </div>
    <?php else: ?>
        <form class="main-composer" method="POST" action="/chat.php" data-async-chat="bottom">
            <input type="hidden" name="action" value="send_message">
            <div class="composer-row">
                <select id="main-cat-select" name="category" aria-label="Kategori">
                    <option value="diskusi"><?= e(chat_category_label('diskusi', $lang)) ?></option>
                    <option value="pertanyaan"><?= e(chat_category_label('pertanyaan', $lang)) ?></option>
                    <option value="nilai_kinerja"><?= e(chat_category_label('nilai_kinerja', $lang)) ?></option>
                </select>

                <select id="main-rating-select" name="rating" aria-label="Nilai Kinerja" style="display:none;">
                    <option value="5">★★★★★ (5/5)</option>
                    <option value="4">★★★★☆ (4/5)</option>
                    <option value="3">★★★☆☆ (3/5)</option>
                    <option value="2">★★☆☆☆ (2/5)</option>
                    <option value="1">★☆☆☆☆ (1/5)</option>
                </select>
            </div>

            <div class="composer-send-row">
                <textarea
                    name="message"
                    placeholder="<?= e($lang === 'en' ? 'Write a message, question, or feedback for Holo...' : 'Tulis pesan, pertanyaan, atau penilaian kinerja untuk Holo...') ?>"
                    required
                ></textarea>
                <button class="btn-primary" type="submit"><?= e(t('chat_send')) ?></button>
            </div>
        </form>
    <?php endif; ?>
</main>

<script>
function toggleBox(id) {
    const el = document.getElementById(id);
    if (!el) return;
    const isOpen = el.classList.contains('open');
    document.querySelectorAll('.inline-composer.open').forEach(box => box.classList.remove('open'));
    if (!isOpen) {
        el.classList.add('open');
        const ta = el.querySelector('textarea');
        if (ta) ta.focus();
    }
}

(function () {
    const stream = document.getElementById('wa-chat-stream');
    if (stream && !window.location.hash) {
        stream.scrollTop = stream.scrollHeight;
    }

    const catSel = document.getElementById('main-cat-select');
    const rateSel = document.getElementById('main-rating-select');
    if (catSel && rateSel) {
        function syncRatingVis() {
            rateSel.style.display = catSel.value === 'nilai_kinerja' ? 'inline-block' : 'none';
        }
        catSel.addEventListener('change', syncRatingVis);
        syncRatingVis();
    }

    const searchInput = document.getElementById('chat-filter-search');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = searchInput.value.trim().toLowerCase();
            document.querySelectorAll('.bubble-wrap').forEach(el => {
                const hay = el.getAttribute('data-search') || '';
                el.style.display = (q === '' || hay.includes(q)) ? 'flex' : 'none';
            });
        });
    }

    // Kirim aksi & balasan cepat tanpa reload penuh agar terasa instan ala WhatsApp
    const chatContainer = document.querySelector('main.page-container');
    if (chatContainer) {
        chatContainer.addEventListener('submit', async function (ev) {
            const form = ev.target && ev.target.closest ? ev.target.closest('form[data-async-chat]') : null;
            if (!form) return;
            const confirmMsg = form.getAttribute('data-confirm');
            if (confirmMsg && !window.confirm(confirmMsg)) {
                ev.preventDefault();
                return;
            }
            if (!window.fetch || !window.__holoApplyHtml) return;
            ev.preventDefault();

            const mode = form.getAttribute('data-async-chat');
            const prevScroll = stream ? stream.scrollTop : 0;

            if (mode === 'react') {
                const btn = form.querySelector('.react-btn');
                if (btn) {
                    const wasActive = btn.classList.contains('active');
                    btn.classList.toggle('active');
                    let cntEl = btn.querySelector('.react-count');
                    if (cntEl) {
                        const n = Math.max(0, (parseInt(cntEl.textContent, 10) || 0) + (wasActive ? -1 : 1));
                        cntEl.textContent = String(n);
                        if (n === 0) cntEl.style.display = 'none';
                    } else if (!wasActive) {
                        cntEl = document.createElement('span');
                        cntEl.className = 'react-count';
                        cntEl.textContent = '1';
                        btn.appendChild(cntEl);
                    }
                }
            } else {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) submitBtn.disabled = true;
            }

            if (window.__holoClearCache) window.__holoClearCache();
            try {
                const res = await fetch(form.getAttribute('action') || '/chat.php', {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin'
                });
                const html = await res.text();
                window.__holoApplyHtml(html, '/chat.php');
                const newStream = document.getElementById('wa-chat-stream');
                if (newStream) {
                    newStream.scrollTop = mode === 'bottom' ? newStream.scrollHeight : prevScroll;
                }
            } catch (e) {
                form.submit();
            }
        });
    }
})();
</script>
<?php
render_page_end('chat');
