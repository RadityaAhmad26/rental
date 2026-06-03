-- ============================================================
-- DATABASE PUNCAK RENTAL
-- Sistem Penyewaan Alat Pendakian
-- Alur terbaru:
--   Pelanggan daftar sendiri lewat daftar.php lalu login.
--   Admin hanya login; akun admin awal dibuat lewat SQL/database.
--
-- Login admin awal:
--   username: admin
--   password: admin123
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
SET NAMES utf8mb4;

DROP DATABASE IF EXISTS `puncak_rental`;
CREATE DATABASE `puncak_rental` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `puncak_rental`;

-- ============================================================
-- TABEL USER LOGIN
-- ============================================================
CREATE TABLE `users` (
  `id_user` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('Admin','Pelanggan') NOT NULL DEFAULT 'Pelanggan',
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`nama`, `username`, `password`, `role`, `aktif`) VALUES
('Administrator', 'admin', '$2y$12$8GhRn2qtTVOF8fc7y7gKcOTmJHOpAE5.D1t/NEJbtz2KpHifQiBPC', 'Admin', 1);

-- ============================================================
-- TABEL MASTER
-- ============================================================
CREATE TABLE `kategori` (
  `id_kategori` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `uq_kategori_nama` (`nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `alat` (
  `id_alat` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_kategori` INT UNSIGNED NOT NULL,
  `nama_alat` VARCHAR(150) NOT NULL,
  `harga_per_hari` INT UNSIGNED NOT NULL DEFAULT 0,
  `stok_total` INT UNSIGNED NOT NULL DEFAULT 1,
  `stok_tersedia` INT UNSIGNED NOT NULL DEFAULT 1,
  `kondisi` ENUM('Baik','Cukup','Rusak') NOT NULL DEFAULT 'Baik',
  `keterangan` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_alat`),
  KEY `idx_alat_kategori` (`id_kategori`),
  CONSTRAINT `fk_alat_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_stok_valid` CHECK (`stok_tersedia` <= `stok_total`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pelanggan` (
  `id_pelanggan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_user` INT UNSIGNED NULL,
  `nama` VARCHAR(120) NOT NULL,
  `no_hp` VARCHAR(25) NOT NULL,
  `email` VARCHAR(120) NULL,
  `no_ktp` VARCHAR(40) NULL,
  `alamat` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pelanggan`),
  UNIQUE KEY `uq_pelanggan_user` (`id_user`),
  KEY `idx_pelanggan_nama` (`nama`),
  CONSTRAINT `fk_pelanggan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABEL TRANSAKSI
-- Menunggu Konfirmasi = dibuat oleh pelanggan, belum disetujui admin.
-- Aktif = sudah dikonfirmasi admin dan stok sudah dikurangi.
-- ============================================================
CREATE TABLE `transaksi_sewa` (
  `id_transaksi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pelanggan` INT UNSIGNED NOT NULL,
  `tgl_sewa` DATE NOT NULL,
  `tgl_kembali_rencana` DATE NOT NULL,
  `tgl_kembali_aktual` DATE NULL,
  `total_bayar` INT UNSIGNED NOT NULL DEFAULT 0,
  `denda` INT UNSIGNED NOT NULL DEFAULT 0,
  `catatan` TEXT NULL,
  `status` ENUM('Menunggu Konfirmasi','Aktif','Selesai','Terlambat','Dibatalkan') NOT NULL DEFAULT 'Menunggu Konfirmasi',
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_transaksi`),
  KEY `idx_trans_pelanggan` (`id_pelanggan`),
  KEY `idx_trans_status` (`status`),
  KEY `idx_trans_created_by` (`created_by`),
  CONSTRAINT `fk_trans_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_trans_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_tanggal_sewa` CHECK (`tgl_kembali_rencana` > `tgl_sewa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `detail_sewa` (
  `id_detail` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_transaksi` INT UNSIGNED NOT NULL,
  `id_alat` INT UNSIGNED NOT NULL,
  `jumlah` INT UNSIGNED NOT NULL DEFAULT 1,
  `harga_saat_sewa` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_detail`),
  KEY `idx_detail_transaksi` (`id_transaksi`),
  KEY `idx_detail_alat` (`id_alat`),
  CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi_sewa` (`id_transaksi`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_detail_alat` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABEL SERVIS ALAT
-- ============================================================
CREATE TABLE `riwayat_servis` (
  `id_servis` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_alat` INT UNSIGNED NOT NULL,
  `tgl_masuk` DATE NOT NULL,
  `tgl_selesai` DATE NULL,
  `keterangan` TEXT NULL,
  `biaya` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('Dalam Servis','Selesai') NOT NULL DEFAULT 'Dalam Servis',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_servis`),
  KEY `idx_servis_alat` (`id_alat`),
  KEY `idx_servis_status` (`status`),
  CONSTRAINT `fk_servis_alat` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- VIEW DASHBOARD & LAPORAN
-- ============================================================
CREATE VIEW `v_sewa_aktif` AS
SELECT
  t.id_transaksi,
  p.nama AS nama_penyewa,
  p.no_hp,
  a.nama_alat,
  k.nama_kategori AS kategori,
  t.tgl_sewa,
  t.tgl_kembali_rencana,
  t.status,
  ds.jumlah,
  ds.harga_saat_sewa,
  (ds.jumlah * ds.harga_saat_sewa * GREATEST(1, DATEDIFF(t.tgl_kembali_rencana, t.tgl_sewa))) AS subtotal,
  DATEDIFF(CURDATE(), t.tgl_kembali_rencana) AS hari_terlambat
FROM transaksi_sewa t
JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
JOIN detail_sewa ds ON t.id_transaksi = ds.id_transaksi
JOIN alat a ON ds.id_alat = a.id_alat
JOIN kategori k ON a.id_kategori = k.id_kategori
WHERE t.status = 'Aktif';

CREATE VIEW `v_inventaris` AS
SELECT
  a.id_alat,
  a.nama_alat,
  k.nama_kategori AS kategori,
  a.harga_per_hari,
  a.stok_total,
  a.stok_tersedia,
  (a.stok_total - a.stok_tersedia) AS stok_disewa,
  a.kondisi,
  CASE
    WHEN a.kondisi = 'Rusak' OR EXISTS (SELECT 1 FROM riwayat_servis rs WHERE rs.id_alat = a.id_alat AND rs.status = 'Dalam Servis') THEN 'Servis'
    WHEN a.stok_tersedia = 0 THEN 'Habis'
    WHEN a.stok_tersedia < a.stok_total THEN 'Sebagian Disewa'
    ELSE 'Tersedia'
  END AS status_alat
FROM alat a
JOIN kategori k ON a.id_kategori = k.id_kategori;

CREATE VIEW `v_pendapatan_kategori` AS
SELECT
  k.id_kategori,
  k.nama_kategori,
  COALESCE(SUM(ds.jumlah * ds.harga_saat_sewa * GREATEST(1, DATEDIFF(t.tgl_kembali_rencana, t.tgl_sewa))),0) AS total_pendapatan
FROM kategori k
JOIN alat a ON k.id_kategori = a.id_kategori
JOIN detail_sewa ds ON a.id_alat = ds.id_alat
JOIN transaksi_sewa t ON ds.id_transaksi = t.id_transaksi
WHERE t.status IN ('Aktif','Selesai','Terlambat')
GROUP BY k.id_kategori, k.nama_kategori
ORDER BY total_pendapatan DESC;

-- ============================================================
-- DATA CONTOH AWAL
-- ============================================================
INSERT INTO `kategori` (`nama_kategori`, `deskripsi`) VALUES
('Tenda', 'Perlengkapan tenda dan shelter untuk pendakian'),
('Tas Carrier', 'Tas gunung berbagai kapasitas'),
('Peralatan Masak', 'Kompor, nesting, dan perlengkapan masak outdoor'),
('Penerangan', 'Headlamp, lampu tenda, dan senter');

INSERT INTO `alat` (`id_kategori`, `nama_alat`, `harga_per_hari`, `stok_total`, `stok_tersedia`, `kondisi`, `keterangan`) VALUES
(1, 'Tenda Dome 4 Orang', 75000, 5, 5, 'Baik', 'Double layer, cocok untuk camping keluarga'),
(1, 'Flysheet 3x4 Meter', 25000, 4, 4, 'Baik', 'Pelindung tambahan dari hujan'),
(2, 'Carrier 60L', 35000, 6, 6, 'Baik', 'Rangka kuat dan rain cover'),
(2, 'Carrier 45L', 30000, 4, 4, 'Baik', 'Untuk pendakian ringan'),
(3, 'Kompor Portable Outdoor', 20000, 5, 5, 'Baik', 'Belum termasuk gas'),
(3, 'Nesting Set', 18000, 5, 5, 'Baik', 'Panci outdoor 2-3 orang'),
(4, 'Headlamp Rechargeable', 15000, 8, 8, 'Baik', 'Baterai isi ulang');

-- Contoh tambah admin manual jika dibutuhkan:
-- INSERT INTO users (nama, username, password, role, aktif)
-- VALUES ('Admin 2', 'admin2', '$2y$12$8GhRn2qtTVOF8fc7y7gKcOTmJHOpAE5.D1t/NEJbtz2KpHifQiBPC', 'Admin', 1);
-- Password contoh di atas: admin123. Sebaiknya ganti hash password setelah import.
