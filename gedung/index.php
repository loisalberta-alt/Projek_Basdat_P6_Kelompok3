<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'gedung';
$base = '../';
$pesan_sukses = $_GET['ok'] ?? '';
$pesan_error = $_GET['err'] ?? '';

$res = pg_query($conn, "SELECT * FROM gedung_fakultas ORDER BY id_gedung");
$rows = $res ? (pg_fetch_all($res) ?: []) : [];

include '../layout/header.php';
?>
<div class="card">
    <h3>Daftar Gedung Fakultas</h3>
    <p><a class="btn primary" href="create.php">+ Tambah Gedung</a></p>
    <div class="scroll">
        <table>
            <tr><th>ID</th><th>Nama Gedung</th><th>Fakultas</th><th>Aksi</th></tr>
            <?php if (!$rows): ?>
                <tr><td colspan="4" class="muted">Belum ada data.</td></tr>
            <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['id_gedung']) ?></td>
                    <td><?= htmlspecialchars($r['nama_gedung']) ?></td>
                    <td><?= htmlspecialchars($r['fakultas']) ?></td>
                    <td class="act">
                        <a class="btn" href="edit.php?id=<?= urlencode($r['id_gedung']) ?>">Edit</a>
                        <form method="POST" action="delete.php" onsubmit="return confirm('Hapus gedung ini?')">
                            <input type="hidden" name="id_gedung" value="<?= htmlspecialchars($r['id_gedung']) ?>">
                            <button class="danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </table>
    </div>
</div>
<?php include '../layout/footer.php'; ?>