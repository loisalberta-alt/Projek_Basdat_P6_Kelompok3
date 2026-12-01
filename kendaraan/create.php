<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../config/db.php';

$active = 'kendaraan';
$base = '../';
$pesan_error = '';

$res_p = pg_query($conn, "SELECT id_pengguna, nama, nomor_induk FROM pengguna ORDER BY nama");
$pengguna_list = $res_p ? (pg_fetch_all($res_p) ?: []) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plat = strtoupper(trim($_POST['plat_nomor'] ?? ''));
    $id_pengguna = trim($_POST['id_pengguna'] ?? '');
    $jenis = trim($_POST['jenis_kendaraan'] ?? '');
    $merek = trim($_POST['merek'] ?? '') ?: null;
    $warna = trim($_POST['warna'] ?? '') ?: null;

    if ($plat === '' || $id_pengguna === '') {
        $pesan_error = "Plat nomor dan pemilik wajib diisi.";
    } else {
        $cek = pg_query_params($conn, "SELECT COUNT(*) FROM kendaraan WHERE id_pengguna = $1", [$id_pengguna]);
        $jml = $cek ? (int)pg_fetch_result($cek, 0, 0) : 0;

        if ($jml >= 2) {
            $pesan_error = "Satu pengguna maksimal 2 kendaraan.";
        } else {
            $q = pg_query_params(
                $conn,
                "INSERT INTO kendaraan (plat_nomor, id_pengguna, jenis_kendaraan, merek, warna) VALUES ($1, $2, $3, $4, $5)",
                [$plat, $id_pengguna, $jenis, $merek, $warna]
            );
            if ($q) {
                header("Location: index.php?ok=" . urlencode("Kendaraan berhasil ditambahkan."));
                exit;
            }
            $pesan_error = "Gagal menambah kendaraan: " . pg_last_error($conn);
        }
    }
}

include '../layout/header.php';
?>
<div class="card">
    <h3>➕ Tambah Kendaraan</h3>
    <?php if ($pesan_error !== ''): ?>
        <div class="msg err"><?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>
    <form method="POST" class="grid">
        <label>Plat Nomor<input type="text" name="plat_nomor" maxlength="12" value="<?= htmlspecialchars($_POST['plat_nomor'] ?? '') ?>" required></label>
        <label>Pemilik
            <select name="id_pengguna" required>
                <option value="">-- pilih --</option>
                <?php foreach ($pengguna_list as $p): ?>
                    <option value="<?= htmlspecialchars($p['id_pengguna']) ?>" <?= (($_POST['id_pengguna'] ?? '') === $p['id_pengguna']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['nama']) ?> (<?= htmlspecialchars($p['nomor_induk']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Jenis
            <select name="jenis_kendaraan">
                <?php
                $opsi_jenis = ['Motor', 'Mobil'];
                $selected_jenis = $_POST['jenis_kendaraan'] ?? 'Motor';
                foreach ($opsi_jenis as $oj):
                ?>
                    <option value="<?= htmlspecialchars($oj) ?>" <?= ($selected_jenis === $oj) ? 'selected' : '' ?>><?= htmlspecialchars($oj) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Merek<input type="text" name="merek" value="<?= htmlspecialchars($_POST['merek'] ?? '') ?>"></label>
        <label>Warna<input type="text" name="warna" value="<?= htmlspecialchars($_POST['warna'] ?? '') ?>"></label>
        <div class="btns">
            <button class="primary" type="submit">Simpan</button>
            <a class="btn" href="index.php">Kembali</a>
        </div>
    </form>
</div>
<?php include '../layout/footer.php'; ?>