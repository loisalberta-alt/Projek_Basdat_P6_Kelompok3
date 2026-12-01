<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'sesi';
$base = '../';
$pesan_sukses = $_GET['ok'] ?? '';
$pesan_error = $_GET['err'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tap_out'])) {
    $id_sesi = trim($_POST['id_sesi'] ?? '');
    $q = pg_query_params(
        $conn,
        "UPDATE sesi_parkir_gedung
         SET waktu_keluar_gedung = NOW(), status = 'Selesai'
         WHERE id_sesi = $1 AND status = 'Aktif'",
        [$id_sesi]
    );
    if ($q) {
        $pesan_sukses = "Tap-out berhasil. Sesi ditutup dan slot zona kembali tersedia.";
    } else {
        $pesan_error = "Gagal tap-out: " . pg_last_error($conn);
    }
}

$sql = "SELECT s.id_sesi, s.plat_nomor, p.nama, g.nama_gedung, z.nama_zona,
               pt.nama_petugas, s.waktu_masuk_gedung, s.waktu_keluar_gedung, s.status
        FROM sesi_parkir_gedung s
        JOIN kendaraan k ON k.plat_nomor = s.plat_nomor
        JOIN pengguna p ON p.id_pengguna = k.id_pengguna
        JOIN zona_parkir_gedung z ON z.id_zona = s.id_zona
        JOIN gedung_fakultas g ON g.id_gedung = z.id_gedung
        JOIN petugas_gedung pt ON pt.id_petugas = s.id_petugas
        ORDER BY
            CASE WHEN s.status = 'Aktif' THEN 0 ELSE 1 END ASC,
            s.waktu_masuk_gedung DESC,
            s.id_sesi DESC";
$res = pg_query($conn, $sql);
$sesi_list = $res ? (pg_fetch_all($res) ?: []) : [];

include '../layout/header.php';
?>
<div class="card">
    <h3>Daftar & Riwayat Sesi Parkir</h3>
    <?php if ($pesan_sukses !== ''): ?>
        <div class="msg ok"><?= htmlspecialchars($pesan_sukses) ?></div>
    <?php endif; ?>
    <?php if ($pesan_error !== ''): ?>
        <div class="msg err"><?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>
    <p><a class="btn primary" href="create.php">➕ Tap-In Kendaraan</a></p>
    <div class="scroll">
        <table>
            <tr>
                <th>ID Sesi</th>
                <th>Plat</th>
                <th>Pemilik</th>
                <th>Gedung</th>
                <th>Zona</th>
                <th>Petugas</th>
                <th>Masuk</th>
                <th>Keluar</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            <?php if (!$sesi_list): ?>
                <tr><td colspan="10" class="muted">Belum ada data sesi parkir.</td></tr>
            <?php else: foreach ($sesi_list as $s): ?>
                <tr>
                    <td><?= htmlspecialchars($s['id_sesi']) ?></td>
                    <td><?= htmlspecialchars($s['plat_nomor']) ?></td>
                    <td><?= htmlspecialchars($s['nama']) ?></td>
                    <td><?= htmlspecialchars($s['nama_gedung']) ?></td>
                    <td><?= htmlspecialchars($s['nama_zona']) ?></td>
                    <td><?= htmlspecialchars($s['nama_petugas']) ?></td>
                    <td><?= htmlspecialchars($s['waktu_masuk_gedung']) ?></td>
                    <td><?= htmlspecialchars($s['waktu_keluar_gedung'] ?? '-') ?></td>
                    <td>
                        <?php if ($s['status'] === 'Aktif'): ?>
                            <span class="badge b">Aktif</span>
                        <?php else: ?>
                            <span class="badge n">Selesai</span>
                        <?php endif; ?>
                    </td>
                    <td class="act">
                        <?php if ($s['status'] === 'Aktif'): ?>
                            <form method="POST">
                                <input type="hidden" name="id_sesi" value="<?= htmlspecialchars($s['id_sesi']) ?>">
                                <button class="primary" type="submit" name="tap_out">Tap-Out</button>
                            </form>
                        <?php endif; ?>
                        <a class="btn" href="edit.php?id=<?= urlencode($s['id_sesi']) ?>">✏️ Edit</a>
                        <form method="POST" action="delete.php" onsubmit="return confirm('Hapus sesi parkir ini?')">
                            <input type="hidden" name="id_sesi" value="<?= htmlspecialchars($s['id_sesi']) ?>">
                            <button class="danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </table>
    </div>
</div>
<?php include '../layout/footer.php'; ?>