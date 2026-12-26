<?php
require 'koneksi.php';

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peran'] != 'Kurator') {
    die("Akses ditolak! Fitur ini hanya untuk Kurator UKM.");
}

$query = "SELECT a.id_aset, p.id_pengguna, p.nama, a.judul, a.format_file, GROUP_CONCAT(k.nama_keyword SEPARATOR ', ') AS keywords, a.tanggal_unggah 
          FROM aset_digital a 
          JOIN pengguna p ON a.id_pengguna = p.id_pengguna 
          LEFT JOIN aset_keyword ak ON a.id_aset = ak.id_aset
          LEFT JOIN keyword k ON ak.id_keyword = k.id_keyword
          GROUP BY a.id_aset
          ORDER BY a.tanggal_unggah DESC";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    echo "<script>alert('Tidak ada data aset untuk diekspor!'); window.location='dashboard.php';</script>";
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=rekap_aset_digital_' . date('Y-m-d') . '.csv');

$output = fopen('php://output', 'w');
fputcsv($output, ['ID Aset', 'ID Pengguna', 'Nama Kreator', 'Judul', 'Format File', 'Keywords', 'Tanggal Unggah']);

while ($row = mysqli_fetch_assoc($result)) {
    fputcsv($output, $row);
}
fclose($output);
exit;
?>