<?php
require 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: login.php");
    exit;
}

$id_user     = (string) $_SESSION['id_pengguna'];
$id_user_esc = mysqli_real_escape_string($conn, $id_user);
$nama_user   = !empty($_SESSION['nama']) ? $_SESSION['nama'] : 'Pengguna';
$peran_user  = !empty($_SESSION['peran']) ? $_SESSION['peran'] : 'kreator';
$is_admin    = strtolower($peran_user) === 'admin';

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS pengaduan (
    id_pengaduan INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna VARCHAR(15) NOT NULL,
    judul VARCHAR(150) NOT NULL,
    jenis VARCHAR(50) NOT NULL DEFAULT 'Bug',
    deskripsi TEXT NOT NULL,
    bukti_gambar VARCHAR(255) NULL,
    is_anonim TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('Menunggu','Diproses','Selesai','Ditolak') NOT NULL DEFAULT 'Menunggu',
    tanggapan_admin TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS vote_pengaduan (
    id_vote INT AUTO_INCREMENT PRIMARY KEY,
    id_pengaduan INT NOT NULL,
    id_pengguna VARCHAR(15) NOT NULL,
    pilihan ENUM('setuju','tidak_setuju') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unik_vote (id_pengaduan, id_pengguna)
)");

$kolom_cek = [
    'jenis'           => "ALTER TABLE pengaduan ADD COLUMN jenis VARCHAR(50) NOT NULL DEFAULT 'Bug'",
    'deskripsi'       => "ALTER TABLE pengaduan ADD COLUMN deskripsi TEXT NOT NULL",
    'bukti_gambar'    => "ALTER TABLE pengaduan ADD COLUMN bukti_gambar VARCHAR(255) NULL",
    'is_anonim'       => "ALTER TABLE pengaduan ADD COLUMN is_anonim TINYINT(1) NOT NULL DEFAULT 0",
    'status'          => "ALTER TABLE pengaduan ADD COLUMN status ENUM('Menunggu','Diproses','Selesai','Ditolak') NOT NULL DEFAULT 'Menunggu'",
    'tanggapan_admin' => "ALTER TABLE pengaduan ADD COLUMN tanggapan_admin TEXT NULL",
    'created_at'      => "ALTER TABLE pengaduan ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
];
foreach ($kolom_cek as $kolom => $sql_alter) {
    $res = mysqli_query($conn, "SHOW COLUMNS FROM pengaduan LIKE '$kolom'");
    if ($res && mysqli_num_rows($res) === 0) {
        mysqli_query($conn, $sql_alter);
    }
}

$pesan  = '';
$error  = '';
$tab_aktif = $_GET['tab'] ?? 'buat';
if ($tab_aktif === 'kelola' && !$is_admin) {
    $tab_aktif = 'buat';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_laporan'])) {
    $judul     = mysqli_real_escape_string($conn, trim($_POST['judul'] ?? ''));
    $jenis     = mysqli_real_escape_string($conn, trim($_POST['jenis'] ?? 'Bug'));
    $deskripsi = mysqli_real_escape_string($conn, trim($_POST['deskripsi'] ?? ''));
    $bukti_path = null;

    if ($judul === '' || $deskripsi === '') {
        $error = "Judul dan deskripsi laporan wajib diisi.";
        $tab_aktif = 'buat';
    } else {
        if (!empty($_FILES['bukti_gambar']['name']) && $_FILES['bukti_gambar']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['bukti_gambar']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (!in_array($ext, $allowed)) {
                $error = "Format bukti harus gambar (JPG, PNG, WEBP, atau GIF).";
            } else {
                $dir = 'uploads/pengaduan/';
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                $nama_file = 'bukti_' . time() . '_' . rand(100, 999) . '.' . $ext;
                $target = $dir . $nama_file;
                if (move_uploaded_file($_FILES['bukti_gambar']['tmp_name'], $target)) {
                    $bukti_path = mysqli_real_escape_string($conn, $target);
                }
            }
        }

        if ($error === '') {
            $bukti_sql = $bukti_path ? "'$bukti_path'" : "NULL";
            $sql = "INSERT INTO pengaduan (id_pengguna, judul, jenis, deskripsi, bukti_gambar, is_anonim, status)
                    VALUES ('$id_user_esc', '$judul', '$jenis', '$deskripsi', $bukti_sql, 0, 'Menunggu')";
            if (mysqli_query($conn, $sql)) {
                header("Location: pengaduan.php?tab=riwayat&msg=terkirim");
                exit;
            } else {
                $error = "Gagal menyimpan laporan.";
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_vote_baru'])) {
    $judul     = mysqli_real_escape_string($conn, trim($_POST['judul_vote'] ?? ''));
    $deskripsi = mysqli_real_escape_string($conn, trim($_POST['deskripsi_vote'] ?? ''));
    $is_anonim = (($_POST['identitas'] ?? 'nama') === 'anonim') ? 1 : 0;

    if ($judul === '' || $deskripsi === '') {
        $error = "Judul dan deskripsi vote wajib diisi.";
        $tab_aktif = 'vote';
    } else {
        $sql = "INSERT INTO pengaduan (id_pengguna, judul, jenis, deskripsi, is_anonim, status)
                VALUES ('$id_user_esc', '$judul', 'Vote', '$deskripsi', $is_anonim, 'Menunggu')";
        if (mysqli_query($conn, $sql)) {
            header("Location: pengaduan.php?tab=vote&msg=vote_dibuat");
            exit;
        } else {
            $error = "Gagal membuat vote pengaduan.";
            $tab_aktif = 'vote';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vote_aksi'])) {
    $id_pengaduan = (int) ($_POST['id_pengaduan'] ?? 0);
    $pilihan = $_POST['pilihan'] ?? '';
    if ($id_pengaduan > 0 && in_array($pilihan, ['setuju', 'tidak_setuju'])) {
        // Pastikan hanya item berjenis 'Vote' yang bisa divote
        $cek_vote = mysqli_query($conn, "SELECT id_pengaduan FROM pengaduan WHERE id_pengaduan = $id_pengaduan AND jenis = 'Vote' LIMIT 1");
        if ($cek_vote && mysqli_num_rows($cek_vote) === 1) {
            $pilihan_esc = mysqli_real_escape_string($conn, $pilihan);
            mysqli_query($conn, "INSERT INTO vote_pengaduan (id_pengaduan, id_pengguna, pilihan)
                VALUES ($id_pengaduan, '$id_user_esc', '$pilihan_esc')
                ON DUPLICATE KEY UPDATE pilihan = '$pilihan_esc'");
        }
    }
    header("Location: pengaduan.php?tab=vote");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_pengaduan'])) {
    $id_pengaduan = (int) ($_POST['id_pengaduan'] ?? 0);
    $kembali = $_POST['kembali_tab'] ?? 'vote';
    if ($kembali === 'kelola' && !$is_admin) {
        $kembali = 'vote';
    }

    if ($id_pengaduan > 0) {
        $cek = mysqli_query($conn, "SELECT id_pengguna, bukti_gambar FROM pengaduan WHERE id_pengaduan = $id_pengaduan LIMIT 1");
        if ($cek && mysqli_num_rows($cek) === 1) {
            $row = mysqli_fetch_assoc($cek);
            if ($is_admin || (string)$row['id_pengguna'] === $id_user) {
                if (!empty($row['bukti_gambar']) && file_exists($row['bukti_gambar'])) {
                    unlink($row['bukti_gambar']);
                }
                mysqli_query($conn, "DELETE FROM vote_pengaduan WHERE id_pengaduan = $id_pengaduan");
                mysqli_query($conn, "DELETE FROM pengaduan WHERE id_pengaduan = $id_pengaduan");
            }
        }
    }
    header("Location: pengaduan.php?tab=" . urlencode($kembali) . "&msg=dihapus");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status_admin'])) {
    if (!$is_admin) {
        header("Location: pengaduan.php?tab=buat");
        exit;
    }

    $id_pengaduan    = (int) ($_POST['id_pengaduan'] ?? 0);
    $status_baru     = $_POST['status'] ?? 'Menunggu';
    $tanggapan_admin = mysqli_real_escape_string($conn, trim($_POST['tanggapan_admin'] ?? ''));

    if ($id_pengaduan > 0 && in_array($status_baru, ['Menunggu', 'Diproses', 'Selesai', 'Ditolak'])) {
        $status_esc = mysqli_real_escape_string($conn, $status_baru);
        mysqli_query($conn, "UPDATE pengaduan SET status = '$status_esc', tanggapan_admin = '$tanggapan_admin' WHERE id_pengaduan = $id_pengaduan");
    }
    header("Location: pengaduan.php?tab=kelola&msg=diperbarui");
    exit;
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'terkirim')    $pesan = "Laporan berhasil dikirim.";
    if ($_GET['msg'] === 'vote_dibuat') $pesan = "Usulan vote berhasil dipublikasikan.";
    if ($_GET['msg'] === 'dihapus')     $pesan = "Data berhasil dihapus.";
    if ($_GET['msg'] === 'diperbarui')  $pesan = "Status dan tanggapan laporan berhasil disimpan.";
}

// Hanya tampilkan data berjenis 'Vote' di tab Vote Pengaduan (laporan privat disembunyikan)
$sql_vote = "SELECT p.*, u.nama AS nama_pelapor,
    SUM(CASE WHEN v.pilihan = 'setuju' THEN 1 ELSE 0 END) AS jml_setuju,
    SUM(CASE WHEN v.pilihan = 'tidak_setuju' THEN 1 ELSE 0 END) AS jml_tidak,
    MAX(CASE WHEN v.id_pengguna = '$id_user_esc' THEN v.pilihan ELSE NULL END) AS vote_saya
    FROM pengaduan p
    LEFT JOIN pengguna u ON p.id_pengguna = u.id_pengguna
    LEFT JOIN vote_pengaduan v ON p.id_pengaduan = v.id_pengaduan
    WHERE p.jenis = 'Vote'
    GROUP BY p.id_pengaduan
    ORDER BY p.id_pengaduan DESC";
$data_vote = mysqli_query($conn, $sql_vote);

$data_riwayat = mysqli_query($conn, "SELECT * FROM pengaduan WHERE id_pengguna = '$id_user_esc' ORDER BY id_pengaduan DESC");

$data_kelola = null;
if ($is_admin) {
    $data_kelola = mysqli_query($conn, "SELECT p.*, u.nama AS nama_pelapor, u.email AS email_pelapor,
        SUM(CASE WHEN v.pilihan = 'setuju' THEN 1 ELSE 0 END) AS jml_setuju,
        SUM(CASE WHEN v.pilihan = 'tidak_setuju' THEN 1 ELSE 0 END) AS jml_tidak
        FROM pengaduan p
        LEFT JOIN pengguna u ON p.id_pengguna = u.id_pengguna
        LEFT JOIN vote_pengaduan v ON p.id_pengaduan = v.id_pengaduan
        GROUP BY p.id_pengaduan
        ORDER BY p.id_pengaduan DESC");
}

function badgeStatus($status) {
    switch ($status) {
        case 'Diproses': return 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300';
        case 'Selesai':  return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300';
        case 'Ditolak':  return 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300';
        default:         return 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaduan & Lapor - AsetKu</title>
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
                    <a href="index.php" class="text-slate-600 dark:text-slate-300 hover:text-[#2563EB] dark:hover:text-blue-400 font-medium transition">Galeri Utama</a>
                    <a href="dashboard.php" class="text-slate-600 dark:text-slate-300 hover:text-[#2563EB] dark:hover:text-blue-400 font-medium transition">Dashboard & Unggah</a>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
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
                <a href="index.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">Galeri Utama</a>
                <a href="dashboard.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">Dashboard & Unggah</a>
                <a href="profil.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">Toolbar / Profil</a>
                <a href="faq.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">FAQ</a>
                <a href="pengaduan.php" class="block w-full bg-[#2563EB] text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">Pengaduan & Lapor</a>
                <?php if ($is_admin): ?>
                    <a href="admin_panel.php" class="block w-full bg-slate-50 dark:bg-slate-700/80 hover:bg-[#2563EB] text-slate-700 dark:text-slate-100 hover:text-white px-4 py-2.5 rounded-lg text-sm font-medium transition">Panel Admin</a>
                <?php endif; ?>
            </div>
        </div>
        <a href="logout.php" class="block w-full text-center bg-red-600 hover:bg-red-700 text-white py-2.5 rounded-lg text-sm font-semibold transition mt-6">Logout</a>
    </aside>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-10 w-full flex-1">
        <div class="mb-6">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0F172A] dark:text-white">Pengaduan & Lapor</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kirim laporan kendala, dukung usulan lewat voting, dan pantau statusnya.</p>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs font-medium">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="mb-5 p-3.5 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-300 text-xs font-medium">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="flex flex-wrap gap-2 mb-6 border-b border-slate-200 dark:border-slate-700 pb-3">
            <a href="pengaduan.php?tab=buat" class="px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition <?= $tab_aktif === 'buat' ? 'bg-[#2563EB] text-white' : 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-[#2563EB]' ?>">
                Buat Laporan
            </a>
            <a href="pengaduan.php?tab=vote" class="px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition <?= $tab_aktif === 'vote' ? 'bg-[#2563EB] text-white' : 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-[#2563EB]' ?>">
                Vote Pengaduan
            </a>
            <a href="pengaduan.php?tab=riwayat" class="px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition <?= $tab_aktif === 'riwayat' ? 'bg-[#2563EB] text-white' : 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-[#2563EB]' ?>">
                Riwayat Saya
            </a>
            <?php if ($is_admin): ?>
                <a href="pengaduan.php?tab=kelola" class="px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition <?= $tab_aktif === 'kelola' ? 'bg-[#2563EB] text-white' : 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-[#2563EB]' ?>">
                    Kelola Laporan (Admin)
                </a>
            <?php endif; ?>
        </div>

        <?php if ($tab_aktif === 'buat'): ?>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-5 sm:p-6 shadow-sm max-w-2xl">
                <h2 class="text-lg font-bold mb-4">Kirim Laporan Baru</h2>
                <form method="POST" action="" enctype="multipart/form-data" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Judul Laporan</label>
                        <input type="text" name="judul" required placeholder="Contoh: Gagal unggah file PNG"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/70 border border-slate-200 dark:border-slate-600 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kategori / Jenis</label>
                        <select name="jenis" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/70 border border-slate-200 dark:border-slate-600 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                            <option value="Bug">Bug / Error</option>
                            <option value="Fitur">Usulan Fitur</option>
                            <option value="Konten">Laporan Konten</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Deskripsi</label>
                        <textarea name="deskripsi" rows="4" required placeholder="Jelaskan kronologi atau detail laporan kamu..."
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/70 border border-slate-200 dark:border-slate-600 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Bukti Gambar (Opsional)</label>
                        <input type="file" name="bukti_gambar" accept="image/*"
                            class="w-full text-xs text-slate-500 dark:text-slate-300 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-[#2563EB] hover:file:bg-blue-100">
                    </div>
                    <button type="submit" name="kirim_laporan" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-semibold transition">
                        Kirim Laporan
                    </button>
                </form>
            </div>

        <?php elseif ($tab_aktif === 'vote'): ?>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6 items-start">
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-5 shadow-sm">
                    <h2 class="text-base font-bold mb-1">Buat Vote Baru</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Ajukan usulan atau topik untuk divoting bersama.</p>
                    <form method="POST" action="" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Judul</label>
                            <input type="text" name="judul_vote" required placeholder="Tulis judul vote..."
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/70 border border-slate-200 dark:border-slate-600 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Deskripsi</label>
                            <textarea name="deskripsi_vote" rows="3" required placeholder="Jelaskan singkat isi usulan..."
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/70 border border-slate-200 dark:border-slate-600 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">Tampilkan Sebagai</label>
                            <div class="flex flex-col gap-2 text-xs">
                                <label class="flex items-center gap-2 cursor-pointer p-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50">
                                    <input type="radio" name="identitas" value="nama" checked class="accent-[#2563EB]">
                                    <span>Nama saya (<strong><?= htmlspecialchars($nama_user) ?></strong>)</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer p-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50">
                                    <input type="radio" name="identitas" value="anonim" class="accent-[#2563EB]">
                                    <span>Anonim</span>
                                </label>
                            </div>
                        </div>
                        <button type="submit" name="kirim_vote_baru" class="w-full px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-semibold transition">
                            Publikasikan Vote
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-2 space-y-4">
                    <?php if ($data_vote && mysqli_num_rows($data_vote) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($data_vote)): ?>
                            <?php $nama_tampil = !empty($row['is_anonim']) ? 'Anonim' : ($row['nama_pelapor'] ?: 'Pengguna'); ?>
                            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-4 sm:p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-block text-[10px] font-semibold bg-blue-100 dark:bg-blue-900/50 text-[#2563EB] dark:text-blue-300 px-2.5 py-0.5 rounded-full">
                                            <?= htmlspecialchars($row['jenis']) ?>
                                        </span>
                                        <span class="text-[11px] text-slate-400">
                                            Oleh <?= htmlspecialchars($nama_tampil) ?>
                                        </span>
                                    </div>
                                    <h3 class="text-base font-bold text-[#0F172A] dark:text-white mt-2">
                                        <?= htmlspecialchars($row['judul']) ?>
                                    </h3>
                                    <?php if (!empty($row['deskripsi'])): ?>
                                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 whitespace-pre-line">
                                            <?= htmlspecialchars($row['deskripsi']) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <form method="POST" action="">
                                        <input type="hidden" name="id_pengaduan" value="<?= (int)$row['id_pengaduan'] ?>">
                                        <input type="hidden" name="pilihan" value="setuju">
                                        <button type="submit" name="vote_aksi" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border transition <?= $row['vote_saya'] === 'setuju' ? 'bg-emerald-600 border-emerald-600 text-white' : 'bg-slate-50 dark:bg-slate-700 border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:border-emerald-500' ?>">
                                            Setuju (<?= (int)$row['jml_setuju'] ?>)
                                        </button>
                                    </form>
                                    <form method="POST" action="">
                                        <input type="hidden" name="id_pengaduan" value="<?= (int)$row['id_pengaduan'] ?>">
                                        <input type="hidden" name="pilihan" value="tidak_setuju">
                                        <button type="submit" name="vote_aksi" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border transition <?= $row['vote_saya'] === 'tidak_setuju' ? 'bg-red-600 border-red-600 text-white' : 'bg-slate-50 dark:bg-slate-700 border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:border-red-500' ?>">
                                            Tidak Setuju (<?= (int)$row['jml_tidak'] ?>)
                                        </button>
                                    </form>
                                    <?php if ($is_admin || (string)$row['id_pengguna'] === $id_user): ?>
                                        <form method="POST" action="" onsubmit="return confirm('Hapus laporan ini?')">
                                            <input type="hidden" name="id_pengaduan" value="<?= (int)$row['id_pengaduan'] ?>">
                                            <input type="hidden" name="kembali_tab" value="vote">
                                            <button type="submit" name="hapus_pengaduan" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-300 border border-red-200 dark:border-red-800 hover:bg-red-600 hover:text-white transition">
                                                Hapus
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-8 sm:p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                            Belum ada pengaduan untuk divote.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($tab_aktif === 'riwayat'): ?>
            <div class="space-y-4">
                <?php if ($data_riwayat && mysqli_num_rows($data_riwayat) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($data_riwayat)): ?>
                        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-4 sm:p-5 shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[10px] font-semibold bg-blue-100 dark:bg-blue-900/50 text-[#2563EB] dark:text-blue-300 px-2.5 py-0.5 rounded-full">
                                        <?= htmlspecialchars($row['jenis']) ?>
                                    </span>
                                    <span class="text-[10px] font-semibold px-2.5 py-0.5 rounded-full <?= badgeStatus($row['status']) ?>">
                                        <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                    <?php if (!empty($row['is_anonim'])): ?>
                                        <span class="text-[10px] font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                                            Anonim
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <span class="text-[11px] text-slate-400"><?= htmlspecialchars($row['created_at'] ?? '-') ?></span>
                            </div>
                            <h3 class="text-base font-bold text-[#0F172A] dark:text-white"><?= htmlspecialchars($row['judul']) ?></h3>
                            <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 whitespace-pre-line"><?= htmlspecialchars($row['deskripsi']) ?></p>
                            <?php if (!empty($row['bukti_gambar']) && file_exists($row['bukti_gambar'])): ?>
                                <a href="<?= htmlspecialchars($row['bukti_gambar']) ?>" target="_blank" class="inline-block mt-3 text-xs font-semibold text-[#2563EB] dark:text-blue-400 hover:underline">
                                    Lihat Bukti Gambar
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($row['tanggapan_admin'])): ?>
                                <div class="mt-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 text-xs">
                                    <span class="font-semibold text-[#2563EB] dark:text-blue-400 block mb-0.5">Tanggapan Admin:</span>
                                    <span class="text-slate-700 dark:text-slate-200"><?= htmlspecialchars($row['tanggapan_admin']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-8 sm:p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                        Kamu belum pernah mengirim laporan.
                    </div>
                <?php endif; ?>
            </div>

        <?php elseif ($tab_aktif === 'kelola' && $is_admin): ?>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-sm overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[900px]">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-700 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-900/40">
                            <th class="p-4">Tanggal</th>
                            <th class="p-4">Pelapor</th>
                            <th class="p-4">Judul & Deskripsi</th>
                            <th class="p-4">Bukti</th>
                            <th class="p-4">Voting</th>
                            <th class="p-4">Status & Tanggapan Admin</th>
                            <th class="p-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700 text-xs">
                        <?php if ($data_kelola && mysqli_num_rows($data_kelola) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($data_kelola)): ?>
                                <tr class="align-top">
                                    <td class="p-4 whitespace-nowrap text-slate-500 dark:text-slate-400">
                                        #<?= (int)$row['id_pengaduan'] ?><br>
                                        <span class="text-[11px]"><?= !empty($row['created_at']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($row['created_at']))) : '-' ?></span>
                                    </td>
                                    <td class="p-4">
                                        <p class="font-semibold text-[#0F172A] dark:text-white"><?= htmlspecialchars($row['nama_pelapor'] ?: 'Pengguna') ?></p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400"><?= htmlspecialchars($row['email_pelapor'] ?: '') ?></p>
                                        <?php if (!empty($row['is_anonim'])): ?>
                                            <span class="inline-block mt-1 text-[10px] font-semibold px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300">Tampil Anonim</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 max-w-xs">
                                        <span class="inline-block text-[10px] font-semibold bg-blue-100 dark:bg-blue-900/50 text-[#2563EB] dark:text-blue-300 px-2 py-0.5 rounded-full mb-1">
                                            <?= htmlspecialchars($row['jenis']) ?>
                                        </span>
                                        <p class="font-bold text-[#0F172A] dark:text-white"><?= htmlspecialchars($row['judul']) ?></p>
                                        <p class="text-slate-600 dark:text-slate-300 mt-1 line-clamp-3"><?= htmlspecialchars($row['deskripsi']) ?></p>
                                    </td>
                                    <td class="p-4 whitespace-nowrap">
                                        <?php if (!empty($row['bukti_gambar']) && file_exists($row['bukti_gambar'])): ?>
                                            <a href="<?= htmlspecialchars($row['bukti_gambar']) ?>" target="_blank" class="text-[#2563EB] dark:text-blue-400 font-semibold hover:underline">
                                                Lihat Foto
                                            </a>
                                        <?php else: ?>
                                            <span class="text-slate-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 whitespace-nowrap">
                                        <span class="text-emerald-600 dark:text-emerald-400 font-semibold">+<?= (int)$row['jml_setuju'] ?></span> /
                                        <span class="text-red-600 dark:text-red-400 font-semibold">-<?= (int)$row['jml_tidak'] ?></span>
                                    </td>
                                    <td class="p-4">
                                        <form method="POST" action="" class="space-y-2 min-w-[220px]">
                                            <input type="hidden" name="id_pengaduan" value="<?= (int)$row['id_pengaduan'] ?>">
                                            <select name="status" class="w-full px-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 text-xs font-medium">
                                                <?php foreach (['Menunggu', 'Diproses', 'Selesai', 'Ditolak'] as $st): ?>
                                                    <option value="<?= $st ?>" <?= $row['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <textarea name="tanggapan_admin" rows="2" placeholder="Tulis tanggapan admin..." class="w-full px-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 text-xs"><?= htmlspecialchars($row['tanggapan_admin'] ?? '') ?></textarea>
                                            <button type="submit" name="update_status_admin" class="w-full px-3 py-1.5 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-semibold transition">
                                                Simpan Status
                                            </button>
                                        </form>
                                    </td>
                                    <td class="p-4 text-right whitespace-nowrap">
                                        <form method="POST" action="" onsubmit="return confirm('Hapus laporan ini secara permanen?')">
                                            <input type="hidden" name="id_pengaduan" value="<?= (int)$row['id_pengaduan'] ?>">
                                            <input type="hidden" name="kembali_tab" value="kelola">
                                            <button type="submit" name="hapus_pengaduan" class="px-3 py-1.5 rounded-lg bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-300 border border-red-200 dark:border-red-800 hover:bg-red-600 hover:text-white text-xs font-semibold transition">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="p-10 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada laporan masuk.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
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