<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'petugas';
$base = '../';
$pesan_error = '';

function generateNextId($conn, $table, $column, $defaultPrefix = 'PTG', $defaultPad = 3) {
    $res = pg_query($conn, "SELECT {$column} FROM {$table}");
    $rows = $res ? (pg_fetch_all($res) ?: []) : [];

    $all_numeric = true;
    $max_num = 0;
    $prefix = $defaultPrefix;
    $pad_len = $defaultPad;

    foreach ($rows as $r) {
        $raw = trim((string)($r[$column] ?? ''));
        if ($raw === '') continue;

        if (ctype_digit($raw)) {
            $num = (int)$raw;
            if ($num > $max_num) $max_num = $num;
        } else {
            $all_numeric = false;
            if (preg_match('/^([A-Za-z_-]+)(\d+)$/', $raw, $m)) {
                $prefix = $m[1];
                $pad_len = max($pad_len, strlen($m[2]));
                $num = (int)$m[2];
                if ($num > $max_num) $max_num = $num;
            }
        }
    }

    if ($all_numeric && count($rows) > 0) {
        return (string)($max_num + 1);
    }

    return $prefix . str_pad((string)($max_num + 1), $pad_len, '0', STR_PAD_LEFT);
}

$res_g = pg_query($conn, "SELECT id_gedung, nama_gedung FROM gedung_fakultas ORDER BY nama_gedung");
$gedung_list = $res_g ? (pg_fetch_all($res_g) ?: []) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_petugas = trim($_POST['nama_petugas'] ?? '');
    $id_gedung = trim($_POST['id_gedung'] ?? '');

    if ($nama_petugas === '' || $id_gedung === '') {
        $pesan_error = "Nama petugas dan gedung wajib diisi.";
    } else {
        $id_petugas = generateNextId($conn, 'petugas_gedung', 'id_petugas', 'PTG', 3);
        $q = pg_query_params(
            $conn,
            "INSERT INTO petugas_gedung (id_petugas, nama_petugas, id_gedung) VALUES ($1, $2, $3)",
            [$id_petugas, $nama_petugas, $id_gedung]
        );
        if ($q) {
            header("Location: index.php?ok=" . urlencode("Petugas berhasil ditambahkan."));
            exit;
        }
        $pesan_error = "Gagal menambah petugas: " . pg_last_error($conn);
    }
}

include '../layout/header.php';
?>
<div class="card">
    <h3>➕ Tambah Petugas</h3>
    <?php if ($pesan_error !== ''): ?>
        <div class="msg err"><?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>
    <form method="POST" class="grid">
        <label>Nama Petugas<input type="text" name="nama_petugas" value="<?= htmlspecialchars($_POST['nama_petugas'] ?? '') ?>" required></label>
        <label>Bertugas di Gedung
            <select name="id_gedung" required>
                <option value="">-- pilih --</option>
                <?php foreach ($gedung_list as $g): ?>
                    <option value="<?= htmlspecialchars($g['id_gedung']) ?>" <?= (($_POST['id_gedung'] ?? '') === $g['id_gedung']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['nama_gedung']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="btns">
            <button class="primary" type="submit">Simpan</button>
            <a class="btn" href="index.php">Kembali</a>
        </div>
    </form>
</div>
<?php include '../layout/footer.php'; ?>