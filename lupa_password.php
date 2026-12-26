<?php
require 'koneksi.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$pesan = '';
$tipe  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = 'Masukkan alamat email yang valid.';
        $tipe  = 'error';
    } else {
        $email_safe = mysqli_real_escape_string($conn, $email);
        $cek = mysqli_query($conn, "SELECT id_pengguna, nama FROM pengguna WHERE email = '$email_safe' LIMIT 1");

        if ($cek && mysqli_num_rows($cek) > 0) {
            $user = mysqli_fetch_assoc($cek);
            $token = bin2hex(random_bytes(32));
            $expired_at = date('Y-m-d H:i:s', strtotime('+30 minutes'));

            // Hapus token lama untuk email yang sama agar bersih
            mysqli_query($conn, "DELETE FROM reset_password WHERE email = '$email_safe'");

            // Simpan token baru
            mysqli_query($conn, "INSERT INTO reset_password (email, token, expired_at) VALUES ('$email_safe', '$token', '$expired_at')");

            // Deteksi otomatis domain (localhost / infinityfree)
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'];
            $dir  = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
            $link = "$protocol://$host$dir/reset_password.php?token=$token";

            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'nholdyrealscout10133@gmail.com';
                $mail->Password   = 'blimvefsyljnamlx';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('nholdyrealscout10133@gmail.com', 'AsetKu');
                $mail->addAddress($email, $user['nama']);

                $mail->isHTML(true);
                $mail->Subject = 'Reset Password Akun AsetKu';
                $mail->Body    = "
                    <div style='font-family: Arial, sans-serif; max-width: 520px; margin: auto; padding: 24px; border: 1px solid #e2e8f0; border-radius: 12px;'>
                        <h2 style='color: #0F172A; margin-top: 0;'>Reset Password AsetKu</h2>
                        <p>Halo <b>" . htmlspecialchars($user['nama']) . "</b>,</p>
                        <p>Kami menerima permintaan untuk mereset password akun AsetKu kamu. Klik tombol di bawah ini untuk membuat password baru:</p>
                        <p style='margin: 24px 0;'>
                            <a href='$link' style='background: #2563EB; color: #fff; text-decoration: none; padding: 12px 24px; border-radius: 999px; font-weight: bold; display: inline-block;'>Reset Password</a>
                        </p>
                        <p style='font-size: 12px; color: #64748b;'>Link ini berlaku selama 30 menit. Jika kamu tidak merasa meminta reset password, abaikan email ini.</p>
                    </div>
                ";

                $mail->send();
                $pesan = 'Link reset password telah dikirim ke email kamu. Cek Inbox atau folder Spam.';
                $tipe  = 'sukses';
            } catch (Exception $e) {
                $pesan = 'Gagal mengirim email: ' . $mail->ErrorInfo;
                $tipe  = 'error';
            }
        } else {
            $pesan = 'Email tidak terdaftar di AsetKu.';
            $tipe  = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - AsetKu</title>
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
            <h1 class="text-xl font-bold">Lupa Password?</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Masukkan email akunmu dan kami akan mengirimkan link reset password.
            </p>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="mb-4 px-4 py-3 rounded-xl text-xs sm:text-sm font-medium border <?= $tipe === 'sukses' ? 'bg-green-50 dark:bg-green-900/30 border-green-200 dark:border-green-800 text-green-700 dark:text-green-300' : 'bg-red-50 dark:bg-red-900/30 border-red-200 dark:border-red-800 text-red-700 dark:text-red-300' ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold mb-1.5 text-slate-600 dark:text-slate-300">Email Terdaftar</label>
                <input type="email" name="email" required placeholder="nama@email.com" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-sm focus:outline-none focus:border-[#2563EB]">
            </div>

            <button type="submit" class="w-full bg-[#2563EB] hover:bg-blue-700 text-white py-2.5 rounded-full text-sm font-semibold transition">
                Kirim Link Reset
            </button>
        </form>

        <p class="text-center text-xs text-slate-500 dark:text-slate-400 mt-6">
            Ingat password kamu? <a href="login.php" class="text-[#2563EB] dark:text-blue-400 font-semibold hover:underline">Kembali ke Login</a>
        </p>
    </div>

</body>
</html>