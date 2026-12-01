<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'pelanggaran';
$base = '../';

$ok = trim($_GET['ok'] ?? '');
$err = trim($_GET['err'] ?? '');

$sql = "
SELECT
    p.id_sesi,
    s.plat_nomor,
    us.nama AS nama_pemilik,
    us.peran AS peran_pemilik,
    us.fakultas_asal,
    z.nama_zona,
    p.jenis_pelanggaran,
    p.waktu_catat
FROM pelanggaran_hak_zona p
JOIN sesi_parkir_gedung s ON p.id_sesi = s.id_sesi
JOIN kendaraan k ON s.plat_nomor = k.plat_nomor
JOIN pengguna us ON k.id_pengguna = us.id_pengguna
JOIN zona_parkir_gedung z ON s.id_zona = z.id_zona
ORDER BY p.waktu_catat DESC, p.id_sesi DESC
";

$res = pg_query($conn, $sql);
$rows = $res ? (pg_fetch_all($res) ?: []) : [];

include '../layout/header.php';
?>
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:14px;">
        <div>
            <h3 style="margin:0;">🚨 Daftar Pelanggaran Hak Zona</h3>
        </div>
        <a class="btn primary" href="create.php">+ Catat Pelanggaran</a>
    </div>

    <?php if ($ok !== ''): ?>
        <div class="msg ok"><?= htmlspecialchars($ok) ?></div>
    <?php endif; ?>
    <?php if ($err !== ''): ?>
        <div class="msg err"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <div style="overflow-x:auto;">
        <table class="table" style="width:100%; border-collapse:collapse;">
            <thead>
                <tr>
                    <th>ID Sesi</th>
                    <th>Plat Nomor</th>
                    <th>Pemilik</th>
                    <th>Peran / Fakultas</th>
                    <th>Zona Parkir</th>
                    <th>Jenis Pelanggaran</th>
                    <th>Waktu Catat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding:16px;">Belum ada data pelanggaran.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($r['id_sesi']) ?></strong></td>
                            <td><?= htmlspecialchars($r['plat_nomor']) ?></td>
                            <td><?= htmlspecialchars($r['nama_pemilik']) ?></td>
                            <td>
                                <?= htmlspecialchars($r['peran_pemilik']) ?>
                                <?php if (!empty($r['fakultas_asal'])): ?>
                                    <br><small><?= htmlspecialchars($r['fakultas_asal']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($r['nama_zona']) ?></td>
                            <td><?= htmlspecialchars($r['jenis_pelanggaran']) ?></td>
                            <td><?= htmlspecialchars($r['waktu_catat']) ?></td>
                            <td style="white-space:nowrap;">
                                <a class="btn" href="edit.php?id_sesi=<?= urlencode($r['id_sesi']) ?>">Edit</a>
                                <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('Hapus data pelanggaran untuk sesi <?= htmlspecialchars(addslashes($r['id_sesi'])) ?>?');">
                                    <input type="hidden" name="id_sesi" value="<?= htmlspecialchars($r['id_sesi']) ?>">
                                    <button class="btn danger" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../layout/footer.php'; ?>