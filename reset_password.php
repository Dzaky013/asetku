<?php
require 'koneksi.php';

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$pesan = '';
$tipe  = '';
$valid = false;
$email_reset = '';

if ($token !== '') {
    $token_safe = mysqli_real_escape_string($conn, $token);
    $now = date('Y-m-d H:i:s');
    $q = mysqli_query($conn, "SELECT * FROM reset_password WHERE token = '$token_safe' AND expired_at >= '$now' LIMIT 1");

    if ($q && mysqli_num_rows($q) > 0) {
        $row = mysqli_fetch_assoc($q);
        $valid = true;
        $email_reset = $row['email'];
    } else {
        $pesan = 'Link reset password tidak valid atau sudah kedaluwarsa.';
        $tipe  = 'error';
    }
} else {
    $pesan = 'Token tidak ditemukan.';
    $tipe  = 'error';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    $pass_baru = $_POST['password_baru'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if (strlen($pass_baru) < 6) {
        $pesan = 'Password minimal 6 karakter.';
        $tipe  = 'error';
    } elseif ($pass_baru !== $konfirmasi) {
        $pesan = 'Konfirmasi password tidak cocok.';
        $tipe  = 'error';
    } else {
        $email_safe = mysqli_real_escape_string($conn, $email_reset);
        $hash = mysqli_real_escape_string($conn, password_hash($pass_baru, PASSWORD_DEFAULT));

        // Pastikan nama kolom password sesuai tabel pengguna kamu
        mysqli_query($conn, "UPDATE pengguna SET password = '$hash' WHERE email = '$email_safe'");
        mysqli_query($conn, "DELETE FROM reset_password WHERE email = '$email_safe'");

        $pesan = 'Password berhasil diubah! Silakan login dengan password barumu.';
        $tipe  = 'sukses';
        $valid = false;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - AsetKu</title>
    <link rel="icon" type="image/png" href="assets/logo_asetku.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' }
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body class="bg-[#F8FAFC] dark:bg-slate-900 text-[#0F172A] dark:text-slate-100 min-h-screen flex items-center justify-center p-4 transition-colors duration-200">

    <div class="w-full max-w-md bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-6 sm:p-8 shadow-sm">
        <div class="text-center mb-6">
            <img src="assets/logo_asetku.png" alt="AsetKu" class="h-10 w-auto mx-auto mb-3">
            <h1 class="text-xl font-bold">Buat Password Baru</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Masukkan password baru untuk akun AsetKu kamu.
            </p>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="mb-4 px-4 py-3 rounded-xl text-xs sm:text-sm font-medium border <?= $tipe === 'sukses' ? 'bg-green-50 dark:bg-green-900/30 border-green-200 dark:border-green-800 text-green-700 dark:text-green-300' : 'bg-red-50 dark:bg-red-900/30 border-red-200 dark:border-red-800 text-red-700 dark:text-red-300' ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <?php if ($valid): ?>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <div>
                    <label class="block text-xs font-semibold mb-1.5 text-slate-600 dark:text-slate-300">Password Baru</label>
                    <input type="password" name="password_baru" required minlength="6" placeholder="Minimal 6 karakter" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-sm focus:outline-none focus:border-[#2563EB]">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5 text-slate-600 dark:text-slate-300">Konfirmasi Password Baru</label>
                    <input type="password" name="konfirmasi_password" required minlength="6" placeholder="Ulangi password baru" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-sm focus:outline-none focus:border-[#2563EB]">
                </div>
                <button type="submit" class="w-full bg-[#2563EB] hover:bg-blue-700 text-white py-2.5 rounded-full text-sm font-semibold transition">
                    Simpan Password Baru
                </button>
            </form>
        <?php endif; ?>

        <p class="text-center text-xs text-slate-500 dark:text-slate-400 mt-6">
            <a href="login.php" class="text-[#2563EB] dark:text-blue-400 font-semibold hover:underline">Kembali ke Login</a>
        </p>
    </div>

</body>
</html>