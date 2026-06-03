<?php
// ============================================================
//  SHARED LAYOUT HELPER — PUNCAK RENTAL
// ============================================================

function puncak_sidebar(string $active): void {
    $user_nama = htmlspecialchars($_SESSION['user_nama'] ?? 'User', ENT_QUOTES, 'UTF-8');
    $user_role = htmlspecialchars($_SESSION['user_role'] ?? '-', ENT_QUOTES, 'UTF-8');
    $raw_name  = $_SESSION['user_nama'] ?? 'U';
    $inisial   = mb_strtoupper(mb_substr($raw_name, 0, 1));
    $role      = $_SESSION['user_role'] ?? '';
    $admin     = ($role === 'Admin');

    $nav_admin_master = [
        ['kategori',  'kategori.php',  'Kategori',        '<path d="M3 7h18M3 12h18M3 17h18"/>'],
        ['alat',      'alat.php',      'Inventaris Alat', '<path d="M20 7H4a2 2 0 00-2 2v10a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/>'],
        ['pelanggan', 'pelanggan.php', 'Data Pelanggan',  '<circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>'],
    ];
    $nav_admin_ops = [
        ['sewa',      'sewa.php',      'Transaksi Sewa',  '<path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><line x1="9" y1="12" x2="15" y2="12"/><line x1="9" y1="16" x2="13" y2="16"/>'],
        ['servis',    'servis.php',    'Riwayat Servis',  '<path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3-3a6 6 0 01-7.4 7.4L7 20.3a2.12 2.12 0 01-3-3l6.3-6.3a6 6 0 017.4-7.4L14.7 6.3z"/>'],
        ['laporan',   'laporan.php',   'Laporan',         '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>'],
    ];
    $nav_user = [
        ['dashboard', 'index.php',         'Dashboard',    '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>'],
        ['katalog',   'katalog.php',       'Katalog Alat', '<path d="M20 7H4a2 2 0 00-2 2v10a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/>'],
        ['riwayat',   'riwayat_saya.php',  'Riwayat Sewa', '<path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><line x1="9" y1="12" x2="15" y2="12"/><line x1="9" y1="16" x2="13" y2="16"/>'],
    ];
    ?>
    <aside class="sidebar">
      <div class="sb-logo">
        <a href="index.php" style="text-decoration:none">
          <div class="logo-row">
            <svg class="logo-svg" viewBox="0 0 32 32" fill="none">
              <circle cx="16" cy="16" r="15" stroke="#c9a84c" stroke-width=".6" opacity=".45"/>
              <path d="M5 25 L16 7 L27 25Z" fill="none" stroke="#c9a84c" stroke-width="1.3" stroke-linejoin="round"/>
              <path d="M16 7 L13.2 13.5 L16 11 L18.8 13.5Z" fill="#c9a84c" opacity=".75"/>
              <line x1="3" y1="25" x2="29" y2="25" stroke="#c9a84c" stroke-width=".6" opacity=".35"/>
            </svg>
            <div class="logo-name">PUNCAK</div>
          </div>
          <div class="logo-tag">Sistem Penyewaan Pendakian</div>
        </a>
      </div>

      <nav class="sb-nav">
        <?php if ($admin): ?>
          <div class="nav-lbl">Utama</div>
          <a class="nav-item <?= $active==='dashboard'?'active':'' ?>" href="index.php">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
            Dashboard Admin
          </a>

          <div class="nav-lbl" style="margin-top:10px">Data Master</div>
          <?php foreach ($nav_admin_master as [$key, $href, $label, $path]): ?>
          <a class="nav-item <?= $active===$key?'active':'' ?>" href="<?= $href ?>">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><?= $path ?></svg>
            <?= $label ?>
          </a>
          <?php endforeach; ?>

          <div class="nav-lbl" style="margin-top:10px">Operasional</div>
          <?php foreach ($nav_admin_ops as [$key, $href, $label, $path]): ?>
          <a class="nav-item <?= $active===$key?'active':'' ?>" href="<?= $href ?>">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><?= $path ?></svg>
            <?= $label ?>
          </a>
          <?php endforeach; ?>

          <div class="nav-lbl" style="margin-top:10px">Admin</div>
          <a class="nav-item <?= $active==='users'?'active':'' ?>" href="users.php">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
            Manajemen User
          </a>
        <?php else: ?>
          <div class="nav-lbl">Menu Pelanggan</div>
          <?php foreach ($nav_user as [$key, $href, $label, $path]): ?>
          <a class="nav-item <?= $active===$key?'active':'' ?>" href="<?= $href ?>">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><?= $path ?></svg>
            <?= $label ?>
          </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </nav>

      <div class="sb-user">
        <div class="avatar"><?= htmlspecialchars($inisial, ENT_QUOTES, 'UTF-8') ?></div>
        <div class="uinfo">
          <div class="uname"><?= $user_nama ?></div>
          <div class="urole"><?= $user_role ?></div>
        </div>
        <a href="logout.php" class="btn-logout" title="Keluar" onclick="return confirm('Yakin ingin keluar?')">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
          </svg>
        </a>
      </div>
    </aside>
    <?php
}

function puncak_head(string $title): void { ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Puncak — <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600&family=DM+Sans:opsz,wght@9..40,400;9..40,500&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    :root {
      --bg:#080c10; --surface:#0f1419; --surface2:#161d26; --surface3:#1c2530;
      --border:rgba(255,255,255,.07); --border2:rgba(255,255,255,.13);
      --text:#ddd6cc; --muted:#6b7280;
      --gold:#c9a84c; --gold2:#e8c97a;
      --green:#27ae72; --red:#c0392b; --yellow:#d4a017; --blue:#2980b9;
      --r:10px; --rl:16px;
    }
    body { font-family:'DM Sans',sans-serif; background:var(--bg); color:var(--text); min-height:100vh; font-size:14.5px; line-height:1.6; }
    .layout { display:flex; min-height:100vh; }
    .sidebar { width:230px; flex-shrink:0; background:var(--surface); border-right:1px solid var(--border); display:flex; flex-direction:column; position:sticky; top:0; height:100vh; }
    .sb-logo { padding:26px 22px 22px; border-bottom:1px solid var(--border); }
    .logo-row { display:flex; align-items:center; gap:10px; margin-bottom:4px; }
    .logo-svg { width:30px; height:30px; }
    .logo-name { font-family:'Cormorant Garamond',serif; font-size:21px; font-weight:600; letter-spacing:3px; color:#f0ebe3; }
    .logo-tag { font-size:9px; letter-spacing:1.8px; text-transform:uppercase; color:var(--gold); padding-left:40px; opacity:.85; }
    .sb-nav { padding:18px 0; flex:1; overflow-y:auto; }
    .nav-lbl { font-size:9.5px; font-weight:500; letter-spacing:1.5px; text-transform:uppercase; color:var(--muted); padding:0 20px 7px; margin-top:8px; }
    .nav-item { display:flex; align-items:center; gap:10px; padding:9px 20px; font-size:13.5px; color:var(--muted); text-decoration:none; border-left:2px solid transparent; transition:all .15s; }
    .nav-item:hover { color:var(--text); background:var(--surface2); }
    .nav-item.active { color:var(--gold2); border-left-color:var(--gold); background:rgba(201,168,76,.06); }
    .nav-item svg { width:16px; height:16px; flex-shrink:0; opacity:.8; }
    .sb-user { padding:14px 20px; border-top:1px solid var(--border); display:flex; align-items:center; gap:10px; }
    .avatar { width:32px; height:32px; border-radius:50%; background:rgba(201,168,76,.1); border:1px solid rgba(201,168,76,.22); display:flex; align-items:center; justify-content:center; font-size:13px; color:var(--gold); font-weight:500; flex-shrink:0; }
    .uinfo { flex:1; min-width:0; }
    .uname { font-size:12.5px; font-weight:500; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .urole { font-size:10.5px; color:var(--muted); }
    .btn-logout { display:flex; align-items:center; justify-content:center; width:28px; height:28px; border-radius:7px; background:rgba(192,57,43,.07); border:1px solid rgba(192,57,43,.13); color:rgba(192,57,43,.6); text-decoration:none; transition:all .2s; flex-shrink:0; }
    .btn-logout:hover { background:rgba(192,57,43,.16); border-color:rgba(192,57,43,.3); color:#c0392b; }
    .btn-logout svg { width:14px; height:14px; }
    .main { flex:1; min-width:0; display:flex; flex-direction:column; }
    .topbar { background:var(--surface); border-bottom:1px solid var(--border); padding:14px 28px; display:flex; align-items:center; justify-content:space-between; position:sticky; top:0; z-index:10; gap:14px; }
    .page-title { font-family:'Cormorant Garamond',serif; font-size:19px; font-weight:600; color:#f0ebe3; letter-spacing:.4px; }
    .topbar-right { display:flex; align-items:center; gap:10px; flex-wrap:wrap; justify-content:flex-end; }
    .date-chip, .badge-late { font-size:12px; color:var(--muted); background:var(--surface2); border:1px solid var(--border); padding:5px 12px; border-radius:7px; }
    .badge-late { background:rgba(192,57,43,.09); color:#c0392b; border-color:rgba(192,57,43,.2); border-radius:99px; }
    .content { padding:24px 28px; flex:1; }
    .stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:22px; }
    .stat-card { background:var(--surface); border:1px solid var(--border); border-radius:var(--rl); padding:18px 20px; position:relative; overflow:hidden; transition:border-color .2s; animation:fadeUp .35s both; }
    .stat-card:hover { border-color:var(--border2); }
    .stat-card::before { content:''; position:absolute; top:0; left:20px; right:20px; height:1px; background:var(--al, rgba(201,168,76,.1)); }
    .stat-icon { font-size:18px; margin-bottom:12px; display:block; }
    .stat-val { font-family:'Cormorant Garamond',serif; font-size:32px; font-weight:600; color:#f0ebe3; line-height:1; margin-bottom:3px; }
    .stat-val.sm { font-size:18px; color:var(--gold2); }
    .stat-lbl { font-size:11px; color:var(--muted); }
    .stat-sub { font-size:10.5px; color:var(--muted); margin-top:10px; padding-top:10px; border-top:1px solid var(--border); }
    .grid2 { display:grid; grid-template-columns:1fr 300px; gap:16px; margin-bottom:16px; }
    .card { background:var(--surface); border:1px solid var(--border); border-radius:var(--rl); overflow:hidden; margin-bottom:18px; animation:fadeUp .35s both; }
    .card-head { padding:15px 20px 12px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; }
    .card-title { font-family:'Cormorant Garamond',serif; font-size:15px; font-weight:600; color:#f0ebe3; }
    .card-count { font-size:11px; color:var(--muted); background:var(--surface2); padding:3px 8px; border-radius:5px; }
    .btn { display:inline-flex; align-items:center; gap:7px; padding:8px 16px; border-radius:8px; font-family:'DM Sans',sans-serif; font-size:13px; font-weight:500; cursor:pointer; border:none; text-decoration:none; transition:all .2s; }
    .btn-gold { background:var(--gold); color:#0f1419; }
    .btn-gold:hover { background:var(--gold2); }
    .btn-red { background:rgba(192,57,43,.12); color:#e05252; border:1px solid rgba(192,57,43,.2); }
    .btn-red:hover { background:rgba(192,57,43,.22); }
    .btn-blue { background:rgba(41,128,185,.12); color:#5dade2; border:1px solid rgba(41,128,185,.2); }
    .btn-blue:hover { background:rgba(41,128,185,.22); }
    .btn-ghost { background:var(--surface2); color:var(--text); border:1px solid var(--border); }
    .btn-ghost:hover { border-color:var(--border2); }
    .btn svg { width:15px; height:15px; }
    .tbl-wrap { overflow-x:auto; }
    table { width:100%; border-collapse:collapse; }
    th { font-size:10px; font-weight:500; letter-spacing:1px; text-transform:uppercase; color:var(--muted); padding:9px 20px; text-align:left; white-space:nowrap; border-bottom:1px solid var(--border); }
    td { padding:12px 20px; font-size:13px; border-bottom:1px solid var(--border); white-space:nowrap; }
    tr:last-child td { border-bottom:none; }
    tbody tr:hover td { background:rgba(255,255,255,.015); }
    .pill { display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:500; padding:3px 9px; border-radius:99px; white-space:nowrap; }
    .p-green { background:rgba(39,174,114,.08); color:#2ecc71; border:1px solid rgba(39,174,114,.18); }
    .p-red { background:rgba(192,57,43,.08); color:#e05252; border:1px solid rgba(192,57,43,.18); }
    .p-yellow { background:rgba(212,160,23,.08); color:#f1c40f; border:1px solid rgba(212,160,23,.18); }
    .p-blue { background:rgba(41,128,185,.08); color:#5dade2; border:1px solid rgba(41,128,185,.18); }
    .p-gold { background:rgba(201,168,76,.08); color:var(--gold); border:1px solid rgba(201,168,76,.18); }
    .dot { width:5px; height:5px; border-radius:50%; background:currentColor; }
    .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
    .form-grid-3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px; }
    .form-full { grid-column:1/-1; }
    .field { display:flex; flex-direction:column; gap:6px; }
    .field label { font-size:10.5px; font-weight:500; letter-spacing:1px; text-transform:uppercase; color:var(--muted); }
    .field input, .field select, .field textarea { background:rgba(255,255,255,.04); border:1px solid var(--border); border-radius:8px; padding:10px 14px; font-family:'DM Sans',sans-serif; font-size:14px; color:var(--text); outline:none; transition:border-color .2s,background .2s; width:100%; }
    .field input:focus, .field select:focus, .field textarea:focus { border-color:var(--gold); background:rgba(201,168,76,.03); }
    .field input::placeholder, .field textarea::placeholder { color:var(--muted); }
    .field select option { background:#161d26; }
    .field textarea { resize:vertical; min-height:80px; }
    .form-body { padding:22px; }
    .form-footer { padding:16px 22px; border-top:1px solid var(--border); display:flex; align-items:center; gap:10px; justify-content:flex-end; }
    .alert { padding:12px 16px; border-radius:8px; font-size:13px; margin-bottom:18px; display:flex; align-items:flex-start; gap:9px; line-height:1.5; }
    .alert-success { background:rgba(39,174,114,.1); border:1px solid rgba(39,174,114,.22); color:#2ecc71; }
    .alert-error { background:rgba(192,57,43,.1); border:1px solid rgba(192,57,43,.22); color:#e05252; }
    .alert-warning { background:rgba(212,160,23,.1); border:1px solid rgba(212,160,23,.22); color:#f1c40f; }
    .empty { padding:50px 20px; text-align:center; }
    .empty-icon { font-size:36px; margin-bottom:12px; opacity:.35; }
    .empty-text { font-size:13px; color:var(--muted); line-height:1.7; }
    .overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.65); z-index:100; align-items:center; justify-content:center; padding:20px; }
    .overlay.open { display:flex; }
    .modal { background:var(--surface); border:1px solid var(--border2); border-radius:var(--rl); width:100%; max-width:580px; max-height:90vh; overflow-y:auto; animation:modalIn .25s ease; }
    .modal-head { padding:18px 22px 14px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; }
    .modal-title { font-family:'Cormorant Garamond',serif; font-size:17px; font-weight:600; color:#f0ebe3; }
    .modal-close { background:none; border:none; color:var(--muted); cursor:pointer; padding:4px; border-radius:6px; transition:color .2s; }
    .modal-close:hover { color:var(--text); }
    .modal-close svg { width:18px; height:18px; }
    .filter-tabs { display:flex; gap:6px; flex-wrap:wrap; }
    .ftab { padding:6px 14px; border-radius:99px; font-size:12px; font-weight:500; text-decoration:none; border:1px solid var(--border); color:var(--muted); transition:all .15s; }
    .ftab:hover { border-color:var(--border2); color:var(--text); }
    .ftab.on { background:rgba(201,168,76,.1); border-color:rgba(201,168,76,.3); color:var(--gold); }
    .pend-list { padding:14px 20px; display:flex; flex-direction:column; gap:14px; }
    .pend-row { display:flex; justify-content:space-between; gap:12px; font-size:12px; margin-bottom:6px; }
    .pend-name { color:var(--text); }
    .pend-val { color:var(--gold); font-weight:500; }
    .bar-track { height:6px; border-radius:99px; background:var(--surface2); overflow:hidden; }
    .bar-fill { height:100%; border-radius:99px; background:linear-gradient(90deg,var(--gold),var(--gold2)); }
    @keyframes modalIn { from{opacity:0;transform:scale(.96)} to{opacity:1;transform:none} }
    @keyframes fadeUp { from{opacity:0;transform:translateY(8px)} to{opacity:1;transform:none} }
    @media(max-width:1100px){ .stats-grid{grid-template-columns:repeat(2,1fr)} .grid2{grid-template-columns:1fr} }
    @media(max-width:760px){ .layout{display:block} .sidebar{width:100%;height:auto;position:relative} .topbar{position:relative;align-items:flex-start;flex-direction:column} .content{padding:18px} .stats-grid,.form-grid,.form-grid-3{grid-template-columns:1fr} }
  </style>
<?php }

function rupiah(int $n): string {
    return 'Rp ' . number_format($n, 0, ',', '.');
}

function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
