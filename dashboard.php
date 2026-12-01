<?php
session_start();

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

$escUser = str_replace(["\\", "'"], ["\\\\", "\\'"], $_SESSION['db_user'] ?? 'postgres');
$escPass = str_replace(["\\", "'"], ["\\\\", "\\'"], $_SESSION['db_pass'] ?? '');
$dbName  = $_SESSION['db_name'] ?? 'ai_ready_asean';

$conn = @pg_connect("host=localhost port=5432 dbname=$dbName user='$escUser' password='$escPass'");
if (!$conn) {
    die("Koneksi PostgreSQL gagal. Silakan login ulang.");
}

// Daftar 12 tabel sesuai perancangan Fase 3 (key lowercase PostgreSQL => label tampilan)
$validTables = [
    'institusi'        => 'Institusi',
    'peserta'          => 'Peserta',
    'program'          => 'Program',
    'keikutsertaan'    => 'Keikutsertaan',
    'sesi'             => 'Sesi',
    'fasilitator'      => 'Fasilitator',
    'fasilitator_sesi' => 'Fasilitator_Sesi',
    'materi'           => 'Materi',
    'assessment'       => 'Assessment',
    'hasil_assessment' => 'Hasil_Assessment',
    'kehadiran'        => 'Kehadiran',
    'sertifikat'       => 'Sertifikat'
];

$activeTable = strtolower($_GET['table'] ?? 'peserta');
if (!isset($validTables[$activeTable])) {
    $activeTable = 'peserta';
}
$displayLabel = $validTables[$activeTable];

// Ambil daftar kolom dari information_schema PostgreSQL
$columns = [];
$colRes = pg_query_params(
    $conn,
    "SELECT column_name FROM information_schema.columns WHERE table_schema = 'public' AND table_name = $1 ORDER BY ordinal_position",
    [$activeTable]
);
if ($colRes) {
    while ($c = pg_fetch_assoc($colRes)) {
        $columns[] = $c['column_name'];
    }
}

// Ambil Primary Key tabel
$pkCol = '';
$pkRes = pg_query_params(
    $conn,
    "SELECT a.attname
     FROM pg_index i
     JOIN pg_attribute a ON a.attrelid = i.indrelid AND a.attnum = ANY(i.indkey)
     WHERE i.indrelid = $1::regclass AND i.indisprimary
     LIMIT 1",
    [$activeTable]
);
if ($pkRes && ($pkRow = pg_fetch_assoc($pkRes))) {
    $pkCol = $pkRow['attname'];
} elseif (!empty($columns)) {
    $pkCol = $columns[0];
}

$message = '';

// Proses Hapus (Delete)
if (isset($_GET['delete']) && $_GET['delete'] !== '' && $pkCol !== '') {
    $delId = $_GET['delete'];
    $delRes = @pg_query_params($conn, "DELETE FROM \"$activeTable\" WHERE \"$pkCol\" = $1", [$delId]);
    if ($delRes) {
        $message = "Data berhasil dihapus ($pkCol = $delId).";
    } else {
        $message = "Gagal menghapus data (kemungkinan masih direferensikan oleh tabel lain / ON DELETE RESTRICT): " . pg_last_error($conn);
    }
}

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $message = "Data berhasil disimpan ke database PostgreSQL.";
}

// Ambil seluruh baris data (Read)
$rows = [];
if (!empty($columns)) {
    $orderBy = $pkCol !== '' ? "ORDER BY \"$pkCol\" ASC" : "";
    $rowRes = @pg_query($conn, "SELECT * FROM \"$activeTable\" $orderBy LIMIT 100");
    if ($rowRes) {
        while ($r = pg_fetch_assoc($rowRes)) {
            $rows[] = $r;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data <?= htmlspecialchars($displayLabel, ENT_QUOTES, 'UTF-8') ?> — AI Ready ASEAN</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --pwk: #E3D9FC;
            --pwkt: #F7F4FE;
            --mg: #BF40FA;
            --ub: #4928C2;
            --plm: #5B2A62;
            --blk: #040607;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            padding: 1.5rem;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--blk);
            background: var(--pwk);
        }
        .wrap {
            max-width: 1120px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .card {
            background: #ffffff;
            border: 2px solid var(--ub);
            border-radius: 16px;
            padding: 1.35rem;
        }
        .header-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }
        h1 {
            margin: 0;
            font-size: 1.45rem;
            font-weight: 800;
            letter-spacing: -0.03em;
        }
        h1 span { color: var(--mg); }
        .db-badge {
            font-family: 'Space Mono', monospace;
            font-size: 0.74rem;
            color: var(--plm);
            margin-top: 0.25rem;
        }
        .controls {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        select {
            padding: 0.6rem 0.85rem;
            font-family: 'Space Mono', monospace;
            font-size: 0.82rem;
            font-weight: 700;
            background: var(--pwkt);
            color: var(--blk);
            border: 1.5px solid var(--ub);
            border-radius: 10px;
            cursor: pointer;
        }
        .btn-add {
            display: inline-block;
            padding: 0.62rem 1rem;
            font-size: 0.85rem;
            font-weight: 700;
            text-decoration: none;
            color: #ffffff;
            background: var(--ub);
            border: 2px solid var(--blk);
            border-radius: 10px;
            box-shadow: 0 3px 0 var(--mg);
        }
        .btn-add:hover {
            background: var(--mg);
            box-shadow: 0 3px 0 var(--ub);
        }
        .btn-logout {
            display: inline-block;
            padding: 0.6rem 0.9rem;
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            color: var(--blk);
            background: var(--pwkt);
            border: 1.5px solid var(--blk);
            border-radius: 10px;
        }
        .msg {
            background: var(--pwkt);
            border: 1.5px solid var(--plm);
            border-left: 4px solid var(--mg);
            border-radius: 8px;
            padding: 0.7rem 0.9rem;
            font-size: 0.84rem;
            font-weight: 600;
        }
        .table-box {
            overflow-x: auto;
            border: 1.5px solid rgba(73, 40, 194, 0.22);
            border-radius: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.83rem;
        }
        th, td {
            padding: 0.68rem 0.85rem;
            text-align: left;
            border-bottom: 1px solid rgba(73, 40, 194, 0.12);
            white-space: nowrap;
        }
        th {
            font-family: 'Space Mono', monospace;
            font-size: 0.76rem;
            background: var(--pwkt);
            color: var(--ub);
        }
        .action-links {
            display: flex;
            gap: 0.45rem;
        }
        .btn-edit, .btn-del {
            padding: 0.32rem 0.65rem;
            font-size: 0.76rem;
            font-weight: 700;
            text-decoration: none;
            border-radius: 7px;
            border: 1.5px solid var(--blk);
            cursor: pointer;
        }
        .btn-edit {
            background: var(--pwkt);
            color: var(--ub);
        }
        .btn-edit:hover {
            background: var(--ub);
            color: #ffffff;
        }
        .btn-del {
            background: #ffffff;
            color: var(--plm);
        }
        .btn-del:hover {
            background: var(--mg);
            color: #ffffff;
        }
        .empty {
            text-align: center;
            padding: 1.5rem;
            color: var(--plm);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card header-bar">
            <div>
                <h1>Data <span><?= htmlspecialchars($displayLabel, ENT_QUOTES, 'UTF-8') ?></span></h1>
                <div class="db-badge">PostgreSQL Connected: <?= htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($_SESSION['db_user'] ?? 'postgres', ENT_QUOTES, 'UTF-8') ?>)</div>
            </div>

            <div class="controls">
                <form method="get" style="margin:0;">
                    <select name="table" onchange="this.form.submit()">
                        <?php foreach ($validTables as $tblKey => $tblLabel): ?>
                            <option value="<?= $tblKey ?>" <?= $activeTable === $tblKey ? 'selected' : '' ?>>
                                <?= htmlspecialchars($tblLabel, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>

                <a href="form.php?table=<?= urlencode($activeTable) ?>" class="btn-add">+ Tambah <?= htmlspecialchars($displayLabel, ENT_QUOTES, 'UTF-8') ?></a>
                <a href="logout.php" class="btn-logout">Log Out</a>
            </div>
        </div>

        <?php if ($message !== ''): ?>
            <div class="msg"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="table-box">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <?php foreach ($columns as $col): ?>
                                <th><?= htmlspecialchars($col, ENT_QUOTES, 'UTF-8') ?></th>
                            <?php endforeach; ?>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="<?= count($columns) + 2 ?>" class="empty">
                                    Belum ada data pada tabel <?= htmlspecialchars($displayLabel, ENT_QUOTES, 'UTF-8') ?>.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $idx => $r): ?>
                                <?php $rowId = $pkCol !== '' ? ($r[$pkCol] ?? '') : ''; ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <?php foreach ($columns as $col): ?>
                                        <td><?= htmlspecialchars((string)($r[$col] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php endforeach; ?>
                                    <td>
                                        <div class="action-links">
                                            <a href="form.php?table=<?= urlencode($activeTable) ?>&edit=<?= urlencode((string)$rowId) ?>" class="btn-edit">Edit</a>
                                            <a href="dashboard.php?table=<?= urlencode($activeTable) ?>&delete=<?= urlencode((string)$rowId) ?>"
                                               class="btn-del"
                                               onclick="return confirm('Yakin ingin menghapus data <?= htmlspecialchars($displayLabel, ENT_QUOTES, 'UTF-8') ?> ini?')">Hapus</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>