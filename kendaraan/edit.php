<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'kendaraan';
$base = '../';
$pesan_error = '';

$plat = strtoupper(trim($_GET['plat'] ?? $_POST['plat_nomor'] ?? ''));
$res = pg_query_params($conn, "SELECT * FROM kendaraan WHERE plat_nomor = $1", [$plat]);
$row = $res ? pg_fetch_assoc($res) : null;
if (!$row) {
    header("Location: index.php?err=" . urlencode("Data kendaraan tidak ditemukan."));
    exit;
}

$res_p = pg_query($conn, "SELECT id_pengguna, nama FROM pengguna ORDER BY nama");
$pengguna_list = $res_p ? (pg_fetch_all($res_p) ?: []) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pengguna = trim($_POST['id_pengguna'] ?? '');
    $jenis = trim($_POST['jenis_kendaraan'] ?? '');
    $merek = trim($_POST['merek'] ?? '') ?: null;
    $warna = trim($_POST['warna'] ?? '') ?: null;

    if ($id_pengguna === '' || $jenis === '') {
        $pesan_error = "Pemilik dan jenis kendaraan wajib diisi.";
    } else {
        $q = pg_query_params(
            $conn,
            "UPDATE kendaraan SET id_pengguna=$1, jenis_kendaraan=$2, merek=$3, warna=$4 WHERE plat_nomor=$5",
            [$id_pengguna, $jenis, $merek, $warna, $plat]
        );
        if ($q) {
            header("Location: index.php?ok=" . urlencode("Data kendaraan diperbarui."));
            exit;
        }
        $pesan_error = "Gagal update kendaraan: " . pg_last_error($conn);
    }
}

include '../layout/header.php';
?>
<div class="card">
    <h3>✏️ Edit Kendaraan (<?= htmlspecialchars($row['plat_nomor']) ?>)</h3>
    <?php if ($pesan_error !== ''): ?>
        <div class="msg err"><?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>
    <form method="POST" class="grid">
        <input type="hidden" name="plat_nomor" value="<?= htmlspecialchars($row['plat_nomor']) ?>">
        <label>Pemilik
            <select name="id_pengguna" required>
                <?php foreach ($pengguna_list as $p): ?>
                    <option value="<?= htmlspecialchars($p['id_pengguna']) ?>" <?= (string)$row['id_pengguna'] === (string)$p['id_pengguna'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nama']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Jenis
            <select name="jenis_kendaraan">
                <option value="Motor" <?= $row['jenis_kendaraan'] === 'Motor' ? 'selected' : '' ?>>Motor</option>
                <option value="Mobil" <?= $row['jenis_kendaraan'] === 'Mobil' ? 'selected' : '' ?>>Mobil</option>
            </select>
        </label>
        <label>Merek<input type="text" name="merek" value="<?= htmlspecialchars($row['merek'] ?? '') ?>"></label>
        <label>Warna<input type="text" name="warna" value="<?= htmlspecialchars($row['warna'] ?? '') ?>"></label>
        <div class="btns">
            <button class="primary" type="submit">Simpan Perubahan</button>
            <a class="btn" href="index.php">Batal</a>
        </div>
    </form>
</div>
<?php include '../layout/footer.php'; ?>