<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['id_zona'] ?? $_POST['id'] ?? $_GET['id'] ?? '');
    $cek = pg_query_params(
        $conn,
        "SELECT COUNT(*) FROM sesi_parkir_gedung WHERE id_zona = $1 AND status = 'Aktif'",
        [$id]
    );
    $aktif = $cek ? (int)pg_fetch_result($cek, 0, 0) : 0;

    if ($aktif > 0) {
        header("Location: index.php?err=" . urlencode("Zona masih memiliki sesi parkir aktif, tidak bisa dihapus."));
        exit;
    }

    $q = pg_query_params($conn, "DELETE FROM zona_parkir_gedung WHERE id_zona = $1", [$id]);
    if ($q) {
        header("Location: index.php?ok=" . urlencode("Zona parkir berhasil dihapus."));
        exit;
    }
    header("Location: index.php?err=" . urlencode("Gagal menghapus zona: " . pg_last_error($conn)));
    exit;
}

header("Location: index.php");