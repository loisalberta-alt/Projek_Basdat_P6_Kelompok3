<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'gedung';
$base = '../';
$pesan_error = '';

$id = trim($_GET['id'] ?? $_POST['id_gedung'] ?? '');
$res = pg_query_params($conn, "SELECT * FROM gedung_fakultas WHERE id_gedung = $1", [$id]);
$row = $res ? pg_fetch_assoc($res) : null;
if (!$row) {
    header("Location: index.php?err=" . urlencode("Data gedung tidak ditemukan."));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_gedung = trim($_POST['nama_gedung'] ?? '');
    $fakultas = trim($_POST['fakultas'] ?? '');

    if ($nama_gedung === '' || $fakultas === '') {
        $pesan_error = "Nama gedung dan fakultas wajib diisi.";
    } else {
        $q = pg_query_params(
            $conn,
            "UPDATE gedung_fakultas SET nama_gedung=$1, fakultas=$2 WHERE id_gedung=$3",
            [$nama_gedung, $fakultas, $id]
        );
        if ($q) {
            header("Location: index.php?ok=" . urlencode("Data gedung diperbarui."));
            exit;
        }
        $pesan_error = "Gagal update gedung: " . pg_last_error($conn);
    }
}

include '../layout/header.php';
?>
<div class="card">
    <h3>✏️ Edit Gedung</h3>
    <?php if ($pesan_error !== ''): ?>
        <div class="msg err"><?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>
    <form method="POST" class="grid">
        <input type="hidden" name="id_gedung" value="<?= htmlspecialchars($row['id_gedung']) ?>">
        <label>Nama Gedung<input type="text" name="nama_gedung" value="<?= htmlspecialchars($row['nama_gedung']) ?>" required></label>
        <label>Fakultas<input type="text" name="fakultas" value="<?= htmlspecialchars($row['fakultas']) ?>" required></label>
        <div class="btns">
            <button class="primary" type="submit">Simpan Perubahan</button>
            <a class="btn" href="index.php">Batal</a>
        </div>
    </form>
</div>
<?php include '../layout/footer.php'; ?>