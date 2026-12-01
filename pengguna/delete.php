<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['id_pengguna'] ?? $_POST['id'] ?? $_GET['id'] ?? '');
    $q = pg_query_params($conn, "DELETE FROM pengguna WHERE id_pengguna = $1", [$id]);
    if ($q) {
        header("Location: index.php?ok=" . urlencode("Pengguna dihapus."));
        exit;
    }
    header("Location: index.php?err=" . urlencode("Gagal hapus pengguna: " . pg_last_error($conn)));
    exit;
}
header("Location: index.php");