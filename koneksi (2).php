<?php
// ============================================================
//  KONEKSI DATABASE — PUNCAK RENTAL
//  Import dulu file database/puncak_rental.sql lewat phpMyAdmin.
// ============================================================

define('DB_HOST',    'localhost');
define('DB_USER',    'root');       // sesuaikan jika hosting berbeda
define('DB_PASS',    '');           // sesuaikan jika pakai password MySQL
define('DB_NAME',    'puncak_rental');
define('DB_PORT',    3306);
define('DB_CHARSET', 'utf8mb4');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

if (!$conn) {
    die('<div style="font-family:sans-serif;padding:30px;color:#c0392b;line-height:1.7">
        <strong>❌ Koneksi database gagal.</strong><br>
        Pastikan MySQL/XAMPP aktif dan database <code>' . DB_NAME . '</code> sudah diimport.<br>
        File SQL tersedia di folder: <code>database/puncak_rental.sql</code><br>
        Error: <em>' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8') . '</em>
    </div>');
}

mysqli_set_charset($conn, DB_CHARSET);
mysqli_query($conn, "SET time_zone = '+07:00'");
