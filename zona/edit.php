<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'zona';
$base = '../';
$pesan_error = '';

$id = trim($_GET['id'] ?? $_POST['id_zona'] ?? '');
$res = pg_query_params(
    $conn,
    "SELECT z.*, g.nama_gedung
     FROM zona_parkir_gedung z
     JOIN gedung_fakultas g ON g.id_gedung = z.id_gedung
     WHERE z.id_zona = $1",
    [$id]
);
$zona = $res ? pg_fetch_assoc($res) : null;
if (!$zona) {
    header("Location: index.php?err=" . urlencode("Data zona tidak ditemukan."));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kapasitas_baru = (int)($_POST['kapasitas_maksimal'] ?? 0);
    $nama_zona = trim($_POST['nama_zona'] ?? $zona['nama_zona']);

    if ($kapasitas_baru <= 0 || $nama_zona === '') {
        $pesan_error = "Nama zona wajib diisi dan kapasitas maksimal minimal 1.";
    } else {
        $q = pg_query_params(
            $conn,
            "UPDATE zona_parkir_gedung
             SET nama_zona = $1, kapasitas_maksimal = $2
             WHERE id_zona = $3",
            [$nama_zona, $kapasitas_baru, $id]
        );
        if ($q) {
            header("Location: index.php?ok=" . urlencode("Kapasitas maksimal zona berhasil diperbarui."));
            exit;
        }
        $pesan_error = "Gagal memperbarui zona: " . pg_last_error($conn);
    }
}

include '../layout/header.php';
?>
<div class="card">
    <h3>✏️ Edit Kapasitas Zona — <?= htmlspecialchars($zona['nama_gedung'] ?? '') ?></h3>
    <p class="hint">Perubahan kapasitas maksimal akan otomatis memperbarui sisa slot di dashboard dan daftar zona.</p>
    <?php if ($pesan_error !== ''): ?>
        <div class="msg err"><?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>
    <form method="POST" class="grid">
        <input type="hidden" name="id_zona" value="<?= htmlspecialchars($zona['id_zona']) ?>">
        <label>Nama Zona
            <input type="text" name="nama_zona" value="<?= htmlspecialchars($zona['nama_zona']) ?>" required>
        </label>
        <label>Kapasitas Maksimal
            <input type="number" name="kapasitas_maksimal" min="1" value="<?= htmlspecialchars($zona['kapasitas_maksimal']) ?>" required>
        </label>
        <div class="btns">
            <button class="primary" type="submit">Simpan Perubahan</button>
            <a class="btn" href="index.php">Batal</a>
        </div>
    </form>
</div>
<?php include '../layout/footer.php'; ?>