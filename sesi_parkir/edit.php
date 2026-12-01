<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'sesi';
$base = '../';
$pesan_error = '';

$id_sesi = trim($_GET['id'] ?? $_POST['id_sesi'] ?? '');
$res = pg_query_params(
    $conn,
    "SELECT s.*, k.plat_nomor, p.nama
     FROM sesi_parkir_gedung s
     JOIN kendaraan k ON k.plat_nomor = s.plat_nomor
     JOIN pengguna p ON p.id_pengguna = k.id_pengguna
     WHERE s.id_sesi = $1",
    [$id_sesi]
);
$sesi = $res ? pg_fetch_assoc($res) : null;

if (!$sesi) {
    header("Location: index.php?err=" . urlencode("Data sesi parkir tidak ditemukan."));
    exit;
}

$sql_zona = "SELECT z.id_zona, g.nama_gedung, z.nama_zona
             FROM zona_parkir_gedung z
             JOIN gedung_fakultas g ON g.id_gedung = z.id_gedung
             ORDER BY z.id_zona";
$res_zona = pg_query($conn, $sql_zona);
$zona_list = $res_zona ? (pg_fetch_all($res_zona) ?: []) : [];

$res_ptg = pg_query($conn, "SELECT pt.id_petugas, pt.nama_petugas, g.nama_gedung FROM petugas_gedung pt JOIN gedung_fakultas g ON g.id_gedung = pt.id_gedung ORDER BY pt.nama_petugas");
$ptg_list = $res_ptg ? (pg_fetch_all($res_ptg) ?: []) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_zona = trim($_POST['id_zona'] ?? '');
    $id_petugas = trim($_POST['id_petugas'] ?? '');

    if ($id_zona === '' || $id_petugas === '') {
    $pesan_error = "Zona dan petugas wajib dipilih.";
    }
    $status = trim($_POST['status'] ?? 'Aktif');
    $waktu_keluar_input = trim($_POST['waktu_keluar_gedung'] ?? '');

    if ($status === 'Aktif') {
        $waktu_keluar = null;
    } else {
        $waktu_keluar = $waktu_keluar_input !== '' ? $waktu_keluar_input : date('Y-m-d H:i:s');
    }

    if ($id_zona <= 0 || $id_petugas <= 0) {
        $pesan_error = "Zona dan petugas wajib dipilih.";
    } else {
        $q = pg_query_params(
            $conn,
            "UPDATE sesi_parkir_gedung
             SET id_zona = $1, id_petugas = $2, status = $3, waktu_keluar_gedung = $4
             WHERE id_sesi = $5",
            [$id_zona, $id_petugas, $status, $waktu_keluar, $id_sesi]
        );
        if ($q) {
            header("Location: index.php?ok=" . urlencode("Data sesi parkir $id_sesi berhasil diperbarui."));
            exit;
        }
        $pesan_error = "Gagal memperbarui sesi parkir: " . pg_last_error($conn);
    }
}

$waktu_keluar_form = '';
if (!empty($sesi['waktu_keluar_gedung'])) {
    $ts = strtotime($sesi['waktu_keluar_gedung']);
    if ($ts !== false) {
        $waktu_keluar_form = date('Y-m-d\TH:i', $ts);
    }
}

include '../layout/header.php';
?>
<div class="card">
    <h3>✏️Edit Sesi Parkir — <?= htmlspecialchars($sesi['id_sesi']) ?></h3>
    <p class="hint">Kendaraan: <b><?= htmlspecialchars($sesi['plat_nomor']) ?></b> (<?= htmlspecialchars($sesi['nama']) ?>). Digunakan untuk koreksi zona, petugas, status, atau waktu keluar sesi.</p>
    <form method="POST" class="grid">
        <input type="hidden" name="id_sesi" value="<?= htmlspecialchars($sesi['id_sesi']) ?>">
        <label>Zona Parkir
            <select name="id_zona" required>
                <?php foreach ($zona_list as $z): ?>
                    <option value="<?= htmlspecialchars($z['id_zona']) ?>" <?= $sesi['id_zona'] == $z['id_zona'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($z['nama_gedung']) ?> - <?= htmlspecialchars($z['nama_zona']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Petugas
            <select name="id_petugas" required>
                <?php foreach ($ptg_list as $pt): ?>
                    <option value="<?= htmlspecialchars($pt['id_petugas']) ?>" <?= $sesi['id_petugas'] == $pt['id_petugas'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($pt['nama_petugas']) ?> (<?= htmlspecialchars($pt['nama_gedung']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Status Sesi
            <select name="status">
                <option value="Aktif" <?= $sesi['status'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="Selesai" <?= $sesi['status'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
            </select>
        </label>
        <label>Waktu Keluar (jika Selesai)
            <input type="datetime-local" name="waktu_keluar_gedung" value="<?= htmlspecialchars($waktu_keluar_form) ?>">
        </label>
        <div class="btns">
            <button class="primary" type="submit">Simpan Perubahan</button>
            <a class="btn" href="index.php">Batal</a>
        </div>
    </form>
</div>
<?php include '../layout/footer.php'; ?>