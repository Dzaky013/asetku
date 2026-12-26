<?php
require 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hanya kurator dan admin yang boleh akses halaman ini
$peran_user = strtolower($_SESSION['peran'] ?? '');
if (!isset($_SESSION['id_pengguna']) || !in_array($peran_user, ['kurator', 'admin'])) {
    header("Location: login.php");
    exit;
}

$id_kurator = mysqli_real_escape_string($conn, (string) $_SESSION['id_pengguna']);
$nama_user  = $_SESSION['nama'] ?? 'Kurator';

$pesan = '';
$tipe_pesan = 'sukses';

// Proses simpan keputusan kurasi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_kurasi'])) {
    $id_aset        = mysqli_real_escape_string($conn, trim($_POST['id_aset'] ?? ''));
    $status_kurasi  = strtolower(trim($_POST['status_kurasi'] ?? 'menunggu'));
    $catatan_kurasi = mysqli_real_escape_string($conn, trim($_POST['catatan_kurasi'] ?? ''));

    if (!in_array($status_kurasi, ['menunggu', 'terkurasi', 'revisi'])) {
        $status_kurasi = 'menunggu';
    }

    if ($id_aset === '') {
        $pesan = 'ID aset tidak valid.';
        $tipe_pesan = 'error';
    } else {
        $tgl_now = date('Y-m-d H:i:s');
        $sql_update = "UPDATE aset_digital
                       SET status_kurasi = '$status_kurasi',
                           catatan_kurasi = '$catatan_kurasi',
                           id_kurator = '$id_kurator',
                           tanggal_kurasi = '$tgl_now'
                       WHERE id_aset = '$id_aset'";

        if (mysqli_query($conn, $sql_update)) {
            $label_status = strtoupper($status_kurasi);
            $pesan = "Status kurasi aset berhasil diperbarui menjadi $label_status.";
        } else {
            $pesan = 'Gagal memperbarui status kurasi: ' . mysqli_error($conn);
            $tipe_pesan = 'error';
        }
    }
}

// Filter status
$filter = strtolower(trim($_GET['status'] ?? 'menunggu'));
if (!in_array($filter, ['semua', 'menunggu', 'terkurasi', 'revisi'])) {
    $filter = 'menunggu';
}

// Hitung ringkasan
$hitung = ['menunggu' => 0, 'terkurasi' => 0, 'revisi' => 0];
$res_cnt = mysqli_query($conn, "SELECT status_kurasi, COUNT(*) AS total FROM aset_digital GROUP BY status_kurasi");
if ($res_cnt) {
    while ($row = mysqli_fetch_assoc($res_cnt)) {
        $k = strtolower($row['status_kurasi'] ?? 'menunggu');
        if (isset($hitung[$k])) {
            $hitung[$k] = (int) $row['total'];
        }
    }
}
$total_semua = array_sum($hitung);

// Ambil daftar aset
$where = ($filter !== 'semua') ? "WHERE a.status_kurasi = '$filter'" : "";
$query_aset = mysqli_query($conn, "
    SELECT a.*, p.nama AS nama_kreator
    FROM aset_digital a
    LEFT JOIN pengguna p ON a.id_pengguna = p.id_pengguna
    $where
    ORDER BY FIELD(a.status_kurasi, 'menunggu', 'revisi', 'terkurasi'), a.tanggal_unggah DESC, a.id_aset DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Kurasi Karya - AsetKu</title>
    <link rel="icon" type="image/png" href="assets/logo_asetku.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' }
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body class="bg-[#F8FAFC] dark:bg-slate-900 text-[#0F172A] dark:text-slate-100 min-h-screen transition-colors duration-200">

    <header class="bg-white dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 sticky top-0 z-20">
        <div class="max-w-6xl mx-auto px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <img src="assets/logo_asetku.png?v=2" alt="AsetKu" class="h-8 w-auto object-contain shrink-0">
                <div>
                    <h1 class="text-sm font-extrabold text-[#0F172A] dark:text-white leading-tight">Panel Kurasi Karya</h1>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Halo, <?= htmlspecialchars($nama_user) ?> (<?= strtoupper(htmlspecialchars($peran_user)) ?>)
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                <a href="dashboard.php" class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition">Dashboard</a>
                <?php if ($peran_user === 'admin'): ?>
                    <a href="admin_panel.php" class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition">Panel Admin</a>
                <?php endif; ?>
                <button onclick="toggleTheme()" id="themeBtn" type="button" class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 border border-slate-200 dark:border-slate-600 transition">Dark</button>
                <a href="logout.php" class="px-3 py-1.5 rounded-lg bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-300 border border-red-200 dark:border-red-800 hover:bg-red-100 dark:hover:bg-red-900/50 transition">Logout</a>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-5 sm:py-6 space-y-5">

        <?php if ($pesan !== ''): ?>
            <div class="p-3 rounded-xl text-xs font-semibold border <?= $tipe_pesan === 'error'
                ? 'bg-red-50 dark:bg-red-900/30 border-red-200 dark:border-red-800 text-red-600 dark:text-red-300'
                : 'bg-emerald-50 dark:bg-emerald-900/30 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300' ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <!-- Ringkasan Status -->
        <section class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <a href="?status=menunggu" class="block bg-white dark:bg-slate-800 border <?= $filter === 'menunggu' ? 'border-amber-500 ring-1 ring-amber-500' : 'border-slate-200 dark:border-slate-700' ?> rounded-2xl p-4 transition">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Menunggu Kurasi</p>
                <p class="text-2xl font-extrabold text-amber-500 mt-1"><?= $hitung['menunggu'] ?></p>
            </a>
            <a href="?status=terkurasi" class="block bg-white dark:bg-slate-800 border <?= $filter === 'terkurasi' ? 'border-emerald-500 ring-1 ring-emerald-500' : 'border-slate-200 dark:border-slate-700' ?> rounded-2xl p-4 transition">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Terkurasi</p>
                <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1"><?= $hitung['terkurasi'] ?></p>
            </a>
            <a href="?status=revisi" class="block bg-white dark:bg-slate-800 border <?= $filter === 'revisi' ? 'border-red-500 ring-1 ring-red-500' : 'border-slate-200 dark:border-slate-700' ?> rounded-2xl p-4 transition">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Perlu Revisi</p>
                <p class="text-2xl font-extrabold text-red-500 mt-1"><?= $hitung['revisi'] ?></p>
            </a>
            <a href="?status=semua" class="block bg-white dark:bg-slate-800 border <?= $filter === 'semua' ? 'border-[#2563EB] ring-1 ring-[#2563EB]' : 'border-slate-200 dark:border-slate-700' ?> rounded-2xl p-4 transition">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Semua Aset</p>
                <p class="text-2xl font-extrabold text-[#2563EB] dark:text-blue-400 mt-1"><?= $total_semua ?></p>
            </a>
        </section>

        <!-- Daftar Karya -->
        <section class="space-y-4">
            <?php if ($query_aset && mysqli_num_rows($query_aset) > 0): ?>
                <?php while ($a = mysqli_fetch_assoc($query_aset)): ?>
                    <?php
                        $st = strtolower($a['status_kurasi'] ?? 'menunggu');
                        $badge_cls = 'bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300';
                        $badge_lbl = 'Menunggu';
                        if ($st === 'terkurasi') {
                            $badge_cls = 'bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300';
                            $badge_lbl = 'Terkurasi';
                        } elseif ($st === 'revisi') {
                            $badge_cls = 'bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-300';
                            $badge_lbl = 'Revisi';
                        }
                        $thumb = !empty($a['path_thumbnail']) ? $a['path_thumbnail'] : '';
                    ?>
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-4 sm:p-5 flex flex-col md:flex-row gap-4">
                        <!-- Preview -->
                        <div class="w-full md:w-48 h-36 rounded-xl overflow-hidden bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shrink-0 flex items-center justify-center">
                            <?php if ($thumb !== '' && file_exists($thumb)): ?>
                                <img src="<?= htmlspecialchars($thumb) ?>" alt="<?= htmlspecialchars($a['judul']) ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <span class="text-xs font-bold uppercase text-slate-400"><?= htmlspecialchars($a['format_file'] ?? 'FILE') ?></span>
                            <?php endif; ?>
                        </div>

                        <!-- Info & Form Kurasi -->
                        <div class="flex-1 min-w-0 flex flex-col justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <h2 class="text-base font-bold text-[#0F172A] dark:text-white"><?= htmlspecialchars($a['judul']) ?></h2>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                            Kreator: <span class="font-semibold text-slate-700 dark:text-slate-200"><?= htmlspecialchars($a['nama_kreator'] ?? 'Tidak diketahui') ?></span>
                                            &bull; Format: <span class="uppercase font-semibold"><?= htmlspecialchars($a['format_file']) ?></span>
                                            &bull; <?= htmlspecialchars($a['tanggal_unggah']) ?>
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $badge_cls ?>"><?= $badge_lbl ?></span>
                                        <a href="detail.php?id=<?= urlencode($a['id_aset']) ?>" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-700 hover:bg-[#2563EB] hover:text-white text-[11px] font-semibold transition">Lihat Detail</a>
                                    </div>
                                </div>

                                <?php if (trim($a['deskripsi'] ?? '') !== ''): ?>
                                    <p class="text-xs text-slate-600 dark:text-slate-300 mt-2 line-clamp-2"><?= htmlspecialchars($a['deskripsi']) ?></p>
                                <?php endif; ?>
                            </div>

                            <form method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end pt-3 border-t border-slate-100 dark:border-slate-700/70">
                                <input type="hidden" name="id_aset" value="<?= htmlspecialchars($a['id_aset']) ?>">

                                <div class="sm:col-span-6">
                                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Catatan Kurator (Opsional)</label>
                                    <input type="text" name="catatan_kurasi" value="<?= htmlspecialchars($a['catatan_kurasi'] ?? '') ?>" placeholder="Tulis penilaian atau alasan revisi..."
                                        class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                                </div>

                                <div class="sm:col-span-3">
                                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Keputusan</label>
                                    <select name="status_kurasi" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                                        <option value="terkurasi" <?= $st === 'terkurasi' ? 'selected' : '' ?>>Terkurasi (ACC)</option>
                                        <option value="revisi" <?= $st === 'revisi' ? 'selected' : '' ?>>Perlu Revisi</option>
                                        <option value="menunggu" <?= $st === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                                    </select>
                                </div>

                                <div class="sm:col-span-3">
                                    <button type="submit" name="simpan_kurasi" class="w-full py-2 px-3 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-semibold transition">
                                        Simpan Kurasi
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-10 text-center">
                    <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">Tidak ada aset pada kategori "<?= htmlspecialchars($filter) ?>".</p>
                </div>
            <?php endif; ?>
        </section>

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
    </script>

</body>
</html>