<?php
require_once 'auth.php';
require_login();
require_once 'koneksi.php';
require_once 'includes/layout.php';

// ============================================================
// DASHBOARD PELANGGAN
// ============================================================
if (is_pelanggan()) {
    $id_user = (int)$_SESSION['user_id'];
    $pel = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM pelanggan WHERE id_user=$id_user LIMIT 1"));
    $id_pel = $pel ? (int)$pel['id_pelanggan'] : 0;

    $stat_total = ['total'=>0];
    $stat_pending = ['total'=>0];
    $stat_aktif = ['total'=>0];
    $stat_selesai = ['total'=>0];
    if ($id_pel > 0) {
        $stat_total   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi_sewa WHERE id_pelanggan=$id_pel"));
        $stat_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi_sewa WHERE id_pelanggan=$id_pel AND status='Menunggu Konfirmasi'"));
        $stat_aktif   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi_sewa WHERE id_pelanggan=$id_pel AND status='Aktif'"));
        $stat_selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi_sewa WHERE id_pelanggan=$id_pel AND status IN ('Selesai','Terlambat')"));
    }
    $alat_ready = mysqli_query($conn, "SELECT a.*, k.nama_kategori FROM alat a JOIN kategori k ON a.id_kategori=k.id_kategori WHERE a.stok_tersedia>0 AND a.kondisi<>'Rusak' ORDER BY a.created_at DESC LIMIT 6");
    $riwayat = $id_pel > 0 ? mysqli_query($conn, "SELECT t.*, GROUP_CONCAT(a.nama_alat SEPARATOR ', ') AS alat_list FROM transaksi_sewa t JOIN detail_sewa ds ON t.id_transaksi=ds.id_transaksi JOIN alat a ON ds.id_alat=a.id_alat WHERE t.id_pelanggan=$id_pel GROUP BY t.id_transaksi ORDER BY t.created_at DESC LIMIT 5") : false;
    $status_pill = ['Menunggu Konfirmasi'=>'p-yellow','Aktif'=>'p-green','Selesai'=>'p-blue','Terlambat'=>'p-red','Dibatalkan'=>'p-gold'];
    ?>
    <?php puncak_head('Dashboard Pelanggan') ?>
    <style>.catalog-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.catalog-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--rl);padding:18px}.catalog-title{font-weight:600;color:#f0ebe3;margin-bottom:3px}.catalog-meta{font-size:12px;color:var(--muted);margin-bottom:10px}.catalog-price{color:var(--gold2);font-weight:600}@media(max-width:1000px){.catalog-grid{grid-template-columns:repeat(2,1fr)}}@media(max-width:680px){.catalog-grid{grid-template-columns:1fr}}</style>
    </head>
    <body>
    <div class="layout">
    <?php puncak_sidebar('dashboard') ?>
    <div class="main">
      <div class="topbar">
        <div class="page-title">Dashboard Pelanggan</div>
        <div class="topbar-right"><div class="date-chip"><?= date('d F Y') ?></div><a href="katalog.php" class="btn btn-gold">Sewa Alat</a></div>
      </div>
      <div class="content">
        <?php if (isset($_GET['forbidden'])): ?><div class="alert alert-warning">⚠ Menu tersebut hanya bisa diakses oleh role yang sesuai.</div><?php endif; ?>
        <?php if (!$pel): ?><div class="alert alert-error">Data pelanggan belum terhubung dengan akun Anda. Silakan hubungi admin.</div><?php endif; ?>
        <div class="stats-grid">
          <div class="stat-card"><span class="stat-icon">📋</span><div class="stat-val"><?= (int)$stat_total['total'] ?></div><div class="stat-lbl">Total Pengajuan</div><div class="stat-sub">Semua riwayat sewa Anda</div></div>
          <div class="stat-card" style="--al:rgba(212,160,23,.16)"><span class="stat-icon">⏳</span><div class="stat-val"><?= (int)$stat_pending['total'] ?></div><div class="stat-lbl">Menunggu Konfirmasi</div><div class="stat-sub">Menunggu dicek admin</div></div>
          <div class="stat-card" style="--al:rgba(39,174,114,.16)"><span class="stat-icon">✅</span><div class="stat-val"><?= (int)$stat_aktif['total'] ?></div><div class="stat-lbl">Sewa Aktif</div><div class="stat-sub">Sudah disetujui admin</div></div>
          <div class="stat-card" style="--al:rgba(41,128,185,.15)"><span class="stat-icon">🏁</span><div class="stat-val"><?= (int)$stat_selesai['total'] ?></div><div class="stat-lbl">Selesai</div><div class="stat-sub">Transaksi selesai/terlambat</div></div>
        </div>

        <div class="card">
          <div class="card-head"><div class="card-title">Katalog Alat Tersedia</div><a href="katalog.php" class="btn btn-ghost" style="padding:5px 10px">Lihat semua</a></div>
          <div style="padding:18px">
            <?php if (mysqli_num_rows($alat_ready)===0): ?>
              <div class="empty"><div class="empty-icon">⛺</div><div class="empty-text">Belum ada alat tersedia.</div></div>
            <?php else: ?>
              <div class="catalog-grid">
              <?php while($a=mysqli_fetch_assoc($alat_ready)): ?>
                <div class="catalog-card">
                  <div class="catalog-title"><?= e($a['nama_alat']) ?></div>
                  <div class="catalog-meta"><?= e($a['nama_kategori']) ?> • Stok <?= (int)$a['stok_tersedia'] ?></div>
                  <div class="catalog-price"><?= rupiah((int)$a['harga_per_hari']) ?> / hari</div>
                </div>
              <?php endwhile; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="card">
          <div class="card-head"><div class="card-title">Riwayat Terbaru</div><a href="riwayat_saya.php" class="btn btn-ghost" style="padding:5px 10px">Lihat riwayat</a></div>
          <?php if (!$riwayat || mysqli_num_rows($riwayat)===0): ?>
            <div class="empty"><div class="empty-icon">📋</div><div class="empty-text">Belum ada pengajuan sewa.<br>Klik <strong>Sewa Alat</strong> untuk mulai menyewa.</div></div>
          <?php else: ?>
            <div class="tbl-wrap"><table><thead><tr><th>#ID</th><th>Alat</th><th>Tanggal</th><th>Status</th><th>Total</th><th>Aksi</th></tr></thead><tbody>
            <?php while($r=mysqli_fetch_assoc($riwayat)): ?>
              <tr><td>#<?= (int)$r['id_transaksi'] ?></td><td><?= e($r['alat_list']) ?></td><td><?= date('d M Y', strtotime($r['tgl_sewa'])) ?> - <?= date('d M Y', strtotime($r['tgl_kembali_rencana'])) ?></td><td><span class="pill <?= $status_pill[$r['status']]??'p-gold' ?>"><span class="dot"></span><?= e($r['status']) ?></span></td><td style="color:var(--gold)"><?= rupiah((int)$r['total_bayar']) ?></td><td><a href="detail_sewa.php?id=<?= (int)$r['id_transaksi'] ?>" class="btn btn-ghost" style="padding:5px 10px">Detail</a></td></tr>
            <?php endwhile; ?>
            </tbody></table></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    </div>
    </body></html>
    <?php mysqli_close($conn); exit;
}

// ============================================================
// DASHBOARD ADMIN
// ============================================================
$stat_kategori   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS n FROM kategori"));
$stat_alat       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total, COALESCE(SUM(stok_tersedia),0) AS tersedia FROM alat"));
$stat_pelanggan  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM pelanggan"));
$stat_pending    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi_sewa WHERE status='Menunggu Konfirmasi'"));
$stat_aktif      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total, COALESCE(SUM(total_bayar),0) AS nilai FROM transaksi_sewa WHERE status='Aktif'"));
$stat_terlambat  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM v_sewa_aktif WHERE hari_terlambat > 0"));
$stat_pendapatan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_bayar + denda),0) AS total FROM transaksi_sewa WHERE status IN ('Aktif','Selesai','Terlambat')"));
$stat_servis     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM riwayat_servis WHERE status='Dalam Servis'"));
$stat_user       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE aktif=1"));

$q_pending    = mysqli_query($conn, "SELECT t.*,p.nama AS nama_penyewa,p.no_hp,GROUP_CONCAT(a.nama_alat SEPARATOR ', ') AS alat_list FROM transaksi_sewa t JOIN pelanggan p ON t.id_pelanggan=p.id_pelanggan JOIN detail_sewa ds ON t.id_transaksi=ds.id_transaksi JOIN alat a ON ds.id_alat=a.id_alat WHERE t.status='Menunggu Konfirmasi' GROUP BY t.id_transaksi ORDER BY t.created_at ASC LIMIT 10");
$q_aktif      = mysqli_query($conn, "SELECT * FROM v_sewa_aktif ORDER BY hari_terlambat DESC, tgl_kembali_rencana ASC LIMIT 10");
$q_inventaris = mysqli_query($conn, "SELECT * FROM v_inventaris ORDER BY FIELD(status_alat,'Servis','Habis','Sebagian Disewa','Tersedia'), kategori, nama_alat LIMIT 20");
$q_pendapatan = mysqli_query($conn, "SELECT * FROM v_pendapatan_kategori");
$status_pill = ['Menunggu Konfirmasi'=>'p-yellow','Aktif'=>'p-green','Selesai'=>'p-blue','Terlambat'=>'p-red','Dibatalkan'=>'p-gold'];
?>
<?php puncak_head('Dashboard Admin') ?>
</head>
<body>
<div class="layout">
<?php puncak_sidebar('dashboard') ?>
<div class="main">
  <div class="topbar">
    <div class="page-title">Dashboard Admin</div>
    <div class="topbar-right">
      <?php if ((int)$stat_pending['total'] > 0): ?><a href="sewa.php?status=Menunggu Konfirmasi" class="badge-late" style="text-decoration:none;color:#f1c40f;border-color:rgba(212,160,23,.2);background:rgba(212,160,23,.09)">⏳ <?= (int)$stat_pending['total'] ?> menunggu konfirmasi</a><?php endif; ?>
      <?php if ((int)$stat_terlambat['total'] > 0): ?><div class="badge-late">⚠ <?= (int)$stat_terlambat['total'] ?> transaksi terlambat</div><?php endif; ?>
      <div class="date-chip"><?= date('d F Y') ?></div>
    </div>
  </div>

  <div class="content">
    <?php if (isset($_GET['forbidden'])): ?><div class="alert alert-warning">⚠ Menu tersebut hanya bisa diakses oleh Admin.</div><?php endif; ?>
    <div class="stats-grid">
      <div class="stat-card" style="--al:rgba(201,168,76,.18)"><span class="stat-icon">⛺</span><div class="stat-val"><?= (int)$stat_alat['total'] ?></div><div class="stat-lbl">Jenis Alat</div><div class="stat-sub"><?= (int)$stat_alat['tersedia'] ?> unit tersedia</div></div>
      <div class="stat-card"><span class="stat-icon">🧗</span><div class="stat-val"><?= (int)$stat_pelanggan['total'] ?></div><div class="stat-lbl">Pelanggan</div><div class="stat-sub">Total pelanggan terdaftar</div></div>
      <div class="stat-card" style="--al:rgba(212,160,23,.16)"><span class="stat-icon">⏳</span><div class="stat-val"><?= (int)$stat_pending['total'] ?></div><div class="stat-lbl">Menunggu Konfirmasi</div><div class="stat-sub">Pengajuan dari pelanggan</div></div>
      <div class="stat-card" style="--al:rgba(39,174,114,.15)"><span class="stat-icon">📋</span><div class="stat-val"><?= (int)$stat_aktif['total'] ?></div><div class="stat-lbl">Sewa Aktif</div><div class="stat-sub"><?= rupiah((int)$stat_aktif['nilai']) ?></div></div>
      <div class="stat-card" style="--al:rgba(192,57,43,.16)"><span class="stat-icon">⏰</span><div class="stat-val" <?= (int)$stat_terlambat['total']>0?'style="color:#e05252"':'' ?>><?= (int)$stat_terlambat['total'] ?></div><div class="stat-lbl">Terlambat</div><div class="stat-sub">Perlu tindak lanjut</div></div>
      <div class="stat-card" style="--al:rgba(212,160,23,.16)"><span class="stat-icon">🔩</span><div class="stat-val"><?= (int)$stat_servis['total'] ?></div><div class="stat-lbl">Dalam Servis</div><div class="stat-sub">Alat tidak siap disewa</div></div>
      <div class="stat-card" style="--al:rgba(41,128,185,.15)"><span class="stat-icon">👥</span><div class="stat-val"><?= (int)$stat_user['total'] ?></div><div class="stat-lbl">User Aktif</div><div class="stat-sub">Admin & pelanggan</div></div>
      <div class="stat-card" style="--al:rgba(201,168,76,.18)"><span class="stat-icon">💰</span><div class="stat-val sm"><?= rupiah((int)$stat_pendapatan['total']) ?></div><div class="stat-lbl">Total Pendapatan</div><div class="stat-sub">Sewa + denda</div></div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title">Pengajuan Sewa Menunggu Konfirmasi</div><a href="sewa.php?status=Menunggu Konfirmasi" class="btn btn-ghost" style="padding:5px 10px">Kelola</a></div>
      <?php if (mysqli_num_rows($q_pending)===0): ?><div class="empty"><div class="empty-icon">⏳</div><div class="empty-text">Tidak ada pengajuan sewa baru dari pelanggan.</div></div>
      <?php else: ?><div class="tbl-wrap"><table><thead><tr><th>#ID</th><th>Pelanggan</th><th>Alat</th><th>Tanggal</th><th>Total</th><th>Status</th></tr></thead><tbody>
        <?php while($p=mysqli_fetch_assoc($q_pending)): ?><tr><td>#<?= (int)$p['id_transaksi'] ?></td><td><div style="font-weight:500;color:#e8e0d5"><?= e($p['nama_penyewa']) ?></div><div style="font-size:11px;color:var(--muted)"><?= e($p['no_hp']) ?></div></td><td><?= e($p['alat_list']) ?></td><td><?= date('d M Y',strtotime($p['tgl_sewa'])) ?> - <?= date('d M Y',strtotime($p['tgl_kembali_rencana'])) ?></td><td style="color:var(--gold)"><?= rupiah((int)$p['total_bayar']) ?></td><td><span class="pill p-yellow"><span class="dot"></span>Menunggu Konfirmasi</span></td></tr><?php endwhile; ?>
      </tbody></table></div><?php endif; ?>
    </div>

    <div class="grid2">
      <div class="card">
        <div class="card-head"><div class="card-title">Transaksi Sewa Aktif</div><div class="card-count"><?= mysqli_num_rows($q_aktif) ?> transaksi</div></div>
        <?php if (mysqli_num_rows($q_aktif) === 0): ?><div class="empty"><div class="empty-icon">📋</div><div class="empty-text">Belum ada transaksi sewa aktif.</div></div>
        <?php else: ?><div class="tbl-wrap"><table><thead><tr><th>Penyewa</th><th>Alat</th><th>Tgl Sewa</th><th>Kembali</th><th>Status</th><th>Subtotal</th></tr></thead><tbody>
          <?php while ($r = mysqli_fetch_assoc($q_aktif)): $tl=(int)$r['hari_terlambat']; ?>
          <tr><td><div style="font-weight:500;color:#e8e0d5"><?= e($r['nama_penyewa']) ?></div><div style="font-size:11px;color:var(--muted)"><?= e($r['no_hp']) ?></div></td><td><div><?= e($r['nama_alat']) ?></div><div style="font-size:11px;color:var(--muted)"><?= e($r['kategori']) ?></div></td><td style="color:var(--muted)"><?= date('d M Y', strtotime($r['tgl_sewa'])) ?></td><td><?= date('d M Y', strtotime($r['tgl_kembali_rencana'])) ?></td><td><?php if ($tl>0): ?><span class="pill p-red"><span class="dot"></span>Terlambat <?= $tl ?>h</span><?php elseif ($tl===0): ?><span class="pill p-yellow"><span class="dot"></span>Hari ini</span><?php else: ?><span class="pill p-green"><span class="dot"></span>Aktif</span><?php endif; ?></td><td style="font-weight:500;color:var(--gold)"><?= rupiah((int)$r['subtotal']) ?></td></tr>
          <?php endwhile; ?>
        </tbody></table></div><?php endif; ?>
      </div>

      <div class="card">
        <div class="card-head"><div class="card-title">Pendapatan / Kategori</div></div>
        <?php $rows_p=[]; $max_p=1; while ($p=mysqli_fetch_assoc($q_pendapatan)) { $rows_p[]=$p; $max_p=max($max_p,(int)$p['total_pendapatan']); } ?>
        <?php if (empty($rows_p)): ?><div class="empty"><div class="empty-icon">📊</div><div class="empty-text">Belum ada data pendapatan.</div></div>
        <?php else: ?><div class="pend-list"><?php foreach($rows_p as $p): $pct=round((int)$p['total_pendapatan']/$max_p*100); ?><div><div class="pend-row"><div class="pend-name"><?= e($p['nama_kategori']) ?></div><div class="pend-val"><?= rupiah((int)$p['total_pendapatan']) ?></div></div><div class="bar-track"><div class="bar-fill" style="width:<?= $pct ?>%"></div></div></div><?php endforeach; ?></div><?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title">Status Inventaris Terbaru</div><a href="alat.php" class="btn btn-ghost" style="padding:5px 10px">Lihat semua</a></div>
      <?php if (mysqli_num_rows($q_inventaris) === 0): ?><div class="empty"><div class="empty-icon">📦</div><div class="empty-text">Belum ada alat dalam inventaris.</div></div>
      <?php else: ?><div class="tbl-wrap"><table><thead><tr><th>#</th><th>Nama Alat</th><th>Kategori</th><th>Harga/Hari</th><th>Stok</th><th>Disewa</th><th>Kondisi</th><th>Status</th></tr></thead><tbody>
        <?php $no=1; while($inv=mysqli_fetch_assoc($q_inventaris)): $kc=['Baik'=>'p-green','Cukup'=>'p-yellow','Rusak'=>'p-red'][$inv['kondisi']] ?? 'p-gold'; $sc=['Tersedia'=>'p-green','Sebagian Disewa'=>'p-gold','Habis'=>'p-red','Servis'=>'p-yellow'][$inv['status_alat']] ?? 'p-blue'; ?>
        <tr><td style="color:var(--muted)"><?= $no++ ?></td><td style="font-weight:500;color:#e8e0d5"><?= e($inv['nama_alat']) ?></td><td style="color:var(--muted)"><?= e($inv['kategori']) ?></td><td style="color:var(--gold)"><?= rupiah((int)$inv['harga_per_hari']) ?></td><td><?= (int)$inv['stok_tersedia'] ?> / <?= (int)$inv['stok_total'] ?></td><td><?= (int)$inv['stok_disewa']>0 ? '<span class="pill p-blue">'.(int)$inv['stok_disewa'].' unit</span>' : '<span style="color:var(--muted);font-size:12px">—</span>' ?></td><td><span class="pill <?= $kc ?>"><span class="dot"></span><?= e($inv['kondisi']) ?></span></td><td><span class="pill <?= $sc ?>"><span class="dot"></span><?= e($inv['status_alat']) ?></span></td></tr>
        <?php endwhile; ?>
      </tbody></table></div><?php endif; ?>
    </div>
  </div>
</div>
</div>
</body></html>
<?php mysqli_close($conn); ?>
