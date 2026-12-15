<?php
declare(strict_types=1);

/**
 * Sistem Penerjemah Web (Bahasa Indonesia & English) dengan Gaya Bahasa Profesional & Natural
 */

if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $chosen = (string) $_GET['lang'];
    $_COOKIE['holo_lang'] = $chosen;
    if (!headers_sent()) {
        setcookie('holo_lang', $chosen, [
            'expires'  => time() + (86400 * 30),
            'path'     => '/',
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }
}

function current_lang(): string
{
    $lang = $_COOKIE['holo_lang'] ?? 'id';
    return in_array($lang, ['id', 'en'], true) ? $lang : 'id';
}

function lang_switch_url(string $targetLang): string
{
    $params = $_GET;
    $params['lang'] = $targetLang;
    unset($params['_route']);
    $path = strtok($_SERVER['REQUEST_URI'] ?? '/index.php', '?') ?: '/index.php';
    return $path . '?' . http_build_query($params);
}

function t(string $key): string
{
    static $dict = [
        // Navigasi & Umum
        'nav_search'         => ['id' => 'Pencarian', 'en' => 'Search'],
        'nav_beranda'        => ['id' => 'Beranda', 'en' => 'Home'],
        'nav_tentang'        => ['id' => 'Tentang', 'en' => 'About'],
        'nav_proyek'         => ['id' => 'Proyek', 'en' => 'Projects'],
        'nav_galeri'         => ['id' => 'Galeri', 'en' => 'Gallery'],
        'nav_dasbor'         => ['id' => 'Dasbor', 'en' => 'Dashboard'],
        'nav_chat'           => ['id' => 'Chat Publik', 'en' => 'Public Chat'],
        'nav_kontak'         => ['id' => 'Kontak', 'en' => 'Contact'],
        'nav_admin'          => ['id' => 'Admin', 'en' => 'Admin'],
        'search_placeholder' => ['id' => 'Telusuri portofolio Holo...', 'en' => 'Search Holo portfolio...'],
        'search_mini_ph'     => ['id' => 'Cari di portofolio...', 'en' => 'Search portfolio...'],
        'login_google'       => ['id' => 'Masuk dengan Google', 'en' => 'Sign in with Google'],
        'logout'             => ['id' => 'Keluar', 'en' => 'Sign Out'],

        // Halaman 1: Pencarian
        'search_found'       => ['id' => 'Ditemukan', 'en' => 'Found'],
        'search_results_for' => ['id' => 'hasil untuk', 'en' => 'results for'],
        'search_not_found'   => ['id' => 'Hasil untuk', 'en' => 'Your search for'],
        'search_not_found2'  => ['id' => 'belum ditemukan.', 'en' => 'did not match any section.'],
        'search_tip_1'       => ['id' => 'Coba kata kunci: Beranda, Tentang, Proyek, Galeri, Dasbor, Chat, atau Kontak.', 'en' => 'Try keywords: Beranda, Home, About, Projects, Gallery, Dashboard, Chat, or Contact.'],

        // Halaman 2: Beranda (Sapaan + Skill Frontend & Backend dengan Ikon)
        'hero_badge'         => ['id' => 'Tersedia untuk Kolaborasi & Pembuatan Proyek', 'en' => 'Available for Collaboration & Custom Projects'],
        'hero_greeting'      => ['id' => 'Halo, saya Holo.', 'en' => 'Hello, I\'m Holo.'],
        'hero_sub'           => ['id' => 'Software Engineer, Web Developer & Anak Teknik.', 'en' => 'Software Engineer, Web Developer & Engineering Builder.'],
        'hero_lead'          => ['id' => 'Saya memadukan ketelitian ilmu teknik dengan kreativitas pengembangan web modern untuk membangun aplikasi yang cepat, tangguh, dan nyaman digunakan. Mulai dari merancang antarmuka yang memanjakan mata hingga membangun logika server yang solid, setiap baris kode saya arahkan untuk menghadirkan solusi nyata bagi pengguna dan bisnis Anda.', 'en' => 'I combine engineering precision with modern web craftsmanship to build fast, resilient, and intuitive applications. From pixel-clean user interfaces to rock-solid backend architecture, every line of code is crafted to deliver real value for users and businesses.'],
        'hero_cta_projects'  => ['id' => 'Jelajahi Karya Saya', 'en' => 'Explore My Works'],
        'hero_cta_contact'   => ['id' => 'Pesan Jasa & Konsultasi', 'en' => 'Hire Me / Consultation'],

        'sec_skill'          => ['id' => 'Keahlian & Teknologi', 'en' => 'Skills & Technologies'],
        'sec_skill_lead'     => ['id' => 'Rangkaian bahasa pemrograman, framework, dan perangkat teknik yang saya kuasai untuk membangun aplikasi dari sisi tampilan hingga infrastruktur server.', 'en' => 'Languages, frameworks, and engineering tools I master to craft complete applications from polished user interfaces down to reliable server architecture.'],
        'skill_fe_title'     => ['id' => 'Pengembangan Frontend', 'en' => 'Frontend Development'],
        'skill_be_title'     => ['id' => 'Pengembangan Backend & Database', 'en' => 'Backend & Database Engineering'],

        // Halaman 3: Tentang
        'about_kicker'       => ['id' => 'Profil Pribadi', 'en' => 'Personal Profile'],
        'about_title'        => ['id' => 'Mengenal Holo Lebih Dekat', 'en' => 'Getting to Know Holo'],
        'about_sub'          => ['id' => 'Perjalanan berkarya, pencapaian terpilih, serta latar belakang pendidikan yang membentuk ketelitian saya dalam setiap proyek.', 'en' => 'My journey, notable achievements, and academic foundation that shape precision in every project I deliver.'],
        'about_me'           => ['id' => 'Tentang Saya', 'en' => 'About Me'],
        'about_focus'        => ['id' => 'Fokus Utama', 'en' => 'Core Focus'],
        'about_ach'          => ['id' => 'Prestasi & Pencapaian', 'en' => 'Achievements & Milestones'],
        'about_edu'          => ['id' => 'Riwayat Pendidikan', 'en' => 'Education'],
        'about_empty'        => ['id' => 'Cerita dan catatan bagian ini sedang disiapkan agar segera tampil lengkap.', 'en' => 'Details for this section are currently being curated and will be published soon.'],

        // Halaman 4: Proyek
        'proj_kicker'        => ['id' => 'Portofolio Karya', 'en' => 'Selected Works'],
        'proj_title'         => ['id' => 'Proyek & Studi Kasus', 'en' => 'Projects & Case Studies'],
        'proj_sub'           => ['id' => 'Kumpulan solusi digital dan sistem teknik yang telah saya rancang untuk menjawab berbagai tantangan nyata.', 'en' => 'A curated showcase of digital solutions and engineering systems built to solve real-world challenges.'],
        'proj_empty_title'   => ['id' => 'Etalase Proyek Sedang Dikurasi', 'en' => 'Project Showcase Being Curated'],
        'proj_empty_desc'    => ['id' => 'Daftar proyek pilihan akan segera hadir di sini. Sementara itu, Anda dapat meninjau aktivitas pengembangan di halaman Galeri dan Dasbor.', 'en' => 'Selected project case studies are being prepared. Meanwhile, feel free to explore ongoing work in the Gallery and Dashboard.'],

        // Halaman 5: Galeri
        'gal_kicker'         => ['id' => 'Eksplorasi & Rilis', 'en' => 'Showcase & Releases'],
        'gal_title'          => ['id' => 'Galeri Karya & Repositori', 'en' => 'Works & Repository Gallery'],
        'gal_sub'            => ['id' => 'Telusuri repositori kode terbuka, proyek yang sedang dalam tahap pengembangan, serta karya yang telah rampung dikerjakan.', 'en' => 'Browse open-source repositories, upcoming initiatives in progress, and completed digital products.'],
        'gal_all'            => ['id' => 'Semua', 'en' => 'All'],
        'gal_repo'           => ['id' => 'Repositori', 'en' => 'Repositories'],
        'gal_upcoming'       => ['id' => 'Akan Datang', 'en' => 'Upcoming'],
        'gal_completed'      => ['id' => 'Sudah Selesai', 'en' => 'Completed'],
        'gal_empty'          => ['id' => 'Belum ada karya pada kategori ini saat ini. Nantikan pembaruan berikutnya.', 'en' => 'No items are listed in this category yet. Stay tuned for upcoming updates.'],
        'gal_repo_open'      => ['id' => 'Lihat Kode', 'en' => 'View Code'],

        // Halaman 6: Dasbor
        'dash_kicker'        => ['id' => 'Jejak Konsistensi', 'en' => 'Consistency & Output'],
        'dash_title'         => ['id' => 'Dasbor Aktivitas Berkarya', 'en' => 'Coding & Activity Dashboard'],
        'dash_sub'           => ['id' => 'Transparansi ritme kerja dan konsistensi pengembangan proyek saya dalam tampilan data harian, kalender aktivitas, bulanan, hingga tahunan.', 'en' => 'A transparent view of my coding rhythm and engineering output across daily activity, calendar view, monthly trends, and yearly milestones.'],
        'dash_daily'         => ['id' => 'Harian', 'en' => 'Daily'],
        'dash_monthly'       => ['id' => 'Bulanan', 'en' => 'Monthly'],
        'dash_yearly'        => ['id' => 'Tahunan', 'en' => 'Yearly'],
        'dash_total_contrib' => ['id' => 'Total Kontribusi', 'en' => 'Total Contributions'],
        'dash_total_repos'   => ['id' => 'Repositori Aktif', 'en' => 'Active Repositories'],
        'dash_active_days'   => ['id' => 'Hari Produktif', 'en' => 'Productive Days'],
        'dash_peak'          => ['id' => 'Puncak Aktivitas', 'en' => 'Peak Activity'],
        'dash_chart_title'   => ['id' => 'Grafik Ritme Kontribusi', 'en' => 'Contribution Rhythm Chart'],
        'dash_cal_title'     => ['id' => 'Kalender Aktivitas', 'en' => 'Activity Calendar'],
        'dash_recent'        => ['id' => 'Pembaruan Terbaru', 'en' => 'Recent Updates'],
        'dash_refresh'       => ['id' => 'Perbarui Data', 'en' => 'Refresh Data'],

        // Halaman 7: Chat Publik
        'chat_kicker'        => ['id' => 'Ruang Komunitas', 'en' => 'Community Space'],
        'chat_title'         => ['id' => 'Diskusi & Apresiasi Pengunjung', 'en' => 'Public Discussion & Reviews'],
        'chat_sub'           => ['id' => 'Punya pertanyaan seputar karya saya, ingin berdiskusi, atau memberi penilaian atas hasil kerja saya? Sampaikan langsung di sini.', 'en' => 'Have a question about my work, want to spark a discussion, or share a performance review? Leave your thoughts openly here.'],
        'chat_avg_rating'    => ['id' => 'Penilaian Kinerja Rata-rata', 'en' => 'Average Rating'],
        'chat_total_msg'     => ['id' => 'Total Ulasan & Pesan', 'en' => 'Total Messages'],
        'chat_login_req'     => ['id' => 'Silakan masuk menggunakan akun Google Anda dalam satu klik untuk ikut berdiskusi, bertanya, atau memberi penilaian.', 'en' => 'Sign in with Google in one click to join the conversation, ask questions, or leave a review.'],
        'chat_send'          => ['id' => 'Kirim Pesan', 'en' => 'Post Message'],
        'chat_reply'         => ['id' => 'Balas', 'en' => 'Reply'],

        // Halaman 8: Kontak
        'contact_kicker'     => ['id' => 'Kolaborasi & Pemesanan Jasa', 'en' => 'Collaboration & Inquiries'],
        'contact_title'      => ['id' => 'Mari Bangun Sesuatu Bersama', 'en' => 'Let\'s Build Something Great'],
        'contact_sub'        => ['id' => 'Terbuka untuk pembuatan website, sistem berbasis PHP, proyek teknik, maupun diskusi kolaborasi. Hubungi saya lewat kanal favorit Anda.', 'en' => 'Available for web development, PHP systems, engineering builds, and collaborations. Reach out through your preferred channel below.'],
        'contact_social'     => ['id' => 'Media Sosial & Kode', 'en' => 'Social Media & Code'],
        'contact_wa_title'   => ['id' => 'Pesan Jasa via WhatsApp atau Email', 'en' => 'Send Project Brief via WhatsApp or Email'],
        'contact_wa_login'   => ['id' => 'Untuk kenyamanan dan keamanan komunikasi, silakan masuk dengan akun Google Anda terlebih dahulu sebelum mengirim detail proyek.', 'en' => 'To keep communication verified and spam-free, please sign in with your Google account before sending your brief.'],
        'contact_name'       => ['id' => 'Nama Lengkap', 'en' => 'Full Name'],
        'contact_email'      => ['id' => 'Alamat Email Anda', 'en' => 'Your Email Address'],
        'contact_explain'    => ['id' => 'Ceritakan Kebutuhan atau Proyek Anda', 'en' => 'Describe Your Project or Needs'],
        'contact_file'       => ['id' => 'Lampiran Dokumen Brief (.docx, .ppt/.pptx, .xls/.xlsx — jika ada)', 'en' => 'Brief Attachment (.docx, .ppt/.pptx, .xls/.xlsx — optional)'],
        'contact_send_wa'    => ['id' => 'Kirim ke WhatsApp', 'en' => 'Send via WhatsApp'],
        'contact_send_email' => ['id' => 'Kirim ke Email', 'en' => 'Send via Email'],

        // Halaman Admin
        'admin_title'        => ['id' => 'Ruang Pengelola Portofolio', 'en' => 'Portfolio Management Studio'],
        'admin_sub'          => ['id' => 'Kelola profil Tentang, daftar Prestasi, riwayat Pendidikan, Proyek, Galeri, serta tinjau pesan masuk dari pengunjung.', 'en' => 'Manage your About profile, Achievements, Education, Projects, Gallery, and incoming visitor inquiries in one place.'],
        'admin_manage_btn'   => ['id' => 'Kelola Konten', 'en' => 'Manage Content'],
    ];

    $lang = current_lang();
    return $dict[$key][$lang] ?? $dict[$key]['id'] ?? $key;
}
