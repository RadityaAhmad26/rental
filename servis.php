<?php
require_once 'auth.php';
require_admin();
require_once 'koneksi.php';
require_once 'includes/layout.php';

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='tambah') {
    $id_alat   = (int)$_POST['id_alat'];
    $tgl_masuk = $_POST['tgl_masuk'];
    $ket       = trim($_POST['keterangan'] ?? '');
    $biaya     = (int)$_POST['biaya'];
    if ($id_alat<=0||!$tgl_masuk) { $err='Alat dan tanggal masuk wajib diisi.'; }
    else {
        $st = mysqli_prepare($conn,"INSERT INTO riwayat_servis (id_alat,tgl_masuk,keterangan,biaya) VALUES (?,?,?,?)");
        mysqli_stmt_bind_param($st,'issi',$id_alat,$tgl_masuk,$ket,$biaya);
        if (mysqli_stmt_execute($st)) {
            mysqli_query($conn,"UPDATE alat SET kondisi='Cukup' WHERE id_alat=$id_alat AND kondisi='Baik'");
            $msg='Alat berhasil dicatat dalam servis.';
        } else { $err=mysqli_error($conn); }
        mysqli_stmt_close($st);
    }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='selesai') {
    $id_servis  = (int)$_POST['id_servis'];
    $id_alat    = (int)$_POST['id_alat_selesai'];
    $tgl_selesai= $_POST['tgl_selesai'];
    $kondisi_baru = $_POST['kondisi_baru'] ?? 'Baik';
    if (!in_array($kondisi_baru, ['Baik','Cukup','Rusak'], true)) { $kondisi_baru = 'Baik'; }
    $st = mysqli_prepare($conn,"UPDATE riwayat_servis SET tgl_selesai=?,status='Selesai' WHERE id_servis=?");
    mysqli_stmt_bind_param($st,'si',$tgl_selesai,$id_servis);
    mysqli_stmt_execute($st); mysqli_stmt_close($st);
    $st2 = mysqli_prepare($conn, "UPDATE alat SET kondisi=? WHERE id_alat=?");
    mysqli_stmt_bind_param($st2, 'si', $kondisi_baru, $id_alat);
    mysqli_stmt_execute($st2);
    mysqli_stmt_close($st2);
    $msg='Servis selesai. Kondisi alat diperbarui.';
}

$alat_list = mysqli_query($conn,"SELECT a.id_alat,a.nama_alat,a.kondisi,k.nama_kategori FROM alat a JOIN kategori k ON a.id_kategori=k.id_kategori ORDER BY k.nama_kategori,a.nama_alat");

$filter = $_GET['status'] ?? 'Semua';
$where  = $filter==='Dalam Servis'?"WHERE rs.status='Dalam Servis'"
        :($filter==='Selesai'?"WHERE rs.status='Selesai'":"");

$data = mysqli_query($conn,"
    SELECT rs.*,a.nama_alat,k.nama_kategori
    FROM riwayat_servis rs JOIN alat a ON rs.id_alat=a.id_alat JOIN kategori k ON a.id_kategori=k.id_kategori
    $where ORDER BY rs.tgl_masuk DESC
");
?>
<?php puncak_head('Riwayat Servis') ?>
</head>
<body>
<div class="layout">
<?php puncak_sidebar('servis') ?>
<div class="main">
  <div class="topbar">
    <div class="page-title">Riwayat Servis Alat</div>
    <div class="topbar-right">
      <div class="date-chip"><?= date('d F Y') ?></div>
      <button class="btn btn-gold" onclick="openModal('modal-tambah')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Masukkan ke Servis
      </button>
    </div>
  </div>

  <div class="content">
    <?php if ($msg): ?><div class="alert alert-success"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="9 12 11 14 15 10"/></svg><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/></svg><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div style="display:flex;align-items:center;gap:8px;margin-bottom:16px">
      <?php foreach(['Semua','Dalam Servis','Selesai'] as $s): ?>
      <a href="?status=<?= urlencode($s) ?>" class="ftab <?= $filter===$s?'on':'' ?>"
        style="padding:6px 14px;border-radius:99px;font-size:12px;font-weight:500;text-decoration:none;border:1px solid var(--border);color:var(--muted);transition:all .15s;<?= $filter===$s?'background:rgba(201,168,76,.1);border-color:rgba(201,168,76,.3);color:var(--gold)':'' ?>"
      ><?= $s ?></a>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="card-head">
        <div class="card-title">Daftar Servis</div>
        <div class="card-count"><?= mysqli_num_rows($data) ?> catatan</div>
      </div>
      <?php if (mysqli_num_rows($data)===0): ?>
      <div class="empty"><div class="empty-icon">🔩</div><div class="empty-text">Tidak ada catatan servis <?= $filter==='Semua'?'':'dengan status '.strtolower($filter) ?>.</div></div>
      <?php else: ?>
      <div class="tbl-wrap"><table>
        <thead><tr><th>#</th><th>Alat</th><th>Kategori</th><th>Tgl Masuk</th><th>Tgl Selesai</th><th>Keterangan</th><th>Biaya</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php $no=1; while($r=mysqli_fetch_assoc($data)): ?>
          <tr>
            <td style="color:var(--muted)"><?= $no++ ?></td>
            <td style="font-weight:500;color:#e8e0d5"><?= htmlspecialchars($r['nama_alat']) ?></td>
            <td style="color:var(--muted)"><?= htmlspecialchars($r['nama_kategori']) ?></td>
            <td><?= date('d M Y',strtotime($r['tgl_masuk'])) ?></td>
            <td style="color:var(--muted)"><?= $r['tgl_selesai']?date('d M Y',strtotime($r['tgl_selesai'])):'—' ?></td>
            <td style="max-width:200px;white-space:normal;font-size:12.5px;color:var(--muted)"><?= htmlspecialchars($r['keterangan']??'—') ?></td>
            <td><?= $r['biaya']>0?rupiah((int)$r['biaya']):'—' ?></td>
            <td>
              <?php if($r['status']==='Dalam Servis'): ?>
                <span class="pill p-yellow"><span class="dot"></span>Dalam Servis</span>
              <?php else: ?>
                <span class="pill p-green"><span class="dot"></span>Selesai</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if($r['status']==='Dalam Servis'): ?>
              <button class="btn btn-gold" style="padding:5px 10px;font-size:12px"
                onclick="openSelesai(<?= $r['id_servis'] ?>,<?= $r['id_alat'] ?>)">
                ✓ Selesai
              </button>
              <?php else: ?>
              <span style="color:var(--muted);font-size:12px">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table></div>
      <?php endif; ?>
    </div>
  </div>
</div>
</div>

<!-- Modal Tambah Servis -->
<div class="overlay" id="modal-tambah">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title">Masukkan Alat ke Servis</div>
      <button class="modal-close" onclick="closeModal('modal-tambah')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="aksi" value="tambah">
      <div class="form-body">
        <div class="form-grid" style="margin-bottom:16px">
          <div class="field form-full">
            <label>Pilih Alat *</label>
            <select name="id_alat" required>
              <option value="">-- Pilih Alat --</option>
              <?php mysqli_data_seek($alat_list,0); while($a=mysqli_fetch_assoc($alat_list)): ?>
              <option value="<?= $a['id_alat'] ?>"><?= htmlspecialchars($a['nama_alat']) ?> (<?= $a['nama_kategori'] ?>) — kondisi: <?= $a['kondisi'] ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="field">
            <label>Tanggal Masuk *</label>
            <input type="date" name="tgl_masuk" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="field">
            <label>Biaya Servis (Rp)</label>
            <input type="number" name="biaya" value="0" min="0">
          </div>
          <div class="field form-full">
            <label>Keterangan Kerusakan</label>
            <textarea name="keterangan" placeholder="Jelaskan kerusakan atau perawatan yang diperlukan..."></textarea>
          </div>
        </div>
      </div>
      <div class="form-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modal-tambah')">Batal</button>
        <button type="submit" class="btn btn-gold">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Selesai Servis -->
<div class="overlay" id="modal-selesai">
  <div class="modal" style="max-width:420px">
    <div class="modal-head">
      <div class="modal-title">Selesaikan Servis</div>
      <button class="modal-close" onclick="closeModal('modal-selesai')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="aksi" value="selesai">
      <input type="hidden" name="id_servis" id="s-id">
      <input type="hidden" name="id_alat_selesai" id="s-alat">
      <div class="form-body">
        <div style="display:flex;flex-direction:column;gap:16px">
          <div class="field">
            <label>Tanggal Selesai *</label>
            <input type="date" name="tgl_selesai" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="field">
            <label>Kondisi Alat Setelah Servis</label>
            <select name="kondisi_baru">
              <option value="Baik">Baik</option>
              <option value="Cukup">Cukup</option>
              <option value="Rusak">Rusak (tidak dapat disewa)</option>
            </select>
          </div>
        </div>
      </div>
      <div class="form-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modal-selesai')">Batal</button>
        <button type="submit" class="btn btn-gold">Konfirmasi Selesai</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.overlay').forEach(o => o.addEventListener('click', e => { if(e.target===o) o.classList.remove('open'); }));
function openSelesai(idServis, idAlat) {
  document.getElementById('s-id').value   = idServis;
  document.getElementById('s-alat').value = idAlat;
  openModal('modal-selesai');
}
</script>
</body></html>
<?php mysqli_close($conn); ?>