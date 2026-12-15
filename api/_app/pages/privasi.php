<?php
declare(strict_types=1);

/**
 * Halaman Kebijakan Privasi - Holo
 */

require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$lang = current_lang();
render_page_start('');
?>
<main class="page-container">
    <div class="page-head">
        <span class="page-kicker"><?= e($lang === 'en' ? 'Trust & Transparency' : 'Transparansi & Privasi') ?></span>
        <h1 class="page-title"><?= e($lang === 'en' ? 'Privacy Policy' : 'Kebijakan Privasi') ?></h1>
        <p class="page-subtitle">
            <?= e($lang === 'en'
                ? 'How Holo respects and protects your Google Sign-In profile, public discussions, and project inquiries.'
                : 'Komitmen Holo dalam menjaga keamanan informasi profil Google, pesan diskusi, dan detail kebutuhan proyek Anda.') ?>
        </p>
    </div>

    <section class="section-row">
        <div class="section-label">
            <span class="section-num">01</span>
            <h2 class="section-title"><?= e($lang === 'en' ? 'Information Collected' : 'Data yang Digunakan') ?></h2>
        </div>
        <div class="section-body">
            <p>
                <?= e($lang === 'en'
                    ? 'When signing in via Google on a-holo.my.id, this portfolio requests only basic public profile details: your name, email address, and profile picture.'
                    : 'Saat Anda masuk menggunakan akun Google di a-holo.my.id, aplikasi ini hanya membaca profil dasar berupa nama, alamat email, dan foto profil Anda.') ?>
            </p>
        </div>
    </section>

    <section class="section-row">
        <div class="section-label">
            <span class="section-num">02</span>
            <h2 class="section-title"><?= e($lang === 'en' ? 'Purpose & Protection' : 'Tujuan Penggunaan') ?></h2>
        </div>
        <div class="section-body">
            <p>
                <?= e($lang === 'en'
                    ? 'Your display name appears alongside comments or performance reviews you post in Public Chat, and your email helps verify legitimate inquiries submitted through the Contact page. Your personal data is never sold or shared with third parties.'
                    : 'Nama Anda ditampilkan pada pesan atau ulasan yang Anda kirimkan di Chat Publik, sedangkan email digunakan untuk memverifikasi pengirim pesan di halaman Kontak serta otorisasi pengelola. Data Anda dijaga kerahasiaannya dan tidak pernah dibagikan ke pihak lain.') ?>
            </p>
        </div>
    </section>
</main>
<?php
render_page_end('');
