<?php
require_once 'auth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

require_once 'koneksi.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $no_hp    = trim($_POST['no_hp'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $no_ktp   = trim($_POST['no_ktp'] ?? '');
    $alamat   = trim($_POST['alamat'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirm  = $_POST['konfirm'] ?? '';

    // VALIDASI
    if ($nama === '' || $username === '' || $no_hp === '' || $password === '') {

        $error = 'Nama, username, no HP, dan password wajib diisi.';

    } elseif (strlen($username) < 4) {

        $error = 'Username minimal 4 karakter.';

    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {

        $error = 'Username hanya boleh huruf, angka, dan underscore.';

    } elseif (strlen($password) < 6) {

        $error = 'Password minimal 6 karakter.';

    } elseif ($password !== $konfirm) {

        $error = 'Konfirmasi password tidak cocok.';

    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = 'Format email tidak valid.';

    } else {

        // CEK USERNAME
        $cek = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users WHERE username=? LIMIT 1"
        );

        mysqli_stmt_bind_param($cek, 's', $username);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        $exists = mysqli_stmt_num_rows($cek) > 0;

        mysqli_stmt_close($cek);

        if ($exists) {

            $error = 'Username sudah digunakan.';

        } else {

            mysqli_begin_transaction($conn);

            try {

                // HASH PASSWORD
                $hash = password_hash($password, PASSWORD_BCRYPT);

                $role = 'Pelanggan';

                // INSERT USERS
                $st = mysqli_prepare(
                    $conn,
                    "INSERT INTO users
                    (nama, username, password, role, aktif)
                    VALUES (?, ?, ?, ?, 1)"
                );

                if (!$st) {
                    throw new Exception(mysqli_error($conn));
                }

                mysqli_stmt_bind_param(
                    $st,
                    'ssss',
                    $nama,
                    $username,
                    $hash,
                    $role
                );

                if (!mysqli_stmt_execute($st)) {
                    throw new Exception(mysqli_error($conn));
                }

                // AMBIL ID USER
                $id_user = mysqli_insert_id($conn);

                mysqli_stmt_close($st);

                // INSERT PELANGGAN
                $st2 = mysqli_prepare(
                    $conn,
                    "INSERT INTO pelanggan
                    (id_user, nama, no_hp, email, no_ktp, alamat)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                // CEK ERROR QUERY
                if (!$st2) {
                    throw new Exception("Query pelanggan error: " . mysqli_error($conn));
                }

                mysqli_stmt_bind_param(
                    $st2,
                    'isssss',
                    $id_user,
                    $nama,
                    $no_hp,
                    $email,
                    $no_ktp,
                    $alamat
                );

                if (!mysqli_stmt_execute($st2)) {
                    throw new Exception(mysqli_error($conn));
                }

                mysqli_stmt_close($st2);

                mysqli_commit($conn);

                header('Location: login.php?registered=1');
                exit;

            } catch (Exception $e) {

                mysqli_rollback($conn);

                $error = 'Registrasi gagal : ' . $e->getMessage();
            }
        }
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Puncak — Daftar Pelanggan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">

    <style>

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
        }

        :root{
            --bg:#080c10;
            --surface:#0f1419;
            --border:rgba(255,255,255,.08);
            --text:#e8e0d5;
            --muted:#6b7280;
            --gold:#c9a84c;
            --gold2:#e8c97a;
            --red:#c0392b;
        }

        body{
            font-family:'DM Sans',sans-serif;
            background:
            radial-gradient(circle at top left,
            rgba(201,168,76,.14),
            transparent 35%),
            var(--bg);

            color:var(--text);

            min-height:100vh;

            display:flex;
            align-items:center;
            justify-content:center;

            padding:30px;
        }

        .box{
            width:100%;
            max-width:760px;
            background:var(--surface);
            border:1px solid var(--border);
            border-radius:18px;
            overflow:hidden;
            box-shadow:0 30px 80px rgba(0,0,0,.35);
        }

        .head{
            padding:30px 34px 24px;
            border-bottom:1px solid var(--border);
            background:linear-gradient(
                135deg,
                rgba(201,168,76,.09),
                transparent
            );
        }

        .brand{
            font-family:'Cormorant Garamond',serif;
            font-size:30px;
            letter-spacing:3px;
            color:#f0ebe3;
        }

        .sub{
            font-size:13px;
            color:var(--muted);
            line-height:1.7;
            margin-top:6px;
        }

        .sub a{
            color:var(--gold2);
            text-decoration:none;
        }

        .body{
            padding:28px 34px;
        }

        .grid{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:16px;
        }

        .full{
            grid-column:1/-1;
        }

        .field{
            display:flex;
            flex-direction:column;
            gap:7px;
        }

        label{
            font-size:11px;
            font-weight:500;
            letter-spacing:1.2px;
            text-transform:uppercase;
            color:var(--muted);
        }

        input,
        textarea{
            width:100%;
            background:rgba(255,255,255,.04);
            border:1px solid var(--border);
            border-radius:8px;
            padding:12px 14px;
            font-family:'DM Sans',sans-serif;
            font-size:14px;
            color:var(--text);
            outline:none;
        }

        textarea{
            min-height:84px;
            resize:vertical;
        }

        input:focus,
        textarea:focus{
            border-color:var(--gold);
            background:rgba(201,168,76,.04);
        }

        .err{
            background:rgba(192,57,43,.1);
            border:1px solid rgba(192,57,43,.25);
            border-radius:8px;
            padding:11px 15px;
            color:#ff6b6b;
            font-size:13px;
            margin-bottom:18px;
        }

        .actions{
            display:flex;
            justify-content:space-between;
            gap:12px;
            align-items:center;
            margin-top:22px;
        }

        .btn{
            border:none;
            border-radius:8px;
            padding:12px 18px;
            font-family:'DM Sans',sans-serif;
            font-size:14px;
            font-weight:500;
            cursor:pointer;
            text-decoration:none;
        }

        .btn-gold{
            background:var(--gold);
            color:#0f1419;
        }

        .btn-ghost{
            background:rgba(255,255,255,.04);
            border:1px solid var(--border);
            color:var(--text);
        }

        @media(max-width:680px){

            .grid{
                grid-template-columns:1fr;
            }

            .body,
            .head{
                padding-left:22px;
                padding-right:22px;
            }

            .actions{
                flex-direction:column-reverse;
                align-items:stretch;
            }

            .btn{
                text-align:center;
            }
        }

    </style>

</head>

<body>

<div class="box">

    <div class="head">

        <div class="brand">
            PUNCAK
        </div>

        <div class="sub">
            Daftar akun pelanggan untuk menyewa alat pendakian.
            Sudah punya akun?
            <a href="login.php">Login di sini</a>
        </div>

    </div>

    <div class="body">

        <?php if ($error): ?>

            <div class="err">
                ⚠ <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>

        <form method="POST" autocomplete="off">

            <div class="grid">

                <div class="field">
                    <label>Nama Lengkap *</label>
                    <input type="text" name="nama"
                    value="<?= htmlspecialchars($_POST['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="field">
                    <label>Username *</label>
                    <input type="text" name="username"
                    value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="field">
                    <label>No HP *</label>
                    <input type="text" name="no_hp"
                    value="<?= htmlspecialchars($_POST['no_hp'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="field">
                    <label>Email</label>
                    <input type="email" name="email"
                    value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="field">
                    <label>No KTP</label>
                    <input type="text" name="no_ktp"
                    value="<?= htmlspecialchars($_POST['no_ktp'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="field">
                    <label>Password *</label>
                    <input type="password" name="password" required>
                </div>

                <div class="field full">
                    <label>Konfirmasi Password *</label>
                    <input type="password" name="konfirm" required>
                </div>

                <div class="field full">
                    <label>Alamat</label>
                    <textarea name="alamat"><?= htmlspecialchars($_POST['alamat'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

            </div>

            <div class="actions">

                <a href="login.php" class="btn btn-ghost">
                    ← Kembali ke Login
                </a>

                <button type="submit" class="btn btn-gold">
                    Daftar Sebagai Pelanggan
                </button>

            </div>

        </form>

    </div>

</div>

</body>
</html>