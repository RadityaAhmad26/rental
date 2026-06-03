<?php
require_once 'auth.php';
require_pelanggan();
require_once 'koneksi.php';
require_once 'includes/layout.php';

$msg = $err = '';
$id_user = (int)$_SESSION['user_id'];
$pel = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM pelanggan WHERE id_user=$id_user LIMIT 1"));
$id_pel = $pel ? (int)$pel['id_pelanggan'] : 0;

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='ajukan') {
    $id_alat  = (int)($_POST['id_alat'] ?? 0);
    $jumlah   = max(1, (int)($_POST['jumlah'] ?? 1));
    $tgl_sewa = $_POST['tgl_sewa'] ?? '';
    $tgl_ren  = $_POST['tgl_kembali_rencana'] ?? '';
    $catatan  = trim($_POST['catatan'] ?? '');

    if ($id_pel <= 0) {
        $err = 'Data pelanggan belum terhubung dengan akun Anda. Silakan hubungi admin.';
    } elseif ($id_alat <= 0 || !$tgl_sewa || !$tgl_ren) {
        $err = 'Alat dan tanggal sewa wajib diisi.';
    } elseif ($tgl_ren <= $tgl_sewa) {
        $err = 'Tanggal kembali harus setelah tanggal sewa.';
    } else {
        $alat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id_alat,nama_alat,harga_per_hari,stok_tersedia,kondisi FROM alat WHERE id_alat=$id_alat LIMIT 1"));
        if (!$alat) {
            $err = 'Alat tidak ditemukan.';
        } elseif ($alat['kondisi'] === 'Rusak' || (int)$alat['stok_tersedia'] <= 0) {
            $err = 'Alat sedang tidak tersedia.';
        } elseif ((int)$alat['stok_tersedia'] < $jumlah) {
            $err = 'Stok alat tidak mencukupi.';
        } else {
            mysqli_begin_transaction($conn);
            try {
                $durasi = max(1, (int)((strtotime($tgl_ren)-strtotime($tgl_sewa))/86400));
                $harga = (int)$alat['harga_per_hari'];
                $total = $harga * $jumlah * $durasi;
                $created_by = (int)$_SESSION['user_id'];
                $status = 'Menunggu Konfirmasi';

                $st = mysqli_prepare($conn,"INSERT INTO transaksi_sewa (id_pelanggan,tgl_sewa,tgl_kembali_rencana,total_bayar,catatan,status,created_by) VALUES (?,?,?,?,?,?,?)");
                mysqli_stmt_bind_param($st,'ississi',$id_pel,$tgl_sewa,$tgl_ren,$total,$catatan,$status,$created_by);
                if (!mysqli_stmt_execute($st)) { throw new Exception(mysqli_error($conn)); }
                $id_trans = mysqli_insert_id($conn);
                mysqli_stmt_close($st);

                $st2 = mysqli_prepare($conn,"INSERT INTO detail_sewa (id_transaksi,id_alat,jumlah,harga_saat_sewa) VALUES (?,?,?,?)");
                mysqli_stmt_bind_param($st2,'iiii',$id_trans,$id_alat,$jumlah,$harga);
                if (!mysqli_stmt_execute($st2)) { throw new Exception(mysqli_error($conn)); }
                mysqli_stmt_close($st2);

                mysqli_commit($conn);
                $msg = "Pengajuan sewa #$id_trans berhasil dikirim. Status: Menunggu Konfirmasi Admin.";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $err = 'Gagal mengajukan sewa: '.$e->getMessage();
            }
        }
    }
}

$q = trim($_GET['q'] ?? '');
$where = "WHERE a.kondisi<>'Rusak'";
if ($q !== '') {
    $safe = mysqli_real_escape_string($conn, $q);
    $where .= " AND (a.nama_alat LIKE '%$safe%' OR k.nama_kategori LIKE '%$safe%')";
}
$alat = mysqli_query($conn, "SELECT a.*, k.nama_kategori FROM alat a JOIN kategori k ON a.id_kategori=k.id_kategori $where ORDER BY k.nama_kategori, a.nama_alat");
?>
<?php puncak_head('Katalog Alat') ?>
<style>
.catalog-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}.item{background:var(--surface);border:1px solid var(--border);border-radius:var(--rl);overflow:hidden;display:flex;flex-direction:column}.
</head>
<body>.item-top{
    height:220px;
    background:#111;
    overflow:hidden;
    display:flex;
    align-items:center;
    justify-content:center;
}

.alat-img{
    width:100%;
    height:100%;
    object-fit:cover;
    display:block;
}

.no-image{
    color:#888;
    font-size:40px;
}
</style>
<div class="layout">
<?php puncak_sidebar('katalog') ?>
<div class="main">
  <div class="topbar"><div class="page-title">Katalog Alat</div><div class="topbar-right"><a href="riwayat_saya.php" class="btn btn-ghost">Riwayat Saya</a><div class="date-chip"><?= date('d F Y') ?></div></div></div>
  <div class="content">
    <?php if ($msg): ?><div class="alert alert-success">✓ <?= e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">⚠ <?= e($err) ?></div><?php endif; ?>

    <form method="GET" style="margin-bottom:18px;display:flex;gap:10px;flex-wrap:wrap">
      <div class="field" style="flex:1;min-width:240px"><input type="text" name="q" placeholder="Cari nama alat atau kategori..." value="<?= e($q) ?>"></div>
      <button class="btn btn-gold" type="submit">Cari</button>
      <?php if($q): ?><a class="btn btn-ghost" href="katalog.php">Reset</a><?php endif; ?>
    </form>

    <?php if (mysqli_num_rows($alat)===0): ?>
      <div class="card"><div class="empty"><div class="empty-icon">⛺</div><div class="empty-text">Tidak ada alat yang cocok atau tersedia.</div></div></div>
    <?php else: ?>
      <div class="catalog-grid">
      <?php while($a=mysqli_fetch_assoc($alat)): $tersedia=(int)$a['stok_tersedia']>0; ?>
        <div class="item">

    <div class="item-top">

        <?php if(!empty($a['foto'])): ?>

            <img
                src="uploads/<?= htmlspecialchars($a['foto']) ?>"
                alt="<?= htmlspecialchars($a['nama_alat']) ?>"
                class="alat-img">

        <?php else: ?>

            <div class="no-image">📦</div>

        <?php endif; ?>

    </div>

    <div class="item-body">

        <div class="item-title">
            <?= e($a['nama_alat']) ?>
        </div>

        <div class="item-cat">
            <?= e($a['nama_kategori']) ?>
            • Kondisi <?= e($a['kondisi']) ?>
        </div>

        <div class="item-price">
            <?= rupiah((int)$a['harga_per_hari']) ?> / hari
        </div>

        <div style="
            font-size:12.5px;
            color:var(--muted);
            margin-top:10px;
            line-height:1.6">
            <?= e($a['keterangan'] ?: 'Tidak ada keterangan tambahan.') ?>
        </div>

    </div>
          <div class="item-foot">
            <div class="stock">Stok: <strong><?= (int)$a['stok_tersedia'] ?></strong> / <?= (int)$a['stok_total'] ?></div>
            <?php if($tersedia): ?>
              <button class="btn btn-gold" onclick="openAjukan(<?= (int)$a['id_alat'] ?>,'<?= e($a['nama_alat']) ?>',<?= (int)$a['harga_per_hari'] ?>,<?= (int)$a['stok_tersedia'] ?>)" type="button">Sewa</button>
            <?php else: ?>
              <span class="pill p-red"><span class="dot"></span>Habis</span>
            <?php endif; ?>
          </div>
        </div>
      <?php endwhile; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
</div>

<div class="overlay" id="modal-ajukan">
  <div class="modal" style="max-width:520px">
    <div class="modal-head"><div class="modal-title">Ajukan Sewa Alat</div><button class="modal-close" onclick="closeModal('modal-ajukan')"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button></div>
    <form method="POST">
      <input type="hidden" name="aksi" value="ajukan"><input type="hidden" name="id_alat" id="m-id"><input type="hidden" id="m-harga"><input type="hidden" id="m-stok">
      <div class="form-body">
        <div class="alert alert-warning" style="margin-bottom:16px">Pengajuan akan masuk ke admin. Stok baru dikurangi setelah admin menyetujui transaksi.</div>
        <div style="background:var(--surface2);border:1px solid var(--border);border-radius:10px;padding:13px 15px;margin-bottom:16px"><div style="font-weight:600;color:#e8e0d5" id="m-nama">—</div><div style="font-size:12px;color:var(--muted)" id="m-info">—</div></div>
        <div class="form-grid">
          <div class="field"><label>Jumlah *</label><input type="number" name="jumlah" id="m-jumlah" value="1" min="1" required onchange="hitungTotal()" oninput="hitungTotal()"></div>
          <div class="field"><label>Tanggal Sewa *</label><input type="date" name="tgl_sewa" id="m-sewa" value="<?= date('Y-m-d') ?>" required onchange="hitungTotal()"></div>
          <div class="field"><label>Rencana Kembali *</label><input type="date" name="tgl_kembali_rencana" id="m-kembali" required onchange="hitungTotal()"></div>
          <div class="field form-full"><label>Catatan</label><textarea name="catatan" placeholder="Contoh: mau ambil jam 08.00, untuk 2 orang, dll."></textarea></div>
        </div>
        <div id="m-total" style="background:var(--surface2);border:1px solid var(--border);border-radius:10px;padding:13px 15px;margin-top:16px;color:var(--gold2);font-weight:600">Total: —</div>
      </div>
      <div class="form-footer"><button type="button" class="btn btn-ghost" onclick="closeModal('modal-ajukan')">Batal</button><button type="submit" class="btn btn-gold">Kirim Pengajuan</button></div>
    </form>
  </div>
</div>
<script>
function openModal(id){document.getElementById(id).classList.add('open')}function closeModal(id){document.getElementById(id).classList.remove('open')}document.querySelectorAll('.overlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o)o.classList.remove('open')}));
function openAjukan(id,nama,harga,stok){document.getElementById('m-id').value=id;document.getElementById('m-harga').value=harga;document.getElementById('m-stok').value=stok;document.getElementById('m-nama').textContent=nama;document.getElementById('m-info').textContent='Harga Rp '+Number(harga).toLocaleString('id')+' / hari • stok '+stok;document.getElementById('m-jumlah').max=stok;document.getElementById('m-jumlah').value=1;document.getElementById('m-sewa').value='<?= date('Y-m-d') ?>';document.getElementById('m-kembali').value='';hitungTotal();openModal('modal-ajukan')}
function hitungTotal(){const h=parseInt(document.getElementById('m-harga').value||0),j=parseInt(document.getElementById('m-jumlah').value||1),s=document.getElementById('m-sewa').value,k=document.getElementById('m-kembali').value;let d=0;if(s&&k)d=Math.max(1,(new Date(k)-new Date(s))/86400000);const total=h*j*d;document.getElementById('m-total').textContent=d?'Total: Rp '+Number(total).toLocaleString('id')+' ('+d+' hari)':'Total: pilih tanggal kembali';}
</script>
</body></html>
<?php mysqli_close($conn); ?>
