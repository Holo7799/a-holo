<?php
declare(strict_types=1);

/**
 * Sistem Penerjemah Web (Bahasa Indonesia & English) berbasis Cookie
 * agar persisten di lingkungan serverless (Vercel) maupun localhost.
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
        'search_mini_ph'     => ['id' => 'Cari di Holo...', 'en' => 'Search Holo...'],
        'login_google'       => ['id' => 'Masuk dengan Google', 'en' => 'Sign in with Google'],
        'logout'             => ['id' => 'Keluar', 'en' => 'Sign Out'],
        'footer_tagline'     => ['id' => 'Portofolio Teknik & Arsitektur Web · Dibangun dengan PHP & Supabase', 'en' => 'Engineering & Web Architecture Portfolio · Built with PHP & Supabase'],

        // Halaman 1: Pencarian
        'search_found'       => ['id' => 'Ditemukan', 'en' => 'Found'],
        'search_results_for' => ['id' => 'hasil untuk', 'en' => 'results for'],
        'search_not_found'   => ['id' => 'Penelusuran untuk', 'en' => 'Your search for'],
        'search_not_found2'  => ['id' => 'tidak ditemukan di indeks portofolio.', 'en' => 'did not match any portfolio index.'],
        'search_tip_1'       => ['id' => 'Coba kata kunci: Beranda, Tentang, Proyek, Galeri, Dasbor, Chat, atau Kontak.', 'en' => 'Try keywords: Beranda, Home, About, Projects, Gallery, Dashboard, Chat, or Contact.'],

        // Halaman 2: Beranda (Profesional & Komprehensif)
        'hero_badge'         => ['id' => 'Beranda · Tersedia untuk Kolaborasi Teknik', 'en' => 'Home · Open for Engineering Collaboration'],
        'hero_greeting'      => ['id' => 'Saya Holo.', 'en' => 'I am Holo.'],
        'hero_sub'           => ['id' => 'Merancang Sistem Teknik, Web PHP, dan Solusi Digital Terstruktur.', 'en' => 'Engineering Structured Systems, PHP Web Platforms & Digital Solutions.'],
        'hero_lead'          => ['id' => 'Selamat datang di ruang portofolio resmi saya. Berangkat dari latar belakang keteknikan, saya berfokus pada rekayasa perangkat lunak berbasis PHP, arsitektur database PostgreSQL/Supabase, integrasi perangkat lunak dan sistem tertanam, hingga penerapan cloud serverless yang bersih dan terukur.', 'en' => 'Welcome to my official portfolio. Grounded in engineering discipline, I focus on PHP software architecture, PostgreSQL/Supabase data systems, hardware-software integration, and clean serverless cloud deployments.'],
        'hero_cta_projects'  => ['id' => 'Lihat Proyek', 'en' => 'Explore Projects'],
        'hero_cta_about'     => ['id' => 'Profil & Riwayat', 'en' => 'Profile & Background'],
        'meta_alias'         => ['id' => 'Identitas', 'en' => 'Identity'],
        'meta_field'         => ['id' => 'Disiplin', 'en' => 'Discipline'],
        'meta_field_val'     => ['id' => 'Teknik & Rekayasa Sistem', 'en' => 'Engineering & Systems'],
        'meta_lang'          => ['id' => 'Arsitektur Inti', 'en' => 'Core Architecture'],
        'meta_platform'      => ['id' => 'Infrastruktur', 'en' => 'Infrastructure'],

        'sec_intro'          => ['id' => 'Pendekatan & Prinsip Kerja', 'en' => 'Engineering Philosophy'],
        'intro_p1'           => ['id' => 'Sebagai seorang anak teknik, saya memandang pengembangan perangkat lunak layaknya merancang mesin presisi: setiap modul harus memiliki tanggung jawab yang jelas, minim ketergantungan yang rapuh, aman secara autentikasi, dan cepat diukur performanya.', 'en' => 'As an engineering student and builder, I treat software like precision machinery: every module must have clear boundaries, minimal fragile dependencies, solid authentication security, and measurable performance.'],
        'intro_p2'           => ['id' => 'Melalui arsitektur PHP murni yang dipadukan dengan Supabase PostgreSQL, GitHub workflow, dan deployment serverless di Vercel, seluruh portofolio ini dirancang untuk beroperasi secara ringan, transparan, dan mudah dikelola secara terpusat.', 'en' => 'Combining pure PHP architecture with Supabase PostgreSQL, GitHub workflows, and serverless deployment on Vercel, this portfolio is engineered to run lean, transparent, and centrally manageable.'],

        'sec_skill'          => ['id' => 'Kompetensi & Keahlian Teknis', 'en' => 'Technical Capabilities & Stack'],
        'skill_cat_1'        => ['id' => 'Rekayasa Backend & PHP', 'en' => 'Backend & PHP Engineering'],
        'skill_cat_1_desc'   => ['id' => 'Perancangan logika server, REST API, autentikasi OAuth 2.0, keamanan sesi HMAC, serta arsitektur serverless PHP.', 'en' => 'Server-side architecture, REST APIs, OAuth 2.0 authentication, HMAC session security, and serverless PHP runtimes.'],
        'skill_cat_2'        => ['id' => 'Basis Data & Cloud Storage', 'en' => 'Database & Cloud Storage'],
        'skill_cat_2_desc'   => ['id' => 'Pemodelan relasional PostgreSQL di Supabase, Row Level Security (RLS), manajemen migrasi skema, SQLite, dan MySQL.', 'en' => 'Relational modeling in Supabase PostgreSQL, Row Level Security (RLS), schema migrations, SQLite, and MySQL.'],
        'skill_cat_3'        => ['id' => 'Antarmuka UI/UX & Visualisasi', 'en' => 'UI/UX Interface & Visualization'],
        'skill_cat_3_desc'   => ['id' => 'Desain editorial minimalis, sistem responsif HTML5/CSS3 modern, rendering grafik SVG server-side, dan lokalisasi dwibahasa.', 'en' => 'Minimalist editorial layouts, modern responsive HTML5/CSS3, server-rendered SVG charts, and bilingual localization.'],
        'skill_cat_4'        => ['id' => 'Sistem Teknik, IoT & DevOps', 'en' => 'Engineering Systems, IoT & DevOps'],
        'skill_cat_4_desc'   => ['id' => 'Pemikiran analitis keteknikan, telemetri mikrokontroler (ESP32/Arduino), kontrol versi Git/GitHub, serta manajemen DNS & Vercel.', 'en' => 'Analytical engineering mindset, microcontroller telemetry (ESP32/Arduino), Git/GitHub version control, and DNS & Vercel ops.'],

        'sec_workflow'       => ['id' => 'Ekosistem Portofolio', 'en' => 'Portfolio Ecosystem'],
        'wf_1_title'         => ['id' => 'Sinkronisasi GitHub Otomatis', 'en' => 'Live GitHub Telemetry'],
        'wf_1_desc'          => ['id' => 'Dasbor membaca aktivitas harian, bulanan, dan tahunan langsung dari repositori GitHub secara real-time.', 'en' => 'Dashboard fetches daily, monthly, and yearly activity metrics directly from GitHub repositories in real time.'],
        'wf_2_title'         => ['id' => 'Kontrol Penuh via Supabase', 'en' => 'Supabase Cloud Control'],
        'wf_2_desc'          => ['id' => 'Seluruh profil, prestasi, pendidikan, proyek, galeri, dan komunikasi tersimpan rapi dalam PostgreSQL.', 'en' => 'Profile, achievements, education, projects, gallery, and communications persist cleanly in Supabase PostgreSQL.'],
        'wf_3_title'         => ['id' => 'Autentikasi Google & Ruang Admin', 'en' => 'Google OAuth & Admin Mode'],
        'wf_3_desc'          => ['id' => 'Pengunjung masuk sekali klik dengan Google, sedangkan pengelola dapat menyunting konten melalui panel Admin terproteksi.', 'en' => 'Visitors authenticate seamlessly with Google OAuth while the owner manages content through a locked Admin workspace.'],

        // Halaman 3: Tentang
        'about_title'        => ['id' => 'Tentang Holo', 'en' => 'About Holo'],
        'about_sub'          => ['id' => 'Profil profesional, rekam jejak prestasi, dan latar belakang pendidikan yang dikelola melalui Supabase.', 'en' => 'Professional profile, verified achievements, and engineering education managed via Supabase.'],
        'about_me'           => ['id' => 'Profil & Ringkasan', 'en' => 'Profile & Summary'],
        'about_focus'        => ['id' => 'Fokus Keahlian', 'en' => 'Primary Focus'],
        'about_ach'          => ['id' => 'Prestasi & Pencapaian', 'en' => 'Achievements & Milestones'],
        'about_edu'          => ['id' => 'Pendidikan', 'en' => 'Education'],
        'about_empty'        => ['id' => 'Data bagian ini masih kosong di database Supabase. Silakan isi melalui halaman Admin.', 'en' => 'This section is currently empty in Supabase. Add entries via the Admin page.'],

        // Halaman 4: Proyek
        'proj_title'         => ['id' => 'Proyek & Karya Teknik', 'en' => 'Projects & Engineering Works'],
        'proj_sub'           => ['id' => 'Dokumentasi proyek terpilih yang terhubung langsung ke basis data Supabase.', 'en' => 'Selected engineering works and technical systems connected directly to Supabase.'],
        'proj_empty_title'   => ['id' => 'Belum Ada Proyek Dipublikasikan', 'en' => 'No Published Projects Yet'],
        'proj_empty_desc'    => ['id' => 'Database proyek sudah siap dan menunggu entri pertama Anda melalui panel Admin.', 'en' => 'The project database is ready and awaiting your first entry via the Admin workspace.'],

        // Halaman 5: Galeri
        'gal_title'          => ['id' => 'Galeri Karya & Repositori', 'en' => 'Works & Repository Gallery'],
        'gal_sub'            => ['id' => 'Etalase publik untuk meninjau repositori GitHub, rencana proyek akan datang, dan karya yang telah selesai.', 'en' => 'Public showcase of GitHub repositories, upcoming initiatives, and completed builds.'],
        'gal_all'            => ['id' => 'Semua', 'en' => 'All'],
        'gal_repo'           => ['id' => 'Repositori', 'en' => 'Repositories'],
        'gal_upcoming'       => ['id' => 'Akan Datang', 'en' => 'Upcoming'],
        'gal_completed'      => ['id' => 'Sudah Selesai', 'en' => 'Completed'],
        'gal_empty'          => ['id' => 'Belum ada item di kategori galeri ini. Tambahkan atau sinkronkan melalui halaman Admin.', 'en' => 'No items in this gallery category yet. Add or sync items via the Admin page.'],
        'gal_repo_open'      => ['id' => 'Buka di GitHub', 'en' => 'View on GitHub'],

        // Halaman 6: Dasbor (Live GitHub)
        'dash_title'         => ['id' => 'Dasbor Aktivitas GitHub', 'en' => 'GitHub Activity Dashboard'],
        'dash_sub'           => ['id' => 'Pelacakan otomatis frekuensi aktivitas kode, commit, dan pengelolaan repositori dari akun GitHub Holo7799 secara harian, bulanan, dan tahunan.', 'en' => 'Automated live tracking of coding activity, commits, and repository updates from GitHub Holo7799 across daily, monthly, and yearly timelines.'],
        'dash_daily'         => ['id' => 'Harian', 'en' => 'Daily'],
        'dash_monthly'       => ['id' => 'Bulanan', 'en' => 'Monthly'],
        'dash_yearly'        => ['id' => 'Tahunan', 'en' => 'Yearly'],
        'dash_total_contrib' => ['id' => 'Total Kontribusi', 'en' => 'Total Contributions'],
        'dash_total_repos'   => ['id' => 'Repositori Publik', 'en' => 'Public Repositories'],
        'dash_active_days'   => ['id' => 'Hari Produktif', 'en' => 'Active Days'],
        'dash_peak'          => ['id' => 'Periode Teraktif', 'en' => 'Peak Period'],
        'dash_chart_title'   => ['id' => 'Grafik Aktivitas GitHub', 'en' => 'GitHub Activity Chart'],
        'dash_table_title'   => ['id' => 'Rincian Aktivitas per Periode', 'en' => 'Breakdown by Period'],
        'dash_recent'        => ['id' => 'Aktivitas & Repositori GitHub Terbaru', 'en' => 'Recent GitHub Activity & Repositories'],
        'dash_refresh'       => ['id' => 'Segarkan Data GitHub', 'en' => 'Sync GitHub Now'],

        // Halaman 7: Chat Publik
        'chat_title'         => ['id' => 'Chat Publik & Penilaian', 'en' => 'Public Chat & Reviews'],
        'chat_sub'           => ['id' => 'Ruang komunikasi terbuka untuk berdiskusi, mengajukan pertanyaan teknis, serta memberikan nilai kinerja bagi Holo.', 'en' => 'Open community thread for technical questions, discussion, and performance feedback for Holo.'],
        'chat_avg_rating'    => ['id' => 'Skor Kinerja Rata-rata', 'en' => 'Average Performance Score'],
        'chat_total_msg'     => ['id' => 'Total Kontribusi Pesan', 'en' => 'Total Messages'],
        'chat_login_req'     => ['id' => 'Masuk menggunakan akun Google Anda dalam satu klik untuk menulis pesan, bertanya, membalas, atau memberi nilai kinerja.', 'en' => 'Sign in with Google in one click to post messages, ask questions, reply, or submit a performance rating.'],
        'chat_send'          => ['id' => 'Kirim Pesan', 'en' => 'Publish Message'],
        'chat_reply'         => ['id' => 'Balas', 'en' => 'Reply'],

        // Halaman 8: Kontak
        'contact_title'      => ['id' => 'Kontak & Kolaborasi', 'en' => 'Contact & Collaboration'],
        'contact_sub'        => ['id' => 'Terhubung melalui kanal media sosial resmi atau kirimkan detail kebutuhan Anda langsung menuju WhatsApp.', 'en' => 'Connect through official social channels or send your project brief directly to WhatsApp.'],
        'contact_social'     => ['id' => 'Kanal Resmi', 'en' => 'Official Channels'],
        'contact_wa_title'   => ['id' => 'Pesan Langsung ke WhatsApp', 'en' => 'Direct Message to WhatsApp'],
        'contact_wa_login'   => ['id' => 'Untuk menjaga keamanan komunikasi, silakan login dengan akun Google terlebih dahulu sebelum mengirim pesan ke WhatsApp.', 'en' => 'To keep communication verified, please sign in with your Google account before sending a WhatsApp inquiry.'],
        'contact_name'       => ['id' => 'Nama Lengkap', 'en' => 'Full Name'],
        'contact_email'      => ['id' => 'Alamat Email', 'en' => 'Email Address'],
        'contact_explain'    => ['id' => 'Penjelasan / Kebutuhan', 'en' => 'Explanation / Brief'],
        'contact_file'       => ['id' => 'Lampiran Dokumen (.docx, .ppt/.pptx, .xls/.xlsx — jika ada)', 'en' => 'Document Attachment (.docx, .ppt/.pptx, .xls/.xlsx — optional)'],
        'contact_submit'     => ['id' => 'Kirim ke WhatsApp', 'en' => 'Send to WhatsApp'],

        // Halaman Admin
        'admin_title'        => ['id' => 'Panel Kontrol Admin', 'en' => 'Admin Control Panel'],
        'admin_sub'          => ['id' => 'Ruang pengelolaan konten portofolio yang terhubung langsung ke basis data cloud Supabase.', 'en' => 'Centralized portfolio content workspace connected directly to Supabase cloud database.'],
        'admin_manage_btn'   => ['id' => 'Kelola di Halaman Admin', 'en' => 'Manage in Admin'],
    ];

    $lang = current_lang();
    return $dict[$key][$lang] ?? $dict[$key]['id'] ?? $key;
}
