<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'petugas';
$base = '../';
$pesan_sukses = $_GET['ok'] ?? '';
$pesan_error = $_GET['err'] ?? '';

$res = pg_query($conn, "SELECT pt.*, g.nama_gedung FROM petugas_gedung pt JOIN gedung_fakultas g ON g.id_gedung = pt.id_gedung ORDER BY pt.id_petugas");
$rows = $res ? (pg_fetch_all($res) ?: []) : [];

include '../layout/header.php';
?>
<div class="card">
    <h3>Daftar Petugas Gedung</h3>
    <p><a class="btn primary" href="create.php">+ Tambah Petugas</a></p>
    <div class="scroll">
        <table>
            <tr><th>ID</th><th>Nama Petugas</th><th>Gedung</th><th>Aksi</th></tr>
            <?php if (!$rows): ?>
                <tr><td colspan="4" class="muted">Belum ada data.</td></tr>
            <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['id_petugas']) ?></td>
                    <td><?= htmlspecialchars($r['nama_petugas']) ?></td>
                    <td><?= htmlspecialchars($r['nama_gedung']) ?></td>
                    <td class="act">
                        <a class="btn" href="edit.php?id=<?= urlencode($r['id_petugas']) ?>">Edit</a>
                        <form method="POST" action="delete.php" onsubmit="return confirm('Hapus petugas ini?')">
                            <input type="hidden" name="id_petugas" value="<?= htmlspecialchars($r['id_petugas']) ?>">
                            <button class="danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </table>
    </div>
</div>
<?php include '../layout/footer.php'; ?>