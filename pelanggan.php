<?php
require_once 'auth.php';
require_admin();
require_once 'koneksi.php';
require_once 'includes/layout.php';

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi   = $_POST['aksi']  ?? '';
    $nama   = trim($_POST['nama']   ?? '');
    $hp     = trim($_POST['no_hp']  ?? '');
    $email  = trim($_POST['email']  ?? '');
    $ktp    = trim($_POST['no_ktp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($aksi === 'tambah') {
        if ($nama===''||$hp==='') { $err='Nama dan No. HP wajib diisi.'; }
        else {
            $st = mysqli_prepare($conn,"INSERT INTO pelanggan (nama,no_hp,email,no_ktp,alamat) VALUES (?,?,?,?,?)");
            $ktp_val = $ktp===''?null:$ktp; $email_val=$email===''?null:$email;
            mysqli_stmt_bind_param($st,'sssss',$nama,$hp,$email_val,$ktp_val,$alamat);
            mysqli_stmt_execute($st) ? $msg="Pelanggan \"$nama\" berhasil ditambahkan." : $err=mysqli_error($conn);
            mysqli_stmt_close($st);
        }
    }
    if ($aksi === 'edit') {
        $id = (int)$_POST['id_pelanggan'];
        if ($nama===''||$hp==='') { $err='Nama dan No. HP wajib diisi.'; }
        else {
            $ktp_val=$ktp===''?null:$ktp; $email_val=$email===''?null:$email;
            $st = mysqli_prepare($conn,"UPDATE pelanggan SET nama=?,no_hp=?,email=?,no_ktp=?,alamat=? WHERE id_pelanggan=?");
            mysqli_stmt_bind_param($st,'sssssi',$nama,$hp,$email_val,$ktp_val,$alamat,$id);
            mysqli_stmt_execute($st) ? $msg='Data pelanggan berhasil diperbarui.' : $err=mysqli_error($conn);
            mysqli_stmt_close($st);
        }
    }
}

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $cek = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) AS n FROM transaksi_sewa WHERE id_pelanggan=$id"));
    if ((int)$cek['n']>0) { $err='Pelanggan tidak bisa dihapus karena memiliki riwayat transaksi.'; }
    else { mysqli_query($conn,"DELETE FROM pelanggan WHERE id_pelanggan=$id"); $msg='Pelanggan berhasil dihapus.'; }
}

$search = trim($_GET['q'] ?? '');
$where  = $search ? "WHERE nama LIKE '%".mysqli_real_escape_string($conn,$search)."%' OR no_hp LIKE '%".mysqli_real_escape_string($conn,$search)."%'" : '';
$data = mysqli_query($conn,"SELECT p.*,(SELECT COUNT(*) FROM transaksi_sewa t WHERE t.id_pelanggan=p.id_pelanggan) AS total_transaksi FROM pelanggan p $where ORDER BY p.nama");
?>
<?php puncak_head('Pelanggan') ?>
</head>
<body>
<div class="layout">
<?php puncak_sidebar('pelanggan') ?>
<div class="main">
  <div class="topbar">
    <div class="page-title">Data Pelanggan</div>
    <div class="topbar-right">
      <form method="GET" style="display:flex;gap:8px">
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama / no. HP..."
          style="background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:7px 14px;color:var(--text);font-size:13px;outline:none;width:220px">
        <button type="submit" class="btn btn-ghost">Cari</button>
        <?php if($search): ?><a href="pelanggan.php" class="btn btn-ghost">Reset</a><?php endif; ?>
      </form>
      <button class="btn btn-gold" onclick="openModal('modal-tambah')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Tambah Pelanggan
      </button>
    </div>
  </div>

  <div class="content">
    <?php if ($msg): ?><div class="alert alert-success"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="9 12 11 14 15 10"/></svg><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/></svg><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div class="card">
      <div class="card-head">
        <div class="card-title">Daftar Pelanggan <?= $search?"<span style='font-size:12px;color:var(--muted)'>— hasil pencarian \"".htmlspecialchars($search)."\"</span>":'' ?></div>
        <div class="card-count"><?= mysqli_num_rows($data) ?> pelanggan</div>
      </div>
      <?php if (mysqli_num_rows($data)===0): ?>
      <div class="empty"><div class="empty-icon">👥</div><div class="empty-text"><?= $search?'Tidak ada pelanggan yang cocok.':'Belum ada pelanggan terdaftar.' ?></div></div>
      <?php else: ?>
      <div class="tbl-wrap"><table>
        <thead><tr><th>#</th><th>Nama</th><th>No. HP</th><th>Email</th><th>No. KTP</th><th>Total Transaksi</th><th>Terdaftar</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php $no=1; while($r=mysqli_fetch_assoc($data)): ?>
          <tr>
            <td style="color:var(--muted)"><?= $no++ ?></td>
            <td style="font-weight:500;color:#e8e0d5"><?= htmlspecialchars($r['nama']) ?></td>
            <td><?= htmlspecialchars($r['no_hp']) ?></td>
            <td style="color:var(--muted)"><?= htmlspecialchars($r['email'] ?? '—') ?></td>
            <td style="color:var(--muted);font-size:12px"><?= htmlspecialchars($r['no_ktp'] ?? '—') ?></td>
            <td><span class="pill p-blue"><?= $r['total_transaksi'] ?> transaksi</span></td>
            <td style="color:var(--muted)"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
            <td>
              <div style="display:flex;gap:6px">
                <button class="btn btn-blue" style="padding:5px 10px" onclick="editPelanggan(<?= htmlspecialchars(json_encode($r)) ?>)">
                  <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </button>
                <a class="btn btn-red" style="padding:5px 10px"
                  href="?hapus=<?= $r['id_pelanggan'] ?>" onclick="return confirm('Hapus pelanggan ini?')">
                  <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg>
                </a>
              </div>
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

<?php foreach(['tambah','edit'] as $mode): ?>
<div class="overlay" id="modal-<?= $mode ?>">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title"><?= $mode==='tambah'?'Tambah Pelanggan':'Edit Pelanggan' ?></div>
      <button class="modal-close" onclick="closeModal('modal-<?= $mode ?>')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="aksi" value="<?= $mode ?>">
      <?php if($mode==='edit'): ?><input type="hidden" name="id_pelanggan" id="ep-id"><?php endif; ?>
      <div class="form-body">
        <div class="form-grid" style="margin-bottom:16px">
          <div class="field"><label>Nama Lengkap *</label><input type="text" name="nama" id="<?= $mode==='edit'?'ep-':'tp-' ?>nama" placeholder="Nama pelanggan" required></div>
          <div class="field"><label>No. HP *</label><input type="text" name="no_hp" id="<?= $mode==='edit'?'ep-':'tp-' ?>hp" placeholder="08xxxxxxxxxx" required></div>
          <div class="field"><label>Email</label><input type="email" name="email" id="<?= $mode==='edit'?'ep-':'tp-' ?>email" placeholder="email@contoh.com"></div>
          <div class="field"><label>No. KTP</label><input type="text" name="no_ktp" id="<?= $mode==='edit'?'ep-':'tp-' ?>ktp" placeholder="16 digit KTP"></div>
          <div class="field form-full"><label>Alamat</label><textarea name="alamat" id="<?= $mode==='edit'?'ep-':'tp-' ?>alamat" placeholder="Alamat lengkap..."></textarea></div>
        </div>
      </div>
      <div class="form-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modal-<?= $mode ?>')">Batal</button>
        <button type="submit" class="btn btn-gold"><?= $mode==='tambah'?'Simpan':'Perbarui' ?></button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>

<script>
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.overlay').forEach(o => o.addEventListener('click', e => { if(e.target===o) o.classList.remove('open'); }));
function editPelanggan(r) {
  document.getElementById('ep-id').value    = r.id_pelanggan;
  document.getElementById('ep-nama').value  = r.nama;
  document.getElementById('ep-hp').value    = r.no_hp;
  document.getElementById('ep-email').value = r.email   ?? '';
  document.getElementById('ep-ktp').value   = r.no_ktp  ?? '';
  document.getElementById('ep-alamat').value= r.alamat  ?? '';
  openModal('modal-edit');
}
</script>
</body></html>
<?php mysqli_close($conn); ?>