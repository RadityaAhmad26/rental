<?php
// ============================================================
//  KONEKSI DATABASE — PUNCAK
// ============================================================

define('DB_HOST',    'localhost');
define('DB_USER',    'root');       // ← sesuaikan
define('DB_PASS',    '');           // ← sesuaikan
define('DB_NAME',    'puncak_rental');
define('DB_PORT',    3306);
define('DB_CHARSET', 'utf8mb4');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

if (!$conn) {
    die('<div style="font-family:sans-serif;padding:30px;color:#c0392b">
        <strong>❌ Koneksi database gagal.</strong><br>
        Pastikan MySQL berjalan dan database <code>' . DB_NAME . '</code> sudah dibuat.<br>
        Error: <em>' . mysqli_connect_error() . '</em>
    </div>');
}

mysqli_set_charset($conn, DB_CHARSET);
mysqli_query($conn, "SET time_zone = '+07:00'");

// ── Auto-create tabel users + seed 1 akun admin default ───
mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS users (
      id_user    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      nama       VARCHAR(100) NOT NULL,
      username   VARCHAR(50)  NOT NULL UNIQUE,
      password   VARCHAR(255) NOT NULL,
      role       ENUM('Admin','Operator') NOT NULL DEFAULT 'Operator',
      aktif      TINYINT(1) NOT NULL DEFAULT 1,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$cek = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS n FROM users"));
if ((int)$cek['n'] === 0) {
    $hash = password_hash('admin123', PASSWORD_BCRYPT);
    $stmt = mysqli_prepare($conn,
        "INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)"
    );
    $nama  = 'Administrator';
    $uname = 'admin';
    $role  = 'Admin';
    mysqli_stmt_bind_param($stmt, 'ssss', $nama, $uname, $hash, $role);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}