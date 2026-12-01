<?php
$active =$active ?? 'dashboard';
$base =$base ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Parkir Gedung Fakultas</title>
    <style>
        :root { --bg:#f4f6fa; --card:#fff; --line:#e2e6ee; --pri:#2563eb; --txt:#1f2937; --mut:#6b7280; }
        * { box-sizing: border-box; }
        body { font-family: system-ui, Arial, sans-serif; background: var(--bg); color: var(--txt); margin: 0; }
        header { background: var(--pri); color: #fff; padding: 18px 30px; }
        header h1 { margin: 0; font-size: 20px; }
        header p { margin: 4px 0 0; font-size: 13px; opacity: .85; }
        nav { display: flex; flex-wrap: wrap; gap: 6px; padding: 12px 30px; background: #fff; border-bottom: 1px solid var(--line); }
        nav a { padding: 7px 14px; border-radius: 20px; text-decoration: none; color: var(--txt); font-size: 14px; }
        nav a:hover { background: var(--bg); }
        nav a.on { background: var(--pri); color: #fff; }
        main { max-width: 1100px; margin: 20px auto; padding: 0 20px; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 10px; padding: 16px 20px; margin-bottom: 18px; }
        .card h3 { margin: 0 0 12px; font-size: 16px; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; margin-bottom: 18px; }
        .stat { background: var(--card); border: 1px solid var(--line); border-radius: 10px; padding: 16px; }
        .stat b { display: block; font-size: 28px; }
        .stat span { color: var(--mut); font-size: 13px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; align-items: end; }
        label { display: flex; flex-direction: column; font-size: 13px; color: var(--mut); gap: 4px; }
        input, select { padding: 8px; border: 1px solid #cbd2dd; border-radius: 6px; font-size: 14px; color: var(--txt); }
        button, .btn { padding: 7px 12px; border: 1px solid #cbd2dd; border-radius: 6px; background: #fff; cursor: pointer; font-size: 13px; text-decoration: none; color: var(--txt); display: inline-block; }
        button.primary, a.primary { background: var(--pri); border-color: var(--pri); color: #fff; padding: 9px 16px; }
        button.danger { color: #b91c1c; border-color: #fca5a5; }
        .scroll { overflow-x: auto; }
        table { border-collapse: collapse; width: 100%; font-size: 14px; }
        th { text-align: left; background: #f1f4f9; font-weight: 600; }
        th, td { padding: 9px 10px; border-bottom: 1px solid var(--line); }
        td.act form { display: inline; margin: 0; }
        .muted { color: var(--mut); text-align: center; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .badge.g, .badge.ok { background: #dcfce7; color: #166534; }
        .badge.r, .badge.full { background: #fee2e2; color: #991b1b; }
        .badge.b { background: #dbeafe; color: #1e40af; }
        .badge.n { background: #e5e7eb; color: #374151; }
        .msg { padding: 10px 14px; border-radius: 8px; margin-bottom: 12px; font-size: 14px; }
        .msg.ok { background: #dcfce7; color: #166534; }
        .msg.err { background: #fee2e2; color: #991b1b; }
        .hint { color: var(--mut); font-size: 13px; margin: -4px 0 12px; }
    </style>
</head>
<body>
<header>
    <h1>Sistem Parkir Gedung Fakultas</h1>
    <p>Pemantauan zona dan kapasitas parkir serta pengelolaan sesi tap-in / tap-out</p>
</header>
<nav>
    <a href="<?= $base ?>index.php" class="<?= $active === 'dashboard' ? 'on' : '' ?>">Dashboard</a>
    <a href="<?= $base ?>sesi_parkir/index.php" class="<?= $active === 'sesi' ? 'on' : '' ?>">Sesi Parkir</a>
    <a href="<?= $base ?>zona/index.php" class="<?= $active === 'zona' ? 'on' : '' ?>">Zona Parkir</a>
    <a href="<?= $base ?>pengguna/index.php" class="<?= $active === 'pengguna' ? 'on' : '' ?>">Pengguna</a>
    <a href="<?= $base ?>kendaraan/index.php" class="<?= $active === 'kendaraan' ? 'on' : '' ?>">Kendaraan</a>
    <a href="<?= $base ?>gedung/index.php" class="<?= $active === 'gedung' ? 'on' : '' ?>">Gedung</a>
    <a href="<?= $base ?>petugas/index.php" class="<?= $active === 'petugas' ? 'on' : '' ?>">Petugas</a>
    <a href="<?= $base ?>pelanggaran/index.php" class="<?= $active === 'pelanggaran' ? 'on' : '' ?>">Pelanggaran</a>
</nav>
<main>
<?php if (!empty($pesan_sukses)): ?>
    <div class="msg ok"><?= htmlspecialchars($pesan_sukses) ?></div>
<?php endif; ?>
<?php if (!empty($pesan_error)): ?>
    <div class="msg err"><?= htmlspecialchars($pesan_error) ?></div>
<?php endif; ?>