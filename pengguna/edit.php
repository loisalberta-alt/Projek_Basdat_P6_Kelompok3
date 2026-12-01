<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'pengguna';
$base = '../';
$pesan_error = '';

$id = trim($_GET['id'] ?? $_POST['id_pengguna'] ?? '');
$res = pg_query_params($conn, "SELECT * FROM pengguna WHERE id_pengguna = $1", [$id]);
$row = $res ? pg_fetch_assoc($res) : null;
if (!$row) {
    header("Location: index.php?err=" . urlencode("Data pengguna tidak ditemukan."));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $nomor_induk = trim($_POST['nomor_induk'] ?? '');
    $fakultas_asal = trim($_POST['fakultas_asal'] ?? '');
    $peran = trim($_POST['peran'] ?? '');

    $q = pg_query_params(
        $conn,
        "UPDATE pengguna SET nama=$1, nomor_induk=$2, fakultas_asal=$3, peran=$4 WHERE id_pengguna=$5",
        [$nama, $nomor_induk, $fakultas_asal, $peran, $id]
    );
    if ($q) {
        header("Location: index.php?ok=" . urlencode("Data pengguna diperbarui."));
        exit;
    }
    $pesan_error = "Gagal update pengguna: " . pg_last_error($conn);
}

include '../layout/header.php';
?>
<div class="card">
    <h3>✏️Edit Pengguna</h3>
    <form method="POST" class="grid">
        <input type="hidden" name="id_pengguna" value="<?= htmlspecialchars($row['id_pengguna']) ?>">
        <label>Nama<input type="text" name="nama" value="<?= htmlspecialchars($row['nama']) ?>" required></label>
        <label>NIM / NIP<input type="text" name="nomor_induk" value="<?= htmlspecialchars($row['nomor_induk']) ?>" required></label>
        <label>Fakultas<input type="text" name="fakultas_asal" value="<?= htmlspecialchars($row['fakultas_asal']) ?>" required></label>
        <label>Peran
            <select name="peran">
                <option value="Mahasiswa" <?= $row['peran'] === 'Mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                <option value="Dosen" <?= $row['peran'] === 'Dosen' ? 'selected' : '' ?>>Dosen</option>
                <option value="Staf" <?= $row['peran'] === 'Staf' ? 'selected' : '' ?>>Staf</option>
            </select>
        </label>
        <div class="btns">
            <button class="primary" type="submit">Simpan Perubahan</button>
            <a class="btn" href="index.php">Batal</a>
        </div>
    </form>
</div>
<?php include '../layout/footer.php'; ?>