<?php
require_once 'auth.php';
require_admin();

require_once 'koneksi.php';
require_once 'includes/layout.php';

$msg = '';
$err = '';

/* =========================================================
   TAMBAH ALAT
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah') {

    $nama     = trim($_POST['nama_alat'] ?? '');
    $kat      = (int)($_POST['id_kategori'] ?? 0);
    $harga    = (int)($_POST['harga_per_hari'] ?? 0);
    $stok     = (int)($_POST['stok_total'] ?? 1);
    $kondisi  = $_POST['kondisi'] ?? 'Baik';
    $ket      = trim($_POST['keterangan'] ?? '');

    $foto = '';

    // Upload Foto
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {

        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }

        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);

        $namaFoto = time() . '_' . rand(100,999) . '.' . $ext;

        move_uploaded_file(
            $_FILES['foto']['tmp_name'],
            'uploads/' . $namaFoto
        );

        $foto = $namaFoto;
    }

    if ($nama === '' || $kat <= 0 || $harga <= 0) {

        $err = 'Nama, kategori, dan harga wajib diisi.';

    } else {

        $st = mysqli_prepare(
            $conn,
            "INSERT INTO alat
            (
                nama_alat,
                id_kategori,
                harga_per_hari,
                stok_total,
                stok_tersedia,
                kondisi,
                keterangan,
                foto
            )
            VALUES
            (?, ?, ?, ?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $st,
            'siiiisss',
            $nama,
            $kat,
            $harga,
            $stok,
            $stok,
            $kondisi,
            $ket,
            $foto
        );

        if (mysqli_stmt_execute($st)) {

            $msg = "Alat berhasil ditambahkan.";

        } else {

            $err = mysqli_error($conn);
        }

        mysqli_stmt_close($st);
    }
}

/* =========================================================
   EDIT ALAT
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'edit') {

    $id       = (int)$_POST['id_alat'];
    $nama     = trim($_POST['nama_alat'] ?? '');
    $kat      = (int)$_POST['id_kategori'];
    $harga    = (int)$_POST['harga_per_hari'];
    $stok     = (int)$_POST['stok_total'];
    $kondisi  = $_POST['kondisi'] ?? 'Baik';
    $ket      = trim($_POST['keterangan'] ?? '');

    // Ambil foto lama
    $q = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT foto FROM alat WHERE id_alat=$id")
    );

    $foto = $q['foto'];

    // Upload foto baru
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {

        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }

        // Hapus foto lama
        if ($foto && file_exists('uploads/' . $foto)) {
            unlink('uploads/' . $foto);
        }

        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);

        $namaFoto = time() . '_' . rand(100,999) . '.' . $ext;

        move_uploaded_file(
            $_FILES['foto']['tmp_name'],
            'uploads/' . $namaFoto
        );

        $foto = $namaFoto;
    }

    $st = mysqli_prepare(
        $conn,
        "UPDATE alat SET
            nama_alat=?,
            id_kategori=?,
            harga_per_hari=?,
            stok_total=?,
            kondisi=?,
            keterangan=?,
            foto=?
        WHERE id_alat=?"
    );

    mysqli_stmt_bind_param(
        $st,
        'siissssi',
        $nama,
        $kat,
        $harga,
        $stok,
        $kondisi,
        $ket,
        $foto,
        $id
    );

    if (mysqli_stmt_execute($st)) {

        $msg = 'Alat berhasil diperbarui.';

    } else {

        $err = mysqli_error($conn);
    }

    mysqli_stmt_close($st);
}

/* =========================================================
   HAPUS ALAT
========================================================= */
if (isset($_GET['hapus'])) {

    $id = (int)$_GET['hapus'];

    $cek = mysqli_fetch_assoc(
        mysqli_query(
            $conn,
            "SELECT COUNT(*) AS n
             FROM detail_sewa
             WHERE id_alat=$id"
        )
    );

    if ((int)$cek['n'] > 0) {

        $err = 'Alat tidak bisa dihapus karena pernah disewa.';

    } else {

        // Hapus foto
        $q = mysqli_fetch_assoc(
            mysqli_query($conn, "SELECT foto FROM alat WHERE id_alat=$id")
        );

        if ($q && $q['foto'] && file_exists('uploads/' . $q['foto'])) {

            unlink('uploads/' . $q['foto']);
        }

        mysqli_query($conn, "DELETE FROM alat WHERE id_alat=$id");

        $msg = 'Alat berhasil dihapus.';
    }
}

$kategori_list = mysqli_query(
    $conn,
    "SELECT * FROM kategori ORDER BY nama_kategori"
);

$data = mysqli_query(
    $conn,
    "SELECT a.*, k.nama_kategori
     FROM alat a
     JOIN kategori k
     ON a.id_kategori = k.id_kategori
     ORDER BY k.nama_kategori, a.nama_alat"
);
?>

<?php puncak_head('Inventaris Alat') ?>

</head>
<body>

<div class="layout">

<?php puncak_sidebar('alat') ?>

<div class="main">

<div class="topbar">

<div class="page-title">
Inventaris Alat
</div>

<div class="topbar-right">

<button class="btn btn-gold"
onclick="openModal('modal-tambah')">

Tambah Alat

</button>

</div>

</div>

<div class="content">

<?php if($msg): ?>
<div class="alert alert-success">
<?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>

<?php if($err): ?>
<div class="alert alert-error">
<?= htmlspecialchars($err) ?>
</div>
<?php endif; ?>

<div class="card">

<div class="card-head">

<div class="card-title">
Daftar Alat
</div>

</div>

<div class="tbl-wrap">

<table>

<thead>

<tr>
<th>#</th>
<th>Foto</th>
<th>Nama Alat</th>
<th>Kategori</th>
<th>Harga/Hari</th>
<th>Stok</th>
<th>Kondisi</th>
<th>Aksi</th>
</tr>

</thead>

<tbody>

<?php $no=1; while($r=mysqli_fetch_assoc($data)): ?>

<tr>

<td><?= $no++ ?></td>

<td>

<?php if($r['foto']): ?>

<img
src="uploads/<?= htmlspecialchars($r['foto']) ?>"
width="70"
height="70"
style="
object-fit:cover;
border-radius:10px;
border:1px solid rgba(255,255,255,.1)
">

<?php else: ?>

<div style="
width:70px;
height:70px;
background:#111;
display:flex;
align-items:center;
justify-content:center;
border-radius:10px;
font-size:11px;
color:#777;
">
No Image
</div>

<?php endif; ?>

</td>

<td>
<?= htmlspecialchars($r['nama_alat']) ?>
</td>

<td>
<?= htmlspecialchars($r['nama_kategori']) ?>
</td>

<td>
Rp<?= number_format($r['harga_per_hari']) ?>
</td>

<td>
<?= $r['stok_total'] ?>
</td>

<td>
<?= $r['kondisi'] ?>
</td>

<td>

<div style="display:flex;gap:8px">

<button
class="btn btn-blue"
onclick='editAlat(<?= json_encode($r) ?>)'>

Edit

</button>

<a
class="btn btn-red"
href="?hapus=<?= $r['id_alat'] ?>"
onclick="return confirm('Hapus alat ini?')">

Hapus

</a>

</div>

</td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

</div>

</div>

</div>

</div>

<!-- =====================================================
     MODAL TAMBAH
====================================================== -->

<div class="overlay" id="modal-tambah">

<div class="modal">

<div class="modal-head">

<div class="modal-title">
Tambah Alat
</div>

<button class="modal-close"
onclick="closeModal('modal-tambah')">
X
</button>

</div>

<form method="POST"
      enctype="multipart/form-data">

<input type="hidden" name="aksi" value="tambah">

<div class="form-body">

<div class="form-grid">

<div class="field form-full">
<label>Nama Alat</label>
<input type="text"
       name="nama_alat"
       required>
</div>

<div class="field">

<label>Kategori</label>

<select name="id_kategori" required>

<option value="">Pilih Kategori</option>

<?php
mysqli_data_seek($kategori_list,0);
while($k=mysqli_fetch_assoc($kategori_list)):
?>

<option value="<?= $k['id_kategori'] ?>">
<?= htmlspecialchars($k['nama_kategori']) ?>
</option>

<?php endwhile; ?>

</select>

</div>

<div class="field">

<label>Kondisi</label>

<select name="kondisi">

<option value="Baik">Baik</option>
<option value="Cukup">Cukup</option>
<option value="Rusak">Rusak</option>

</select>

</div>

<div class="field">
<label>Harga / Hari</label>

<input type="number"
       name="harga_per_hari"
       required>
</div>

<div class="field">
<label>Jumlah Stok</label>

<input type="number"
       name="stok_total"
       value="1"
       min="1"
       required>
</div>

<div class="field form-full">

<label>Foto Alat</label>

<input type="file"
       name="foto"
       accept="image/*">

</div>

<div class="field form-full">

<label>Keterangan</label>

<input type="text"
       name="keterangan">

</div>

</div>

</div>

<div class="form-footer">

<button type="button"
        class="btn btn-ghost"
        onclick="closeModal('modal-tambah')">

Batal

</button>

<button type="submit"
        class="btn btn-gold">

Simpan

</button>

</div>

</form>

</div>

</div>

<!-- =====================================================
     MODAL EDIT
====================================================== -->

<div class="overlay" id="modal-edit">

<div class="modal">

<div class="modal-head">

<div class="modal-title">
Edit Alat
</div>

<button class="modal-close"
onclick="closeModal('modal-edit')">
X
</button>

</div>

<form method="POST"
      enctype="multipart/form-data">

<input type="hidden" name="aksi" value="edit">

<input type="hidden" name="id_alat" id="e-id">

<div class="form-body">

<div class="form-grid">

<div class="field form-full">
<label>Nama Alat</label>

<input type="text"
       name="nama_alat"
       id="e-nama"
       required>

</div>

<div class="field">

<label>Kategori</label>

<select name="id_kategori"
        id="e-kat"
        required>

<?php
mysqli_data_seek($kategori_list,0);
while($k=mysqli_fetch_assoc($kategori_list)):
?>

<option value="<?= $k['id_kategori'] ?>">
<?= htmlspecialchars($k['nama_kategori']) ?>
</option>

<?php endwhile; ?>

</select>

</div>

<div class="field">

<label>Kondisi</label>

<select name="kondisi"
        id="e-kondisi">

<option value="Baik">Baik</option>
<option value="Cukup">Cukup</option>
<option value="Rusak">Rusak</option>

</select>

</div>

<div class="field">

<label>Harga / Hari</label>

<input type="number"
       name="harga_per_hari"
       id="e-harga"
       required>

</div>

<div class="field">

<label>Jumlah Stok</label>

<input type="number"
       name="stok_total"
       id="e-stok"
       required>

</div>

<div class="field form-full">

<label>Upload Foto Baru</label>

<input type="file"
       name="foto"
       accept="image/*">

</div>

<div class="field form-full">

<label>Keterangan</label>

<input type="text"
       name="keterangan"
       id="e-ket">

</div>

</div>

</div>

<div class="form-footer">

<button type="button"
        class="btn btn-ghost"
        onclick="closeModal('modal-edit')">

Batal

</button>

<button type="submit"
        class="btn btn-gold">

Update

</button>

</div>

</form>

</div>

</div>

<script>

function openModal(id) {

    document.getElementById(id).classList.add('open');
}

function closeModal(id) {

    document.getElementById(id).classList.remove('open');
}

function editAlat(r) {

    document.getElementById('e-id').value = r.id_alat;
    document.getElementById('e-nama').value = r.nama_alat;
    document.getElementById('e-kat').value = r.id_kategori;
    document.getElementById('e-kondisi').value = r.kondisi;
    document.getElementById('e-harga').value = r.harga_per_hari;
    document.getElementById('e-stok').value = r.stok_total;
    document.getElementById('e-ket').value = r.keterangan ?? '';

    openModal('modal-edit');
}

document.querySelectorAll('.overlay').forEach(o => {

    o.addEventListener('click', function(e){

        if(e.target === o){

            o.classList.remove('open');
        }

    });

});

</script>

</body>
</html>

<?php mysqli_close($conn); ?>