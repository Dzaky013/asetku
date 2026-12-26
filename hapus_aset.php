<?php
require 'koneksi.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hanya admin yang boleh mengakses file ini
if (!isset($_SESSION['id_pengguna']) || strtolower($_SESSION['peran'] ?? '') !== 'admin') {
    die('Akses ditolak! Hanya admin yang dapat menghapus karya.');
}

$id_aset = mysqli_real_escape_string($conn, trim($_GET['id'] ?? $_POST['id_aset'] ?? ''));

if ($id_aset !== '') {
    // 1. Hapus file fisik gambar tambahan dari tabel aset_gambar
    $q_imgs = mysqli_query($conn, "SELECT file_gambar FROM aset_gambar WHERE id_aset = '$id_aset'");
    if ($q_imgs) {
        while ($img = mysqli_fetch_assoc($q_imgs)) {
            $path = (strpos($img['file_gambar'], 'uploads/') === 0) ? $img['file_gambar'] : 'uploads/' . $img['file_gambar'];
            if (is_file($path)) unlink($path);
        }
    }

    // 2. Hapus file fisik utama & thumbnail dari tabel aset_digital
    $q_main = mysqli_query($conn, "SELECT path_file, path_thumbnail FROM aset_digital WHERE id_aset = '$id_aset' LIMIT 1");
    if ($q_main && $row = mysqli_fetch_assoc($q_main)) {
        if (!empty($row['path_file']) && is_file($row['path_file'])) unlink($row['path_file']);
        if (!empty($row['path_thumbnail']) && is_file($row['path_thumbnail'])) unlink($row['path_thumbnail']);
    }

    // 3. Hapus semua data terkait
    mysqli_query($conn, "DELETE FROM aset_gambar WHERE id_aset = '$id_aset'");
    mysqli_query($conn, "DELETE FROM komentar WHERE id_aset = '$id_aset'");
    mysqli_query($conn, "DELETE FROM favorit WHERE id_aset = '$id_aset'");
    mysqli_query($conn, "DELETE FROM aset_digital WHERE id_aset = '$id_aset'");
}

header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
exit;