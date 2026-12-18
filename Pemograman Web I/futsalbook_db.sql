SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

-- 1. Tabel users (pelanggan & admin)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `hp` VARCHAR(25) NOT NULL DEFAULT '',
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('pelanggan', 'admin') NOT NULL DEFAULT 'pelanggan',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel lapangan
CREATE TABLE `lapangan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(80) NOT NULL,
  `jenis` VARCHAR(40) NOT NULL,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `buka` TINYINT UNSIGNED NOT NULL DEFAULT 8,
  `tutup` TINYINT UNSIGNED NOT NULL DEFAULT 23,
  `tarif_biasa` INT UNSIGNED NOT NULL DEFAULT 100000,
  `tarif_sabtu` INT UNSIGNED NOT NULL DEFAULT 120000,
  `tarif_minggu` INT UNSIGNED NOT NULL DEFAULT 150000,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel booking
CREATE TABLE `booking` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `lapangan_id` INT UNSIGNED NOT NULL,
  `tanggal` DATE NOT NULL,
  `jam_mulai` VARCHAR(5) NOT NULL,
  `jam_selesai` VARCHAR(5) NOT NULL,
  `durasi` TINYINT UNSIGNED NOT NULL,
  `total` INT UNSIGNED NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `hp` VARCHAR(25) NOT NULL,
  `catatan` VARCHAR(255) DEFAULT '',
  `status` ENUM(
    'Menunggu Pembayaran',
    'Menunggu Verifikasi',
    'Terkonfirmasi',
    'Ditolak',
    'Dibatalkan'
  ) NOT NULL DEFAULT 'Menunggu Pembayaran',
  `catatan_admin` VARCHAR(255) DEFAULT '',
  `batas_bayar` BIGINT UNSIGNED NOT NULL,
  `dibuat` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_lap_tgl_jam` (`lapangan_id`, `tanggal`, `jam_mulai`),
  CONSTRAINT `fk_booking_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_booking_lapangan` FOREIGN KEY (`lapangan_id`) REFERENCES `lapangan` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel pembayaran (DP 50% & bukti transfer)
CREATE TABLE `pembayaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT UNSIGNED NOT NULL,
  `jumlah` INT UNSIGNED NOT NULL,
  `status` VARCHAR(40) NOT NULL DEFAULT 'Belum dibayar',
  `bukti` LONGTEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pembayaran_booking` (`booking_id`),
  CONSTRAINT `fk_pembayaran_booking` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel blokir (tutup jadwal oleh admin)
CREATE TABLE `blokir` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lapangan_id` INT UNSIGNED NOT NULL,
  `tanggal` DATE NOT NULL,
  `mulai` VARCHAR(5) NOT NULL,
  `selesai` VARCHAR(5) NOT NULL,
  `ket` VARCHAR(120) DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_blokir_lap_tgl` (`lapangan_id`, `tanggal`),
  CONSTRAINT `fk_blokir_lapangan` FOREIGN KEY (`lapangan_id`) REFERENCES `lapangan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data awal lapangan (Bab 5.4 Laporan)
INSERT INTO `lapangan` (`id`, `nama`, `jenis`, `aktif`, `buka`, `tutup`, `tarif_biasa`, `tarif_sabtu`, `tarif_minggu`) VALUES
(1, 'Futsal 1', 'Futsal', 1, 8, 23, 100000, 120000, 150000),
(2, 'Futsal 2', 'Futsal', 1, 8, 23, 100000, 120000, 150000),
(3, 'Mini Soccer 1', 'Mini Soccer', 1, 8, 23, 150000, 180000, 220000),
(4, 'Mini Soccer 2', 'Mini Soccer', 1, 8, 23, 150000, 180000, 220000);

-- Akun admin awal (email: admin@futsalbook.com | password: admin123)
INSERT INTO `users` (`id`, `nama`, `email`, `hp`, `password`, `role`) VALUES
(1, 'Admin Futsal Mustang', 'admin@futsalbook.com', '', '8f756a813d4651962727e3b6d4dc25891802f755346c04248086578916634136', 'admin');

COMMIT;