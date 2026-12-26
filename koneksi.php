<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_aset_digital";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Fungsi Helper untuk ID Otomatis (USR-001, AST-001, KW-01)
function generateId($conn, $table, $col, $prefix, $pad = 3) {
    $res = mysqli_query($conn, "SELECT $col FROM $table ORDER BY $col DESC LIMIT 1");
    if ($row = mysqli_fetch_assoc($res)) {
        $num = (int)str_replace($prefix, '', $row[$col]) + 1;
    } else {
        $num = 1;
    }
    return $prefix . str_pad($num, $pad, '0', STR_PAD_LEFT);
}
?>
