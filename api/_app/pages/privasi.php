<?php
declare(strict_types=1);

/**
 * Halaman Kebijakan Privasi - Holo (untuk verifikasi publik Google OAuth)
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$lang = current_lang();
render_page_start('');
?>
<main class="page-container">
    <div class="page-head">
        <span class="page-kicker">Holo &middot; <?= e($lang === 'en' ? 'Privacy Policy' : 'Kebijakan Privasi') ?></span>
        <h1 class="page-title"><?= e($lang === 'en' ? 'Privacy Policy' : 'Kebijakan Privasi') ?></h1>
        <p class="page-subtitle">
            <?= e($lang === 'en'
                ? 'How Holo handles Google Sign-In information, public messages, and contact inquiries.'
                : 'Penjelasan mengenai pengelolaan data login Google, pesan Chat Publik, dan formulir Kontak di Holo.') ?>
        </p>
    </div>

    <section class="section-row">
        <div class="section-label">
            <span class="section-num">01</span>
            <h2 class="section-title"><?= e($lang === 'en' ? 'Data Collected' : 'Data yang Dikumpulkan') ?></h2>
        </div>
        <div class="section-body">
            <p>
                <?= e($lang === 'en'
                    ? 'When you choose to sign in using Google OAuth on a-holo.my.id, this application only requests basic profile access (name, email address, and profile avatar).'
                    : 'Saat Anda masuk menggunakan Google OAuth di a-holo.my.id, situs ini hanya meminta akses profil dasar berupa nama, alamat email, dan foto profil Google.') ?>
            </p>
        </div>
    </section>

    <section class="section-row">
        <div class="section-label">
            <span class="section-num">02</span>
            <h2 class="section-title"><?= e($lang === 'en' ? 'How Data is Used' : 'Penggunaan Data') ?></h2>
        </div>
        <div class="section-body">
            <p>
                <?= e($lang === 'en'
                    ? 'Your Google name is displayed alongside messages you choose to post in Public Chat, and your email is used solely to verify inquiries sent via Contact or Admin authorization. Data is stored securely in Supabase and is never sold or shared with third-party advertisers.'
                    : 'Nama Google Anda ditampilkan pada pesan yang Anda kirim di Chat Publik, sedangkan email digunakan untuk verifikasi pengirim formulir Kontak dan otorisasi pengelola Admin. Data disimpan di Supabase dan tidak pernah dijual atau dibagikan kepada pihak ketiga.') ?>
            </p>
        </div>
    </section>
</main>
<?php
render_page_end('');
