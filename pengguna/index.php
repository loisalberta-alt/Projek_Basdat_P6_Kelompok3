<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'pengguna';
$base = '../';
$pesan_sukses = $_GET['ok'] ?? '';
$pesan_error = $_GET['err'] ?? '';

$res = pg_query($conn, "SELECT * FROM pengguna ORDER BY id_pengguna");
$rows = $res ? (pg_fetch_all($res) ?: []) : [];

include '../layout/header.php';
?>
<div class="card">
    <h3>Daftar Pengguna</h3>
    <p><a class="btn primary" href="create.php">+Tambah Pengguna</a></p>
    <div class="scroll">
        <table>
            <tr><th>ID</th><th>Nama</th><th>NIM/NIP</th><th>Fakultas</th><th>Peran</th><th>Aksi</th></tr>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="muted">Belum ada data.</td></tr>
            <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['id_pengguna']) ?></td>
                    <td><?= htmlspecialchars($r['nama']) ?></td>
                    <td><?= htmlspecialchars($r['nomor_induk']) ?></td>
                    <td><?= htmlspecialchars($r['fakultas_asal']) ?></td>
                    <td><?= htmlspecialchars($r['peran']) ?></td>
                    <td class="act">
                        <a class="btn" href="edit.php?id=<?= urlencode($r['id_pengguna']) ?>">Edit</a>
                        <form method="POST" action="delete.php" onsubmit="return confirm('Hapus pengguna ini?')">
                            <input type="hidden" name="id_pengguna" value="<?= htmlspecialchars($r['id_pengguna']) ?>">
                            <button class="danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </table>
    </div>
</div>
<?php include '../layout/footer.php'; ?>