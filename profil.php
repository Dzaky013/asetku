<?php
require 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: login.php");
    exit;
}

$daftar_ukm = [
    'Resimen Mahasiswa',
    'UKM Taekwondo',
    'UKM Perbakin Unsulbar',
    'UKM Pers Unsulbarnews',
    'UKM KSR PMI Unit Unsulbar',
    'UKM Pencak Silat Unsulbar',
    'UKM Racana Unsulbar',
    'UKM Basketball Unsulbar',
    'UKM Multimedia Unsulbar',
    'UKM Sandeq',
    'UKM Mapala',
    'ISC (Informatics Study Club)',
    'CSC (Civil Study Club)',
];

$id_user    = mysqli_real_escape_string($conn, $_SESSION['id_pengguna']);
$nama_user  = $_SESSION['nama'];
$peran_user = $_SESSION['peran'];

$pesan_sukses = '';
$pesan_error  = '';

// Proses update bio, afiliasi (kampus & UKM), dan foto profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    $bio_baru    = mysqli_real_escape_string($conn, trim($_POST['bio'] ?? ''));
    $kampus_baru = mysqli_real_escape_string($conn, trim($_POST['asal_kampus'] ?? ''));
    $ukm_input   = trim($_POST['nama_ukm'] ?? '');
    $ukm_baru    = in_array($ukm_input, $daftar_ukm, true) ? mysqli_real_escape_string($conn, $ukm_input) : '';

    // Ambil foto lama dulu
    $q_lama = mysqli_query($conn, "SELECT foto_profil FROM pengguna WHERE id_pengguna = '$id_user' LIMIT 1");
    $data_lama = $q_lama ? mysqli_fetch_assoc($q_lama) : null;
    $foto_final = $data_lama['foto_profil'] ?? '';

    $ada_error_upload = false;

    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION));
            $ext_diizinkan = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            if (!in_array($ext, $ext_diizinkan)) {
                $pesan_error = 'Format foto harus JPG, JPEG, PNG, WEBP, atau GIF.';
                $ada_error_upload = true;
            } elseif ($_FILES['foto_profil']['size'] > 2 * 1024 * 1024) {
                $pesan_error = 'Ukuran foto maksimal 2 MB.';
                $ada_error_upload = true;
            } else {
                $folder_profil = 'uploads/profil/';
                if (!is_dir($folder_profil)) {
                    mkdir($folder_profil, 0777, true);
                }

                $nama_file_baru = 'avatar_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $id_user) . '_' . time() . '.' . $ext;
                $path_tujuan = $folder_profil . $nama_file_baru;

                if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $path_tujuan)) {
                    // Hapus foto lama jika ada dan berbeda
                    if (!empty($foto_final) && file_exists($foto_final) && $foto_final !== $path_tujuan) {
                        @unlink($foto_final);
                    }
                    $foto_final = $path_tujuan;
                } else {
                    $pesan_error = 'Gagal menyimpan file foto ke folder uploads/profil/.';
                    $ada_error_upload = true;
                }
            }
        } else {
            $pesan_error = 'Terjadi kesalahan saat mengunggah foto.';
            $ada_error_upload = true;
        }
    }

    if (!$ada_error_upload) {
        $foto_esc   = mysqli_real_escape_string($conn, $foto_final);
        $kampus_sql = ($kampus_baru !== '') ? "'$kampus_baru'" : "NULL";
        $ukm_sql    = ($ukm_baru !== '') ? "'$ukm_baru'" : "NULL";

        $sql_update = "UPDATE pengguna
                       SET bio = '$bio_baru',
                           foto_profil = '$foto_esc',
                           asal_kampus = $kampus_sql,
                           nama_ukm = $ukm_sql
                       WHERE id_pengguna = '$id_user'";

        if (mysqli_query($conn, $sql_update)) {
            $pesan_sukses = 'Profil berhasil diperbarui!';
        } else {
            $pesan_error = 'Gagal memperbarui profil: ' . mysqli_error($conn);
        }
    }
}

// Ambil data terbaru user
$q_user = mysqli_query($conn, "SELECT nama, peran, bio, foto_profil, asal_kampus, nama_ukm FROM pengguna WHERE id_pengguna = '$id_user' LIMIT 1");
$data_user = $q_user ? mysqli_fetch_assoc($q_user) : [];

$nama_user   = $data_user['nama'] ?? $nama_user;
$peran_user  = $data_user['peran'] ?? $peran_user;
$bio_user    = $data_user['bio'] ?? '';
$foto_profil = $data_user['foto_profil'] ?? '';
$asal_kampus = trim($data_user['asal_kampus'] ?? '');
$nama_ukm    = trim($data_user['nama_ukm'] ?? '');

$tab = isset($_GET['tab']) && $_GET['tab'] === 'favorit' ? 'favorit' : 'karya';

$stat_karya = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total_karya, COALESCE(SUM(views), 0) AS total_views, COALESCE(SUM(unduhan), 0) AS total_unduhan FROM aset_digital WHERE id_pengguna = '$id_user'"));
$stat_fav   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total_fav FROM favorit WHERE id_pengguna = '$id_user'"));

if ($tab === 'favorit') {
    $query_aset = "SELECT a.*, p.nama AS nama_kreator, 1 AS is_fav
                   FROM favorit f
                   JOIN aset_digital a ON f.id_aset = a.id_aset
                   JOIN pengguna p ON a.id_pengguna = p.id_pengguna
                   WHERE f.id_pengguna = '$id_user'
                   ORDER BY f.tanggal_favorit DESC";
} else {
    $query_aset = "SELECT a.*, p.nama AS nama_kreator,
                   (SELECT COUNT(*) FROM favorit f WHERE f.id_aset = a.id_aset AND f.id_pengguna = '$id_user') AS is_fav
                   FROM aset_digital a
                   JOIN pengguna p ON a.id_pengguna = p.id_pengguna
                   WHERE a.id_pengguna = '$id_user'
                   ORDER BY a.tanggal_unggah DESC, a.id_aset DESC";
}

$list_aset = mysqli_query($conn, $query_aset);
$inisial = strtoupper(substr($nama_user, 0, 1));
$ada_foto = !empty($foto_profil) && file_exists($foto_profil);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - AsetKu</title>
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
                    <?php if (in_array(strtolower($peran_user), ['kurator', 'admin'])): ?>
                        <a href="kurasi.php" class="text-purple-600 dark:text-purple-400 hover:text-purple-700 dark:hover:text-purple-300 font-semibold transition">Panel Kurasi</a>
                    <?php endif; ?>
                    <a href="profil.php" class="text-[#2563EB] dark:text-blue-400 font-semibold border-b-2 border-[#2563EB] dark:border-blue-400 pb-0.5">Profil</a>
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
                <?php if (in_array(strtolower($peran_user), ['kurator', 'admin'])): ?>
                    <a href="kurasi.php" class="block w-full bg-purple-50 dark:bg-purple-900/30 hover:bg-purple-600 text-purple-700 dark:text-purple-300 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                        Panel Kurasi
                    </a>
                <?php endif; ?>
                <a href="profil.php" class="block w-full bg-[#2563EB] text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                    Toolbar / Profil
                </a>
                <a href="faq.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                    FAQ
                </a>
                <a href="pengaduan.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">
                    Pengaduan & Lapor
                </a>
                <?php if (strtolower($peran_user) === 'admin'): ?>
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
        <?php if ($pesan_sukses): ?>
            <div class="mb-5 bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs font-semibold px-4 py-3 rounded-xl">
                <?= htmlspecialchars($pesan_sukses) ?>
            </div>
        <?php endif; ?>

        <?php if ($pesan_error): ?>
            <div class="mb-5 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-300 text-xs font-semibold px-4 py-3 rounded-xl">
                <?= htmlspecialchars($pesan_error) ?>
            </div>
        <?php endif; ?>

        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-5 sm:p-8 shadow-sm mb-6 sm:mb-8 flex flex-col md:flex-row items-center md:items-start justify-between gap-6">
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4 sm:gap-5 text-center sm:text-left">
                <button type="button" onclick="openEditModal()" title="Ganti foto profil" class="relative group w-20 h-20 rounded-full overflow-hidden shrink-0 bg-blue-100 dark:bg-blue-900/50 text-[#2563EB] dark:text-blue-400 flex items-center justify-center text-3xl font-extrabold border-2 border-slate-200 dark:border-slate-600">
                    <?php if ($ada_foto): ?>
                        <img src="<?= htmlspecialchars($foto_profil) ?>?v=<?= time() ?>" alt="<?= htmlspecialchars($nama_user) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <?= htmlspecialchars($inisial) ?>
                    <?php endif; ?>
                    <span class="absolute inset-0 bg-black/50 text-white text-[10px] font-semibold flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
                        Ubah Foto
                    </span>
                </button>

                <div>
                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                        <h1 class="text-xl sm:text-2xl font-bold text-[#0F172A] dark:text-white"><?= htmlspecialchars($nama_user) ?></h1>
                        <?php if ($nama_ukm !== ''): ?>
                            <span class="inline-flex items-center text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300 border border-purple-200/70 dark:border-purple-800/60">
                                <?= htmlspecialchars($nama_ukm) ?>
                            </span>
                        <?php endif; ?>
                        <button type="button" onclick="openEditModal()" class="px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-700 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-200 hover:text-white border border-slate-200 dark:border-slate-600 text-[11px] font-semibold transition">
                            Edit Profil
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mt-1.5">
                        <span class="inline-block text-[11px] bg-blue-100 dark:bg-blue-900/50 text-[#2563EB] dark:text-blue-300 font-semibold px-3 py-0.5 rounded-full uppercase">
                            <?= htmlspecialchars($peran_user) ?>
                        </span>
                        <?php if ($asal_kampus !== ''): ?>
                            <span class="inline-block text-[11px] bg-slate-100 dark:bg-slate-700/80 text-slate-600 dark:text-slate-200 font-medium px-3 py-0.5 rounded-full border border-slate-200 dark:border-slate-600">
                                <?= htmlspecialchars($asal_kampus) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">ID Pengguna: <?= htmlspecialchars($id_user) ?></p>
                    <p class="text-sm text-slate-600 dark:text-slate-300 mt-2 max-w-xl leading-relaxed">
                        <?= $bio_user !== '' ? nl2br(htmlspecialchars($bio_user)) : '<span class="italic text-slate-400 dark:text-slate-500">Belum ada bio. Klik Edit Profil untuk menambahkan deskripsi singkat.</span>' ?>
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 w-full md:w-auto shrink-0">
                <div class="bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 rounded-xl px-4 py-3 text-center">
                    <p class="text-lg font-extrabold text-[#0F172A] dark:text-white"><?= number_format($stat_karya['total_karya']) ?></p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Karya</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 rounded-xl px-4 py-3 text-center">
                    <p class="text-lg font-extrabold text-[#0F172A] dark:text-white"><?= number_format($stat_fav['total_fav']) ?></p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Favorit</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 rounded-xl px-4 py-3 text-center">
                    <p class="text-lg font-extrabold text-[#0F172A] dark:text-white"><?= number_format($stat_karya['total_views']) ?></p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Views</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 rounded-xl px-4 py-3 text-center">
                    <p class="text-lg font-extrabold text-[#0F172A] dark:text-white"><?= number_format($stat_karya['total_unduhan']) ?></p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Unduhan</p>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-700 mb-6 overflow-x-auto whitespace-nowrap">
            <a href="profil.php?tab=karya" class="px-4 sm:px-5 py-2.5 text-sm font-semibold border-b-2 transition <?= $tab === 'karya' ? 'border-[#2563EB] text-[#2563EB] dark:text-blue-400' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200' ?>">
                Karya Saya (<?= number_format($stat_karya['total_karya']) ?>)
            </a>
            <a href="profil.php?tab=favorit" class="px-4 sm:px-5 py-2.5 text-sm font-semibold border-b-2 transition <?= $tab === 'favorit' ? 'border-[#2563EB] text-[#2563EB] dark:text-blue-400' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200' ?>">
                Favorit (<?= number_format($stat_fav['total_fav']) ?>)
            </a>
        </div>

        <?php if ($list_aset && mysqli_num_rows($list_aset) > 0): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                <?php while ($row = mysqli_fetch_assoc($list_aset)): ?>
                    <?php
                        $thumb_path = $row['path_thumbnail'] ?? '';
                        $file_path  = $row['path_file'] ?? '';
                        $ext_file   = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
                        $is_vid     = in_array($ext_file, ['mp4', 'mov', 'webm', 'mkv', 'avi']);
                    ?>
                    <div class="group bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 rounded-2xl overflow-hidden flex flex-col shadow-sm hover:shadow-md transition">
                        <div class="relative h-52 bg-slate-100 dark:bg-slate-950 flex items-center justify-center overflow-hidden">
                            <a href="detail.php?id=<?= urlencode($row['id_aset']) ?>" class="relative w-full h-full flex items-center justify-center">
                                <?php if (!empty($thumb_path) && file_exists($thumb_path)): ?>
                                    <img src="<?= htmlspecialchars($thumb_path) ?>" alt="<?= htmlspecialchars($row['judul']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                <?php elseif ($is_vid && !empty($file_path) && file_exists($file_path)): ?>
                                    <video src="<?= htmlspecialchars($file_path) ?>#t=0.5" muted playsinline preload="metadata" class="w-full h-full object-cover pointer-events-none group-hover:scale-105 transition duration-300"></video>
                                    <div class="absolute inset-0 flex items-center justify-center bg-black/20 pointer-events-none">
                                        <span class="w-10 h-10 rounded-full bg-black/60 text-white flex items-center justify-center text-sm pl-0.5 shadow">
                                            &#9658;
                                        </span>
                                    </div>
                                <?php else: ?>
                                    <span class="text-xs text-slate-400 dark:text-slate-500 uppercase tracking-widest font-bold"><?= htmlspecialchars($row['format_file']) ?></span>
                                <?php endif; ?>
                            </a>

                            <div class="absolute top-3 right-3">
                                <a href="favorit.php?id=<?= urlencode($row['id_aset']) ?>&back=profil.php?tab=<?= $tab ?>" title="Favorit" class="w-8 h-8 rounded-full bg-white/90 dark:bg-slate-900/80 flex items-center justify-center shadow-sm transition <?= $row['is_fav'] ? 'text-red-500' : 'text-slate-500 hover:text-red-500' ?>">
                                    <svg class="w-4 h-4" fill="<?= $row['is_fav'] ? 'currentColor' : 'none' ?>" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 016.364 0L12 7.636l1.318-1.318a4.5 4.5 0 116.364 6.364L12 20.364l-7.682-7.682a4.5 4.5 0 010-6.364z"/>
                                    </svg>
                                </a>
                            </div>
                        </div>

                        <div class="p-4 flex items-center justify-between gap-2">
                            <a href="detail.php?id=<?= urlencode($row['id_aset']) ?>" class="min-w-0 flex-1">
                                <h3 class="font-bold text-sm text-[#0F172A] dark:text-white truncate hover:text-[#2563EB] dark:hover:text-blue-400 transition" title="<?= htmlspecialchars($row['judul']) ?>">
                                    <?= htmlspecialchars($row['judul']) ?>
                                </h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                    <?= htmlspecialchars($row['nama_kreator']) ?>
                                </p>
                            </a>
                            <span class="shrink-0 text-[10px] font-semibold bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 px-2.5 py-1 rounded-full uppercase">
                                <?= htmlspecialchars($row['format_file']) ?>
                            </span>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-8 sm:p-12 text-center shadow-sm">
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    <?= $tab === 'favorit' ? 'Belum ada karya yang kamu simpan ke favorit.' : 'Kamu belum mengunggah karya digital apa pun.' ?>
                </p>
                <a href="<?= $tab === 'favorit' ? 'index.php' : 'unggah.php' ?>" class="inline-block mt-4 bg-[#2563EB] hover:bg-blue-700 text-white px-5 py-2 rounded-full text-xs font-semibold transition">
                    <?= $tab === 'favorit' ? 'Jelajahi Galeri' : '+ Unggah Karya Pertamamu' ?>
                </a>
            </div>
        <?php endif; ?>
    </main>

    <!-- Modal Edit Profil -->
    <div id="editProfilModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm px-4 py-6 overflow-y-auto">
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-200 dark:border-slate-700">
                <h2 class="text-lg font-bold text-[#0F172A] dark:text-white">Edit Profil</h2>
                <button type="button" onclick="closeEditModal()" class="text-slate-400 hover:text-[#0F172A] dark:hover:text-white text-2xl leading-none">&times;</button>
            </div>

            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                <div class="flex items-center gap-4">
                    <div id="previewAvatarWrap" class="w-16 h-16 rounded-full overflow-hidden shrink-0 bg-blue-100 dark:bg-blue-900/50 text-[#2563EB] dark:text-blue-400 flex items-center justify-center text-2xl font-extrabold border border-slate-200 dark:border-slate-600">
                        <?php if ($ada_foto): ?>
                            <img id="previewAvatarImg" src="<?= htmlspecialchars($foto_profil) ?>?v=<?= time() ?>" alt="Preview" class="w-full h-full object-cover">
                        <?php else: ?>
                            <span id="previewAvatarInitial"><?= htmlspecialchars($inisial) ?></span>
                            <img id="previewAvatarImg" src="" alt="Preview" class="w-full h-full object-cover hidden">
                        <?php endif; ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Foto Profil</label>
                        <input type="file" name="foto_profil" id="inputFotoProfil" accept=".jpg,.jpeg,.png,.webp,.gif" onchange="previewFoto(this)" class="block w-full text-xs text-slate-500 dark:text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-[#2563EB] dark:file:bg-blue-900/40 dark:file:text-blue-300 hover:file:bg-blue-100 cursor-pointer">
                        <p class="text-[11px] text-slate-400 mt-1">JPG, PNG, WEBP, GIF • Maks. 2 MB</p>
                    </div>
                </div>

                <div>
                    <label for="inputKampus" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Asal Kampus / Instansi</label>
                    <input type="text" id="inputKampus" name="asal_kampus" maxlength="100" value="<?= htmlspecialchars($asal_kampus) ?>" placeholder="Contoh: Universitas Sulawesi Barat" class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl px-3.5 py-2 text-sm text-[#0F172A] dark:text-white focus:outline-none focus:border-[#2563EB]">
                </div>

                <div>
                    <label for="inputUkm" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Badge UKM / Organisasi</label>
                    <select id="inputUkm" name="nama_ukm" class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-[#0F172A] dark:text-white focus:outline-none focus:border-[#2563EB]">
                        <option value="">-- Tidak Ada / Umum --</option>
                        <?php foreach ($daftar_ukm as $u): ?>
                            <option value="<?= htmlspecialchars($u) ?>" <?= ($nama_ukm === $u) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">Akan tampil sebagai badge di samping namamu.</p>
                </div>

                <div>
                    <label for="inputBio" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Bio Singkat</label>
                    <textarea id="inputBio" name="bio" rows="3" maxlength="300" placeholder="Ceritakan singkat tentang diri atau fokus karyamu..." class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-base sm:text-sm text-[#0F172A] dark:text-white focus:outline-none focus:border-[#2563EB]"><?= htmlspecialchars($bio_user) ?></textarea>
                    <p class="text-[11px] text-slate-400 mt-1">Maksimal 300 karakter.</p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 transition">
                        Batal
                    </button>
                    <button type="submit" name="simpan_profil" class="px-5 py-2 rounded-full text-xs font-semibold bg-[#2563EB] hover:bg-blue-700 text-white transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebarDrawer').classList.toggle('translate-x-full');
            document.getElementById('overlay').classList.toggle('hidden');
        }

        function openEditModal() {
            const modal = document.getElementById('editProfilModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditModal() {
            const modal = document.getElementById('editProfilModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function previewFoto(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.getElementById('previewAvatarImg');
                    const initial = document.getElementById('previewAvatarInitial');
                    img.src = e.target.result;
                    img.classList.remove('hidden');
                    if (initial) initial.classList.add('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            }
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