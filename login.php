<?php
require 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['id_pengguna'])) {
    if (strtolower($_SESSION['peran'] ?? '') === 'admin') {
        header("Location: admin_panel.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $peran_pilih = strtolower(trim($_POST['peran'] ?? ''));
    $email       = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $password    = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Email dan password wajib diisi.";
    } else {
        $query = mysqli_query($conn, "SELECT * FROM pengguna WHERE email = '$email' LIMIT 1");
        if ($query && mysqli_num_rows($query) === 1) {
            $user = mysqli_fetch_assoc($query);

            $password_cocok = password_verify($password, $user['password']) || ($password === $user['password']);

            if (!$password_cocok) {
                $error = "Password yang kamu masukkan salah.";
            } elseif (isset($user['status_akun']) && $user['status_akun'] === 'pending') {
                $error = "Akun kamu masih menunggu persetujuan admin.";
            } elseif (isset($user['status_akun']) && $user['status_akun'] === 'nonaktif') {
                $error = "Akun kamu sedang dinonaktifkan oleh admin.";
            } else {
                $peran_db = strtolower($user['peran'] ?? 'kreator');
                if ($peran_db !== 'admin' && $peran_pilih !== '' && $peran_pilih !== $peran_db) {
                    $error = "Peran yang dipilih tidak sesuai dengan akun kamu.";
                } else {
                    $_SESSION['id_pengguna'] = $user['id_pengguna'];
                    $_SESSION['nama']        = $user['nama'];
                    $_SESSION['email']       = $user['email'];
                    $_SESSION['peran']       = $user['peran'];

                    if ($peran_db === 'admin') {
                        header("Location: admin_panel.php");
                    } else {
                        header("Location: index.php");
                    }
                    exit;
                }
            }
        } else {
            $error = "Email tidak ditemukan.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Akun - AsetKu</title>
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

    <div class="w-full max-w-md bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-lg p-5 sm:p-7">
        <div class="text-center mb-6">
            <img src="assets/logo_asetku.png?v=2" alt="AsetKu" class="h-10 mx-auto mb-3 object-contain">
            <h1 class="text-2xl font-bold text-[#0F172A] dark:text-white">Login Akun</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pilih peran sesuai hak akses akun kamu.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="mb-4 p-3 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-300 text-xs font-medium">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Login Sebagai Peran</label>
                <select name="peran" required
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/70 border border-slate-200 dark:border-slate-600 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    <option value="kreator" <?= (($_POST['peran'] ?? 'kreator') === 'kreator') ? 'selected' : '' ?>>Kreator</option>
                    <option value="kurator" <?= (($_POST['peran'] ?? '') === 'kurator') ? 'selected' : '' ?>>Kurator</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Email</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="nama@mhs.unsulbar.ac.id"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/70 border border-slate-200 dark:border-slate-600 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Password</label>
                <div class="relative">
                    <input type="password" id="password" name="password" required placeholder="Masukkan password"
                        class="w-full pl-3.5 pr-11 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/70 border border-slate-200 dark:border-slate-600 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    <button type="button" id="togglePassword" aria-label="Tampilkan atau sembunyikan password"
                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 focus:outline-none">
                        <!-- Ikon mata terbuka -->
                        <svg id="eyeOpen" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <!-- Ikon mata dicoret -->
                        <svg id="eyeClosed" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5 hidden">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="w-full bg-[#2563EB] hover:bg-blue-700 text-white py-2.5 rounded-xl text-sm font-semibold transition">
                Masuk ke Sistem
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2 text-xs">
            <a href="register.php" class="text-[#2563EB] dark:text-blue-400 font-semibold hover:underline">Daftar akun baru</a>
            <a href="lupa_password.php" class="text-[#2563EB] dark:text-blue-400 font-semibold hover:underline">Lupa password?</a>
        </div>
    </div>

    <script>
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
    </script>

</body>
</html>