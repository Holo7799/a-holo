<?php
declare(strict_types=1);

/**
 * Halaman 7: Chat Publik - Holo
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/supabase.php';
require_once __DIR__ . '/../includes/layout.php';

$lang = current_lang();
$user = current_google_user();

$error = '';
$replyToId = isset($_GET['reply_to']) ? (int) $_GET['reply_to'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($user === null) {
        header('Location: ' . google_login_url('/chat.php'));
        exit;
    }

    $category = trim((string) ($_POST['category'] ?? 'diskusi'));
    if (!in_array($category, ['diskusi', 'pertanyaan', 'nilai_kinerja'], true)) {
        $category = 'diskusi';
    }
    $message = trim((string) ($_POST['message'] ?? ''));
    $parentId = isset($_POST['parent_id']) && (int) $_POST['parent_id'] > 0 ? (int) $_POST['parent_id'] : null;

    $rating = null;
    if ($category === 'nilai_kinerja') {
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
                ? 'Unable to publish your message right now. Please try again.'
                : 'Belum dapat mengirim pesan saat ini. Silakan coba lagi sebentar.';
        } else {
            header('Location: /chat.php?sent=1');
            exit;
        }
    }
}

$allChats = sb_select('public_chats', [
    'select' => 'id,parent_id,user_name,user_avatar,category,rating,message,created_at',
    'order'  => 'created_at.desc,id.desc',
], true);

$totalMsgs = count($allChats);
$ratingSum = 0;
$ratingCnt = 0;
$mainMessages = [];
$repliesByParent = [];

foreach ($allChats as $row) {
    if ($row['rating'] !== null) {
        $ratingSum += (int) $row['rating'];
        $ratingCnt++;
    }
    if (!empty($row['parent_id'])) {
        $repliesByParent[(int) $row['parent_id']][] = $row;
    } else {
        $mainMessages[] = $row;
    }
}

function chat_category_label(string $cat, string $lang): string
{
    return match ($cat) {
        'pertanyaan'    => $lang === 'en' ? 'Question' : 'Pertanyaan',
        'nilai_kinerja' => $lang === 'en' ? 'Performance Rating' : 'Nilai Kinerja',
        default         => $lang === 'en' ? 'Discussion' : 'Diskusi',
    };
}

render_page_start('chat');
?>
<style>
    .chat-stats {
        display: flex;
        flex-wrap: wrap;
        gap: 40px;
        padding-bottom: 28px;
        border-bottom: 1px solid var(--line);
        margin-bottom: 36px;
    }
    .chat-stat-label { font-size: 12.5px; color: var(--muted); margin-bottom: 4px; }
    .chat-stat-val { font-size: 28px; font-weight: 800; color: var(--ink); letter-spacing: -0.6px; }

    .login-gate {
        padding: 26px 28px;
        border: 1px dashed var(--line);
        border-radius: 16px;
        background-color: var(--surface);
        margin-bottom: 40px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }
    .login-gate p { font-size: 14.5px; color: var(--ink-soft); max-width: 580px; line-height: 1.65; }

    .chat-form {
        margin-bottom: 44px;
        padding-bottom: 36px;
        border-bottom: 1px solid var(--line);
    }
    .chat-form-row { display: flex; flex-wrap: wrap; gap: 14px; margin-bottom: 14px; }
    @media (max-width: 520px) {
        .chat-form-row select { width: 100%; }
        .chat-form .btn-primary { width: 100%; }
        .reply-list { margin-left: 12px; padding-left: 12px; }
    }
    .chat-form select,
    .chat-form textarea {
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 10px 14px;
        font-family: inherit;
        font-size: 14.5px;
        color: var(--ink);
        background-color: #ffffff;
        outline: none;
    }
    .chat-form select:focus,
    .chat-form textarea:focus { border-color: var(--ink); }
    .chat-form textarea { width: 100%; min-height: 100px; resize: vertical; margin-bottom: 14px; }

    .chat-feed { list-style: none; }
    .chat-thread { padding: 24px 0; border-bottom: 1px solid var(--line-soft); }
    .chat-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 8px;
    }
    .chat-author {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14.5px;
        font-weight: 700;
        color: var(--ink);
    }
    .chat-cat {
        font-size: 11.5px;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 999px;
        background-color: var(--surface);
        color: var(--ink-soft);
    }
    .chat-cat.nilai_kinerja { background-color: #fef3c7; color: #92400e; }
    .chat-cat.pertanyaan    { background-color: var(--accent-soft); color: #1d4ed8; }
    .chat-stars { color: #f59e0b; font-size: 14px; letter-spacing: 1px; }
    .chat-time { font-size: 12px; color: var(--muted); }
    .chat-msg { font-size: 15px; line-height: 1.7; color: var(--ink-soft); margin-bottom: 10px; }
    .reply-link { font-size: 13px; color: var(--muted); text-decoration: none; font-weight: 600; }
    .reply-link:hover { color: var(--ink); text-decoration: underline; }

    .reply-list {
        margin-top: 14px;
        margin-left: 24px;
        padding-left: 16px;
        border-left: 2px solid var(--line);
        list-style: none;
    }
    .reply-item { padding: 10px 0; }
</style>

<main class="page-container">
    <div class="page-head">
        <span class="page-kicker"><?= e(t('chat_kicker')) ?></span>
        <h1 class="page-title"><?= e(t('chat_title')) ?></h1>
        <p class="page-subtitle"><?= e(t('chat_sub')) ?></p>
    </div>

    <section class="chat-stats">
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
    </section>

    <?php if (isset($_GET['sent'])): ?>
        <div class="alert-success">
            <?= e($lang === 'en' ? 'Thank you! Your message is now live.' : 'Terima kasih! Pesan Anda berhasil dipublikasikan.') ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($user === null): ?>
        <div class="login-gate">
            <p><?= e(t('chat_login_req')) ?></p>
            <a class="btn-primary" href="<?= e(google_login_url('/chat.php')) ?>">
                <?= e(t('login_google')) ?>
            </a>
        </div>
    <?php else: ?>
        <form class="chat-form" method="POST" action="/chat.php">
            <?php if ($replyToId > 0): ?>
                <input type="hidden" name="parent_id" value="<?= $replyToId ?>">
                <p style="font-size:13px;color:var(--muted);margin-bottom:10px;">
                    <?= e($lang === 'en' ? 'Replying to message #' . $replyToId : 'Membalas pesan #' . $replyToId) ?>
                    &middot; <a href="/chat.php" style="color:var(--ink);"><?= e($lang === 'en' ? 'Cancel' : 'Batal') ?></a>
                </p>
            <?php endif; ?>

            <div class="chat-form-row">
                <select name="category" aria-label="Kategori">
                    <option value="diskusi"><?= e(chat_category_label('diskusi', $lang)) ?></option>
                    <option value="pertanyaan"><?= e(chat_category_label('pertanyaan', $lang)) ?></option>
                    <option value="nilai_kinerja"><?= e(chat_category_label('nilai_kinerja', $lang)) ?></option>
                </select>

                <select name="rating" aria-label="Nilai Kinerja">
                    <option value="5">★★★★★ (5/5)</option>
                    <option value="4">★★★★☆ (4/5)</option>
                    <option value="3">★★★☆☆ (3/5)</option>
                    <option value="2">★★☆☆☆ (2/5)</option>
                    <option value="1">★☆☆☆☆ (1/5)</option>
                </select>
            </div>

            <textarea
                name="message"
                placeholder="<?= e($lang === 'en' ? 'Write a discussion, question, or performance feedback for Holo...' : 'Tulis diskusi, pertanyaan, atau apresiasi kinerja untuk Holo...') ?>"
                required
            ></textarea>

            <button class="btn-primary" type="submit"><?= e(t('chat_send')) ?></button>
        </form>
    <?php endif; ?>

    <ul class="chat-feed">
        <?php if (empty($mainMessages)): ?>
            <li style="color:var(--muted);font-size:14.5px;padding:24px 0;">
                <?= e($lang === 'en' ? 'No messages yet. Be the first visitor to start a conversation!' : 'Belum ada pesan saat ini. Jadilah pengunjung pertama yang menyapa!') ?>
            </li>
        <?php else: ?>
            <?php foreach ($mainMessages as $msg): ?>
                <li class="chat-thread">
                    <div class="chat-head">
                        <div class="chat-author">
                            <span><?= e($msg['user_name']) ?></span>
                            <span class="chat-cat <?= e($msg['category']) ?>"><?= e(chat_category_label($msg['category'], $lang)) ?></span>
                            <?php if ($msg['rating'] !== null): ?>
                                <span class="chat-stars" title="<?= (int) $msg['rating'] ?>/5">
                                    <?= str_repeat('★', (int) $msg['rating']) . str_repeat('☆', 5 - (int) $msg['rating']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <span class="chat-time"><?= e(date('d M Y H:i', strtotime($msg['created_at']))) ?></span>
                    </div>
                    <p class="chat-msg"><?= nl2br(e($msg['message'])) ?></p>
                    <a class="reply-link" href="/chat.php?reply_to=<?= (int) $msg['id'] ?>"><?= e(t('chat_reply')) ?></a>

                    <?php if (!empty($repliesByParent[(int) $msg['id']])): ?>
                        <ul class="reply-list">
                            <?php foreach (array_reverse($repliesByParent[(int) $msg['id']]) as $rep): ?>
                                <li class="reply-item">
                                    <div class="chat-head">
                                        <span class="chat-author" style="font-size:13.5px;"><?= e($rep['user_name']) ?></span>
                                        <span class="chat-time"><?= e(date('d M Y H:i', strtotime($rep['created_at']))) ?></span>
                                    </div>
                                    <p class="chat-msg" style="font-size:14px;margin-bottom:0;"><?= nl2br(e($rep['message'])) ?></p>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        <?php endif; ?>
    </ul>
</main>
<?php
render_page_end('chat');
