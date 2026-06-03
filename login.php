<?php
require_once 'auth.php';
if (is_logged_in()) { header('Location: index.php'); exit; }
require_once 'koneksi.php';

$error = '';
$registered = isset($_GET['registered']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id_user,nama,username,password,role,aktif FROM users WHERE username=? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($user && (int)$user['aktif'] === 1 && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id_user'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['user_username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            header('Location: index.php');
            exit;
        }
        $error = 'Username atau password salah / akun tidak aktif.';
    }
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Puncak — Login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;1,400&family=DM+Sans:opsz,wght@9..40,400;9..40,500&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    :root{--bg:#080c10;--surface:#0f1419;--border:rgba(255,255,255,.08);--text:#e8e0d5;--muted:#6b7280;--gold:#c9a84c;--gold2:#e8c97a;--red:#c0392b;--green:#27ae72}
    body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex}
    .panel-left{flex:1;position:relative;overflow:hidden;display:flex;flex-direction:column;justify-content:flex-end;padding:60px;background:radial-gradient(circle at 15% 20%,rgba(201,168,76,.18),transparent 28%),linear-gradient(135deg,#050810,#101e30)}
    .mountain{position:absolute;inset:auto 0 0 0;height:60%;opacity:.85;background:linear-gradient(135deg,transparent 55%,#0a1520 55%) left bottom/45% 70% no-repeat,linear-gradient(45deg,transparent 52%,#0d1c2e 52%) center bottom/70% 82% no-repeat,linear-gradient(135deg,transparent 58%,#111f30 58%) right bottom/60% 65% no-repeat}
    .plc{position:relative;z-index:2}.gold-line{width:48px;height:2px;background:linear-gradient(90deg,var(--gold),transparent);margin-bottom:20px}
    .tagline{font-family:'Cormorant Garamond',serif;font-size:42px;font-weight:600;line-height:1.15;color:#f0ebe3;margin-bottom:16px;text-shadow:0 2px 20px rgba(0,0,0,.6)}.tagline em{color:var(--gold2);font-style:italic}.tagline-sub{font-size:14px;color:rgba(232,224,213,.55);line-height:1.75;max-width:420px}
    .panel-right{width:440px;flex-shrink:0;background:var(--surface);border-left:1px solid var(--border);display:flex;flex-direction:column;justify-content:center;padding:56px 48px}.logo-wrap{margin-bottom:38px}.logo{display:flex;align-items:center;gap:12px;margin-bottom:5px}.logo-svg{width:40px;height:40px}.logo-name{font-family:'Cormorant Garamond',serif;font-size:28px;font-weight:600;letter-spacing:3px;color:#f0ebe3}.logo-sub{font-size:10px;letter-spacing:2.5px;text-transform:uppercase;color:var(--gold);padding-left:52px}.form-heading{font-family:'Cormorant Garamond',serif;font-size:26px;font-weight:600;color:#f0ebe3;margin-bottom:6px}.form-sub{font-size:13px;color:var(--muted);margin-bottom:28px;line-height:1.6}.field{margin-bottom:18px}label{display:block;font-size:11px;font-weight:500;letter-spacing:1.2px;text-transform:uppercase;color:var(--muted);margin-bottom:7px}input{width:100%;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:8px;padding:12px 16px;font-family:'DM Sans',sans-serif;font-size:14px;color:var(--text);outline:none;transition:border-color .2s,background .2s}input:focus{border-color:var(--gold);background:rgba(201,168,76,.04)}input::placeholder{color:var(--muted)}.error-box,.ok-box{border-radius:8px;padding:11px 16px;font-size:13px;margin-bottom:22px;display:flex;align-items:center;gap:8px;line-height:1.5}.error-box{background:rgba(192,57,43,.1);border:1px solid rgba(192,57,43,.25);color:#e05252}.ok-box{background:rgba(39,174,114,.1);border:1px solid rgba(39,174,114,.25);color:#2ecc71}.btn{width:100%;background:var(--gold);color:#0f1419;border:none;border-radius:8px;padding:13px;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:500;cursor:pointer;transition:background .2s,transform .1s;margin-top:6px}.btn:hover{background:var(--gold2)}.btn:active{transform:scale(.99)}.notice{margin-top:22px;padding:12px 14px;border-radius:8px;background:rgba(201,168,76,.06);border:1px solid rgba(201,168,76,.18);font-size:12.5px;color:var(--muted);line-height:1.65}.notice a{color:var(--gold2);text-decoration:none}.notice strong{color:var(--gold2);font-weight:500}@media(max-width:768px){.panel-left{display:none}.panel-right{width:100%;padding:40px 28px}}
  </style>
</head>
<body>
<div class="panel-left"><div class="mountain"></div><div class="plc"><div class="gold-line"></div><div class="tagline">Sewa alat pendakian<br>lebih mudah dengan<br><em>akun pelanggan</em></div><div class="tagline-sub">Pelanggan dapat daftar sendiri, login, memilih alat, mengajukan sewa, dan melihat riwayat. Admin cukup login untuk mengelola inventaris dan konfirmasi transaksi.</div></div></div>
<div class="panel-right">
  <div class="logo-wrap"><div class="logo"><svg class="logo-svg" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="19" stroke="#c9a84c" stroke-width=".75" opacity=".5"/><path d="M8 30 L20 10 L32 30Z" fill="none" stroke="#c9a84c" stroke-width="1.4" stroke-linejoin="round"/><path d="M20 10 L16.5 17 L20 14 L23.5 17Z" fill="#c9a84c" opacity=".8"/><line x1="5" y1="30" x2="35" y2="30" stroke="#c9a84c" stroke-width=".75" opacity=".4"/></svg><div class="logo-name">PUNCAK</div></div><div class="logo-sub">Sistem Penyewaan Alat Pendakian</div></div>
  <div class="form-heading">Masuk Akun</div>
  <div class="form-sub">Admin dan pelanggan masuk dari halaman yang sama. Admin tidak registrasi publik; akun admin dibuat manual lewat database.</div>
  <?php if ($registered): ?><div class="ok-box">✓ Registrasi berhasil. Silakan login menggunakan akun pelanggan Anda.</div><?php endif; ?>
  <?php if ($error): ?><div class="error-box">⚠ <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  <form method="POST" autocomplete="off">
    <div class="field"><label>Username</label><input type="text" name="username" placeholder="Masukkan username" value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="username" required></div>
    <div class="field"><label>Password</label><input type="password" name="password" placeholder="••••••••" autocomplete="current-password" required></div>
    <button type="submit" class="btn">Masuk →</button>
  </form>
  <div class="notice"><strong>Belum punya akun pelanggan?</strong><br><a href="daftar.php">Daftar sebagai pelanggan</a>. Halaman daftar ini hanya membuat akun pelanggan, bukan admin.</div>
</div>
</body>
</html>
