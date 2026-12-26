<?php
require 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: login.php");
    exit;
}

$id_user    = mysqli_real_escape_string($conn, $_SESSION['id_pengguna']);
$peran_user = strtolower($_SESSION['peran'] ?? '');
$id_aset    = isset($_GET['id']) ? mysqli_real_escape_string($conn, trim($_GET['id'])) : '';

if ($id_aset === '') {
    header("Location: index.php");
    exit;
}

// Cek otomatis kolom foto profil & badge/UKM di tabel pengguna
$kolom_foto = null;
foreach (['foto_profil', 'foto', 'avatar'] as $kf) {
    $cek = mysqli_query($conn, "SHOW COLUMNS FROM pengguna LIKE '$kf'");
    if ($cek && mysqli_num_rows($cek) > 0) {
        $kolom_foto = $kf;
        break;
    }
}

$kolom_badge = null;
foreach (['nama_ukm', 'ukm', 'badge'] as $kb) {
    $cek = mysqli_query($conn, "SHOW COLUMNS FROM pengguna LIKE '$kb'");
    if ($cek && mysqli_num_rows($cek) > 0) {
        $kolom_badge = $kb;
        break;
    }
}

$select_foto  = $kolom_foto  ? ", p.`$kolom_foto` AS foto_kreator" : ", '' AS foto_kreator";
$select_badge = $kolom_badge ? ", p.`$kolom_badge` AS badge_kreator" : ", '' AS badge_kreator";

$sql = "SELECT a.*, p.nama AS nama_kreator $select_foto $select_badge, pk.nama AS nama_kurator,
        (SELECT COUNT(*) FROM favorit f WHERE f.id_aset = a.id_aset AND f.id_pengguna = '$id_user') AS is_fav,
        (SELECT COUNT(*) FROM favorit f WHERE f.id_aset = a.id_aset) AS total_fav
        FROM aset_digital a
        JOIN pengguna p ON a.id_pengguna = p.id_pengguna
        LEFT JOIN pengguna pk ON a.id_kurator = pk.id_pengguna
        WHERE a.id_aset = '$id_aset'
        LIMIT 1";

$result = mysqli_query($conn, $sql);
if (!$result || mysqli_num_rows($result) === 0) {
    header("Location: index.php");
    exit;
}

$aset = mysqli_fetch_assoc($result);
$st_k = strtolower($aset['status_kurasi'] ?? 'menunggu');

// Kunci akses: jika belum di-approve kurator, hanya pemilik karya, kurator, dan admin yang bisa melihat
$is_pemilik = ($aset['id_pengguna'] === $_SESSION['id_pengguna']);
$is_staff   = in_array($peran_user, ['kurator', 'admin']);
if ($st_k !== 'terkurasi' && !$is_pemilik && !$is_staff) {
    header("Location: index.php");
    exit;
}

// Proses kirim komentar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_komentar'])) {
    $isi = trim($_POST['isi_komentar'] ?? '');
    if ($isi !== '') {
        $isi_safe = mysqli_real_escape_string($conn, $isi);
        mysqli_query($conn, "INSERT INTO komentar (id_aset, id_pengguna, isi_komentar) VALUES ('$id_aset', '$id_user', '$isi_safe')");
    }
    header("Location: detail.php?id=" . urlencode($id_aset) . "#komentar");
    exit;
}

// Proses hapus komentar (khusus admin atau pemilik komentar)
if (isset($_GET['hapus_komentar'])) {
    $id_k = (int)$_GET['hapus_komentar'];
    if ($peran_user === 'admin') {
        mysqli_query($conn, "DELETE FROM komentar WHERE id_komentar = $id_k AND id_aset = '$id_aset'");
    } else {
        mysqli_query($conn, "DELETE FROM komentar WHERE id_komentar = $id_k AND id_aset = '$id_aset' AND id_pengguna = '$id_user'");
    }
    header("Location: detail.php?id=" . urlencode($id_aset) . "#komentar");
    exit;
}

// 1 akun hanya dihitung 1 view per karya (hanya dihitung kalau sudah approved)
if ($st_k === 'terkurasi') {
    $catat_view = mysqli_query($conn, "INSERT IGNORE INTO aset_views (id_aset, id_pengguna) VALUES ('$id_aset', '$id_user')");
    if ($catat_view && mysqli_affected_rows($conn) > 0) {
        mysqli_query($conn, "UPDATE aset_digital SET views = views + 1 WHERE id_aset = '$id_aset'");
        $aset['views'] = (int)$aset['views'] + 1;
    }
}

$k_cls = 'bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300';
$k_lbl = 'Pending Review';
$box_cls = 'bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-200';
if ($st_k === 'terkurasi') {
    $k_cls = 'bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300';
    $k_lbl = '✓ Approved';
    $box_cls = 'bg-emerald-50 dark:bg-emerald-900/20 border-emerald-200 dark:border-emerald-800/60 text-emerald-800 dark:text-emerald-200';
} elseif ($st_k === 'revisi') {
    $k_cls = 'bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-300';
    $k_lbl = 'Perlu Revisi';
    $box_cls = 'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800/60 text-red-800 dark:text-red-200';
}

$ext = strtolower(pathinfo($aset['path_file'], PATHINFO_EXTENSION));
$is_image = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg']);
$is_video = in_array($ext, ['mp4', 'mov', 'webm', 'mkv', 'avi']);

// Ambil daftar gambar tambahan untuk carousel ala Instagram
$gambar_list = [];
$q_gambar = mysqli_query($conn, "SELECT file_gambar FROM aset_gambar WHERE id_aset = '$id_aset' ORDER BY urutan ASC, id_gambar ASC");
if ($q_gambar && mysqli_num_rows($q_gambar) > 0) {
    while ($g = mysqli_fetch_assoc($q_gambar)) {
        $path_g = (strpos($g['file_gambar'], 'uploads/') === 0) ? $g['file_gambar'] : 'uploads/' . $g['file_gambar'];
        if (is_file($path_g)) {
            $gambar_list[] = $path_g;
        }
    }
}
if (empty($gambar_list) && $is_image && !empty($aset['path_file']) && file_exists($aset['path_file'])) {
    $gambar_list[] = $aset['path_file'];
}

$ukuran_file = '-';
if (!empty($aset['path_file']) && file_exists($aset['path_file'])) {
    $bytes = filesize($aset['path_file']);
    $ukuran_file = ($bytes >= 1048576)
        ? number_format($bytes / 1048576, 2) . ' MB'
        : number_format($bytes / 1024, 1) . ' KB';
}

// Ambil komentar untuk aset ini
$q_komentar = mysqli_query($conn, "
    SELECT k.*, p.nama, p.peran
    FROM komentar k
    JOIN pengguna p ON p.id_pengguna = k.id_pengguna
    WHERE k.id_aset = '$id_aset'
    ORDER BY k.created_at DESC
");

// Karya lainnya hanya menampilkan yang sudah di-approve kurator
$sql_rek = "SELECT a.*, p.nama AS nama_kreator
            FROM aset_digital a
            JOIN pengguna p ON a.id_pengguna = p.id_pengguna
            WHERE a.id_aset != '$id_aset' AND a.status_kurasi = 'terkurasi'
            ORDER BY RAND()
            LIMIT 4";
$rekomendasi = mysqli_query($conn, $sql_rek);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($aset['judul']) ?> - AsetKu</title>
    <link rel="icon" type="image/png" href="assets/logo_asetku.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' }
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="bg-[#F8FAFC] dark:bg-slate-900 text-[#0F172A] dark:text-slate-100 min-h-screen transition-colors duration-200 flex flex-col">

    <nav class="bg-white/90 dark:bg-slate-800/90 backdrop-blur border-b border-slate-200 dark:border-slate-700 sticky top-0 z-20 transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3 sm:gap-4">
            <a href="index.php" class="inline-flex items-center gap-1.5 sm:gap-2 text-xs sm:text-sm font-semibold text-slate-600 dark:text-slate-300 hover:text-[#2563EB] dark:hover:text-blue-400 transition whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Kembali<span class="hidden sm:inline"> ke Galeri</span>
            </a>

            <div class="flex items-center gap-2 sm:gap-2.5">
                <button onclick="toggleTheme()" id="themeBtn" class="px-3 py-1.5 rounded-full bg-slate-100 dark:bg-slate-700 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white border border-slate-200 dark:border-slate-600 text-xs font-semibold transition">
                    Dark
                </button>
                <a href="unggah.php" class="bg-[#2563EB] hover:bg-blue-700 text-white px-3 sm:px-4 py-1.5 rounded-full text-xs font-semibold transition whitespace-nowrap">
                    + Unggah<span class="hidden sm:inline"> Karya</span>
                </a>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-8 w-full flex-1">
        <?php if ($st_k !== 'terkurasi'): ?>
            <div class="mb-5 p-3.5 rounded-xl border text-xs font-semibold <?= $box_cls ?>">
                Karya ini belum tampil di galeri publik karena statusnya masih <strong><?= htmlspecialchars($k_lbl) ?></strong>. Hanya kamu (pemilik), Kurator, dan Admin yang dapat melihat halaman ini.
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8 items-start">
            <!-- Kolom Kiri: Preview Media + Kolom Komentar -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl overflow-hidden shadow-sm">
                    <?php if (count($gambar_list) > 0): ?>
                        <div class="relative bg-slate-100 dark:bg-slate-950">
                            <div id="carouselTrack" class="flex overflow-x-auto snap-x snap-mandatory scroll-smooth no-scrollbar">
                                <?php foreach ($gambar_list as $idx => $img_path): ?>
                                    <div class="w-full shrink-0 snap-center min-h-[240px] sm:min-h-[460px] flex items-center justify-center p-3 sm:p-4">
                                        <img src="<?= htmlspecialchars($img_path) ?>" alt="<?= htmlspecialchars($aset['judul']) ?> - Slide <?= $idx + 1 ?>" class="max-h-[540px] w-auto object-contain rounded-lg">
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <?php if (count($gambar_list) > 1): ?>
                                <button type="button" onclick="geserSlide(-1)" aria-label="Slide sebelumnya"
                                    class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-black/50 hover:bg-black/75 text-white flex items-center justify-center text-xl leading-none transition">
                                    &#8249;
                                </button>
                                <button type="button" onclick="geserSlide(1)" aria-label="Slide berikutnya"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-black/50 hover:bg-black/75 text-white flex items-center justify-center text-xl leading-none transition">
                                    &#8250;
                                </button>

                                <span id="slideCounter" class="absolute top-3 right-3 bg-black/55 text-white text-[11px] font-semibold px-2.5 py-1 rounded-full">
                                    1 / <?= count($gambar_list) ?>
                                </span>

                                <div id="slideDots" class="absolute bottom-3 left-1/2 -translate-x-1/2 flex items-center gap-1.5 bg-black/40 px-2.5 py-1.5 rounded-full">
                                    <?php foreach ($gambar_list as $idx => $_): ?>
                                        <span class="slide-dot w-2 h-2 rounded-full transition <?= $idx === 0 ? 'bg-white' : 'bg-white/40' ?>"></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($is_video && file_exists($aset['path_file'])): ?>
                        <div class="bg-slate-100 dark:bg-slate-950 min-h-[240px] sm:min-h-[460px] flex items-center justify-center p-3 sm:p-4">
                            <video controls class="w-full max-h-[540px] rounded-lg bg-black">
                                <source src="<?= htmlspecialchars($aset['path_file']) ?>">
                                Browser kamu tidak mendukung pemutar video.
                            </video>
                        </div>
                    <?php else: ?>
                        <div class="bg-slate-100 dark:bg-slate-950 min-h-[240px] sm:min-h-[460px] flex items-center justify-center p-3 sm:p-4">
                            <div class="text-center py-12 sm:py-16">
                                <div class="w-16 h-16 rounded-2xl bg-blue-100 dark:bg-blue-900/50 text-[#2563EB] dark:text-blue-400 flex items-center justify-center mx-auto mb-3 font-extrabold text-sm uppercase">
                                    <?= htmlspecialchars($ext ?: $aset['format_file']) ?>
                                </div>
                                <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">Preview tidak tersedia untuk format ini</p>
                                <p class="text-xs text-slate-400 mt-1">Silakan unduh file untuk membukanya.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Kolom Komentar -->
                <section id="komentar" class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-5 sm:p-6 shadow-sm">
                    <h2 class="text-base font-bold text-[#0F172A] dark:text-white mb-4">
                        Komentar (<?= $q_komentar ? mysqli_num_rows($q_komentar) : 0 ?>)
                    </h2>

                    <form method="POST" action="" class="flex gap-2 mb-5">
                        <input type="text" name="isi_komentar" required placeholder="Tulis komentar kamu..."
                            class="flex-1 px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                        <button type="submit" name="kirim_komentar"
                            class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-semibold transition shrink-0">
                            Kirim
                        </button>
                    </form>

                    <div class="space-y-3">
                        <?php if ($q_komentar && mysqli_num_rows($q_komentar) > 0): ?>
                            <?php while ($k = mysqli_fetch_assoc($q_komentar)): ?>
                                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700/70">
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="text-xs font-bold text-[#0F172A] dark:text-white truncate"><?= htmlspecialchars($k['nama']) ?></span>
                                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-blue-100 dark:bg-blue-900/40 text-[#2563EB] dark:text-blue-300 font-semibold capitalize shrink-0">
                                                <?= htmlspecialchars($k['peran']) ?>
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span class="text-[10px] text-slate-400"><?= date('d M Y H:i', strtotime($k['created_at'])) ?></span>
                                            <?php if ($peran_user === 'admin' || $_SESSION['id_pengguna'] === $k['id_pengguna']): ?>
                                                <a href="detail.php?id=<?= urlencode($aset['id_aset']) ?>&hapus_komentar=<?= (int)$k['id_komentar'] ?>"
                                                   onclick="return confirm('Hapus komentar ini?')"
                                                   class="text-[10px] font-semibold text-red-500 hover:underline">
                                                    Hapus
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-200 whitespace-pre-line"><?= htmlspecialchars($k['isi_komentar']) ?></p>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-xs text-slate-400 text-center py-4">Belum ada komentar. Jadilah yang pertama berkomentar!</p>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <!-- Kolom Kanan: Info Karya -->
            <div class="space-y-5">
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-5 sm:p-6 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-bold bg-blue-100 dark:bg-blue-900/50 text-[#2563EB] dark:text-blue-300 px-3 py-1 rounded-full uppercase">
                                <?= htmlspecialchars($aset['format_file']) ?>
                            </span>
                            <span class="text-[11px] font-bold px-3 py-1 rounded-full <?= $k_cls ?>">
                                <?= $k_lbl ?>
                            </span>
                        </div>

                        <a href="favorit.php?id=<?= urlencode($aset['id_aset']) ?>&back=detail.php?id=<?= urlencode($aset['id_aset']) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition shrink-0 <?= $aset['is_fav'] ? 'bg-red-50 dark:bg-red-900/30 border-red-200 dark:border-red-800 text-red-500' : 'bg-slate-50 dark:bg-slate-700 border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-200 hover:text-red-500' ?>">
                            <svg class="w-4 h-4" fill="<?= $aset['is_fav'] ? 'currentColor' : 'none' ?>" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 016.364 0L12 7.636l1.318-1.318a4.5 4.5 0 116.364 6.364L12 20.364l-7.682-7.682a4.5 4.5 0 010-6.364z"/>
                            </svg>
                            <span><?= number_format($aset['total_fav']) ?></span>
                        </a>
                    </div>

                    <h1 class="text-xl font-bold text-[#0F172A] dark:text-white mt-4">
                        <?= htmlspecialchars($aset['judul']) ?>
                    </h1>

                    <!-- Foto Profil, Nama Kreator & Badge UKM -->
                    <?php
                        $foto_kreator    = trim($aset['foto_kreator'] ?? '');
                        $badge_kreator   = trim($aset['badge_kreator'] ?? '');
                        $inisial_kreator = strtoupper(substr(trim($aset['nama_kreator'] ?? 'K'), 0, 1));
                        $path_foto_valid = '';

                        if ($foto_kreator !== '') {
                            if (file_exists($foto_kreator)) {
                                $path_foto_valid = $foto_kreator;
                            } elseif (file_exists('uploads/profil/' . $foto_kreator)) {
                                $path_foto_valid = 'uploads/profil/' . $foto_kreator;
                            }
                        }
                    ?>
                    <div class="flex items-center gap-2.5 mt-3">
                        <?php if ($path_foto_valid !== ''): ?>
                            <img src="<?= htmlspecialchars($path_foto_valid) ?>" alt="<?= htmlspecialchars($aset['nama_kreator']) ?>"
                                 class="w-8 h-8 rounded-full object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                        <?php else: ?>
                            <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-900/50 text-[#2563EB] dark:text-blue-300 flex items-center justify-center text-xs font-bold border border-blue-200/70 dark:border-blue-800/70 shrink-0">
                                <?= htmlspecialchars($inisial_kreator) ?>
                            </div>
                        <?php endif; ?>

                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            <span class="text-sm font-semibold text-[#0F172A] dark:text-slate-100 truncate">
                                <?= htmlspecialchars($aset['nama_kreator']) ?>
                            </span>

                            <?php if ($badge_kreator !== ''): ?>
                                <span class="inline-flex items-center text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300 border border-purple-200/70 dark:border-purple-800/60 shrink-0">
                                    <?= htmlspecialchars($badge_kreator) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (trim($aset['deskripsi'] ?? '') !== ''): ?>
                        <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-700/70">
                            <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed whitespace-pre-line"><?= htmlspecialchars($aset['deskripsi']) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (trim($aset['catatan_kurasi'] ?? '') !== ''): ?>
                        <div class="mt-4 p-3.5 rounded-xl border text-xs <?= $box_cls ?>">
                            <p class="font-bold mb-1">
                                Catatan Kurator<?= !empty($aset['nama_kurator']) ? ' (' . htmlspecialchars($aset['nama_kurator']) . ')' : '' ?>:
                            </p>
                            <p class="leading-relaxed whitespace-pre-line"><?= htmlspecialchars($aset['catatan_kurasi']) ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-2 gap-3 mt-5">
                        <div class="bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 rounded-xl p-3">
                            <p class="text-[11px] text-slate-400">Dilihat</p>
                            <p class="text-sm font-bold text-[#0F172A] dark:text-white mt-0.5"><?= number_format($aset['views']) ?> Views</p>
                        </div>
                        <div class="bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 rounded-xl p-3">
                            <p class="text-[11px] text-slate-400">Favorit</p>
                            <p class="text-sm font-bold text-[#0F172A] dark:text-white mt-0.5"><?= number_format($aset['total_fav']) ?> Suka</p>
                        </div>
                        <div class="bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 rounded-xl p-3">
                            <p class="text-[11px] text-slate-400">Ukuran File</p>
                            <p class="text-sm font-bold text-[#0F172A] dark:text-white mt-0.5"><?= $ukuran_file ?></p>
                        </div>
                        <div class="bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 rounded-xl p-3">
                            <p class="text-[11px] text-slate-400">Tanggal Unggah</p>
                            <p class="text-sm font-bold text-[#0F172A] dark:text-white mt-0.5"><?= date('d M Y', strtotime($aset['tanggal_unggah'])) ?></p>
                        </div>
                    </div>

                    <p class="text-[11px] text-slate-400 mt-4">ID Aset: <?= htmlspecialchars($aset['id_aset']) ?></p>

                    <?php if (!empty($aset['path_file']) && file_exists($aset['path_file'])): ?>
                        <a href="<?= htmlspecialchars($aset['path_file']) ?>" download class="mt-5 w-full inline-flex items-center justify-center gap-2 bg-[#2563EB] hover:bg-blue-700 text-white py-3 rounded-full text-sm font-semibold transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            Unduh Aset
                        </a>
                    <?php endif; ?>

                    <?php if ($is_staff): ?>
                        <a href="kurasi.php?status=semua" class="mt-3 w-full inline-flex items-center justify-center gap-2 bg-purple-600 hover:bg-purple-700 text-white py-2.5 rounded-full text-sm font-semibold transition">
                            Kelola Kurasi Karya
                        </a>
                    <?php endif; ?>

                    <?php if ($peran_user === 'admin'): ?>
                        <a href="hapus_aset.php?id=<?= urlencode($aset['id_aset']) ?>"
                           onclick="return confirm('Yakin ingin menghapus karya ini secara permanen sebagai Admin?')"
                           class="mt-3 w-full inline-flex items-center justify-center gap-2 bg-red-600 hover:bg-red-700 text-white py-2.5 rounded-full text-sm font-semibold transition">
                            Hapus Karya (Admin)
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($rekomendasi && mysqli_num_rows($rekomendasi) > 0): ?>
            <section class="mt-10 sm:mt-12">
                <h2 class="text-lg font-bold text-[#0F172A] dark:text-white mb-4 sm:mb-5">Karya Lainnya</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6">
                    <?php while ($r = mysqli_fetch_assoc($rekomendasi)): ?>
                        <a href="detail.php?id=<?= urlencode($r['id_aset']) ?>" class="group bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 rounded-2xl overflow-hidden flex flex-col shadow-sm hover:shadow-md transition">
                            <div class="h-44 bg-slate-100 dark:bg-slate-950 flex items-center justify-center overflow-hidden">
                                <?php if (!empty($r['path_thumbnail']) && file_exists($r['path_thumbnail'])): ?>
                                    <img src="<?= htmlspecialchars($r['path_thumbnail']) ?>" alt="<?= htmlspecialchars($r['judul']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                <?php else: ?>
                                    <span class="text-xs text-slate-400 uppercase tracking-widest font-bold"><?= htmlspecialchars($r['format_file']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="p-4 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="font-bold text-sm text-[#0F172A] dark:text-white truncate"><?= htmlspecialchars($r['judul']) ?></h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate"><?= htmlspecialchars($r['nama_kreator']) ?></p>
                                </div>
                                <span class="shrink-0 text-[10px] font-semibold bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 px-2.5 py-1 rounded-full uppercase">
                                    <?= htmlspecialchars($r['format_file']) ?>
                                </span>
                            </div>
                        </a>
                    <?php endwhile; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <script>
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

        const track = document.getElementById('carouselTrack');
        const counter = document.getElementById('slideCounter');
        const dots = document.querySelectorAll('.slide-dot');
        const totalSlides = dots.length;

        function geserSlide(arah) {
            if (!track) return;
            track.scrollBy({ left: arah * track.clientWidth, behavior: 'smooth' });
        }

        if (track && totalSlides > 1) {
            track.addEventListener('scroll', () => {
                const index = Math.round(track.scrollLeft / track.clientWidth);
                if (counter) counter.textContent = `${index + 1} / ${totalSlides}`;
                dots.forEach((dot, i) => {
                    dot.classList.toggle('bg-white', i === index);
                    dot.classList.toggle('bg-white/40', i !== index);
                });
            });
        }
    </script>

</body>
</html>