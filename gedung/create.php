<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'gedung';
$base = '../';
$pesan_error = '';

function generateNextId($conn, $table, $column, $defaultPrefix = 'GD', $defaultPad = 3) {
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_gedung = trim($_POST['nama_gedung'] ?? '');
    $fakultas = trim($_POST['fakultas'] ?? '');

    if ($nama_gedung === '' || $fakultas === '') {
        $pesan_error = "Nama gedung dan fakultas wajib diisi.";
    } else {
        $id_gedung = generateNextId($conn, 'gedung_fakultas', 'id_gedung', 'GD', 3);
        $q = pg_query_params(
            $conn,
            "INSERT INTO gedung_fakultas (id_gedung, nama_gedung, fakultas) VALUES ($1, $2, $3)",
            [$id_gedung, $nama_gedung, $fakultas]
        );
        if ($q) {
            header("Location: index.php?ok=" . urlencode("Gedung berhasil ditambahkan."));
            exit;
        }
        $pesan_error = "Gagal menambah gedung: " . pg_last_error($conn);
    }
}

include '../layout/header.php';
?>
<div class="card">
    <h3>➕ Tambah Gedung</h3>
    <?php if ($pesan_error !== ''): ?>
        <div class="msg err"><?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>
    <form method="POST" class="grid">
        <label>Nama Gedung<input type="text" name="nama_gedung" value="<?= htmlspecialchars($_POST['nama_gedung'] ?? '') ?>" required></label>
        <label>Fakultas<input type="text" name="fakultas" value="<?= htmlspecialchars($_POST['fakultas'] ?? '') ?>" required></label>
        <div class="btns">
            <button class="primary" type="submit">Simpan</button>
            <a class="btn" href="index.php">Kembali</a>
        </div>
    </form>
</div>
<?php include '../layout/footer.php'; ?>