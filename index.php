<?php
session_start();

if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: dashboard.php');
    exit;
}

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $escUser = str_replace(["\\", "'"], ["\\\\", "\\'"], $username);
    $escPass = str_replace(["\\", "'"], ["\\\\", "\\'"], $password);

    // Uji koneksi langsung ke database PostgreSQL di DBeaver
    $connStr = "host=localhost port=5432 dbname=ai_ready_asean user='$escUser' password='$escPass'";
    $conn = @pg_connect($connStr);

    if ($conn) {
        pg_close($conn);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['db_user'] = $username;
        $_SESSION['db_pass'] = $password;
        $_SESSION['db_name'] = 'ai_ready_asean';

        header('Location: dashboard.php');
        exit;
    } else {
        $err = 'Login gagal! Pastikan username/password PostgreSQL benar dan database "ai_ready_asean" sudah dibuat.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — AI Ready ASEAN</title>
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
            display: grid;
            place-items: center;
            padding: 1.5rem;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--blk);
            background-color: var(--pwk);
        }
        .card {
            width: 100%;
            max-width: 410px;
            background: #ffffff;
            border: 2px solid var(--ub);
            border-radius: 16px;
            padding: 2rem;
        }
        .header {
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
            margin-bottom: 1.6rem;
            padding: 1.1rem 1.2rem;
            background: var(--pwkt);
            border: 1.5px solid rgba(73, 40, 194, 0.18);
            border-radius: 12px;
        }
        h1 {
            margin: 0.1rem 0 0;
            font-size: 1.85rem;
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -0.03em;
            color: var(--blk);
        }
        h1 span { color: var(--mg); }
        .sub {
            margin: 0;
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--plm);
        }
        .field { margin-bottom: 1.1rem; }
        label {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            margin-bottom: 0.4rem;
            color: var(--blk);
        }
        input {
            width: 100%;
            padding: 0.72rem 0.9rem;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--blk);
            background: var(--pwkt);
            border: 1.5px solid rgba(73, 40, 194, 0.25);
            border-radius: 10px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
        }
        input:hover { border-color: var(--ub); }
        input:focus {
            background: #ffffff;
            border-color: var(--ub);
            box-shadow: 0 0 0 3px rgba(191, 64, 250, 0.22);
        }
        button {
            width: 100%;
            margin-top: 0.5rem;
            padding: 0.8rem 1.1rem;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 0.95rem;
            font-weight: 700;
            color: #ffffff;
            background: var(--ub);
            border: 2px solid var(--blk);
            border-radius: 10px;
            box-shadow: 0 4px 0 var(--mg);
            cursor: pointer;
        }
        button:hover {
            background: var(--mg);
            box-shadow: 0 4px 0 var(--ub);
        }
        .err {
            background: var(--pwkt);
            border: 1.5px solid var(--plm);
            border-left: 4px solid var(--mg);
            border-radius: 8px;
            color: var(--blk);
            padding: 0.7rem 0.85rem;
            margin-bottom: 1.15rem;
            font-size: 0.8rem;
            font-weight: 600;
            line-height: 1.45;
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="header">
            <h1>System <span>Login</span></h1>
            <p class="sub">Masuk menggunakan akun PostgreSQL (contoh: <b>postgres</b>).</p>
        </div>

        <?php if ($err !== ''): ?>
            <div class="err" role="alert"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <div class="field">
                <label for="username">Username PostgreSQL</label>
                <input type="text" id="username" name="username" value="postgres" required autofocus>
            </div>
            <div class="field">
                <label for="password">Password PostgreSQL</label>
                <input type="password" id="password" name="password" placeholder="Masukkan password PostgreSQL" required>
            </div>
            <button type="submit">Log In</button>
        </form>
    </main>
</body>
</html>