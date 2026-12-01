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

$table = strtolower($_GET['table'] ?? ($_POST['table'] ?? 'peserta'));
if (!isset($validTables[$table])) {
    $table = 'peserta';
}
$displayLabel = $validTables[$table];
$editId = $_GET['edit'] ?? ($_POST['edit_id'] ?? '');

// Ambil metadata kolom dari PostgreSQL
$columns = [];
$serialCols = [];
$colTypes = [];
$colRes = pg_query_params(
    $conn,
    "SELECT column_name, data_type, column_default
     FROM information_schema.columns
     WHERE table_schema = 'public' AND table_name = $1
     ORDER BY ordinal_position",
    [$table]
);
if ($colRes) {
    while ($c = pg_fetch_assoc($colRes)) {
        $cName = $c['column_name'];
        $columns[] = $cName;
        $colTypes[$cName] = $c['data_type'];
        if (strpos((string)$c['column_default'], 'nextval(') !== false) {
            $serialCols[$cName] = true;
        }
    }
}

// Ambil Primary Key
$pkCol = '';
$pkRes = pg_query_params(
    $conn,
    "SELECT a.attname
     FROM pg_index i
     JOIN pg_attribute a ON a.attrelid = i.indrelid AND a.attnum = ANY(i.indkey)
     WHERE i.indrelid = $1::regclass AND i.indisprimary
     LIMIT 1",
    [$table]
);
if ($pkRes && ($pkRow = pg_fetch_assoc($pkRes))) {
    $pkCol = $pkRow['attname'];
} elseif (!empty($columns)) {
    $pkCol = $columns[0];
}

// Siapkan opsi Foreign Key otomatis dari tabel induk di PostgreSQL
$fkOptions = [];
$fkMap = [
    'idinstitusi'   => ['institusi', 'idinstitusi', 'namainstitusi'],
    'idpeserta'     => ['peserta', 'idpeserta', 'namapeserta'],
    'idprogram'     => ['program', 'idprogram', 'namaprogram'],
    'idsesi'        => ['sesi', 'idsesi', 'namasesi'],
    'idfasilitator' => ['fasilitator', 'idfasilitator', 'namafasilitator'],
    'idassessment'  => ['assessment', 'idassessment', 'namaassessment'],
];
foreach ($columns as $c) {
    if ($c !== $pkCol && isset($fkMap[$c])) {
        [$refTbl, $refId, $refLabel] = $fkMap[$c];
        $resRef = @pg_query($conn, "SELECT \"$refId\" AS id, \"$refLabel\" AS label FROM \"$refTbl\" ORDER BY \"$refId\" ASC");
        if ($resRef) {
            $fkOptions[$c] = [];
            while ($r = pg_fetch_assoc($resRef)) {
                $fkOptions[$c][] = $r;
            }
        }
    }
}

$values = array_fill_keys($columns, '');
$error = '';

// Ambil data lama saat mode Edit (Update)
if ($editId !== '' && $pkCol !== '' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $resOld = pg_query_params($conn, "SELECT * FROM \"$table\" WHERE \"$pkCol\" = $1 LIMIT 1", [$editId]);
    if ($resOld && ($row = pg_fetch_assoc($resOld))) {
        foreach ($columns as $col) {
            $values[$col] = (string)($row[$col] ?? '');
        }
    }
}

// Simpan data saat form disubmit (Create / Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($columns as $col) {
        $values[$col] = trim($_POST[$col] ?? '');
    }

    if ($editId !== '' && $pkCol !== '') {
        // UPDATE
        $setClauses = [];
        $params = [];
        $idx = 1;

        foreach ($columns as $col) {
            if ($col === $pkCol) {
                continue;
            }
            $setClauses[] = "\"$col\" = \$$idx";
            $params[] = ($values[$col] === '') ? null : $values[$col];
            $idx++;
        }

        $params[] = $editId;
        $sql = "UPDATE \"$table\" SET " . implode(', ', $setClauses) . " WHERE \"$pkCol\" = \$$idx";
        $resUpd = @pg_query_params($conn, $sql, $params);

        if ($resUpd) {
            header("Location: dashboard.php?table=" . urlencode($table) . "&saved=1");
            exit;
        } else {
            $error = "Gagal memperbarui data: " . pg_last_error($conn);
        }
    } else {
        // INSERT (lewati kolom SERIAL agar auto-increment oleh PostgreSQL)
        $colsSql = [];
        $placeholders = [];
        $params = [];
        $idx = 1;

        foreach ($columns as $col) {
            if (isset($serialCols[$col])) {
                continue;
            }
            $colsSql[] = "\"$col\"";
            $placeholders[] = "\$$idx";
            $params[] = ($values[$col] === '') ? null : $values[$col];
            $idx++;
        }

        $sql = "INSERT INTO \"$table\" (" . implode(', ', $colsSql) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $resIns = @pg_query_params($conn, $sql, $params);

        if ($resIns) {
            header("Location: dashboard.php?table=" . urlencode($table) . "&saved=1");
            exit;
        } else {
            $error = "Gagal menambah data: " . pg_last_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $editId !== '' ? 'Edit' : 'Tambah' ?> <?= htmlspecialchars($displayLabel, ENT_QUOTES, 'UTF-8') ?></title>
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
        .card {
            max-width: 680px;
            margin: 0 auto;
            background: #ffffff;
            border: 2px solid var(--ub);
            border-radius: 16px;
            overflow: hidden;
        }
        .card-head {
            background: var(--ub);
            color: #ffffff;
            padding: 1rem 1.4rem;
            font-size: 1.1rem;
            font-weight: 800;
        }
        .card-body { padding: 1.4rem; }
        .field { margin-bottom: 1rem; }
        label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            margin-bottom: 0.35rem;
        }
        input, select {
            width: 100%;
            padding: 0.68rem 0.85rem;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 0.9rem;
            background: var(--pwkt);
            color: var(--blk);
            border: 1.5px solid rgba(73, 40, 194, 0.25);
            border-radius: 10px;
            outline: none;
        }
        input:focus, select:focus {
            background: #ffffff;
            border-color: var(--ub);
            box-shadow: 0 0 0 3px rgba(191, 64, 250, 0.22);
        }
        input[readonly] {
            opacity: 0.7;
            cursor: not-allowed;
        }
        .actions {
            display: flex;
            gap: 0.65rem;
            margin-top: 1.2rem;
        }
        .btn-save {
            padding: 0.72rem 1.2rem;
            font-size: 0.9rem;
            font-weight: 700;
            color: #ffffff;
            background: var(--ub);
            border: 2px solid var(--blk);
            border-radius: 10px;
            box-shadow: 0 4px 0 var(--mg);
            cursor: pointer;
        }
        .btn-save:hover {
            background: var(--mg);
            box-shadow: 0 4px 0 var(--ub);
        }
        .btn-back {
            display: inline-flex;
            align-items: center;
            padding: 0.72rem 1.1rem;
            font-size: 0.9rem;
            font-weight: 700;
            text-decoration: none;
            color: var(--blk);
            background: var(--pwkt);
            border: 2px solid var(--blk);
            border-radius: 10px;
        }
        .err {
            background: var(--pwkt);
            border: 1.5px solid var(--plm);
            border-left: 4px solid var(--mg);
            border-radius: 8px;
            padding: 0.7rem 0.9rem;
            margin-bottom: 1rem;
            font-size: 0.84rem;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="card-head">
            <?= $editId !== '' ? 'Edit' : 'Tambah' ?> <?= htmlspecialchars($displayLabel, ENT_QUOTES, 'UTF-8') ?>
        </div>
        <div class="card-body">
            <?php if ($error !== ''): ?>
                <div class="err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="table" value="<?= htmlspecialchars($table, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="edit_id" value="<?= htmlspecialchars($editId, ENT_QUOTES, 'UTF-8') ?>">

                <?php foreach ($columns as $col): ?>
                    <?php if ($editId === '' && isset($serialCols[$col])) continue; ?>
                    <div class="field">
                        <label for="<?= htmlspecialchars($col, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($col, ENT_QUOTES, 'UTF-8') ?>
                        </label>

                        <?php if (isset($fkOptions[$col])): ?>
                            <select id="<?= $col ?>" name="<?= $col ?>" required>
                                <option value="">-- Pilih <?= htmlspecialchars($col, ENT_QUOTES, 'UTF-8') ?> --</option>
                                <?php foreach ($fkOptions[$col] as $opt): ?>
                                    <option value="<?= htmlspecialchars($opt['id'], ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $values[$col] === $opt['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($opt['id'] . ' — ' . $opt['label'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                        <?php elseif ($col === 'kategoripeserta'): ?>
                            <select id="kategoripeserta" name="kategoripeserta" required>
                                <?php foreach (['Siswa', 'Edukator', 'Orang Tua', 'Komunitas'] as $kat): ?>
                                    <option value="<?= $kat ?>" <?= $values[$col] === $kat ? 'selected' : '' ?>><?= $kat ?></option>
                                <?php endforeach; ?>
                            </select>

                        <?php elseif ($col === 'status' && $table === 'keikutsertaan'): ?>
                            <select id="status" name="status" required>
                                <?php foreach (['Terdaftar', 'Aktif', 'Lulus', 'Batal'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $values[$col] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                <?php endforeach; ?>
                            </select>

                        <?php elseif ($col === 'statuskehadiran'): ?>
                            <select id="statuskehadiran" name="statuskehadiran" required>
                                <?php foreach (['Hadir', 'Izin', 'Sakit', 'Alpa'] as $sk): ?>
                                    <option value="<?= $sk ?>" <?= $values[$col] === $sk ? 'selected' : '' ?>><?= $sk ?></option>
                                <?php endforeach; ?>
                            </select>

                        <?php elseif ($col === 'peran'): ?>
                            <select id="peran" name="peran" required>
                                <?php foreach (['Master Trainer', 'Pemateri', 'Pendamping', 'Moderator'] as $pr): ?>
                                    <option value="<?= $pr ?>" <?= $values[$col] === $pr ? 'selected' : '' ?>><?= $pr ?></option>
                                <?php endforeach; ?>
                            </select>

                        <?php else: ?>
                            <?php
                                $inputType = 'text';
                                if (($colTypes[$col] ?? '') === 'date') $inputType = 'date';
                                elseif (($colTypes[$col] ?? '') === 'time without time zone') $inputType = 'time';
                            ?>
                            <input type="<?= $inputType ?>"
                                   id="<?= htmlspecialchars($col, ENT_QUOTES, 'UTF-8') ?>"
                                   name="<?= htmlspecialchars($col, ENT_QUOTES, 'UTF-8') ?>"
                                   value="<?= htmlspecialchars($values[$col], ENT_QUOTES, 'UTF-8') ?>"
                                   <?= ($editId !== '' && $col === $pkCol) ? 'readonly' : '' ?>>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="actions">
                    <button type="submit" class="btn-save">Simpan</button>
                    <a href="dashboard.php?table=<?= urlencode($table) ?>" class="btn-back">Kembali</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>