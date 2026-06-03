<?php
require_once 'auth.php';
require_admin();
require_once 'koneksi.php';
require_once 'includes/layout.php';

$tgl_mulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tgl_selesai = $_GET['tgl_selesai'] ?? date('Y-m-d');
$status = $_GET['status'] ?? 'Semua';
$allowed_status = ['Semua','Menunggu Konfirmasi','Aktif','Selesai','Terlambat','Dibatalkan'];
if (!in_array($status, $allowed_status, true)) { $status = 'Semua'; }

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_mulai)) { $tgl_mulai = date('Y-m-01'); }
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_selesai)) { $tgl_selesai = date('Y-m-d'); }
$tgl_mulai_sql = mysqli_real_escape_string($conn, $tgl_mulai);
$tgl_selesai_sql = mysqli_real_escape_string($conn, $tgl_selesai);
$where = "WHERE t.tgl_sewa BETWEEN '$tgl_mulai_sql' AND '$tgl_selesai_sql'";
if ($status !== 'Semua') {
    $status_sql = mysqli_real_escape_string($conn, $status);
    $where .= " AND t.status='$status_sql'";
}

$sql = "SELECT t.*, p.nama AS nama_penyewa, p.no_hp,
               GROUP_CONCAT(CONCAT(a.nama_alat,' (',ds.jumlah,')') SEPARATOR ', ') AS alat_list
        FROM transaksi_sewa t
        JOIN pelanggan p ON t.id_pelanggan=p.id_pelanggan
        JOIN detail_sewa ds ON t.id_transaksi=ds.id_transaksi
        JOIN alat a ON ds.id_alat=a.id_alat
        $where
        GROUP BY t.id_transaksi
        ORDER BY t.tgl_sewa DESC, t.id_transaksi DESC";
$data = mysqli_query($conn, $sql);

$rows = [];
$total_bayar = $total_denda = 0;
$status_count = ['Menunggu Konfirmasi'=>0,'Aktif'=>0,'Selesai'=>0,'Terlambat'=>0,'Dibatalkan'=>0];
while ($r = mysqli_fetch_assoc($data)) {
    $rows[] = $r;
    $total_bayar += (int)$r['total_bayar'];
    $total_denda += (int)$r['denda'];
    if (isset($status_count[$r['status']])) $status_count[$r['status']]++;
}
?>
<?php puncak_head('Laporan') ?>
</head>
<body>
<div class="layout">
<?php puncak_sidebar('laporan') ?>
<div class="main">
  <div class="topbar">
    <div class="page-title">Laporan Transaksi</div>
    <div class="topbar-right"><div class="date-chip"><?= date('d F Y') ?></div></div>
  </div>
  <div class="content">
    <div class="card">
      <div class="card-head"><div class="card-title">Filter Laporan</div></div>
      <form method="GET" class="form-body">
        <div class="form-grid-3">
          <div class="field"><label>Tanggal Mulai</label><input type="date" name="tgl_mulai" value="<?= e($tgl_mulai) ?>"></div>
          <div class="field"><label>Tanggal Selesai</label><input type="date" name="tgl_selesai" value="<?= e($tgl_selesai) ?>"></div>
          <div class="field"><label>Status</label><select name="status"><?php foreach($allowed_status as $s): ?><option value="<?= e($s) ?>" <?= $status===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
        </div>
        <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-gold">Tampilkan</button><a class="btn btn-ghost" href="laporan.php">Reset</a></div>
      </form>
    </div>

    <div class="stats-grid">
      <div class="stat-card"><span class="stat-icon">📄</span><div class="stat-val"><?= count($rows) ?></div><div class="stat-lbl">Total Transaksi</div><div class="stat-sub">Dalam periode filter</div></div>
      <div class="stat-card" style="--al:rgba(201,168,76,.18)"><span class="stat-icon">💰</span><div class="stat-val sm"><?= rupiah($total_bayar) ?></div><div class="stat-lbl">Total Sewa</div><div class="stat-sub">Belum termasuk denda</div></div>
      <div class="stat-card" style="--al:rgba(192,57,43,.16)"><span class="stat-icon">⚠</span><div class="stat-val sm"><?= rupiah($total_denda) ?></div><div class="stat-lbl">Total Denda</div><div class="stat-sub">Denda keterlambatan</div></div>
      <div class="stat-card" style="--al:rgba(39,174,114,.15)"><span class="stat-icon">✅</span><div class="stat-val sm"><?= rupiah($total_bayar + $total_denda) ?></div><div class="stat-lbl">Total Pendapatan</div><div class="stat-sub">Sewa + denda</div></div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title">Rekap Status</div></div>
      <div class="tbl-wrap"><table><thead><tr><th>Menunggu Konfirmasi</th><th>Aktif</th><th>Selesai</th><th>Terlambat</th><th>Dibatalkan</th></tr></thead><tbody><tr><td><?= $status_count['Menunggu Konfirmasi'] ?></td><td><?= $status_count['Aktif'] ?></td><td><?= $status_count['Selesai'] ?></td><td><?= $status_count['Terlambat'] ?></td><td><?= $status_count['Dibatalkan'] ?></td></tr></tbody></table></div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title">Detail Transaksi</div><div class="card-count"><?= count($rows) ?> data</div></div>
      <?php if (empty($rows)): ?>
        <div class="empty"><div class="empty-icon">📋</div><div class="empty-text">Tidak ada transaksi pada filter ini.</div></div>
      <?php else: ?>
      <div class="tbl-wrap"><table>
        <thead><tr><th>ID</th><th>Penyewa</th><th>Alat</th><th>Tgl Sewa</th><th>Rencana Kembali</th><th>Status</th><th>Sewa</th><th>Denda</th><th>Total</th></tr></thead>
        <tbody>
        <?php foreach($rows as $r): $pill=['Menunggu Konfirmasi'=>'p-yellow','Aktif'=>'p-green','Selesai'=>'p-blue','Terlambat'=>'p-red','Dibatalkan'=>'p-gold'][$r['status']] ?? 'p-gold'; ?>
        <tr>
          <td>#<?= (int)$r['id_transaksi'] ?></td>
          <td><div style="font-weight:500;color:#e8e0d5"><?= e($r['nama_penyewa']) ?></div><div style="font-size:11px;color:var(--muted)"><?= e($r['no_hp']) ?></div></td>
          <td style="white-space:normal;min-width:220px"><?= e($r['alat_list']) ?></td>
          <td><?= date('d M Y', strtotime($r['tgl_sewa'])) ?></td>
          <td><?= date('d M Y', strtotime($r['tgl_kembali_rencana'])) ?></td>
          <td><span class="pill <?= $pill ?>"><span class="dot"></span><?= e($r['status']) ?></span></td>
          <td><?= rupiah((int)$r['total_bayar']) ?></td>
          <td><?= rupiah((int)$r['denda']) ?></td>
          <td style="color:var(--gold);font-weight:500"><?= rupiah((int)$r['total_bayar'] + (int)$r['denda']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php endif; ?>
    </div>
  </div>
</div>
</div>
</body></html>
<?php mysqli_close($conn); ?>
