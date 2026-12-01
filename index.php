<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'config/db.php';

$active = 'dashboard';
$base = '';

// Statistik ringkasan
$q_zona = pg_query($conn, "SELECT COUNT(*) AS total_zona, COALESCE(SUM(kapasitas_maksimal), 0) AS total_kapasitas FROM zona_parkir_gedung");
$stat_zona = $q_zona ? pg_fetch_assoc($q_zona) : ['total_zona' => 0, 'total_kapasitas' => 0];

$q_aktif = pg_query($conn, "SELECT COUNT(*) AS sedang_parkir FROM sesi_parkir_gedung WHERE status = 'Aktif'");
$stat_aktif = $q_aktif ? pg_fetch_assoc($q_aktif) : ['sedang_parkir' => 0];

// Sisa slot per zona
$sql_slot = "SELECT
                g.nama_gedung,
                z.nama_zona,
                z.kapasitas_maksimal,
                COUNT(s.id_sesi) FILTER (WHERE s.status = 'Aktif') AS terpakai,
                GREATEST(z.kapasitas_maksimal - COUNT(s.id_sesi) FILTER (WHERE s.status = 'Aktif'), 0) AS sisa_slot
             FROM zona_parkir_gedung z
             JOIN gedung_fakultas g ON g.id_gedung = z.id_gedung
             LEFT JOIN sesi_parkir_gedung s ON s.id_zona = z.id_zona
             GROUP BY g.nama_gedung, z.id_zona, z.nama_zona, z.kapasitas_maksimal
             ORDER BY g.nama_gedung ASC, z.nama_zona ASC";
$res_slot = pg_query($conn, $sql_slot);
$slot_list = $res_slot ? (pg_fetch_all($res_slot) ?: []) : [];

// Kendaraan yang sedang parkir (status Aktif)
$sql_parkir = "SELECT
                  s.id_sesi,
                  k.plat_nomor,
                  p.nama AS nama_pemilik,
                  g.nama_gedung,
                  z.nama_zona,
                  s.waktu_masuk_gedung
               FROM sesi_parkir_gedung s
               JOIN kendaraan k ON k.plat_nomor = s.plat_nomor
               JOIN pengguna p ON p.id_pengguna = k.id_pengguna
               JOIN zona_parkir_gedung z ON z.id_zona = s.id_zona
               JOIN gedung_fakultas g ON g.id_gedung = z.id_gedung
               WHERE s.status = 'Aktif'
               ORDER BY s.waktu_masuk_gedung DESC, s.id_sesi DESC";
$res_parkir = pg_query($conn, $sql_parkir);
$parkir_list = $res_parkir ? (pg_fetch_all($res_parkir) ?: []) : [];

// --- BAGIAN BARU DI ATAS HTML: Filter & Rekap Kendaraan Harian per Gedung ---
$tanggal_rekap = trim($_GET['tgl_rekap'] ?? '');
$tampilkan_semua_tgl = isset($_GET['semua_tgl']) && $_GET['semua_tgl'] === '1';

// Jika tidak memilih tanggal spesifik dan tidak minta semua tanggal, ambil tanggal terbaru yang ada di sesi parkir
if ($tanggal_rekap === '' && !$tampilkan_semua_tgl) {
    $res_tgl_terbaru = pg_query($conn, "SELECT MAX(DATE(waktu_masuk_gedung)) AS tgl_terbaru FROM sesi_parkir_gedung");
    $row_tgl = $res_tgl_terbaru ? pg_fetch_assoc($res_tgl_terbaru) : null;
    $tanggal_rekap = $row_tgl['tgl_terbaru'] ?? date('Y-m-d');
}

if ($tampilkan_semua_tgl) {
    $sql_rekap = "SELECT g.nama_gedung, DATE(s.waktu_masuk_gedung) AS tanggal, COUNT(*) AS jumlah_kendaraan
                  FROM sesi_parkir_gedung s
                  JOIN zona_parkir_gedung z ON z.id_zona = s.id_zona
                  JOIN gedung_fakultas g ON g.id_gedung = z.id_gedung
                  GROUP BY g.nama_gedung, DATE(s.waktu_masuk_gedung)
                  ORDER BY tanggal DESC, g.nama_gedung ASC";
    $res_rekap = pg_query($conn, $sql_rekap);
} else {
    $sql_rekap = "SELECT g.nama_gedung, DATE(s.waktu_masuk_gedung) AS tanggal, COUNT(*) AS jumlah_kendaraan
                  FROM sesi_parkir_gedung s
                  JOIN zona_parkir_gedung z ON z.id_zona = s.id_zona
                  JOIN gedung_fakultas g ON g.id_gedung = z.id_gedung
                  WHERE DATE(s.waktu_masuk_gedung) = $1
                  GROUP BY g.nama_gedung, DATE(s.waktu_masuk_gedung)
                  ORDER BY g.nama_gedung ASC";
    $res_rekap = pg_query_params($conn, $sql_rekap, [$tanggal_rekap]);
}
$rekap_harian = $res_rekap ? (pg_fetch_all($res_rekap) ?: []) : [];

include 'layout/header.php';
?>

<div class="stats">
    <div class="stat">
        <span>Total Zona Parkir</span>
        <b><?= htmlspecialchars($stat_zona['total_zona'] ?? 0) ?></b>
    </div>
    <div class="stat">
        <span>Total Kapasitas Slot</span>
        <b><?= htmlspecialchars($stat_zona['total_kapasitas'] ?? 0) ?></b>
    </div>
    <div class="stat">
        <span>Kendaraan Sedang Parkir</span>
        <b><?= htmlspecialchars($stat_aktif['sedang_parkir'] ?? 0) ?></b>
    </div>
</div>

<div class="card">
    <h3>Sisa Slot per Zona</h3>
    <table>
        <thead>
            <tr>
                <th>Gedung</th>
                <th>Zona</th>
                <th>Kapasitas</th>
                <th>Sisa Slot</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$slot_list): ?>
                <tr><td colspan="5" class="muted">Belum ada data zona.</td></tr>
            <?php else: ?>
                <?php foreach ($slot_list as $sl): ?>
                    <?php $sisa = (int)$sl['sisa_slot']; ?>
                    <tr>
                        <td><?= htmlspecialchars($sl['nama_gedung']) ?></td>
                        <td><?= htmlspecialchars($sl['nama_zona']) ?></td>
                        <td><?= htmlspecialchars($sl['kapasitas_maksimal']) ?></td>
                        <td><?= htmlspecialchars($sisa) ?></td>
                        <td>
                            <?php if ($sisa > 0): ?>
                                <span class="badge ok">Tersedia</span>
                            <?php else: ?>
                                <span class="badge full">Penuh</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Kendaraan yang Sedang Parkir</h3>
    <table>
        <thead>
            <tr>
                <th>Plat</th>
                <th>Pemilik</th>
                <th>Gedung</th>
                <th>Zona</th>
                <th>Masuk</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$parkir_list): ?>
                <tr><td colspan="5" class="muted">Belum ada data.</td></tr>
            <?php else: ?>
                <?php foreach ($parkir_list as $pk): ?>
                    <tr>
                        <td><?= htmlspecialchars($pk['plat_nomor']) ?></td>
                        <td><?= htmlspecialchars($pk['nama_pemilik']) ?></td>
                        <td><?= htmlspecialchars($pk['nama_gedung']) ?></td>
                        <td><?= htmlspecialchars($pk['nama_zona']) ?></td>
                        <td><?= htmlspecialchars($pk['waktu_masuk_gedung']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- BAGIAN BARU DI DALAM HTML: Filter & Tabel Rekap Harian -->
<div class="card">
    <h3>Rekap Kendaraan Harian per Gedung</h3>

    <form method="GET" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-bottom:14px;">
        <label style="display:flex; align-items:center; gap:8px; margin:0;">
            <span>Pilih Tanggal:</span>
            <input type="date" name="tgl_rekap" value="<?= htmlspecialchars($tampilkan_semua_tgl ? '' : $tanggal_rekap) ?>">
        </label>
        <button class="primary" type="submit">Tampilkan</button>
        <a class="btn" href="index.php">Tanggal Terbaru</a>
        <a class="btn" href="index.php?semua_tgl=1">Semua Hari</a>
    </form>

    <p class="hint">
        <?php if ($tampilkan_semua_tgl): ?>
            Menampilkan seluruh riwayat rekap harian per gedung.
        <?php else: ?>
            Menampilkan rekap harian untuk tanggal: <b><?= htmlspecialchars($tanggal_rekap) ?></b>.
        <?php endif; ?>
    </p>

    <table>
        <thead>
            <tr>
                <th>Gedung</th>
                <th>Tanggal</th>
                <th>Jumlah Kendaraan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rekap_harian): ?>
                <tr><td colspan="3" class="muted">Belum ada data pada tanggal tersebut.</td></tr>
            <?php else: ?>
                <?php foreach ($rekap_harian as $rk): ?>
                    <tr>
                        <td><?= htmlspecialchars($rk['nama_gedung']) ?></td>
                        <td><?= htmlspecialchars($rk['tanggal']) ?></td>
                        <td><?= htmlspecialchars($rk['jumlah_kendaraan']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'layout/footer.php'; ?>