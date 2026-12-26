<?php
require 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: login.php");
    exit;
}

$id_user    = $_SESSION['id_pengguna'];
$nama_user  = $_SESSION['nama'];
$peran_user = $_SESSION['peran'];
$peran_low  = strtolower($peran_user ?? '');

if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    $cek = mysqli_query($conn, "SELECT path_file, path_thumbnail FROM aset_digital WHERE id_aset = '$id_hapus' AND id_pengguna = '$id_user'");
    if ($cek && mysqli_num_rows($cek) > 0) {
        $data = mysqli_fetch_assoc($cek);
        if (!empty($data['path_file']) && is_file($data['path_file'])) {
            unlink($data['path_file']);
        }
        if (!empty($data['path_thumbnail']) && is_file($data['path_thumbnail'])) {
            unlink($data['path_thumbnail']);
        }

        $q_imgs = mysqli_query($conn, "SELECT file_gambar FROM aset_gambar WHERE id_aset = '$id_hapus'");
        if ($q_imgs) {
            while ($img = mysqli_fetch_assoc($q_imgs)) {
                $path = (strpos($img['file_gambar'], 'uploads/') === 0) ? $img['file_gambar'] : 'uploads/' . $img['file_gambar'];
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }

        mysqli_query($conn, "DELETE FROM aset_gambar WHERE id_aset = '$id_hapus'");
        mysqli_query($conn, "DELETE FROM komentar WHERE id_aset = '$id_hapus'");
        mysqli_query($conn, "DELETE FROM favorit WHERE id_aset = '$id_hapus'");
        mysqli_query($conn, "DELETE FROM aset_digital WHERE id_aset = '$id_hapus' AND id_pengguna = '$id_user'");
    }
    header("Location: dashboard.php");
    exit;
}

$aset_saya = mysqli_query($conn, "SELECT * FROM aset_digital WHERE id_pengguna = '$id_user' ORDER BY tanggal_unggah DESC, id_aset DESC");

$stat_query = mysqli_query($conn, "SELECT COUNT(*) AS total_karya, COALESCE(SUM(views), 0) AS total_views, COALESCE(SUM(unduhan), 0) AS total_unduhan FROM aset_digital WHERE id_pengguna = '$id_user'");
$stat = mysqli_fetch_assoc($stat_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - AsetKu</title>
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
                    <a href="dashboard.php" class="text-[#2563EB] dark:text-blue-400 font-semibold border-b-2 border-[#2563EB] dark:border-blue-400 pb-0.5">Dashboard</a>
                    <?php if (in_array($peran_low, ['kurator', 'admin'])): ?>
                        <a href="kurasi.php" class="text-purple-600 dark:text-purple-400 hover:text-purple-700 dark:hover:text-purple-300 font-semibold transition">Panel Kurasi</a>
                    <?php endif; ?>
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
                <a href="dashboard.php" class="block w-full bg-[#2563EB] text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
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

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-8 w-full flex-1">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 sm:mb-8">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#0F172A] dark:text-white">Halo, <?= htmlspecialchars($nama_user) ?>!</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Kelola semua karya digital yang sudah kamu unggah ke AsetKu.
                </p>
            </div>
            <a href="unggah.php" class="inline-flex items-center justify-center gap-1.5 bg-[#2563EB] hover:bg-blue-700 text-white px-5 py-2.5 rounded-full text-xs sm:text-sm font-semibold transition shrink-0">
                + Unggah Karya Baru
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-6 sm:mb-8">
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-4 sm:p-5 shadow-sm">
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Total Karya</p>
                <p class="text-2xl font-extrabold text-[#0F172A] dark:text-white mt-1"><?= number_format($stat['total_karya']) ?></p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-4 sm:p-5 shadow-sm">
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Total Views</p>
                <p class="text-2xl font-extrabold text-[#0F172A] dark:text-white mt-1"><?= number_format($stat['total_views']) ?></p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-4 sm:p-5 shadow-sm">
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Total Unduhan</p>
                <p class="text-2xl font-extrabold text-[#0F172A] dark:text-white mt-1"><?= number_format($stat['total_unduhan']) ?></p>
            </div>
        </div>

        <h2 class="text-lg font-bold text-[#0F172A] dark:text-white mb-4">Karya Saya</h2>

        <?php if ($aset_saya && mysqli_num_rows($aset_saya) > 0): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                <?php while ($a = mysqli_fetch_assoc($aset_saya)): ?>
                    <?php
                        $st_k = strtolower($a['status_kurasi'] ?? 'menunggu');
                        $k_cls = 'bg-amber-100/95 dark:bg-amber-900/80 text-amber-700 dark:text-amber-300';
                        $k_lbl = 'Pending';
                        if ($st_k === 'terkurasi') {
                            $k_cls = 'bg-emerald-100/95 dark:bg-emerald-900/80 text-emerald-700 dark:text-emerald-300';
                            $k_lbl = '✓ Approved';
                        } elseif ($st_k === 'revisi') {
                            $k_cls = 'bg-red-100/95 dark:bg-red-900/80 text-red-700 dark:text-red-300';
                            $k_lbl = 'Revisi';
                        }

                        $thumb_path = $a['path_thumbnail'] ?? '';
                        $file_path  = $a['path_file'] ?? '';
                        $ext_file   = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
                        $is_vid     = in_array($ext_file, ['mp4', 'mov', 'webm', 'mkv', 'avi']);
                    ?>
                    <div class="group bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 rounded-2xl overflow-hidden flex flex-col shadow-sm hover:shadow-md transition">
                        <div class="relative h-48 bg-slate-100 dark:bg-slate-950 flex items-center justify-center overflow-hidden">
                            <a href="detail.php?id=<?= urlencode($a['id_aset']) ?>" class="relative w-full h-full flex items-center justify-center">
                                <?php if (!empty($thumb_path) && file_exists($thumb_path)): ?>
                                    <img src="<?= htmlspecialchars($thumb_path) ?>" alt="<?= htmlspecialchars($a['judul']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                <?php elseif ($is_vid && !empty($file_path) && file_exists($file_path)): ?>
                                    <video src="<?= htmlspecialchars($file_path) ?>#t=0.5" muted playsinline preload="metadata" class="w-full h-full object-cover pointer-events-none group-hover:scale-105 transition duration-300"></video>
                                    <div class="absolute inset-0 flex items-center justify-center bg-black/20 pointer-events-none">
                                        <span class="w-10 h-10 rounded-full bg-black/60 text-white flex items-center justify-center text-sm pl-0.5 shadow">
                                            &#9658;
                                        </span>
                                    </div>
                                <?php else: ?>
                                    <span class="text-xs text-slate-400 dark:text-slate-500 uppercase tracking-widest font-bold"><?= htmlspecialchars($a['format_file']) ?></span>
                                <?php endif; ?>
                            </a>
                            <span class="absolute top-3 left-3 text-[10px] font-semibold bg-white/90 dark:bg-slate-900/80 text-slate-700 dark:text-slate-200 px-2.5 py-1 rounded-full uppercase shadow-sm">
                                <?= htmlspecialchars($a['format_file']) ?>
                            </span>
                            <span class="absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded-full shadow-sm <?= $k_cls ?>">
                                <?= $k_lbl ?>
                            </span>
                        </div>

                        <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                            <div>
                                <a href="detail.php?id=<?= urlencode($a['id_aset']) ?>">
                                    <h3 class="font-bold text-sm text-[#0F172A] dark:text-white truncate hover:text-[#2563EB] dark:hover:text-blue-400 transition" title="<?= htmlspecialchars($a['judul']) ?>">
                                        <?= htmlspecialchars($a['judul']) ?>
                                    </h3>
                                </a>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                    <?= date('d M Y', strtotime($a['tanggal_unggah'])) ?> • <?= (int)($a['views'] ?? 0) ?> views • <?= (int)($a['unduhan'] ?? 0) ?> unduhan
                                </p>
                            </div>

                            <div class="flex items-center gap-2 pt-2 border-t border-slate-100 dark:border-slate-700/70">
                                <a href="detail.php?id=<?= urlencode($a['id_aset']) ?>" class="flex-1 text-center bg-slate-100 dark:bg-slate-700 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-200 hover:text-white text-xs font-semibold py-2 rounded-lg transition">
                                    Detail
                                </a>
                                <a href="dashboard.php?hapus=<?= urlencode($a['id_aset']) ?>" onclick="return confirm('Yakin ingin menghapus karya ini?')" class="px-3 text-center bg-red-50 dark:bg-red-900/30 hover:bg-red-600 text-red-600 dark:text-red-300 hover:text-white text-xs font-semibold py-2 rounded-lg transition">
                                    Hapus
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-8 sm:p-12 text-center shadow-sm">
                <p class="text-sm text-slate-500 dark:text-slate-400">Kamu belum mengunggah karya digital apa pun.</p>
                <a href="unggah.php" class="inline-block mt-4 bg-[#2563EB] hover:bg-blue-700 text-white px-5 py-2 rounded-full text-xs font-semibold transition">
                    + Unggah Karya Pertamamu
                </a>
            </div>
        <?php endif; ?>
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