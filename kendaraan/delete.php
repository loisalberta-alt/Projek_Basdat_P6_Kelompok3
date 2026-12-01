<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plat = strtoupper(trim($_POST['plat_nomor'] ?? ''));
    $cek = pg_query_params(
        $conn,
        "SELECT COUNT(*) FROM sesi_parkir_gedung WHERE plat_nomor = $1 AND status = 'Aktif'",
        [$plat]
    );
    $aktif = $cek ? (int)pg_fetch_result($cek, 0, 0) : 0;

    if ($aktif > 0) {
        header("Location: index.php?err=" . urlencode("Kendaraan masih memiliki sesi parkir aktif."));
        exit;
    }

    $q = pg_query_params($conn, "DELETE FROM kendaraan WHERE plat_nomor = $1", [$plat]);
    if ($q) {
        header("Location: index.php?ok=" . urlencode("Kendaraan dihapus."));
        exit;
    }
    header("Location: index.php?err=" . urlencode("Gagal hapus kendaraan: " . pg_last_error($conn)));
    exit;
}
header("Location: index.php");