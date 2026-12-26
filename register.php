<?php
require 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['id_pengguna'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['daftar'])) {
    $peran    = strtolower(trim($_POST['peran'] ?? 'kreator'));
    $nama     = mysqli_real_escape_string($conn, trim($_POST['nama'] ?? ''));
    $email    = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!in_array($peran, ['kreator', 'kurator'])) {
        $peran = 'kreator';
    }

    if ($nama === '' || $email === '' || $password === '') {
        $error = "Semua kolom wajib diisi.";
    } else {
        $cek_email = mysqli_query($conn, "SELECT id_pengguna FROM pengguna WHERE email = '$email' LIMIT 1");
        if ($cek_email && mysqli_num_rows($cek_email) > 0) {
            $error = "Email sudah terdaftar. Silakan gunakan email lain.";
        } else {
            $cek_status = mysqli_query($conn, "SHOW COLUMNS FROM pengguna LIKE 'status_akun'");
            if ($cek_status && mysqli_num_rows($cek_status) === 0) {
                mysqli_query($conn, "ALTER TABLE pengguna ADD COLUMN status_akun VARCHAR(20) NOT NULL DEFAULT 'aktif'");
            }

            $id_pengguna_baru = 'USR' . substr(time(), -8) . rand(10, 99);
            $password_hash    = password_hash($password, PASSWORD_DEFAULT);

            // Kreator langsung aktif, Kurator harus menunggu ACC admin
            $status_akun = ($peran === 'kurator') ? 'pending' : 'aktif';

            $sql = "INSERT INTO pengguna (id_pengguna, nama, email, password, peran, status_akun)
                    VALUES ('$id_pengguna_baru', '$nama', '$email', '$password_hash', '$peran', '$status_akun')";

            if (mysqli_query($conn, $sql)) {
                if ($peran === 'kurator') {
                    $sukses = "Pendaftaran Kurator berhasil! Akun kamu sedang menunggu persetujuan (ACC) admin sebelum bisa digunakan untuk login.";
                } else {
                    $sukses = "Pendaftaran berhasil! Akun kamu sudah aktif, silakan login sekarang.";
                }
            } else {
                $error = "Gagal mendaftarkan akun. Periksa kembali struktur tabel pengguna.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - AsetKu</title>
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

    <div class="w-full max-w-md bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-lg p-5 sm:p-7 relative">
        <button onclick="toggleTheme()" id="themeBtn" type="button" class="absolute top-4 right-4 sm:top-5 sm:right-5 px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-700 hover:bg-[#2563EB] dark:hover:bg-blue-600 text-slate-700 dark:text-slate-100 hover:text-white border border-slate-200 dark:border-slate-600 text-xs font-semibold transition">
            Dark
        </button>

        <div class="flex flex-col items-center mb-6 pt-2 sm:pt-0 text-center">
            <img src="assets/logo_asetku.png?v=2" alt="AsetKu" class="h-10 w-auto object-contain mb-3">
            <h1 class="text-xl font-extrabold text-[#0F172A] dark:text-white">Daftar Akun Baru</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pilih peran kamu untuk mulai menggunakan AsetKu</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="mb-4 p-3 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-300 text-xs font-medium">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($sukses !== ''): ?>
            <div class="mb-4 p-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs font-medium">
                <?= htmlspecialchars($sukses) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Daftar Sebagai</label>
                <div class="grid grid-cols-2 gap-3 text-xs font-semibold">
                    <label class="cursor-pointer">
                        <input type="radio" name="peran" value="kreator" class="peer sr-only" checked>
                        <div class="text-center py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/60 text-slate-600 dark:text-slate-300 peer-checked:bg-[#2563EB] peer-checked:border-[#2563EB] peer-checked:text-white transition">
                            Kreator
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="peran" value="kurator" class="peer sr-only">
                        <div class="text-center py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/60 text-slate-600 dark:text-slate-300 peer-checked:bg-[#2563EB] peer-checked:border-[#2563EB] peer-checked:text-white transition">
                            Kurator
                        </div>
                    </label>
                </div>
                <p id="infoKurator" class="hidden mt-2 text-[11px] text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/50 rounded-lg px-2.5 py-1.5">
                    Pendaftaran sebagai <strong>Kurator</strong> memerlukan persetujuan (ACC) admin terlebih dahulu sebelum akun aktif.
                </p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap</label>
                <input type="text" name="nama" required placeholder="Masukkan nama lengkap"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/70 border border-slate-200 dark:border-slate-600 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Email</label>
                <input type="email" name="email" required placeholder="contoh@email.com"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/70 border border-slate-200 dark:border-slate-600 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Password</label>
                <div class="relative">
                    <input type="password" id="password" name="password" required placeholder="Buat password"
                        class="w-full pl-3.5 pr-11 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/70 border border-slate-200 dark:border-slate-600 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    <button type="button" id="togglePassword" aria-label="Tampilkan atau sembunyikan password"
                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 focus:outline-none">
                        <svg id="eyeOpen" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <svg id="eyeClosed" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5 hidden">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" name="daftar" class="w-full py-2.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-semibold transition">
                Daftar Sekarang
            </button>
        </form>

        <p class="text-center text-xs text-slate-500 dark:text-slate-400 mt-5">
            Sudah punya akun?
            <a href="login.php" class="text-[#2563EB] dark:text-blue-400 font-semibold hover:underline">Masuk di sini</a>
        </p>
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

        const passwordInput = document.getElementById('password');
        const togglePassword = document.getElementById('togglePassword');
        const eyeOpen = document.getElementById('eyeOpen');
        const eyeClosed = document.getElementById('eyeClosed');

        togglePassword.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            eyeOpen.classList.toggle('hidden', isHidden);
            eyeClosed.classList.toggle('hidden', !isHidden);
        });

        const radioPeran = document.querySelectorAll('input[name="peran"]');
        const infoKurator = document.getElementById('infoKurator');
        radioPeran.forEach(r => {
            r.addEventListener('change', () => {
                infoKurator.classList.toggle('hidden', r.value !== 'kurator' || !r.checked);
            });
        });
    </script>

</body>
</html>