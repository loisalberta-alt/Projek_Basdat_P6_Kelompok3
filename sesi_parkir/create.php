<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'sesi';
$base = '../';
$pesan_error = '';

$res_kend = pg_query($conn, "SELECT k.plat_nomor, p.nama FROM kendaraan k JOIN pengguna p ON p.id_pengguna = k.id_pengguna ORDER BY k.plat_nomor");
$kend_list = $res_kend ? (pg_fetch_all($res_kend) ?: []) : [];

$sql_zona = "SELECT z.id_zona, g.nama_gedung, z.nama_zona, z.kapasitas_maksimal,
                    z.kapasitas_maksimal - COUNT(s.id_sesi) FILTER (WHERE s.status = 'Aktif') AS sisa_slot
             FROM zona_parkir_gedung z
             JOIN gedung_fakultas g ON g.id_gedung = z.id_gedung
             LEFT JOIN sesi_parkir_gedung s ON s.id_zona = z.id_zona
             GROUP BY z.id_zona, g.nama_gedung, z.nama_zona, z.kapasitas_maksimal
             ORDER BY z.id_zona";
$res_zona = pg_query($conn, $sql_zona);
$zona_list = $res_zona ? (pg_fetch_all($res_zona) ?: []) : [];

$res_ptg = pg_query($conn, "SELECT pt.id_petugas, pt.nama_petugas, g.nama_gedung FROM petugas_gedung pt JOIN gedung_fakultas g ON g.id_gedung = pt.id_gedung ORDER BY pt.nama_petugas");
$ptg_list = $res_ptg ? (pg_fetch_all($res_ptg) ?: []) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plat = strtoupper(trim($_POST['plat_nomor'] ?? ''));
    $id_zona = trim($_POST['id_zona'] ?? '');
    $id_petugas = trim($_POST['id_petugas'] ?? '');

    if ($plat === '' || $id_zona === '' || $id_petugas === '') {
        $pesan_error = "Pilih kendaraan, zona, dan petugas terlebih dahulu.";
    } else {
        $cek_aktif = pg_query_params(
            $conn,
            "SELECT s.id_sesi, g.nama_gedung, z.nama_zona
             FROM sesi_parkir_gedung s
             JOIN zona_parkir_gedung z ON z.id_zona = s.id_zona
             JOIN gedung_fakultas g ON g.id_gedung = z.id_gedung
             WHERE UPPER(TRIM(s.plat_nomor)) = $1 AND s.status = 'Aktif'
             ORDER BY s.waktu_masuk_gedung DESC
             LIMIT 1",
            [$plat]
        );
        $sesi_aktif = $cek_aktif ? pg_fetch_assoc($cek_aktif) : null;

        $cek_sisa = pg_query_params(
            $conn,
            "SELECT z.kapasitas_maksimal - (SELECT COUNT(*) FROM sesi_parkir_gedung s WHERE s.id_zona = z.id_zona AND s.status = 'Aktif')
             FROM zona_parkir_gedung z WHERE z.id_zona = $1",
            [$id_zona]
        );
        $sisa_slot = ($cek_sisa && pg_num_rows($cek_sisa) > 0) ? (int)pg_fetch_result($cek_sisa, 0, 0) : -1;

        if ($sesi_aktif) {
            $pesan_error = "Tap-in ditolak: kendaraan {$plat} belum tap-out dan masih memiliki sesi aktif ({$sesi_aktif['id_sesi']}) di {$sesi_aktif['nama_gedung']} - {$sesi_aktif['nama_zona']}.";
        } elseif ($sisa_slot <= 0) {
            $pesan_error = "Tap-in ditolak: sisa slot pada zona ini sudah habis.";
        } else {
            $prefix = "SP-" . date("Ymd") . "-";
            $res_seq = pg_query_params(
                $conn,
                "SELECT COUNT(*) FROM sesi_parkir_gedung WHERE id_sesi LIKE $1",
                [$prefix . "%"]
            );
            $urut = ($res_seq ? (int)pg_fetch_result($res_seq, 0, 0) : 0) + 1;
            $id_sesi = $prefix . str_pad((string)$urut, 2, "0", STR_PAD_LEFT);

            $q = pg_query_params(
                $conn,
                "INSERT INTO sesi_parkir_gedung (id_sesi, plat_nomor, id_zona, id_petugas, waktu_masuk_gedung, status)
                 VALUES ($1, $2, $3, $4, NOW(), 'Aktif')",
                [$id_sesi, $plat, $id_zona, $id_petugas]
            );
            if ($q) {
                header("Location: index.php?ok=" . urlencode("Tap-in berhasil dengan ID Sesi $id_sesi."));
                exit;
            }
            $pesan_error = "Gagal mencatat tap-in: " . pg_last_error($conn);
        }
    }
}

include '../layout/header.php';
?>
<div class="card">
    <h3>➕ Tap-In Kendaraan</h3>
    <?php if ($pesan_error !== ''): ?>
        <div class="msg err"><?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>
    <form method="POST" class="grid">
        <label>Kendaraan
            <select name="plat_nomor" required>
                <option value="">-- pilih kendaraan --</option>
                <?php foreach ($kend_list as $k): ?>
                    <option value="<?= htmlspecialchars($k['plat_nomor']) ?>" <?= (($_POST['plat_nomor'] ?? '') === $k['plat_nomor']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($k['plat_nomor']) ?> — <?= htmlspecialchars($k['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Zona Parkir
            <select name="id_zona" required>
                <option value="">-- pilih zona --</option>
                <?php foreach ($zona_list as $z): ?>
                    <option value="<?= htmlspecialchars($z['id_zona']) ?>" <?= (($_POST['id_zona'] ?? '') === $z['id_zona']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($z['nama_gedung']) ?> - <?= htmlspecialchars($z['nama_zona']) ?> (Sisa: <?= htmlspecialchars($z['sisa_slot']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Petugas
            <select name="id_petugas" required>
                <option value="">-- pilih petugas --</option>
                <?php foreach ($ptg_list as $pt): ?>
                    <option value="<?= htmlspecialchars($pt['id_petugas']) ?>" <?= (($_POST['id_petugas'] ?? '') === $pt['id_petugas']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($pt['nama_petugas']) ?> (<?= htmlspecialchars($pt['nama_gedung']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="btns">
            <button class="primary" type="submit">Proses Tap-In</button>
            <a class="btn" href="index.php">Kembali</a>
        </div>
    </form>
</div>
<?php include '../layout/footer.php'; ?>