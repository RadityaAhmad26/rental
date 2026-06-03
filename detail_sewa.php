<?php
require_once 'auth.php';
require_login();
require_once 'koneksi.php';
require_once 'includes/layout.php';

$id = (int)($_GET['id'] ?? 0);
$back = is_admin() ? 'sewa.php' : 'riwayat_saya.php';
if ($id <= 0) { header('Location: '.$back); exit; }

$trans = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT t.*,p.nama,p.no_hp,p.email,p.no_ktp,p.alamat,p.id_user
    FROM transaksi_sewa t JOIN pelanggan p ON t.id_pelanggan=p.id_pelanggan
    WHERE t.id_transaksi=$id
"));
if (!$trans) { header('Location: '.$back); exit; }
if (is_pelanggan() && (int)$trans['id_user'] !== (int)$_SESSION['user_id']) {
    header('Location: riwayat_saya.php?forbidden=1'); exit;
}

$details = mysqli_query($conn,"
    SELECT ds.*, (ds.jumlah * ds.harga_saat_sewa) AS subtotal, a.nama_alat,k.nama_kategori
    FROM detail_sewa ds JOIN alat a ON ds.id_alat=a.id_alat JOIN kategori k ON a.id_kategori=k.id_kategori
    WHERE ds.id_transaksi=$id
");

$status_pill = ['Menunggu Konfirmasi'=>'p-yellow','Aktif'=>'p-green','Selesai'=>'p-blue','Terlambat'=>'p-red','Dibatalkan'=>'p-gold'];
$durasi = max(1,(int)((strtotime($trans['tgl_kembali_rencana'])-strtotime($trans['tgl_sewa']))/86400));
$active = is_admin() ? 'sewa' : 'riwayat';
?>
<?php puncak_head("Detail Transaksi #$id") ?>
</head>
<body>
<div class="layout">
<?php puncak_sidebar($active) ?>
<div class="main">
  <div class="topbar">
    <div class="page-title">Detail Transaksi #<?= $id ?></div>
    <div class="topbar-right">
      <a href="<?= $back ?>" class="btn btn-ghost">← Kembali</a>
      <span class="pill <?= $status_pill[$trans['status']]??'p-gold' ?>" style="font-size:12px;padding:5px 12px"><span class="dot"></span><?= e($trans['status']) ?></span>
    </div>
  </div>

  <div class="content">
    <?php if ($trans['status']==='Menunggu Konfirmasi'): ?><div class="alert alert-warning">Transaksi ini masih menunggu konfirmasi admin. Stok belum dikurangi sampai admin menyetujui.</div><?php endif; ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px">
      <div class="card" style="margin-bottom:0">
        <div class="card-head"><div class="card-title">Data Penyewa</div></div>
        <div style="padding:20px;display:flex;flex-direction:column;gap:12px">
          <?php $rows=[['👤 Nama',$trans['nama']],['📱 No. HP',$trans['no_hp']],['📧 Email',$trans['email'] ?: '—'],['🪪 No. KTP',$trans['no_ktp'] ?: '—'],['🏠 Alamat',$trans['alamat'] ?: '—']]; foreach($rows as [$lbl,$val]): ?>
          <div style="display:flex;gap:10px;font-size:13px"><span style="color:var(--muted);min-width:120px"><?= $lbl ?></span><span style="color:#e8e0d5"><?= e($val) ?></span></div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="card" style="margin-bottom:0">
        <div class="card-head"><div class="card-title">Info Transaksi</div></div>
        <div style="padding:20px;display:flex;flex-direction:column;gap:12px">
          <?php $rows2=[['📅 Tgl Sewa',date('d F Y',strtotime($trans['tgl_sewa']))],['📅 Rencana Kembali',date('d F Y',strtotime($trans['tgl_kembali_rencana']))],['⏱ Durasi',"$durasi hari"],['📅 Aktual Kembali',$trans['tgl_kembali_aktual']?date('d F Y',strtotime($trans['tgl_kembali_aktual'])):'—'],['💰 Total Bayar',rupiah((int)$trans['total_bayar'])],['⚠ Denda',(int)$trans['denda']>0?rupiah((int)$trans['denda']):'—'],['📝 Catatan',$trans['catatan'] ?: '—']]; foreach($rows2 as [$lbl,$val]): ?>
          <div style="display:flex;gap:10px;font-size:13px"><span style="color:var(--muted);min-width:140px"><?= $lbl ?></span><span style="color:#e8e0d5"><?= e($val) ?></span></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title">Alat yang Disewa</div></div>
      <div class="tbl-wrap"><table>
        <thead><tr><th>#</th><th>Nama Alat</th><th>Kategori</th><th>Harga/Hari</th><th>Jumlah</th><th>Subtotal/Hari</th><th>Total (<?= $durasi ?> hari)</th></tr></thead>
        <tbody>
        <?php $no=1; while($d=mysqli_fetch_assoc($details)): $ttl=(int)$d['subtotal']*$durasi; ?>
          <tr><td style="color:var(--muted)"><?= $no++ ?></td><td style="font-weight:500;color:#e8e0d5"><?= e($d['nama_alat']) ?></td><td style="color:var(--muted)"><?= e($d['nama_kategori']) ?></td><td><?= rupiah((int)$d['harga_saat_sewa']) ?></td><td><?= (int)$d['jumlah'] ?> unit</td><td><?= rupiah((int)$d['subtotal']) ?></td><td style="font-weight:500;color:var(--gold)"><?= rupiah((int)$ttl) ?></td></tr>
        <?php endwhile; ?>
        <tr><td colspan="6" style="text-align:right;padding-right:20px;font-weight:500;color:var(--muted)">Total Keseluruhan</td><td style="font-weight:600;color:var(--gold2);font-size:15px"><?= rupiah((int)$trans['total_bayar']) ?></td></tr>
        <?php if((int)$trans['denda']>0): ?><tr><td colspan="6" style="text-align:right;padding-right:20px;font-weight:500;color:var(--muted)">Denda Keterlambatan</td><td style="font-weight:600;color:#c0392b"><?= rupiah((int)$trans['denda']) ?></td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</div>
</div>
</body></html>
<?php mysqli_close($conn); ?>
