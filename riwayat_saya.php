<?php
require_once 'auth.php';
require_pelanggan();
require_once 'koneksi.php';
require_once 'includes/layout.php';

$msg = $err = '';
$id_user = (int)$_SESSION['user_id'];
$pel = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM pelanggan WHERE id_user=$id_user LIMIT 1"));
$id_pel = $pel ? (int)$pel['id_pelanggan'] : 0;

if (isset($_GET['batal']) && $id_pel > 0) {
    $id = (int)$_GET['batal'];
    $cek = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM transaksi_sewa WHERE id_transaksi=$id AND id_pelanggan=$id_pel LIMIT 1"));
    if ($cek && $cek['status']==='Menunggu Konfirmasi') {
        mysqli_query($conn, "UPDATE transaksi_sewa SET status='Dibatalkan', updated_at=NOW() WHERE id_transaksi=$id AND id_pelanggan=$id_pel");
        $msg = 'Pengajuan sewa berhasil dibatalkan.';
    } else {
        $err = 'Hanya pengajuan yang masih menunggu konfirmasi yang bisa dibatalkan.';
    }
}

$status = $_GET['status'] ?? 'Semua';
$allowed = ['Semua','Menunggu Konfirmasi','Aktif','Selesai','Terlambat','Dibatalkan'];
if (!in_array($status,$allowed,true)) $status='Semua';
$where = $id_pel > 0 ? "WHERE t.id_pelanggan=$id_pel" : "WHERE 1=0";
if ($status !== 'Semua') {
    $safe = mysqli_real_escape_string($conn, $status);
    $where .= " AND t.status='$safe'";
}
$data = mysqli_query($conn, "SELECT t.*, GROUP_CONCAT(CONCAT(a.nama_alat,' (',ds.jumlah,' unit)') SEPARATOR ', ') AS alat_list FROM transaksi_sewa t JOIN detail_sewa ds ON t.id_transaksi=ds.id_transaksi JOIN alat a ON ds.id_alat=a.id_alat $where GROUP BY t.id_transaksi ORDER BY t.created_at DESC");
$status_pill = ['Menunggu Konfirmasi'=>'p-yellow','Aktif'=>'p-green','Selesai'=>'p-blue','Terlambat'=>'p-red','Dibatalkan'=>'p-gold'];
?>
<?php puncak_head('Riwayat Sewa Saya') ?>
</head>
<body>
<div class="layout">
<?php puncak_sidebar('riwayat') ?>
<div class="main">
  <div class="topbar"><div class="page-title">Riwayat Sewa Saya</div><div class="topbar-right"><a href="katalog.php" class="btn btn-gold">Sewa Alat Lagi</a><div class="date-chip"><?= date('d F Y') ?></div></div></div>
  <div class="content">
    <?php if ($msg): ?><div class="alert alert-success">✓ <?= e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">⚠ <?= e($err) ?></div><?php endif; ?>
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;gap:10px;flex-wrap:wrap">
      <div class="filter-tabs"><?php foreach($allowed as $s): ?><a href="?status=<?= urlencode($s) ?>" class="ftab <?= $status===$s?'on':'' ?>"><?= e($s) ?></a><?php endforeach; ?></div>
      <div style="font-size:12px;color:var(--muted)"><?= mysqli_num_rows($data) ?> transaksi ditemukan</div>
    </div>
    <div class="card">
      <?php if(mysqli_num_rows($data)===0): ?><div class="empty"><div class="empty-icon">📋</div><div class="empty-text">Belum ada riwayat sewa pada status ini.</div></div>
      <?php else: ?><div class="tbl-wrap"><table><thead><tr><th>#ID</th><th>Alat</th><th>Tgl Sewa</th><th>Rencana Kembali</th><th>Status</th><th>Total</th><th>Aksi</th></tr></thead><tbody>
      <?php while($r=mysqli_fetch_assoc($data)): ?>
        <tr>
          <td>#<?= (int)$r['id_transaksi'] ?></td>
          <td style="max-width:260px;white-space:normal"><?= e($r['alat_list']) ?></td>
          <td><?= date('d M Y',strtotime($r['tgl_sewa'])) ?></td>
          <td><?= date('d M Y',strtotime($r['tgl_kembali_rencana'])) ?></td>
          <td><span class="pill <?= $status_pill[$r['status']]??'p-gold' ?>"><span class="dot"></span><?= e($r['status']) ?></span></td>
          <td style="color:var(--gold)"><?= rupiah((int)$r['total_bayar']) ?><?php if((int)$r['denda']>0): ?><div style="font-size:11px;color:#c0392b">+ denda <?= rupiah((int)$r['denda']) ?></div><?php endif; ?></td>
          <td><div style="display:flex;gap:6px"><a href="detail_sewa.php?id=<?= (int)$r['id_transaksi'] ?>" class="btn btn-ghost" style="padding:5px 10px">Detail</a><?php if($r['status']==='Menunggu Konfirmasi'): ?><a href="?batal=<?= (int)$r['id_transaksi'] ?>&status=<?= urlencode($status) ?>" class="btn btn-red" style="padding:5px 10px" onclick="return confirm('Batalkan pengajuan ini?')">Batal</a><?php endif; ?></div></td>
        </tr>
      <?php endwhile; ?>
      </tbody></table></div><?php endif; ?>
    </div>
  </div>
</div>
</div>
</body></html>
<?php mysqli_close($conn); ?>
