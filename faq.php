<?php
require 'koneksi.php';

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: login.php");
    exit;
}

$nama_user  = $_SESSION['nama'];
$peran_user = $_SESSION['peran'];

$daftar_faq = [
    [
        'tanya' => 'Bagaimana cara mengunggah karya atau aset digital baru?',
        'jawab' => 'Klik tombol "+ Unggah Karya" di bagian atas halaman atau buka menu Dashboard. Di halaman Unggah Karya, kamu bisa drag & drop file langsung atau klik "Browse Files", lalu lengkapi judul, kategori, dan deskripsi sebelum menekan tombol "Publikasikan Karya".'
    ],
    [
        'tanya' => 'Format file apa saja yang didukung oleh AsetKu?',
        'jawab' => 'AsetKu mendukung berbagai format aset digital, yaitu Vektor (SVG, AI, EPS), Raster (PNG, JPG, WEBP, GIF), Video (MP4, MOV, AVI, MKV, WEBM), dan Dokumen (PDF, DOCX).'
    ],
    [
        'tanya' => 'Apa fungsi tombol "Generate Metadata" saat mengunggah?',
        'jawab' => 'Fitur ini membantu mengisi otomatis kolom Judul, Kategori/Format, dan Deskripsi berdasarkan nama serta ukuran file yang kamu pilih, sehingga proses unggah jadi lebih cepat.'
    ],
    [
        'tanya' => 'Bagaimana cara menyimpan karya ke daftar Favorit?',
        'jawab' => 'Cukup klik ikon hati (Love) pada kartu karya di Galeri Utama atau di halaman Detail Karya. Semua karya yang kamu sukai bisa dilihat kembali di halaman Profil pada tab "Favorit".'
    ],
    [
        'tanya' => 'Bagaimana cara menghapus karya yang sudah saya unggah?',
        'jawab' => 'Buka halaman Dashboard, cari karya yang ingin dihapus pada bagian "Karya Saya", lalu klik tombol "Hapus". File akan terhapus permanen dari server dan database.'
    ],
    [
        'tanya' => 'Ke mana saya harus melapor jika menemukan kendala atau pelanggaran?',
        'jawab' => 'Buka menu sidebar di pojok kanan atas, lalu pilih "Pengaduan & Lapor" untuk mengirimkan laporan masalah teknis, bug, atau konten yang melanggar.'
    ],
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - AsetKu</title>
    <link rel="icon" type="image/png" href="assets/logo_asetku.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' }
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body class="bg-[#F8FAFC] dark:bg-slate-900 text-[#0F172A] dark:text-slate-100 min-h-screen transition-colors duration-200 flex flex-col">

    <nav class="bg-white/90 dark:bg-slate-800/90 backdrop-blur border-b border-slate-200 dark:border-slate-700 sticky top-0 z-20 transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-4 sm:gap-6">
                <a href="index.php" class="flex items-center gap-2 shrink-0">
                    <img src="assets/logo_asetku.png" alt="AsetKu" class="h-7 sm:h-8 w-auto object-contain">
                </a>

                <div class="hidden md:flex items-center gap-5 text-sm">
                    <a href="index.php" class="text-slate-600 dark:text-slate-300 hover:text-[#2563EB] dark:hover:text-blue-400 font-medium transition">Galeri Utama</a>
                    <a href="dashboard.php" class="text-slate-600 dark:text-slate-300 hover:text-[#2563EB] dark:hover:text-blue-400 font-medium transition">Dashboard</a>
                    <a href="profil.php" class="text-slate-600 dark:text-slate-300 hover:text-[#2563EB] dark:hover:text-blue-400 font-medium transition">Profil</a>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <a href="unggah.php" class="bg-[#2563EB] hover:bg-blue-700 text-white px-3 sm:px-4 py-1.5 sm:py-2 rounded-full text-xs font-semibold transition whitespace-nowrap">
                    + Unggah<span class="hidden sm:inline"> Karya</span>
                </a>

                <button onclick="toggleTheme()" id="themeBtn" class="px-3 py-1.5 rounded-full bg-slate-100 dark:bg-slate-700 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white border border-slate-200 dark:border-slate-600 text-xs font-semibold transition">
                    Dark
                </button>

                <button onclick="toggleSidebar()" class="p-2 rounded-full bg-slate-100 dark:bg-slate-700 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-white hover:text-white border border-slate-200 dark:border-slate-600 transition" aria-label="Buka Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>
    </nav>

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/40 dark:bg-black/60 z-30 hidden"></div>

    <aside id="sidebarDrawer" class="fixed top-0 right-0 h-full w-72 max-w-[85vw] bg-white dark:bg-slate-800 border-l border-slate-200 dark:border-slate-700 z-40 transform translate-x-full transition-transform duration-300 ease-in-out flex flex-col justify-between p-6 shadow-xl overflow-y-auto">
        <div>
            <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-200 dark:border-slate-700">
                <span class="text-base font-bold text-[#0F172A] dark:text-blue-400">Menu</span>
                <button onclick="toggleSidebar()" class="text-slate-400 hover:text-[#0F172A] dark:hover:text-white text-2xl leading-none">&times;</button>
            </div>

            <div class="mb-6 bg-slate-50 dark:bg-slate-900/60 p-3 rounded-xl border border-slate-200 dark:border-slate-700">
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Login sebagai:</p>
                <p class="text-sm font-semibold text-[#0F172A] dark:text-white truncate"><?= htmlspecialchars($nama_user) ?></p>
                <span class="inline-block mt-1 text-[10px] bg-blue-100 dark:bg-blue-900/50 text-[#2563EB] dark:text-blue-300 font-semibold px-2 py-0.5 rounded uppercase"><?= htmlspecialchars($peran_user) ?></span>
            </div>

            <div class="space-y-2">
                <a href="index.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                    Galeri Utama
                </a>
                <a href="dashboard.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                    Dashboard & Unggah
                </a>
                <a href="profil.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                    Toolbar / Profil
                </a>
                <a href="faq.php" class="block w-full bg-[#2563EB] text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                    FAQ
                </a>
                <a href="pengaduan.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                    Pengaduan & Lapor
                </a>
            </div>
        </div>

        <a href="logout.php" class="block w-full text-center bg-red-600 hover:bg-red-700 text-white py-2.5 rounded-lg text-sm font-semibold transition mt-6">
            Logout
        </a>
    </aside>

    <main class="max-w-3xl mx-auto px-4 sm:px-6 py-6 sm:py-10 w-full flex-1">
        <div class="text-center mb-6 sm:mb-8">
            <h1 class="text-2xl sm:text-3xl font-bold text-[#0F172A] dark:text-white">Pertanyaan yang Sering Diajukan</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-2">
                Temukan jawaban cepat seputar penggunaan platform AsetKu.
            </p>
        </div>

        <div class="space-y-3">
            <?php foreach ($daftar_faq as $index => $item): ?>
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl overflow-hidden shadow-sm">
                    <button type="button" onclick="toggleFaq(<?= $index ?>)" class="w-full px-4 sm:px-5 py-4 text-left flex items-center justify-between gap-4 hover:bg-slate-50 dark:hover:bg-slate-700/40 transition">
                        <span class="text-sm font-semibold text-[#0F172A] dark:text-white"><?= htmlspecialchars($item['tanya']) ?></span>
                        <svg id="faq-icon-<?= $index ?>" class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="faq-body-<?= $index ?>" class="hidden px-4 sm:px-5 pb-4 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed border-t border-slate-100 dark:border-slate-700/60 pt-3">
                        <?= htmlspecialchars($item['jawab']) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-8 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-5 sm:p-6 text-center shadow-sm">
            <p class="text-sm font-semibold text-[#0F172A] dark:text-white">Masih punya pertanyaan lain?</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Kirimkan pesan atau laporan kendalamu langsung melalui halaman Pengaduan.</p>
            <a href="pengaduan.php" class="inline-block mt-4 bg-[#2563EB] hover:bg-blue-700 text-white px-5 py-2 rounded-full text-xs font-semibold transition">
                Buka Pengaduan & Lapor
            </a>
        </div>
    </main>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebarDrawer').classList.toggle('translate-x-full');
            document.getElementById('overlay').classList.toggle('hidden');
        }

        function toggleFaq(index) {
            const body = document.getElementById('faq-body-' + index);
            const icon = document.getElementById('faq-icon-' + index);
            body.classList.toggle('hidden');
            icon.classList.toggle('rotate-180');
        }

        const themeBtn = document.getElementById('themeBtn');
        function updateThemeLabel() {
            themeBtn.textContent = document.documentElement.classList.contains('dark') ? 'Light' : 'Dark';
        }
        updateThemeLabel();

        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            updateThemeLabel();
        }
    </script>

</body>
</html>