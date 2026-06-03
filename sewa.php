<?php
require_once 'auth.php';
require_admin();
require_once 'koneksi.php';
require_once 'includes/layout.php';

$msg = $err = '';

function kurangi_stok_transaksi(mysqli $conn, int $id_trans): void {
    $details = mysqli_query($conn, "SELECT ds.id_alat, ds.jumlah, a.stok_tersedia, a.nama_alat FROM detail_sewa ds JOIN alat a ON ds.id_alat=a.id_alat WHERE ds.id_transaksi=$id_trans FOR UPDATE");
    while ($d = mysqli_fetch_assoc($details)) {
        if ((int)$d['stok_tersedia'] < (int)$d['jumlah']) {
            throw new Exception('Stok '. $d['nama_alat'] .' tidak mencukupi untuk dikonfirmasi.');
        }
    }
    mysqli_data_seek($details, 0);
    while ($d = mysqli_fetch_assoc($details)) {
        $id_alat = (int)$d['id_alat'];
        $jml = (int)$d['jumlah'];
        mysqli_query($conn, "UPDATE alat SET stok_tersedia=stok_tersedia-$jml WHERE id_alat=$id_alat");
    }
}

function kembalikan_stok_transaksi(mysqli $conn, int $id_trans): void {
    mysqli_query($conn,"UPDATE alat a JOIN detail_sewa ds ON a.id_alat=ds.id_alat SET a.stok_tersedia=a.stok_tersedia+ds.jumlah WHERE ds.id_transaksi=$id_trans");
}

// Buat transaksi manual oleh admin: langsung Aktif dan stok dikurangi
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='buat') {
    $id_pel   = (int)($_POST['id_pelanggan'] ?? 0);
    $tgl_sewa = $_POST['tgl_sewa'] ?? '';
    $tgl_ren  = $_POST['tgl_kembali_rencana'] ?? '';
    $catatan  = trim($_POST['catatan'] ?? '');
    $alat_ids = array_values(array_filter($_POST['alat_id'] ?? []));
    $jumlah   = $_POST['alat_jumlah'] ?? [];

    if ($id_pel<=0 || !$tgl_sewa || !$tgl_ren || empty($alat_ids)) {
        $err='Pelanggan, tanggal, dan minimal 1 alat wajib diisi.';
    } elseif ($tgl_ren <= $tgl_sewa) {
        $err='Tanggal kembali harus setelah tanggal sewa.';
    } else {
        mysqli_begin_transaction($conn);
        try {
            $created_by = (int)$_SESSION['user_id'];
            $status = 'Aktif';
            $st = mysqli_prepare($conn,"INSERT INTO transaksi_sewa (id_pelanggan,tgl_sewa,tgl_kembali_rencana,catatan,status,created_by) VALUES (?,?,?,?,?,?)");
            mysqli_stmt_bind_param($st,'issssi',$id_pel,$tgl_sewa,$tgl_ren,$catatan,$status,$created_by);
            if (!mysqli_stmt_execute($st)) { throw new Exception(mysqli_error($conn)); }
            $id_trans = mysqli_insert_id($conn);
            mysqli_stmt_close($st);

            $total = 0;
            $durasi = max(1, (int)((strtotime($tgl_ren)-strtotime($tgl_sewa))/86400));
            foreach ($alat_ids as $i => $id_alat) {
                $id_alat = (int)$id_alat;
                $jml = max(1,(int)($jumlah[$i]??1));
                $alat_row = mysqli_fetch_assoc(mysqli_query($conn,"SELECT harga_per_hari,stok_tersedia,nama_alat FROM alat WHERE id_alat=$id_alat FOR UPDATE"));
                if (!$alat_row) throw new Exception("Alat ID $id_alat tidak ditemukan.");
                if ((int)$alat_row['stok_tersedia'] < $jml) throw new Exception("Stok {$alat_row['nama_alat']} tidak mencukupi.");

                $harga = (int)$alat_row['harga_per_hari'];
                $total += $harga * $jml * $durasi;

                $st2 = mysqli_prepare($conn,"INSERT INTO detail_sewa (id_transaksi,id_alat,jumlah,harga_saat_sewa) VALUES (?,?,?,?)");
                mysqli_stmt_bind_param($st2,'iiii',$id_trans,$id_alat,$jml,$harga);
                if (!mysqli_stmt_execute($st2)) { throw new Exception(mysqli_error($conn)); }
                mysqli_stmt_close($st2);
                mysqli_query($conn,"UPDATE alat SET stok_tersedia=stok_tersedia-$jml WHERE id_alat=$id_alat");
            }
            mysqli_query($conn,"UPDATE transaksi_sewa SET total_bayar=$total WHERE id_transaksi=$id_trans");
            mysqli_commit($conn);
            $msg = "Transaksi #$id_trans berhasil dibuat dan langsung aktif. Total: ".rupiah((int)$total);
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $err = 'Gagal: '.$e->getMessage();
        }
    }
}

// Konfirmasi pengajuan pelanggan
if (isset($_GET['setujui'])) {
    $id = (int)$_GET['setujui'];
    mysqli_begin_transaction($conn);
    try {
        $cek = mysqli_fetch_assoc(mysqli_query($conn,"SELECT status FROM transaksi_sewa WHERE id_transaksi=$id FOR UPDATE"));
        if (!$cek) throw new Exception('Transaksi tidak ditemukan.');
        if ($cek['status'] !== 'Menunggu Konfirmasi') throw new Exception('Hanya transaksi menunggu konfirmasi yang bisa disetujui.');
        kurangi_stok_transaksi($conn, $id);
        mysqli_query($conn,"UPDATE transaksi_sewa SET status='Aktif', updated_at=NOW() WHERE id_transaksi=$id");
        mysqli_commit($conn);
        $msg = "Pengajuan #$id berhasil disetujui. Status menjadi Aktif dan stok sudah dikurangi.";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $err = 'Gagal menyetujui: '.$e->getMessage();
    }
}

// Kembalikan alat
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi']??'')==='kembali') {
    $id_trans  = (int)$_POST['id_transaksi'];
    $tgl_aktual= $_POST['tgl_kembali_aktual'];
    $tgl_ren   = $_POST['tgl_rencana_hidden'];
    $denda     = max(0, (int)$_POST['denda']);

    $cek = mysqli_fetch_assoc(mysqli_query($conn,"SELECT status FROM transaksi_sewa WHERE id_transaksi=$id_trans"));
    if (!$cek || $cek['status'] !== 'Aktif') {
        $err = 'Hanya transaksi aktif yang bisa dikembalikan.';
    } else {
        $status = ($tgl_aktual > $tgl_ren) ? 'Terlambat' : 'Selesai';
        mysqli_begin_transaction($conn);
        try {
            $st = mysqli_prepare($conn,"UPDATE transaksi_sewa SET tgl_kembali_aktual=?,denda=?,status=?,updated_at=NOW() WHERE id_transaksi=?");
            mysqli_stmt_bind_param($st,'sisi',$tgl_aktual,$denda,$status,$id_trans);
            if (!mysqli_stmt_execute($st)) { throw new Exception(mysqli_error($conn)); }
            mysqli_stmt_close($st);
            kembalikan_stok_transaksi($conn, $id_trans);
            mysqli_commit($conn);
            $msg = "Transaksi #$id_trans berhasil dikembalikan. Status: $status.";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $err = 'Gagal mengembalikan: '.$e->getMessage();
        }
    }
}

// Batalkan / tolak transaksi
if (isset($_GET['batal'])) {
    $id = (int)$_GET['batal'];
    mysqli_begin_transaction($conn);
    try {
        $cek = mysqli_fetch_assoc(mysqli_query($conn,"SELECT status FROM transaksi_sewa WHERE id_transaksi=$id FOR UPDATE"));
        if (!$cek) throw new Exception('Transaksi tidak ditemukan.');
        if ($cek['status'] === 'Aktif') {
            kembalikan_stok_transaksi($conn, $id);
            mysqli_query($conn,"UPDATE transaksi_sewa SET status='Dibatalkan', updated_at=NOW() WHERE id_transaksi=$id");
            $msg = 'Transaksi aktif berhasil dibatalkan dan stok dikembalikan.';
        } elseif ($cek['status'] === 'Menunggu Konfirmasi') {
            mysqli_query($conn,"UPDATE transaksi_sewa SET status='Dibatalkan', updated_at=NOW() WHERE id_transaksi=$id");
            $msg = 'Pengajuan pelanggan berhasil ditolak/dibatalkan.';
        } else {
            throw new Exception('Transaksi dengan status ini tidak bisa dibatalkan.');
        }
        mysqli_commit($conn);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $err = 'Gagal membatalkan: '.$e->getMessage();
    }
}

$status_opts = ['Semua','Menunggu Konfirmasi','Aktif','Selesai','Terlambat','Dibatalkan'];
$filter_status = $_GET['status'] ?? 'Menunggu Konfirmasi';
if (!in_array($filter_status,$status_opts,true)) $filter_status = 'Menunggu Konfirmasi';
$where = $filter_status==='Semua' ? '' : "WHERE t.status='".mysqli_real_escape_string($conn,$filter_status)."'";
$data = mysqli_query($conn,"SELECT t.*,p.nama AS nama_penyewa,p.no_hp,GROUP_CONCAT(CONCAT(a.nama_alat,' (',ds.jumlah,' unit)') SEPARATOR ', ') AS alat_list FROM transaksi_sewa t JOIN pelanggan p ON t.id_pelanggan=p.id_pelanggan JOIN detail_sewa ds ON t.id_transaksi=ds.id_transaksi JOIN alat a ON ds.id_alat=a.id_alat $where GROUP BY t.id_transaksi ORDER BY FIELD(t.status,'Menunggu Konfirmasi','Aktif','Terlambat','Selesai','Dibatalkan'), t.created_at DESC");
$pelanggan_list = mysqli_query($conn,"SELECT id_pelanggan,nama,no_hp FROM pelanggan ORDER BY nama");
$alat_list = mysqli_query($conn,"SELECT a.id_alat,a.nama_alat,a.harga_per_hari,a.stok_tersedia,k.nama_kategori FROM alat a JOIN kategori k ON a.id_kategori=k.id_kategori WHERE a.stok_tersedia>0 AND a.kondisi<>'Rusak' ORDER BY k.nama_kategori,a.nama_alat");
$alat_arr=[]; while($r=mysqli_fetch_assoc($alat_list)) $alat_arr[]=$r;
$status_pill = ['Menunggu Konfirmasi'=>'p-yellow','Aktif'=>'p-green','Selesai'=>'p-blue','Terlambat'=>'p-red','Dibatalkan'=>'p-gold'];
?>
<?php puncak_head('Transaksi Sewa') ?>
<style>
.alat-row{display:grid;grid-template-columns:1fr 90px 90px auto;gap:10px;align-items:center;margin-bottom:10px;padding:10px 14px;background:var(--surface2);border-radius:8px;border:1px solid var(--border)}
.btn-add-alat{width:100%;border:1px dashed rgba(201,168,76,.3);background:rgba(201,168,76,.04);color:var(--gold);border-radius:8px;padding:9px;font-size:13px;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:6px;margin-top:8px}
#total-preview{background:var(--surface2);border:1px solid var(--border);border-radius:10px;padding:14px 16px;margin-top:14px}.total-row{display:flex;justify-content:space-between;font-size:13px;color:var(--muted);margin-bottom:4px}.total-final{display:flex;justify-content:space-between;font-size:15px;font-weight:600;color:var(--gold2);padding-top:8px;border-top:1px solid var(--border);margin-top:6px}
</style>
</head>
<body>
<div class="layout">
<?php puncak_sidebar('sewa') ?>
<div class="main">
  <div class="topbar">
    <div class="page-title">Transaksi Sewa</div>
    <div class="topbar-right"><div class="date-chip"><?= date('d F Y') ?></div><button class="btn btn-gold" onclick="openModal('modal-buat')">+ Transaksi Manual</button></div>
  </div>
  <div class="content">
    <?php if ($msg): ?><div class="alert alert-success">✓ <?= e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">⚠ <?= e($err) ?></div><?php endif; ?>
    <div class="alert alert-warning">Alur pelanggan: pelanggan daftar sendiri → login → ajukan sewa → status <strong>Menunggu Konfirmasi</strong>. Admin menyetujui pengajuan agar status menjadi <strong>Aktif</strong> dan stok baru dikurangi.</div>

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;gap:10px;flex-wrap:wrap">
      <div class="filter-tabs"><?php foreach($status_opts as $s): ?><a href="?status=<?= urlencode($s) ?>" class="ftab <?= $filter_status===$s?'on':'' ?>"><?= e($s) ?></a><?php endforeach; ?></div>
      <div style="font-size:12px;color:var(--muted)"><?= mysqli_num_rows($data) ?> transaksi ditemukan</div>
    </div>

    <div class="card">
      <?php if (mysqli_num_rows($data)===0): ?><div class="empty"><div class="empty-icon">📋</div><div class="empty-text">Tidak ada transaksi pada status ini.</div></div>
      <?php else: ?><div class="tbl-wrap"><table><thead><tr><th>#ID</th><th>Penyewa</th><th>Alat</th><th>Tgl Sewa</th><th>Kembali</th><th>Status</th><th>Total</th><th>Aksi</th></tr></thead><tbody>
      <?php while($r=mysqli_fetch_assoc($data)): $pillc=$status_pill[$r['status']]??'p-gold'; $terlambat=$r['status']==='Aktif' && $r['tgl_kembali_rencana'] < date('Y-m-d'); ?>
        <tr>
          <td style="color:var(--muted);font-size:12px">#<?= (int)$r['id_transaksi'] ?></td>
          <td><div style="font-weight:500;color:#e8e0d5"><?= e($r['nama_penyewa']) ?></div><div style="font-size:11px;color:var(--muted)"><?= e($r['no_hp']) ?></div></td>
          <td style="max-width:260px;white-space:normal;font-size:12.5px"><?= e($r['alat_list']) ?></td>
          <td style="color:var(--muted)"><?= date('d M Y',strtotime($r['tgl_sewa'])) ?></td>
          <td style="<?= $terlambat?'color:#c0392b;font-weight:500':'' ?>"><?= date('d M Y',strtotime($r['tgl_kembali_rencana'])) ?><?php if($terlambat): ?><div style="font-size:10.5px">⚠ Terlambat</div><?php endif; ?></td>
          <td><span class="pill <?= $pillc ?>"><span class="dot"></span><?= e($r['status']) ?></span></td>
          <td><div style="color:var(--gold);font-weight:500"><?= rupiah((int)$r['total_bayar']) ?></div><?php if((int)$r['denda']>0): ?><div style="font-size:11px;color:#c0392b">+denda <?= rupiah((int)$r['denda']) ?></div><?php endif; ?></td>
          <td><div style="display:flex;gap:6px;flex-wrap:wrap">
            <?php if($r['status']==='Menunggu Konfirmasi'): ?>
              <a class="btn btn-gold" style="padding:5px 10px" href="?setujui=<?= (int)$r['id_transaksi'] ?>&status=<?= urlencode($filter_status) ?>" onclick="return confirm('Setujui pengajuan ini? Stok akan dikurangi.')">Setujui</a>
              <a class="btn btn-red" style="padding:5px 10px" href="?batal=<?= (int)$r['id_transaksi'] ?>&status=<?= urlencode($filter_status) ?>" onclick="return confirm('Tolak/batalkan pengajuan ini?')">Tolak</a>
            <?php elseif($r['status']==='Aktif'): ?>
              <button class="btn btn-gold" style="padding:5px 10px" onclick="openKembali(<?= (int)$r['id_transaksi'] ?>,'<?= e($r['tgl_kembali_rencana']) ?>')">Kembali</button>
              <a class="btn btn-red" style="padding:5px 10px" href="?batal=<?= (int)$r['id_transaksi'] ?>&status=<?= urlencode($filter_status) ?>" onclick="return confirm('Batalkan transaksi aktif ini? Stok akan dikembalikan.')">Batal</a>
            <?php endif; ?>
            <a href="detail_sewa.php?id=<?= (int)$r['id_transaksi'] ?>" class="btn btn-ghost" style="padding:5px 10px">Detail</a>
          </div></td>
        </tr>
      <?php endwhile; ?>
      </tbody></table></div><?php endif; ?>
    </div>
  </div>
</div>
</div>

<div class="overlay" id="modal-buat"><div class="modal" style="max-width:660px"><div class="modal-head"><div class="modal-title">Buat Transaksi Manual Admin</div><button class="modal-close" onclick="closeModal('modal-buat')"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button></div>
<form method="POST" id="form-sewa"><input type="hidden" name="aksi" value="buat"><div class="form-body"><div class="alert alert-warning">Transaksi manual admin langsung berstatus <strong>Aktif</strong> dan stok langsung dikurangi.</div><div class="form-grid" style="margin-bottom:16px"><div class="field form-full"><label>Pelanggan *</label><select name="id_pelanggan" required><option value="">-- Pilih Pelanggan --</option><?php mysqli_data_seek($pelanggan_list,0); while($p=mysqli_fetch_assoc($pelanggan_list)): ?><option value="<?= (int)$p['id_pelanggan'] ?>"><?= e($p['nama']) ?> — <?= e($p['no_hp']) ?></option><?php endwhile; ?></select></div><div class="field"><label>Tanggal Sewa *</label><input type="date" name="tgl_sewa" id="f-tgl-sewa" value="<?= date('Y-m-d') ?>" required onchange="hitungTotal()"></div><div class="field"><label>Rencana Kembali *</label><input type="date" name="tgl_kembali_rencana" id="f-tgl-kembali" required onchange="hitungTotal()"></div><div class="field form-full"><label>Catatan</label><input type="text" name="catatan" placeholder="Catatan opsional..."></div></div><div style="font-size:11px;font-weight:500;letter-spacing:1px;text-transform:uppercase;color:var(--muted);margin-bottom:10px">Pilih Alat</div><div id="alat-container"></div><button type="button" class="btn-add-alat" onclick="tambahBaris()">+ Tambah Alat</button><div id="total-preview" style="display:none"><div class="total-row"><span>Durasi sewa</span><span id="prev-durasi">— hari</span></div><div class="total-row"><span>Subtotal alat</span><span id="prev-subtotal">—</span></div><div class="total-final"><span>Total Bayar</span><span id="prev-total">—</span></div></div></div><div class="form-footer"><button type="button" class="btn btn-ghost" onclick="closeModal('modal-buat')">Batal</button><button type="submit" class="btn btn-gold">Buat Transaksi</button></div></form></div></div>

<div class="overlay" id="modal-kembali"><div class="modal" style="max-width:480px"><div class="modal-head"><div class="modal-title">Kembalikan Alat</div><button class="modal-close" onclick="closeModal('modal-kembali')"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button></div><form method="POST"><input type="hidden" name="aksi" value="kembali"><input type="hidden" name="id_transaksi" id="k-id"><input type="hidden" name="tgl_rencana_hidden" id="k-ren"><div class="form-body"><div style="background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:12px 16px;margin-bottom:16px;font-size:13px"><span style="color:var(--muted)">Rencana kembali:</span><strong id="k-ren-display" style="color:#e8e0d5;margin-left:6px"></strong></div><div class="form-grid"><div class="field form-full"><label>Tanggal Kembali Aktual *</label><input type="date" name="tgl_kembali_aktual" id="k-tgl" required onchange="hitungDenda()"></div><div class="field form-full"><label>Denda Keterlambatan (Rp)</label><input type="number" name="denda" id="k-denda" value="0" min="0"><div style="font-size:11.5px;color:var(--muted);margin-top:4px" id="k-info"></div></div></div></div><div class="form-footer"><button type="button" class="btn btn-ghost" onclick="closeModal('modal-kembali')">Batal</button><button type="submit" class="btn btn-gold">Konfirmasi Pengembalian</button></div></form></div></div>

<script>
const ALAT = <?= json_encode($alat_arr) ?>;let barisCount=0;
function openModal(id){document.getElementById(id).classList.add('open')}function closeModal(id){document.getElementById(id).classList.remove('open')}document.querySelectorAll('.overlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o)o.classList.remove('open')}));
function tambahBaris(){const idx=barisCount++;const opts=ALAT.map(a=>`<option value="${a.id_alat}" data-harga="${a.harga_per_hari}" data-stok="${a.stok_tersedia}">${a.nama_alat} (${a.nama_kategori}) — Rp ${Number(a.harga_per_hari).toLocaleString('id')} / hari [stok: ${a.stok_tersedia}]</option>`).join('');const div=document.createElement('div');div.className='alat-row';div.id=`baris-${idx}`;div.innerHTML=`<div><select name="alat_id[]" class="alat-select" onchange="hitungTotal()" style="width:100%;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:7px;padding:8px 10px;font-size:13px;color:var(--text);outline:none"><option value="">-- Pilih Alat --</option>${opts}</select></div><div><input type="number" name="alat_jumlah[]" class="alat-jml" value="1" min="1" onchange="hitungTotal()" oninput="hitungTotal()" style="width:100%;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:7px;padding:8px 10px;font-size:13px;color:var(--text);outline:none;text-align:center"></div><div style="font-size:12px;color:var(--gold)" id="sub-${idx}">—</div><button type="button" onclick="hapusBaris(${idx})" style="background:none;border:none;color:var(--muted);cursor:pointer;padding:4px;border-radius:6px">✕</button>`;document.getElementById('alat-container').appendChild(div)}
function hapusBaris(idx){document.getElementById(`baris-${idx}`)?.remove();hitungTotal()}
function hitungTotal(){const tglSewa=document.getElementById('f-tgl-sewa').value,tglKembali=document.getElementById('f-tgl-kembali').value;if(!tglSewa||!tglKembali)return;const durasi=Math.max(0,(new Date(tglKembali)-new Date(tglSewa))/86400000);let subtotal=0;document.querySelectorAll('.alat-select').forEach((sel,i)=>{const opt=sel.options[sel.selectedIndex];const jml=parseInt(document.querySelectorAll('.alat-jml')[i]?.value||1);if(!sel.value)return;const harga=parseInt(opt.dataset.harga||0);const s=harga*jml;subtotal+=s;const subEl=document.getElementById(`sub-${sel.closest('.alat-row').id.split('-')[1]}`);if(subEl)subEl.textContent='Rp '+s.toLocaleString('id')+'/hari'});const total=subtotal*durasi;document.getElementById('total-preview').style.display='block';document.getElementById('prev-durasi').textContent=durasi+' hari';document.getElementById('prev-subtotal').textContent='Rp '+subtotal.toLocaleString('id')+' / hari';document.getElementById('prev-total').textContent='Rp '+total.toLocaleString('id')}
function openKembali(id,tglRen){document.getElementById('k-id').value=id;document.getElementById('k-ren').value=tglRen;document.getElementById('k-ren-display').textContent=new Date(tglRen).toLocaleDateString('id-ID',{day:'numeric',month:'long',year:'numeric'});document.getElementById('k-tgl').value='<?= date('Y-m-d') ?>';document.getElementById('k-denda').value=0;document.getElementById('k-info').textContent='';openModal('modal-kembali');hitungDenda()}
function hitungDenda(){const tglRen=document.getElementById('k-ren').value,tglAkt=document.getElementById('k-tgl').value,info=document.getElementById('k-info');if(!tglRen||!tglAkt)return;const selisih=Math.floor((new Date(tglAkt)-new Date(tglRen))/86400000);if(selisih>0){info.style.color='#c0392b';info.textContent=`⚠ Terlambat ${selisih} hari. Isi denda jika ada.`}else if(selisih<0){info.style.color='#27ae72';info.textContent=`✓ Dikembalikan ${Math.abs(selisih)} hari lebih awal.`;document.getElementById('k-denda').value=0}else{info.style.color='var(--muted)';info.textContent='Dikembalikan tepat waktu.';document.getElementById('k-denda').value=0}}
document.querySelector('[onclick="openModal(\'modal-buat\')"]').addEventListener('click',()=>{const c=document.getElementById('alat-container');if(c.children.length===0)tambahBaris()});
</script>
</body></html>
<?php mysqli_close($conn); ?>
