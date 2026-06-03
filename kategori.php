<?php
require_once 'auth.php';
require_admin();
require_once 'koneksi.php';
require_once 'includes/layout.php';

$msg = $err = '';

// ── Tambah ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah') {
    $nama = trim($_POST['nama_kategori'] ?? '');
    $desk = trim($_POST['deskripsi']     ?? '');
    if ($nama === '') { $err = 'Nama kategori wajib diisi.'; }
    else {
        $st = mysqli_prepare($conn, "INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?,?)");
        mysqli_stmt_bind_param($st, 'ss', $nama, $desk);
        mysqli_stmt_execute($st) ? $msg = "Kategori \"$nama\" berhasil ditambahkan." : $err = mysqli_error($conn);
        mysqli_stmt_close($st);
    }
}

// ── Edit ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'edit') {
    $id   = (int)($_POST['id_kategori'] ?? 0);
    $nama = trim($_POST['nama_kategori'] ?? '');
    $desk = trim($_POST['deskripsi']     ?? '');
    if ($nama === '' || $id <= 0) { $err = 'Data tidak valid.'; }
    else {
        $st = mysqli_prepare($conn, "UPDATE kategori SET nama_kategori=?, deskripsi=? WHERE id_kategori=?");
        mysqli_stmt_bind_param($st, 'ssi', $nama, $desk, $id);
        mysqli_stmt_execute($st) ? $msg = "Kategori berhasil diperbarui." : $err = mysqli_error($conn);
        mysqli_stmt_close($st);
    }
}

// ── Hapus ─────────────────────────────────────────────────
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $cek = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS n FROM alat WHERE id_kategori=$id"));
    if ((int)$cek['n'] > 0) { $err = 'Kategori tidak bisa dihapus karena masih ada alat di dalamnya.'; }
    else {
        mysqli_query($conn, "DELETE FROM kategori WHERE id_kategori=$id");
        $msg = 'Kategori berhasil dihapus.';
    }
}

$data = mysqli_query($conn, "
    SELECT k.*, COUNT(a.id_alat) AS jumlah_alat
    FROM kategori k LEFT JOIN alat a ON k.id_kategori = a.id_kategori
    GROUP BY k.id_kategori ORDER BY k.nama_kategori
");
?>
<?php puncak_head('Kategori') ?>
</head>
<body>
<div class="layout">
<?php puncak_sidebar('kategori') ?>
<div class="main">
  <div class="topbar">
    <div class="page-title">Kategori Alat</div>
    <div class="topbar-right">
      <div class="date-chip"><?= date('d F Y') ?></div>
      <button class="btn btn-gold" onclick="openModal('modal-tambah')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Tambah Kategori
      </button>
    </div>
  </div>

  <div class="content">
    <?php if ($msg): ?><div class="alert alert-success"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="9 12 11 14 15 10"/></svg><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><circle cx="12" cy="16" r=".5" fill="currentColor"/></svg><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div class="card">
      <div class="card-head">
        <div class="card-title">Daftar Kategori</div>
        <div class="card-count"><?= mysqli_num_rows($data) ?> kategori</div>
      </div>
      <?php if (mysqli_num_rows($data) === 0): ?>
      <div class="empty"><div class="empty-icon">🗂</div><div class="empty-text">Belum ada kategori.<br>Tambahkan kategori pertama untuk mulai mengelola alat.</div></div>
      <?php else: ?>
      <div class="tbl-wrap"><table>
        <thead><tr><th>#</th><th>Nama Kategori</th><th>Deskripsi</th><th>Jumlah Alat</th><th>Dibuat</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php $no=1; while ($r = mysqli_fetch_assoc($data)): ?>
          <tr>
            <td style="color:var(--muted)"><?= $no++ ?></td>
            <td style="font-weight:500;color:#e8e0d5"><?= htmlspecialchars($r['nama_kategori']) ?></td>
            <td style="color:var(--muted);max-width:280px;white-space:normal"><?= htmlspecialchars($r['deskripsi'] ?? '—') ?></td>
            <td><span class="pill p-blue"><?= $r['jumlah_alat'] ?> alat</span></td>
            <td style="color:var(--muted)"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
            <td>
              <div style="display:flex;gap:6px">
                <button class="btn btn-blue" style="padding:5px 10px"
                  onclick="editKategori(<?= $r['id_kategori'] ?>,'<?= addslashes($r['nama_kategori']) ?>','<?= addslashes($r['deskripsi'] ?? '') ?>')">
                  <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </button>
                <a class="btn btn-red" style="padding:5px 10px"
                  href="?hapus=<?= $r['id_kategori'] ?>"
                  onclick="return confirm('Hapus kategori ini?')">
                  <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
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

<!-- Modal Tambah -->
<div class="overlay" id="modal-tambah">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title">Tambah Kategori</div>
      <button class="modal-close" onclick="closeModal('modal-tambah')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="aksi" value="tambah">
      <div class="form-body" style="display:flex;flex-direction:column;gap:16px">
        <div class="field"><label>Nama Kategori *</label><input type="text" name="nama_kategori" placeholder="Contoh: Tidur" required></div>
        <div class="field"><label>Deskripsi</label><textarea name="deskripsi" placeholder="Deskripsi singkat kategori..."></textarea></div>
      </div>
      <div class="form-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modal-tambah')">Batal</button>
        <button type="submit" class="btn btn-gold">Simpan Kategori</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit -->
<div class="overlay" id="modal-edit">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title">Edit Kategori</div>
      <button class="modal-close" onclick="closeModal('modal-edit')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="aksi" value="edit">
      <input type="hidden" name="id_kategori" id="edit-id">
      <div class="form-body" style="display:flex;flex-direction:column;gap:16px">
        <div class="field"><label>Nama Kategori *</label><input type="text" name="nama_kategori" id="edit-nama" required></div>
        <div class="field"><label>Deskripsi</label><textarea name="deskripsi" id="edit-desk"></textarea></div>
      </div>
      <div class="form-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modal-edit')">Batal</button>
        <button type="submit" class="btn btn-gold">Perbarui</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.overlay').forEach(o => o.addEventListener('click', e => { if(e.target===o) o.classList.remove('open'); }));
function editKategori(id, nama, desk) {
  document.getElementById('edit-id').value   = id;
  document.getElementById('edit-nama').value = nama;
  document.getElementById('edit-desk').value = desk;
  openModal('modal-edit');
}
</script>
</body></html>
<?php mysqli_close($conn); ?>