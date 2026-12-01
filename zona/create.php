<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'zona';
$base = '../';
$pesan_error = '';

function generateNextId($conn, $table, $column, $defaultPrefix = 'ID', $defaultPad = 3) {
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

$res_gedung = pg_query($conn, "SELECT id_gedung, nama_gedung, fakultas FROM gedung_fakultas ORDER BY nama_gedung");
$gedung_list = $res_gedung ? (pg_fetch_all($res_gedung) ?: []) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pilihan_gedung = trim($_POST['id_gedung'] ?? '');
    $gedung_baru = trim($_POST['gedung_baru'] ?? '');
    $fakultas_baru = trim($_POST['fakultas_baru'] ?? '');
    $nama_zona = trim($_POST['nama_zona'] ?? '');
    $jenis_peruntukan = trim($_POST['jenis_peruntukan'] ?? '');
    $kapasitas_maksimal = (int)($_POST['kapasitas_maksimal'] ?? 0);

    $id_gedung = null;

    if ($pilihan_gedung === '__NEW__') {
        if ($gedung_baru === '' || $fakultas_baru === '') {
            $pesan_error = "Isi nama gedung baru dan fakultasnya jika menambah gedung sendiri.";
        } else {
            $cek_g = pg_query_params(
                $conn,
                "SELECT id_gedung FROM gedung_fakultas WHERE LOWER(nama_gedung) = LOWER($1) AND LOWER(fakultas) = LOWER($2) LIMIT 1",
                [$gedung_baru, $fakultas_baru]
            );
            $row_g = $cek_g ? pg_fetch_assoc($cek_g) : null;

            if ($row_g) {
                $id_gedung = $row_g['id_gedung'];
            } else {
                $id_gedung_baru = generateNextId($conn, 'gedung_fakultas', 'id_gedung', 'GD', 3);
                $ins_g = pg_query_params(
                    $conn,
                    "INSERT INTO gedung_fakultas (id_gedung, nama_gedung, fakultas) VALUES ($1, $2, $3) RETURNING id_gedung",
                    [$id_gedung_baru, $gedung_baru, $fakultas_baru]
                );
                $new_g = $ins_g ? pg_fetch_assoc($ins_g) : null;
                if ($new_g && !empty($new_g['id_gedung'])) {
                    $id_gedung = $new_g['id_gedung'];
                } else {
                    $pesan_error = "Gagal menambah gedung baru: " . pg_last_error($conn);
                }
            }
        }
    } else {
        $id_gedung = $pilihan_gedung !== '' ? $pilihan_gedung : null;
    }

    if ($pesan_error === '') {
        if (empty($id_gedung) || $nama_zona === '' || $jenis_peruntukan === '' || $kapasitas_maksimal <= 0) {
            $pesan_error = "Lengkapi semua field dan pastikan kapasitas minimal 1.";
        } else {
            $id_zona_baru = generateNextId($conn, 'zona_parkir_gedung', 'id_zona', 'ZN', 3);
            $q = pg_query_params(
                $conn,
                "INSERT INTO zona_parkir_gedung (id_zona, id_gedung, nama_zona, jenis_peruntukan, kapasitas_maksimal)
                 VALUES ($1, $2, $3, $4, $5)",
                [$id_zona_baru, $id_gedung, $nama_zona, $jenis_peruntukan, $kapasitas_maksimal]
            );
            if ($q) {
                header("Location: index.php?ok=" . urlencode("Zona parkir berhasil ditambahkan."));
                exit;
            }
            $pesan_error = "Gagal menambah zona: " . pg_last_error($conn);
        }
    }
}

include '../layout/header.php';
?>
<div class="card">
    <h3>➕ Tambah Zona Parkir</h3>
    <?php if ($pesan_error !== ''): ?>
        <div class="msg err"><?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>
    <form method="POST" class="grid">
        <label>Gedung
            <select name="id_gedung" id="selectGedung" onchange="toggleGedungBaru()">
                <option value="">-- pilih gedung --</option>
                <?php foreach ($gedung_list as $g): ?>
                    <option value="<?= htmlspecialchars($g['id_gedung']) ?>" <?= (($_POST['id_gedung'] ?? '') == $g['id_gedung']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['nama_gedung']) ?> (<?= htmlspecialchars($g['fakultas']) ?>)
                    </option>
                <?php endforeach; ?>
                <option value="__NEW__" <?= (($_POST['id_gedung'] ?? '') === '__NEW__') ? 'selected' : '' ?>>➕ Ketik Gedung Baru...</option>
            </select>
        </label>

        <div id="wrapGedungBaru" style="display: <?= (($_POST['id_gedung'] ?? '') === '__NEW__') ? 'grid' : 'none' ?>; gap: 12px; grid-column: 1 / -1;">
            <label>Nama Gedung Baru
                <input type="text" name="gedung_baru" id="inputGedungBaru" value="<?= htmlspecialchars($_POST['gedung_baru'] ?? '') ?>" placeholder="Contoh: Gedung Rektorat">
            </label>
            <label>Fakultas / Unit
                <input type="text" name="fakultas_baru" id="inputFakultasBaru" value="<?= htmlspecialchars($_POST['fakultas_baru'] ?? '') ?>" placeholder="Contoh: Umum / SSMI">
            </label>
        </div>

        <label>Nama Zona
            <input type="text" name="nama_zona" value="<?= htmlspecialchars($_POST['nama_zona'] ?? '') ?>" required placeholder="Contoh: Zona A Mahasiswa">
        </label>
        <label>Jenis Peruntukan
            <select name="jenis_peruntukan" required>
                <option value="">-- pilih peruntukan --</option>
                <?php
                $opsi_peruntukan = ['Mahasiswa', 'Dosen', 'Staf', 'Dosen dan Staf', 'Umum'];
                $selected_p = $_POST['jenis_peruntukan'] ?? '';
                foreach ($opsi_peruntukan as $op):
                ?>
                    <option value="<?= htmlspecialchars($op) ?>" <?= ($selected_p === $op) ? 'selected' : '' ?>><?= htmlspecialchars($op) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Kapasitas Maksimal
            <input type="number" name="kapasitas_maksimal" value="<?= htmlspecialchars($_POST['kapasitas_maksimal'] ?? '') ?>" min="1" required>
        </label>
        <div class="btns">
            <button class="primary" type="submit">Simpan</button>
            <a class="btn" href="index.php">Kembali</a>
        </div>
    </form>
</div>

<script>
function toggleGedungBaru() {
    const sel = document.getElementById('selectGedung');
    const wrap = document.getElementById('wrapGedungBaru');
    const inpGedung = document.getElementById('inputGedungBaru');
    if (sel.value === '__NEW__') {
        wrap.style.display = 'grid';
        inpGedung.focus();
    } else {
        wrap.style.display = 'none';
    }
}
</script>
<?php include '../layout/footer.php'; ?>