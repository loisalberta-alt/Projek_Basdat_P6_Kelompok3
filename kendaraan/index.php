<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'kendaraan';
$base = '../';
$pesan_sukses = $_GET['ok'] ?? '';
$pesan_error = $_GET['err'] ?? '';

$res = pg_query($conn, "SELECT k.*, p.nama AS pemilik FROM kendaraan k JOIN pengguna p ON p.id_pengguna = k.id_pengguna ORDER BY k.plat_nomor");
$rows = $res ? (pg_fetch_all($res) ?: []) : [];

include '../layout/header.php';
?>
<div class="card">
    <h3>Daftar Kendaraan</h3>
    <p><a class="btn primary" href="create.php">+ Tambah Kendaraan</a></p>
    <div class="scroll">
        <table>
            <tr><th>Plat Nomor</th><th>Pemilik</th><th>Jenis</th><th>Merek</th><th>Warna</th><th>Aksi</th></tr>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="muted">Belum ada data.</td></tr>
            <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['plat_nomor']) ?></td>
                    <td><?= htmlspecialchars($r['pemilik']) ?></td>
                    <td><?= htmlspecialchars($r['jenis_kendaraan']) ?></td>
                    <td><?= htmlspecialchars($r['merek'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['warna'] ?? '') ?></td>
                    <td class="act">
                        <a class="btn" href="edit.php?plat=<?= urlencode($r['plat_nomor']) ?>">Edit</a>
                        <form method="POST" action="delete.php" onsubmit="return confirm('Hapus kendaraan ini?')">
                            <input type="hidden" name="plat_nomor" value="<?= htmlspecialchars($r['plat_nomor']) ?>">
                            <button class="danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </table>
    </div>
</div>
<?php include '../layout/footer.php'; ?>