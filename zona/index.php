<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'zona';
$base = '../';
$pesan_sukses = $_GET['ok'] ?? '';
$pesan_error = $_GET['err'] ?? '';

$sql = "SELECT z.id_zona, g.nama_gedung, z.nama_zona, z.kapasitas_maksimal,
               z.kapasitas_maksimal - COUNT(s.id_sesi) FILTER (WHERE s.status = 'Aktif') AS sisa_slot,
               CASE WHEN z.kapasitas_maksimal - COUNT(s.id_sesi) FILTER (WHERE s.status = 'Aktif') <= 0
                    THEN 'Penuh' ELSE 'Tersedia' END AS status_zona
        FROM zona_parkir_gedung z
        JOIN gedung_fakultas g ON g.id_gedung = z.id_gedung
        LEFT JOIN sesi_parkir_gedung s ON s.id_zona = z.id_zona
        GROUP BY z.id_zona, g.nama_gedung
        ORDER BY z.id_zona";
$res = pg_query($conn, $sql);
$data = $res ? (pg_fetch_all($res) ?: []) : [];

include '../layout/header.php';
?>
<div class="card">
    <h3>Daftar Zona & Kapasitas Parkir</h3>
    <p><a class="btn primary" href="create.php">+ Tambah Zona</a></p>
    <div class="scroll">
        <table>
            <tr>
                <th>ID</th>
                <th>Gedung</th>
                <th>Nama Zona</th>
                <th>Kapasitas Maks.</th>
                <th>Sisa Slot</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            <?php if (!$data): ?>
                <tr><td colspan="7" class="muted">Belum ada data.</td></tr>
            <?php else: foreach ($data as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['id_zona']) ?></td>
                    <td><?= htmlspecialchars($row['nama_gedung']) ?></td>
                    <td><?= htmlspecialchars($row['nama_zona']) ?></td>
                    <td><?= htmlspecialchars($row['kapasitas_maksimal']) ?></td>
                    <td><b><?= htmlspecialchars($row['sisa_slot']) ?></b></td>
                    <td>
                        <?php if ($row['status_zona'] === 'Penuh'): ?>
                            <span class="badge r">Penuh</span>
                        <?php else: ?>
                            <span class="badge g">Tersedia</span>
                        <?php endif; ?>
                    </td>
                    <td class="act">
                        <a class="btn" href="edit.php?id=<?= urlencode($row['id_zona']) ?>">Edit Kapasitas</a>
                        <form method="POST" action="delete.php" onsubmit="return confirm('Hapus zona ini?')">
                            <input type="hidden" name="id_zona" value="<?= htmlspecialchars($row['id_zona']) ?>">
                            <button class="danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </table>
    </div>
</div>
<?php include '../layout/footer.php'; ?>