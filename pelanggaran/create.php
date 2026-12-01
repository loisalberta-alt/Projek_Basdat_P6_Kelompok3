<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'pelanggaran';
$base = '../';
$pesan_error = '';

$sql_sesi = "
SELECT s.id_sesi, s.plat_nomor, z.nama_zona, s.waktu_masuk_gedung
FROM sesi_parkir_gedung s
LEFT JOIN zona_parkir_gedung z ON s.id_zona = z.id_zona
LEFT JOIN pelanggaran_hak_zona p ON s.id_sesi = p.id_sesi
WHERE p.id_sesi IS NULL
ORDER BY s.waktu_masuk_gedung DESC
";
$res_s = pg_query($conn, $sql_sesi);
$sesi_list = $res_s ? (pg_fetch_all($res_s) ?: []) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_sesi = trim($_POST['id_sesi'] ?? '');
    $jenis_pelanggaran = trim($_POST['jenis_pelanggaran'] ?? $_POST['keterangan'] ?? '');

    if ($id_sesi === '' || $jenis_pelanggaran === '') {
        $pesan_error = "Sesi parkir dan jenis pelanggaran wajib diisi.";
    } else {
        $q = pg_query_params(
            $conn,
            "INSERT INTO pelanggaran_hak_zona (id_sesi, jenis_pelanggaran, waktu_catat) VALUES ($1, $2, NOW())",
            [$id_sesi, $jenis_pelanggaran]
        );
        if ($q) {
            header("Location: index.php?ok=" . urlencode("Pelanggaran berhasil dicatat."));
            exit;
        }
        $pesan_error = "Gagal mencatat pelanggaran: " . pg_last_error($conn);
    }
}

include '../layout/header.php';
?>
<div class="card">
    <h3>➕ Catat Pelanggaran Hak Zona</h3>
    <?php if ($pesan_error !== ''): ?>
        <div class="msg err"><?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>

    <form method="POST" class="grid">
        <label>Sesi Parkir
            <select name="id_sesi" required>
                <option value="">-- pilih sesi parkir --</option>
                <?php foreach ($sesi_list as $s): ?>
                    <option value="<?= htmlspecialchars($s['id_sesi']) ?>" <?= (($_POST['id_sesi'] ?? '') === $s['id_sesi']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['id_sesi']) ?> — <?= htmlspecialchars($s['plat_nomor']) ?>
                        <?= !empty($s['nama_zona']) ? ' (' . htmlspecialchars($s['nama_zona']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Jenis Pelanggaran
            <input type="text" name="jenis_pelanggaran" value="<?= htmlspecialchars($_POST['jenis_pelanggaran'] ?? '') ?>" required placeholder="Contoh: Parkir di luar zona fakultas">
        </label>

        <div class="btns">
            <button class="primary" type="submit">Simpan</button>
            <a class="btn" href="index.php">Kembali</a>
        </div>
    </form>
</div>
<?php include '../layout/footer.php'; ?>