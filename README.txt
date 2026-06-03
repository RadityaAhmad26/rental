PUNCAK RENTAL - SISTEM PENYEWAAN ALAT PENDAKIAN
=================================================

Alur login/register terbaru:
1. Pelanggan boleh daftar sendiri lewat daftar.php.
2. Pelanggan login, melihat katalog alat, mengajukan sewa, dan melihat riwayat sewa.
3. Admin tidak daftar dari halaman publik. Akun admin dibuat manual lewat database/SQL.
4. Admin login untuk mengelola kategori, inventaris alat, data pelanggan, transaksi, servis, laporan, dan user.
5. Pengajuan pelanggan masuk sebagai status "Menunggu Konfirmasi".
6. Admin menyetujui pengajuan agar status menjadi "Aktif" dan stok alat baru dikurangi.

Cara menjalankan di XAMPP:
1. Ekstrak folder ini ke: C:\xampp\htdocs\rental
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka phpMyAdmin: http://localhost/phpmyadmin
4. Import file SQL:
   database/puncak_rental.sql
5. Pastikan nama database di koneksi.php adalah:
   puncak_rental
6. Buka website:
   http://localhost/rental/login.php

Login admin awal:
Username : admin
Password : admin123

Halaman penting:
- login.php          : login admin dan pelanggan
- daftar.php         : registrasi pelanggan saja
- katalog.php        : katalog dan pengajuan sewa pelanggan
- riwayat_saya.php   : riwayat sewa pelanggan
- sewa.php           : konfirmasi/kelola transaksi oleh admin
- users.php          : manajemen akun oleh admin

Catatan:
- Halaman daftar.php hanya membuat role Pelanggan.
- Role Admin hanya dibuat manual dari database/SQL.
- Setelah import, sebaiknya ganti password admin awal.
