<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'pelanggaran';
$base = '../';
$pesan_error = '';

$id_sesi_lama = trim($_GET['id_sesi'] ?? $_GET['id'] ?? $_POST['id_sesi_lama'] ?? $_POST['id_sesi'] ?? '');
if ($id_sesi_lama === '') {
    header("Location: index.php?err=" . urlencode("ID sesi pelanggaran tidak valid."));
    exit;
}

$sql_row = "
SELECT p.*, s.plat_nomor, z.nama_zona
FROM pelanggaran_hak_zona p
JOIN sesi_parkir_gedung s ON p.id_sesi = s.id_sesi
LEFT JOIN zona_parkir_gedung z ON s.id_zona = z.id_zona
WHERE p.id_sesi = $1
";
$res = pg_query_params($conn, $sql_row, [$id_sesi_lama]);
$row = $res ? pg_fetch_assoc($res) : null;
if (!$row) {
    header("Location: index.php?err=" . urlencode("Data pelanggaran tidak ditemukan."));
    exit;
}

$sql_sesi = "
SELECT s.id_sesi, s.plat_nomor, z.nama_zona
FROM sesi_parkir_gedung s
LEFT JOIN zona_parkir_gedung z ON s.id_zona = z.id_zona
LEFT JOIN pelanggaran_hak_zona p ON s.id_sesi = p.id_sesi
WHERE p.id_sesi IS NULL OR s.id_sesi = $1
ORDER BY s.waktu_masuk_gedung DESC
";
$res_s = pg_query_params($conn, $sql_sesi, [$id_sesi_lama]);
$sesi_list = $res_s ? (pg_fetch_all($res_s) ?: []) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_sesi_baru = trim($_POST['id_sesi'] ?? '');
    $jenis_pelanggaran = trim($_POST['jenis_pelanggaran'] ?? $_POST['keterangan'] ?? '');

    if ($id_sesi_baru === '' || $jenis_pelanggaran === '') {
        $pesan_error = "Sesi parkir dan jenis pelanggaran wajib diisi.";
    } else {
        $q = pg_query_params(
            $conn,
            "UPDATE pelanggaran_hak_zona SET id_sesi = $1, jenis_pelanggaran = $2 WHERE id_sesi = $3",
            [$id_sesi_baru, $jenis_pelanggaran, $id_sesi_lama]
        );
        if ($q) {
            header("Location: index.php?ok=" . urlencode("Data pelanggaran diperbarui."));
            exit;
        }
        $pesan_error = "Gagal update pelanggaran: " . pg_last_error($conn);
    }
}

include '../layout/header.php';
?>
<div class="card">
    <h3>✏️ Edit Pelanggaran Hak Zona</h3>
    <?php if ($pesan_error !== ''): ?>
        <div class="msg err"><?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>

    <form method="POST" class="grid">
        <input type="hidden" name="id_sesi_lama" value="<?= htmlspecialchars($id_sesi_lama) ?>">

        <label>Sesi Parkir
            <select name="id_sesi" required>
                <?php foreach ($sesi_list as $s): ?>
                    <option value="<?= htmlspecialchars($s['id_sesi']) ?>" <?= ((string)($_POST['id_sesi'] ?? $row['id_sesi']) === (string)$s['id_sesi']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['id_sesi']) ?> — <?= htmlspecialchars($s['plat_nomor']) ?>
                        <?= !empty($s['nama_zona']) ? ' (' . htmlspecialchars($s['nama_zona']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Jenis Pelanggaran
            <input type="text" name="jenis_pelanggaran" value="<?= htmlspecialchars($_POST['jenis_pelanggaran'] ?? $row['jenis_pelanggaran'] ?? '') ?>" required>
        </label>

        <div class="btns">
            <button class="primary" type="submit">Simpan Perubahan</button>
            <a class="btn" href="index.php">Batal</a>
        </div>
    </form>
</div>
<?php include '../layout/footer.php'; ?>