<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'pengguna';
$base = '../';
$pesan_error = '';

function generateNextId($conn, $table, $column, $defaultPrefix = 'PGN', $defaultPad = 3) {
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
    $nama = trim($_POST['nama'] ?? '');
    $nomor_induk = trim($_POST['nomor_induk'] ?? '');
    $fakultas_asal = trim($_POST['fakultas_asal'] ?? '');
    $peran = trim($_POST['peran'] ?? '');

    if ($nama === '' || $nomor_induk === '' || $fakultas_asal === '' || $peran === '') {
        $pesan_error = "Semua field wajib diisi.";
    } else {
        $id_pengguna = generateNextId($conn, 'pengguna', 'id_pengguna', 'PGN', 3);
        $q = pg_query_params(
            $conn,
            "INSERT INTO pengguna (id_pengguna, nama, nomor_induk, fakultas_asal, peran)
             VALUES ($1, $2, $3, $4, $5)",
            [$id_pengguna, $nama, $nomor_induk, $fakultas_asal, $peran]
        );
        if ($q) {
            header("Location: index.php?ok=" . urlencode("Pengguna berhasil ditambahkan."));
            exit;
        }
        $pesan_error = "Gagal menambah pengguna: " . pg_last_error($conn);
    }
}

include '../layout/header.php';
?>
<div class="card">
    <h3>➕ Tambah Pengguna</h3>
    <?php if ($pesan_error !== ''): ?>
        <div class="msg err"><?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>
    <form method="POST" class="grid">
        <label>Nama<input type="text" name="nama" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required></label>
        <label>NIM / NIP<input type="text" name="nomor_induk" value="<?= htmlspecialchars($_POST['nomor_induk'] ?? '') ?>" required></label>
        <label>Fakultas<input type="text" name="fakultas_asal" value="<?= htmlspecialchars($_POST['fakultas_asal'] ?? '') ?>" required></label>
        <label>Peran
            <select name="peran">
                <?php
                $opsi_peran = ['Mahasiswa', 'Dosen', 'Staf'];
                $selected_peran = $_POST['peran'] ?? 'Mahasiswa';
                foreach ($opsi_peran as $op):
                ?>
                    <option value="<?= htmlspecialchars($op) ?>" <?= ($selected_peran === $op) ? 'selected' : '' ?>><?= htmlspecialchars($op) ?></option>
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