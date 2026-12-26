<?php
require 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: login.php");
    exit;
}

date_default_timezone_set('Asia/Makassar');
$jam = (int) date('G');
$nama_user = !empty($_SESSION['nama']) ? $_SESSION['nama'] : '';
$nama_sapaan = !empty($nama_user) ? htmlspecialchars($nama_user) : 'Kreator';
$peran_user = !empty($_SESSION['peran']) ? $_SESSION['peran'] : 'Pengunjung';
$peran_low  = strtolower($peran_user);
$sudah_login = true;

if ($jam >= 0 && $jam < 5) {
    $judul_hero = "Lagi begadang nih?? $nama_sapaan";
    $sub_hero   = "Jangan lupa istirahat ya, tapi ide tengah malam memang sering paling brilian!";
} elseif ($jam >= 5 && $jam < 11) {
    $judul_hero = "Selamat pagi, $nama_sapaan!";
    $sub_hero   = "Awali hari dengan karya segar dan inspirasi baru dari komunitas kreator.";
} elseif ($jam >= 11 && $jam < 15) {
    $judul_hero = "Semangat siang, $nama_sapaan!";
    $sub_hero   = "Lagi cari referensi atau mau bagikan progres desainmu hari ini?";
} elseif ($jam >= 15 && $jam < 18) {
    $judul_hero = "Selamat sore, $nama_sapaan!";
    $sub_hero   = "Santai sejenak sambil jelajahi aset digital keren atau unggah karyamu.";
} else {
    $judul_hero = "Selamat malam, $nama_sapaan!";
    $sub_hero   = "Waktu yang pas untuk eksplorasi ide kreatif dan berkarya dengan tenang.";
}

$kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
$cari     = isset($_GET['q']) ? trim($_GET['q']) : '';

// Cek nama kolom kategori yang tersedia di tabel aset_digital
$cek_kolom_kat = mysqli_query($conn, "SHOW COLUMNS FROM aset_digital LIKE 'kategori'");
$pakai_kategori = ($cek_kolom_kat && mysqli_num_rows($cek_kolom_kat) > 0);
$kolom_kat = $pakai_kategori ? 'a.kategori' : 'a.format_file';

// Hanya tampilkan karya yang sudah di-approve kurator
$where = ["a.status_kurasi = 'terkurasi'"];
if ($kategori !== '' && $kategori !== 'Semua') {
    $kat_esc = mysqli_real_escape_string($conn, $kategori);
    $where[] = "$kolom_kat = '$kat_esc'";
}
if ($cari !== '') {
    $cari_esc = mysqli_real_escape_string($conn, $cari);
    $where[] = "(a.judul LIKE '%$cari_esc%' OR a.deskripsi LIKE '%$cari_esc%' OR $kolom_kat LIKE '%$cari_esc%' OR u.nama LIKE '%$cari_esc%' OR u.nama_ukm LIKE '%$cari_esc%' OR u.asal_kampus LIKE '%$cari_esc%')";
}

$sql_where = 'WHERE ' . implode(' AND ', $where);
$query_aset = mysqli_query($conn, "SELECT a.*, u.nama AS nama_kreator, u.foto_profil AS foto_kreator, u.nama_ukm, u.asal_kampus
    FROM aset_digital a
    LEFT JOIN pengguna u ON a.id_pengguna = u.id_pengguna
    $sql_where
    ORDER BY a.id_aset DESC");

$daftar_kategori = ['Semua', 'Vektor', 'Raster', 'Video', 'Dokumen'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galeri Utama - AsetKu</title>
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
                    <img src="assets/logo_asetku.png?v=2" alt="AsetKu" class="h-7 sm:h-8 w-auto object-contain">
                </a>

                <div class="hidden md:flex items-center gap-5 text-sm">
                    <a href="index.php" class="text-[#2563EB] dark:text-blue-400 font-semibold border-b-2 border-[#2563EB] dark:border-blue-400 pb-0.5">Galeri Utama</a>
                    <a href="dashboard.php" class="text-slate-600 dark:text-slate-300 hover:text-[#2563EB] dark:hover:text-blue-400 font-medium transition">Dashboard & Unggah</a>
                    <?php if (in_array($peran_low, ['kurator', 'admin'])): ?>
                        <a href="kurasi.php" class="text-purple-600 dark:text-purple-400 hover:text-purple-700 dark:hover:text-purple-300 font-semibold transition">Panel Kurasi</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <form action="index.php" method="GET" class="hidden sm:flex items-center bg-slate-100 dark:bg-slate-700/80 border border-slate-200 dark:border-slate-600 rounded-full px-3.5 py-1.5">
                    <?php if ($kategori !== '' && $kategori !== 'Semua'): ?>
                        <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
                    <?php endif; ?>
                    <svg class="w-4 h-4 text-slate-400 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/>
                    </svg>
                    <input type="text" name="q" value="<?= htmlspecialchars($cari) ?>" placeholder="Cari karya, kreator, UKM..." class="bg-transparent text-xs text-[#0F172A] dark:text-white placeholder-slate-400 focus:outline-none w-44">
                </form>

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
                <a href="index.php" class="block w-full bg-[#2563EB] text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                    Galeri Utama
                </a>
                <a href="dashboard.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                    Dashboard & Unggah
                </a>
                <?php if (in_array($peran_low, ['kurator', 'admin'])): ?>
                    <a href="kurasi.php" class="block w-full bg-purple-50 dark:bg-purple-900/30 hover:bg-purple-600 text-purple-700 dark:text-purple-300 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                        Panel Kurasi
                    </a>
                <?php endif; ?>
                <a href="profil.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                    Toolbar / Profil
                </a>
                <a href="faq.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                    FAQ
                </a>
                <a href="pengaduan.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                    Pengaduan & Lapor
                </a>
                <?php if ($peran_low === 'admin'): ?>
                    <a href="admin_panel.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                        Panel Admin
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <a href="logout.php" class="block w-full text-center bg-red-600 hover:bg-red-700 text-white py-2.5 rounded-lg text-sm font-semibold transition mt-6">
            Logout
        </a>
    </aside>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8 sm:py-12 w-full flex-1">
        <section class="text-center py-4 sm:py-10">
            <h1 class="text-2xl sm:text-5xl font-extrabold text-[#0F172A] dark:text-white tracking-tight leading-tight">
                <?= $judul_hero ?>
            </h1>
            <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400 mt-3 max-w-2xl mx-auto">
                <?= $sub_hero ?>
            </p>

            <form action="index.php" method="GET" class="mt-6 sm:mt-7 max-w-xl mx-auto flex items-center bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-full p-1.5 shadow-sm">
                <?php if ($kategori !== '' && $kategori !== 'Semua'): ?>
                    <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
                <?php endif; ?>
                <svg class="w-5 h-5 text-slate-400 ml-2.5 sm:ml-3 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/>
                </svg>
                <input type="text" name="q" value="<?= htmlspecialchars($cari) ?>" placeholder="Cari vektor, foto, video, kreator, UKM..." class="flex-1 min-w-0 bg-transparent text-sm text-[#0F172A] dark:text-white placeholder-slate-400 focus:outline-none py-1.5">
                <button type="submit" class="bg-[#2563EB] hover:bg-blue-700 text-white px-4 sm:px-6 py-2 rounded-full text-xs sm:text-sm font-semibold transition shrink-0">
                    Cari
                </button>
            </form>

            <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5 sm:gap-3">
                <a href="#galeri" class="px-5 py-2.5 rounded-full bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 transition">
                    Jelajahi Karya
                </a>
                <a href="unggah.php" class="px-5 py-2.5 rounded-full bg-[#2563EB] hover:bg-blue-700 text-xs sm:text-sm font-semibold text-white transition">
                    + Unggah Karya
                </a>
            </div>
        </section>

        <section id="galeri" class="mt-6">
            <div class="flex flex-wrap items-center gap-2 mb-5 sm:mb-6">
                <?php foreach ($daftar_kategori as $kat): ?>
                    <?php
                        $aktif = ($kat === 'Semua' && ($kategori === '' || $kategori === 'Semua')) || ($kategori === $kat);
                        $href = $kat === 'Semua' ? 'index.php' : 'index.php?kategori=' . urlencode($kat);
                        if ($cari !== '') {
                            $href .= ($kat === 'Semua' ? '?' : '&') . 'q=' . urlencode($cari);
                        }
                    ?>
                    <a href="<?= $href ?>" class="px-3.5 sm:px-4 py-1.5 rounded-full text-xs font-semibold border transition <?= $aktif ? 'bg-[#2563EB] border-[#2563EB] text-white' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-[#2563EB]' ?>">
                        <?= $kat === 'Semua' ? 'Semua Karya' : $kat ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($query_aset && mysqli_num_rows($query_aset) > 0): ?>
                <div class="columns-1 sm:columns-2 lg:columns-3 xl:columns-4 gap-4 sm:gap-5 space-y-4 sm:space-y-5">
                    <?php while ($item = mysqli_fetch_assoc($query_aset)): ?>
                        <?php
                            $thumb_path   = $item['path_thumbnail'] ?? '';
                            $file_path    = $item['path_file'] ?? ($item['file_path'] ?? '');
                            $preview_path = ($thumb_path !== '' && file_exists($thumb_path)) ? $thumb_path : $file_path;
                            $ext          = strtolower(pathinfo($preview_path, PATHINFO_EXTENSION));
                            $is_img       = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg']);
                            $is_vid       = in_array($ext, ['mp4', 'mov', 'webm', 'mkv', 'avi']);
                            $label_kat    = $item['kategori'] ?? ($item['format_file'] ?? 'Aset');
                            $id_link      = urlencode((string)($item['id_aset'] ?? ''));

                            $nama_kreator = $item['nama_kreator'] ?? 'Kreator';
                            $foto_kreator = trim($item['foto_kreator'] ?? '');
                            $badge_ukm    = trim($item['nama_ukm'] ?? '');
                            $inisial_k    = strtoupper(substr(trim($nama_kreator), 0, 1));
                            $ada_foto_k   = ($foto_kreator !== '' && file_exists($foto_kreator));
                        ?>
                        <a href="detail.php?id=<?= $id_link ?>" class="block break-inside-avoid bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl overflow-hidden shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition duration-200 group">
                            <div class="relative overflow-hidden bg-slate-100 dark:bg-slate-900">
                                <?php if (!empty($preview_path) && file_exists($preview_path)): ?>
                                    <?php if ($is_img): ?>
                                        <img src="<?= htmlspecialchars($preview_path) ?>" alt="<?= htmlspecialchars($item['judul'] ?? '') ?>" class="w-full h-auto object-cover group-hover:scale-105 transition duration-300">
                                    <?php elseif ($is_vid): ?>
                                        <div class="relative w-full bg-slate-950">
                                            <video src="<?= htmlspecialchars($preview_path) ?>#t=0.5" muted playsinline preload="metadata" class="w-full h-44 object-cover pointer-events-none group-hover:scale-105 transition duration-300"></video>
                                            <div class="absolute inset-0 flex items-center justify-center bg-black/20">
                                                <span class="w-10 h-10 rounded-full bg-black/60 text-white flex items-center justify-center text-sm pl-0.5 shadow">
                                                    &#9658;
                                                </span>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="h-44 flex flex-col items-center justify-center text-slate-400">
                                            <span class="text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                                                .<?= htmlspecialchars($ext) ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="h-44 flex items-center justify-center text-slate-400 text-xs">
                                        Tidak ada pratinjau
                                    </div>
                                <?php endif; ?>
                                <span class="absolute top-2.5 right-2.5 text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-100/95 dark:bg-emerald-900/80 text-emerald-700 dark:text-emerald-300 shadow-sm">
                                    ✓ Approved
                                </span>
                            </div>
                            <div class="p-4">
                                <span class="inline-block text-[10px] font-semibold bg-blue-100 dark:bg-blue-900/50 text-[#2563EB] dark:text-blue-300 px-2.5 py-0.5 rounded-full uppercase">
                                    <?= htmlspecialchars((string)$label_kat) ?>
                                </span>
                                <h3 class="text-sm font-bold text-[#0F172A] dark:text-white mt-2 truncate">
                                    <?= htmlspecialchars($item['judul'] ?? '') ?>
                                </h3>
                                <div class="flex items-center gap-2 mt-2 min-w-0">
                                    <?php if ($ada_foto_k): ?>
                                        <img src="<?= htmlspecialchars($foto_kreator) ?>" alt="<?= htmlspecialchars($nama_kreator) ?>" class="w-5 h-5 rounded-full object-cover border border-slate-200 dark:border-slate-600 shrink-0">
                                    <?php else: ?>
                                        <div class="w-5 h-5 rounded-full bg-blue-100 dark:bg-blue-900/50 text-[#2563EB] dark:text-blue-300 flex items-center justify-center text-[9px] font-bold shrink-0">
                                            <?= htmlspecialchars($inisial_k) ?>
                                        </div>
                                    <?php endif; ?>
                                    <span class="text-[11px] font-medium text-slate-600 dark:text-slate-300 truncate">
                                        <?= htmlspecialchars($nama_kreator) ?>
                                    </span>
                                    <?php if ($badge_ukm !== ''): ?>
                                        <span class="inline-flex items-center text-[9px] font-bold px-2 py-0.5 rounded-full bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300 shrink-0">
                                            <?= htmlspecialchars($badge_ukm) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-8 sm:p-12 text-center shadow-sm">
                    <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada karya yang di-approve.</p>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebarDrawer').classList.toggle('translate-x-full');
            document.getElementById('overlay').classList.toggle('hidden');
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