<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_sesi = trim($_POST['id_sesi'] ?? $_POST['id'] ?? $_GET['id_sesi'] ?? $_GET['id'] ?? '');

    if ($id_sesi === '') {
        header("Location: index.php?err=" . urlencode("ID sesi pelanggaran tidak valid."));
        exit;
    }

    $q = pg_query_params($conn, "DELETE FROM pelanggaran_hak_zona WHERE id_sesi = $1", [$id_sesi]);
    if ($q && pg_affected_rows($q) > 0) {
        header("Location: index.php?ok=" . urlencode("Data pelanggaran dihapus."));
        exit;
    }

    $err = $q ? "Data pelanggaran tidak ditemukan." : ("Gagal hapus pelanggaran: " . pg_last_error($conn));
    header("Location: index.php?err=" . urlencode($err));
    exit;
}

header("Location: index.php");