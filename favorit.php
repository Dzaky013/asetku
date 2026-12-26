<?php
require 'koneksi.php';

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: login.php");
    exit;
}

$id_user = mysqli_real_escape_string($conn, $_SESSION['id_pengguna']);
$id_aset = isset($_GET['id']) ? mysqli_real_escape_string($conn, trim($_GET['id'])) : '';
$back    = isset($_GET['back']) ? trim($_GET['back']) : 'index.php';

if ($id_aset !== '') {
    $cek = mysqli_query($conn, "SELECT id_favorit FROM favorit WHERE id_pengguna = '$id_user' AND id_aset = '$id_aset'");

    if ($cek && mysqli_num_rows($cek) > 0) {
        mysqli_query($conn, "DELETE FROM favorit WHERE id_pengguna = '$id_user' AND id_aset = '$id_aset'");
    } else {
        mysqli_query($conn, "INSERT INTO favorit (id_pengguna, id_aset) VALUES ('$id_user', '$id_aset')");
    }
}

$redirect = (preg_match('/^[a-zA-Z0-9_.-]+(\?[a-zA-Z0-9_=&%-]*)?$/', $back)) ? $back : 'index.php';
header("Location: " . $redirect);
exit;