<?php
require_once 'auth.php';
require_admin();
require_once 'koneksi.php';
require_once 'includes/layout.php';

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'status') {
        $id = (int)($_POST['id_user'] ?? 0);
        $aktif = isset($_POST['aktif']) ? 1 : 0;
        if ($id === (int)$_SESSION['user_id']) $aktif = 1;
        $st = mysqli_prepare($conn, "UPDATE users SET aktif=?, updated_at=NOW() WHERE id_user=?");
        mysqli_stmt_bind_param($st, 'ii', $aktif, $id);
        mysqli_stmt_execute($st) ? $msg='Status akun berhasil diperbarui.' : $err='Gagal memperbarui status akun.';
        mysqli_stmt_close($st);
    }
    if ($aksi === 'reset') {
        $id = (int)($_POST['id_user'] ?? 0);
        $pass = $_POST['password'] ?? '';
        $konfirm = $_POST['konfirm'] ?? '';
        if (strlen($pass) < 6) $err = 'Password minimal 6 karakter.';
        elseif ($pass !== $konfirm) $err = 'Konfirmasi password tidak cocok.';
        else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $st = mysqli_prepare($conn, "UPDATE users SET password=?, updated_at=NOW() WHERE id_user=?");
            mysqli_stmt_bind_param($st, 'si', $hash, $id);
            mysqli_stmt_execute($st) ? $msg='Password akun berhasil direset.' : $err='Gagal reset password.';
            mysqli_stmt_close($st);
        }
    }
}

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    if ($id === (int)$_SESSION['user_id']) {
        $err = 'Akun yang sedang login tidak boleh dihapus.';
    } else {
        $u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT role FROM users WHERE id_user=$id"));
        if ($u && $u['role']==='Admin') {
            $err = 'Akun admin tidak dihapus dari aplikasi. Jika perlu, hapus/ganti melalui database secara manual.';
        } else {
            mysqli_begin_transaction($conn);
            try {
                $pel = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id_pelanggan FROM pelanggan WHERE id_user=$id"));
                if ($pel) {
                    $id_pel = (int)$pel['id_pelanggan'];
                    $cek = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS n FROM transaksi_sewa WHERE id_pelanggan=$id_pel AND status IN ('Menunggu Konfirmasi','Aktif')"));
                    if ((int)$cek['n'] > 0) throw new Exception('Akun masih memiliki transaksi aktif/menunggu konfirmasi. Nonaktifkan saja akun ini.');
                }
                mysqli_query($conn, "DELETE FROM users WHERE id_user=$id");
                mysqli_commit($conn);
                $msg = 'Akun pelanggan berhasil dihapus.';
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $err = 'Gagal menghapus akun: '.$e->getMessage();
            }
        }
    }
}

$data = mysqli_query($conn, "SELECT u.*, p.no_hp, p.email, p.alamat, (SELECT COUNT(*) FROM transaksi_sewa t WHERE t.id_pelanggan=p.id_pelanggan) AS total_transaksi FROM users u LEFT JOIN pelanggan p ON u.id_user=p.id_user ORDER BY FIELD(u.role,'Admin','Pelanggan'), u.created_at DESC");
?>
<?php puncak_head('Manajemen User') ?>
</head>
<body>
<div class="layout">
<?php puncak_sidebar('users') ?>
<div class="main">
  <div class="topbar"><div class="page-title">Manajemen User</div><div class="topbar-right"><div class="date-chip"><?= date('d F Y') ?></div></div></div>
  <div class="content">
    <?php if ($msg): ?><div class="alert alert-success">✓ <?= e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">⚠ <?= e($err) ?></div><?php endif; ?>
    <div class="alert alert-warning">Alur terbaru: <strong>pelanggan daftar sendiri lewat daftar.php</strong>. Admin tidak registrasi publik dan akun admin awal dibuat/manual dari database. Halaman ini hanya untuk melihat, menonaktifkan, reset password, atau menghapus akun pelanggan bila aman.</div>

    <div class="card">
      <div class="card-head"><div class="card-title">Daftar Akun</div><div class="card-count"><?= mysqli_num_rows($data) ?> user</div></div>
      <?php if(mysqli_num_rows($data)===0): ?><div class="empty"><div class="empty-icon">👥</div><div class="empty-text">Belum ada user.</div></div>
      <?php else: ?><div class="tbl-wrap"><table><thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Kontak</th><th>Transaksi</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
      <?php while($r=mysqli_fetch_assoc($data)): ?>
        <tr>
          <td><div style="font-weight:500;color:#e8e0d5"><?= e($r['nama']) ?></div><div style="font-size:11px;color:var(--muted)"><?= date('d M Y', strtotime($r['created_at'])) ?></div></td>
          <td><?= e($r['username']) ?></td>
          <td><span class="pill <?= $r['role']==='Admin'?'p-gold':'p-blue' ?>"><span class="dot"></span><?= e($r['role']) ?></span></td>
          <td><div><?= e($r['no_hp'] ?: '—') ?></div><div style="font-size:11px;color:var(--muted)"><?= e($r['email'] ?: '—') ?></div></td>
          <td><?= (int)($r['total_transaksi'] ?? 0) ?></td>
          <td><span class="pill <?= (int)$r['aktif']===1?'p-green':'p-red' ?>"><span class="dot"></span><?= (int)$r['aktif']===1?'Aktif':'Nonaktif' ?></span></td>
          <td><div style="display:flex;gap:6px;flex-wrap:wrap">
            <button class="btn btn-ghost" style="padding:5px 10px" onclick='openStatus(<?= json_encode($r, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'>Status</button>
            <button class="btn btn-blue" style="padding:5px 10px" onclick="resetUser(<?= (int)$r['id_user'] ?>,'<?= e($r['username']) ?>')">Reset</button>
            <?php if($r['role']==='Pelanggan'): ?><a class="btn btn-red" style="padding:5px 10px" href="?hapus=<?= (int)$r['id_user'] ?>" onclick="return confirm('Hapus akun pelanggan ini?')">Hapus</a><?php endif; ?>
          </div></td>
        </tr>
      <?php endwhile; ?>
      </tbody></table></div><?php endif; ?>
    </div>
  </div>
</div>
</div>

<div class="overlay" id="modal-status"><div class="modal" style="max-width:430px"><div class="modal-head"><div class="modal-title">Ubah Status Akun</div><button class="modal-close" onclick="closeModal('modal-status')"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button></div><form method="POST"><input type="hidden" name="aksi" value="status"><input type="hidden" name="id_user" id="s-id"><div class="form-body"><div class="field"><label>Username</label><input type="text" id="s-username" disabled></div><label style="display:flex;align-items:center;gap:9px;margin-top:12px"><input type="checkbox" name="aktif" id="s-aktif" style="width:auto"> Akun aktif</label><div style="font-size:12px;color:var(--muted);margin-top:10px;line-height:1.6">Akun nonaktif tidak bisa login. Akun admin yang sedang login tetap dipaksa aktif.</div></div><div class="form-footer"><button type="button" class="btn btn-ghost" onclick="closeModal('modal-status')">Batal</button><button type="submit" class="btn btn-gold">Simpan</button></div></form></div></div>

<div class="overlay" id="modal-reset"><div class="modal" style="max-width:430px"><div class="modal-head"><div class="modal-title">Reset Password</div><button class="modal-close" onclick="closeModal('modal-reset')"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button></div><form method="POST"><input type="hidden" name="aksi" value="reset"><input type="hidden" name="id_user" id="r-id"><div class="form-body"><div style="font-size:13px;color:var(--muted);margin-bottom:14px">Reset password untuk <strong id="r-username" style="color:#e8e0d5"></strong></div><div class="field"><label>Password Baru</label><input type="password" name="password" required minlength="6"></div><div class="field" style="margin-top:14px"><label>Konfirmasi Password</label><input type="password" name="konfirm" required minlength="6"></div></div><div class="form-footer"><button type="button" class="btn btn-ghost" onclick="closeModal('modal-reset')">Batal</button><button type="submit" class="btn btn-gold">Reset</button></div></form></div></div>

<script>
function openModal(id){document.getElementById(id).classList.add('open')}function closeModal(id){document.getElementById(id).classList.remove('open')}document.querySelectorAll('.overlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o)o.classList.remove('open')}));
function openStatus(r){document.getElementById('s-id').value=r.id_user;document.getElementById('s-username').value=r.username+' ('+r.role+')';document.getElementById('s-aktif').checked=parseInt(r.aktif)===1;openModal('modal-status')}
function resetUser(id,username){document.getElementById('r-id').value=id;document.getElementById('r-username').textContent=username;openModal('modal-reset')}
</script>
</body></html>
<?php mysqli_close($conn); ?>
