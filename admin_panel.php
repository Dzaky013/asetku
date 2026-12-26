<?php
require 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_pengguna']) || strtolower($_SESSION['peran'] ?? '') !== 'admin') {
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

$STATUS_AKTIF = 'aktif';
$id_admin = mysqli_real_escape_string($conn, (string) $_SESSION['id_pengguna']);

$cek_status = mysqli_query($conn, "SHOW COLUMNS FROM pengguna LIKE 'status_akun'");
if ($cek_status && mysqli_num_rows($cek_status) === 0) {
    mysqli_query($conn, "ALTER TABLE pengguna ADD COLUMN status_akun VARCHAR(20) NOT NULL DEFAULT 'pending'");
}

$pesan = '';
$tipe_pesan = 'sukses';

// Update Role, Asal Kampus, dan Badge UKM oleh Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'edit_role') {
    $id_target  = mysqli_real_escape_string($conn, trim($_POST['id_target'] ?? ''));
    $peran_baru = strtolower(trim($_POST['peran'] ?? 'kreator'));
    $kampus     = mysqli_real_escape_string($conn, trim($_POST['asal_kampus'] ?? ''));
    $ukm_input  = trim($_POST['nama_ukm'] ?? '');
    $ukm        = in_array($ukm_input, $daftar_ukm, true) ? mysqli_real_escape_string($conn, $ukm_input) : '';

    if (!in_array($peran_baru, ['kreator', 'kurator', 'admin'])) {
        $peran_baru = 'kreator';
    }

    // Cegah admin menurunkan peran akunnya sendiri
    if ($id_target === $id_admin && $peran_baru !== 'admin') {
        $peran_baru = 'admin';
    }

    $kampus_sql = ($kampus !== '') ? "'$kampus'" : "NULL";
    $ukm_sql    = ($ukm !== '') ? "'$ukm'" : "NULL";

    if ($id_target !== '' && mysqli_query($conn, "UPDATE pengguna SET peran = '$peran_baru', asal_kampus = $kampus_sql, nama_ukm = $ukm_sql WHERE id_pengguna = '$id_target'")) {
        $pesan = 'Peran dan badge afiliasi berhasil diperbarui.';
    } else {
        $pesan = 'Gagal memperbarui data pengguna: ' . mysqli_error($conn);
        $tipe_pesan = 'error';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'], $_POST['id_target'])) {
    $aksi = $_POST['aksi'];
    $id_target = mysqli_real_escape_string($conn, trim($_POST['id_target']));

    if ($id_target === '' || $id_target === $id_admin) {
        $pesan = 'Aksi tidak diizinkan untuk akun ini.';
        $tipe_pesan = 'error';
    } elseif ($aksi === 'acc') {
        mysqli_query($conn, "UPDATE pengguna SET status_akun = '$STATUS_AKTIF' WHERE id_pengguna = '$id_target'");
        $pesan = 'Akun berhasil di-ACC dan sekarang aktif.';
    } elseif ($aksi === 'nonaktif') {
        mysqli_query($conn, "UPDATE pengguna SET status_akun = 'nonaktif' WHERE id_pengguna = '$id_target'");
        $pesan = 'Akun berhasil dinonaktifkan.';
    } elseif ($aksi === 'hapus') {
        mysqli_query($conn, "DELETE FROM pengguna WHERE id_pengguna = '$id_target'");
        $pesan = 'Akun berhasil dihapus.';
    }
}

$res_aktif = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengguna WHERE status_akun = '$STATUS_AKTIF'");
$total_aktif = $res_aktif ? (int) mysqli_fetch_assoc($res_aktif)['total'] : 0;

$res_pending = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengguna WHERE status_akun = 'pending'");
$total_pending = $res_pending ? (int) mysqli_fetch_assoc($res_pending)['total'] : 0;

$total_pengaduan = 0;
$cek_tbl_pengaduan = mysqli_query($conn, "SHOW TABLES LIKE 'pengaduan'");
if ($cek_tbl_pengaduan && mysqli_num_rows($cek_tbl_pengaduan) > 0) {
    $res_pg = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengaduan WHERE status = 'Menunggu'");
    $total_pengaduan = $res_pg ? (int) mysqli_fetch_assoc($res_pg)['total'] : 0;
}

$pending_users = mysqli_query($conn, "SELECT id_pengguna, nama, email, peran, asal_kampus, nama_ukm, status_akun FROM pengguna WHERE status_akun = 'pending' ORDER BY id_pengguna DESC");
$all_users = mysqli_query($conn, "SELECT id_pengguna, nama, email, peran, asal_kampus, nama_ukm, status_akun FROM pengguna ORDER BY status_akun = 'pending' DESC, nama ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - AsetKu</title>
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

    <header class="bg-white dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 sticky top-0 z-10">
        <div class="max-w-6xl mx-auto px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <img src="assets/logo_asetku.png?v=2" alt="AsetKu" class="h-8 w-auto object-contain shrink-0">
                <div>
                    <h1 class="text-sm font-extrabold text-[#0F172A] dark:text-white leading-tight">Panel Admin</h1>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Kelola persetujuan akun, role, badge & pengaduan</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                <a href="index.php" class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition">Beranda</a>
                <a href="kurasi.php" class="px-3 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white transition">Panel Kurasi</a>
                <a href="pengaduan.php?tab=kelola" class="px-3 py-1.5 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white transition">Kelola Pengaduan</a>
                <button onclick="toggleTheme()" id="themeBtn" type="button" class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 border border-slate-200 dark:border-slate-600 transition">Dark</button>
                <a href="logout.php" class="px-3 py-1.5 rounded-lg bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-300 border border-red-200 dark:border-red-800 hover:bg-red-100 dark:hover:bg-red-900/50 transition">Logout</a>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-5 sm:py-6 space-y-5 sm:space-y-6">

        <?php if ($pesan !== ''): ?>
            <div class="p-3 rounded-xl text-xs font-semibold border <?= $tipe_pesan === 'error'
                ? 'bg-red-50 dark:bg-red-900/30 border-red-200 dark:border-red-800 text-red-600 dark:text-red-300'
                : 'bg-emerald-50 dark:bg-emerald-900/30 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300' ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <section class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-4 sm:p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Pengguna Aktif</p>
                <p class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1"><?= $total_aktif ?></p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-4 sm:p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Menunggu ACC (Pending)</p>
                <p class="text-3xl font-extrabold text-amber-500 mt-1"><?= $total_pending ?></p>
            </div>
            <a href="pengaduan.php?tab=kelola" class="block bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-[#2563EB] rounded-2xl p-4 sm:p-5 transition">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Pengaduan Menunggu</p>
                <p class="text-3xl font-extrabold text-[#2563EB] dark:text-blue-400 mt-1"><?= $total_pengaduan ?></p>
            </a>
        </section>

        <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl overflow-hidden">
            <div class="px-4 sm:px-5 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                <h2 class="text-sm font-bold">Persetujuan Akun Kurator / Pending</h2>
                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 shrink-0"><?= $total_pending ?> akun</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-700/50 text-slate-500 dark:text-slate-400 uppercase">
                        <tr>
                            <th class="px-4 sm:px-5 py-3">ID</th>
                            <th class="px-4 sm:px-5 py-3">Nama</th>
                            <th class="px-4 sm:px-5 py-3">Email</th>
                            <th class="px-4 sm:px-5 py-3">Kampus / UKM</th>
                            <th class="px-4 sm:px-5 py-3">Peran</th>
                            <th class="px-4 sm:px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        <?php if ($pending_users && mysqli_num_rows($pending_users) > 0): ?>
                            <?php while ($u = mysqli_fetch_assoc($pending_users)): ?>
                                <?php
                                    $peran_lower = strtolower($u['peran']);
                                    $peran_cls = ($peran_lower === 'kurator')
                                        ? 'bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300'
                                        : 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200';
                                ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30">
                                    <td class="px-4 sm:px-5 py-3 font-mono text-[11px] whitespace-nowrap"><?= htmlspecialchars($u['id_pengguna']) ?></td>
                                    <td class="px-4 sm:px-5 py-3 font-semibold whitespace-nowrap"><?= htmlspecialchars($u['nama']) ?></td>
                                    <td class="px-4 sm:px-5 py-3 text-slate-600 dark:text-slate-300 whitespace-nowrap"><?= htmlspecialchars($u['email']) ?></td>
                                    <td class="px-4 sm:px-5 py-3">
                                        <?php if (!empty($u['nama_ukm'])): ?>
                                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300"><?= htmlspecialchars($u['nama_ukm']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($u['asal_kampus'])): ?>
                                            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5"><?= htmlspecialchars($u['asal_kampus']) ?></div>
                                        <?php endif; ?>
                                        <?php if (empty($u['nama_ukm']) && empty($u['asal_kampus'])): ?>
                                            <span class="text-slate-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 sm:px-5 py-3 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] uppercase font-bold <?= $peran_cls ?>">
                                            <?= htmlspecialchars($u['peran']) ?>
                                        </span>
                                    </td>
                                    <td class="px-4 sm:px-5 py-3 text-right whitespace-nowrap space-x-1.5">
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="id_target" value="<?= htmlspecialchars($u['id_pengguna']) ?>">
                                            <button type="submit" name="aksi" value="acc" class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition">ACC</button>
                                        </form>
                                        <form method="POST" class="inline" onsubmit="return confirm('Yakin tolak dan hapus akun ini?');">
                                            <input type="hidden" name="id_target" value="<?= htmlspecialchars($u['id_pengguna']) ?>">
                                            <button type="submit" name="aksi" value="hapus" class="px-3 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white font-semibold transition">Tolak</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-4 sm:px-5 py-6 text-center text-slate-500 dark:text-slate-400">Tidak ada akun pending saat ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl overflow-hidden">
            <div class="px-4 sm:px-5 py-4 border-b border-slate-200 dark:border-slate-700">
                <h2 class="text-sm font-bold">Daftar Semua Pengguna</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-700/50 text-slate-500 dark:text-slate-400 uppercase">
                        <tr>
                            <th class="px-4 sm:px-5 py-3">ID</th>
                            <th class="px-4 sm:px-5 py-3">Nama</th>
                            <th class="px-4 sm:px-5 py-3">Email</th>
                            <th class="px-4 sm:px-5 py-3">Kampus / UKM</th>
                            <th class="px-4 sm:px-5 py-3">Peran</th>
                            <th class="px-4 sm:px-5 py-3">Status</th>
                            <th class="px-4 sm:px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        <?php if ($all_users && mysqli_num_rows($all_users) > 0): ?>
                            <?php while ($u = mysqli_fetch_assoc($all_users)): ?>
                                <?php
                                    $is_aktif = ($u['status_akun'] === $STATUS_AKTIF);
                                    $peran_lower = strtolower($u['peran']);
                                    if ($peran_lower === 'kurator') {
                                        $peran_cls = 'bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300';
                                    } elseif ($peran_lower === 'admin') {
                                        $peran_cls = 'bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300';
                                    } else {
                                        $peran_cls = 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200';
                                    }

                                    $status_cls = 'bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300';
                                    if ($u['status_akun'] === $STATUS_AKTIF) {
                                        $status_cls = 'bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300';
                                    } elseif ($u['status_akun'] === 'nonaktif') {
                                        $status_cls = 'bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-300';
                                    }
                                ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30">
                                    <td class="px-4 sm:px-5 py-3 font-mono text-[11px] whitespace-nowrap"><?= htmlspecialchars($u['id_pengguna']) ?></td>
                                    <td class="px-4 sm:px-5 py-3 font-semibold whitespace-nowrap"><?= htmlspecialchars($u['nama']) ?></td>
                                    <td class="px-4 sm:px-5 py-3 text-slate-600 dark:text-slate-300 whitespace-nowrap"><?= htmlspecialchars($u['email']) ?></td>
                                    <td class="px-4 sm:px-5 py-3">
                                        <?php if (!empty($u['nama_ukm'])): ?>
                                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300"><?= htmlspecialchars($u['nama_ukm']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($u['asal_kampus'])): ?>
                                            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5"><?= htmlspecialchars($u['asal_kampus']) ?></div>
                                        <?php endif; ?>
                                        <?php if (empty($u['nama_ukm']) && empty($u['asal_kampus'])): ?>
                                            <span class="text-slate-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 sm:px-5 py-3 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] uppercase font-bold <?= $peran_cls ?>">
                                            <?= htmlspecialchars($u['peran']) ?>
                                        </span>
                                    </td>
                                    <td class="px-4 sm:px-5 py-3 whitespace-nowrap">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $status_cls ?>">
                                            <?= htmlspecialchars($u['status_akun']) ?>
                                        </span>
                                    </td>
                                    <td class="px-4 sm:px-5 py-3 text-right whitespace-nowrap space-x-1.5">
                                        <button type="button"
                                            onclick="openRoleModal(<?= htmlspecialchars(json_encode([
                                                'id'     => $u['id_pengguna'],
                                                'nama'   => $u['nama'],
                                                'peran'  => strtolower($u['peran']),
                                                'kampus' => $u['asal_kampus'] ?? '',
                                                'ukm'    => $u['nama_ukm'] ?? '',
                                                'isSelf' => ($u['id_pengguna'] === $id_admin),
                                            ]), ENT_QUOTES, 'UTF-8') ?>)"
                                            class="px-2.5 py-1 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white font-semibold transition">
                                            Edit Role/Badge
                                        </button>
                                        <?php if ($u['id_pengguna'] !== $id_admin): ?>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="id_target" value="<?= htmlspecialchars($u['id_pengguna']) ?>">
                                                <?php if ($is_aktif): ?>
                                                    <button type="submit" name="aksi" value="nonaktif" class="px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-semibold transition">Nonaktifkan</button>
                                                <?php else: ?>
                                                    <button type="submit" name="aksi" value="acc" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition">Aktifkan</button>
                                                <?php endif; ?>
                                            </form>
                                            <form method="POST" class="inline" onsubmit="return confirm('Yakin hapus pengguna ini?');">
                                                <input type="hidden" name="id_target" value="<?= htmlspecialchars($u['id_pengguna']) ?>">
                                                <button type="submit" name="aksi" value="hapus" class="px-2.5 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white font-semibold transition">Hapus</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>

    <!-- Modal Edit Role & Badge -->
    <div id="roleModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm px-4 py-6">
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl w-full max-w-md p-5 sm:p-6">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-200 dark:border-slate-700">
                <div>
                    <h3 class="text-base font-bold text-[#0F172A] dark:text-white">Edit Role & Badge</h3>
                    <p id="roleModalNama" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"></p>
                </div>
                <button type="button" onclick="closeRoleModal()" class="text-slate-400 hover:text-[#0F172A] dark:hover:text-white text-2xl leading-none">&times;</button>
            </div>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="aksi" value="edit_role">
                <input type="hidden" name="id_target" id="roleModalId">

                <div>
                    <label for="roleModalPeran" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Peran (Hak Akses)</label>
                    <select name="peran" id="roleModalPeran" class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-[#0F172A] dark:text-white focus:outline-none focus:border-[#2563EB]">
                        <option value="kreator">Kreator</option>
                        <option value="kurator">Kurator</option>
                        <option value="admin">Admin</option>
                    </select>
                    <p id="roleSelfNote" class="hidden text-[11px] text-amber-500 mt-1">Peran akun Anda sendiri tetap dikunci sebagai Admin.</p>
                </div>

                <div>
                    <label for="roleModalKampus" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Asal Kampus / Instansi</label>
                    <input type="text" name="asal_kampus" id="roleModalKampus" maxlength="100" placeholder="Contoh: Universitas Sulawesi Barat" class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-[#0F172A] dark:text-white focus:outline-none focus:border-[#2563EB]">
                </div>

                <div>
                    <label for="roleModalUkm" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Badge UKM / Organisasi</label>
                    <select name="nama_ukm" id="roleModalUkm" class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-[#0F172A] dark:text-white focus:outline-none focus:border-[#2563EB]">
                        <option value="">-- Tidak Ada / Umum --</option>
                        <?php foreach ($daftar_ukm as $u): ?>
                            <option value="<?= htmlspecialchars($u) ?>"><?= htmlspecialchars($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeRoleModal()" class="px-4 py-2 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 transition">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-full text-xs font-semibold bg-[#2563EB] hover:bg-blue-700 text-white transition">Simpan</button>
                </div>
            </form>
        </div>
    </div>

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

        function openRoleModal(user) {
            document.getElementById('roleModalId').value = user.id;
            document.getElementById('roleModalNama').textContent = user.nama + ' (' + user.id + ')';
            const selectPeran = document.getElementById('roleModalPeran');
            selectPeran.value = ['kreator', 'kurator', 'admin'].includes(user.peran) ? user.peran : 'kreator';
            selectPeran.disabled = Boolean(user.isSelf);
            document.getElementById('roleSelfNote').classList.toggle('hidden', !user.isSelf);
            document.getElementById('roleModalKampus').value = user.kampus || '';
            document.getElementById('roleModalUkm').value = user.ukm || '';

            const modal = document.getElementById('roleModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeRoleModal() {
            const modal = document.getElementById('roleModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>

</body>
</html>