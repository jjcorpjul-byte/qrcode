CREATE DATABASE IF NOT EXISTS `indosafe_qrcode` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `indosafe_qrcode`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(50) NOT NULL,
  `nama` VARCHAR(150) NOT NULL,
  `kategori` VARCHAR(100) NOT NULL DEFAULT '',
  `satuan` VARCHAR(30) NOT NULL DEFAULT 'pcs',
  `ukuran` VARCHAR(50) NOT NULL DEFAULT '',
  `vendor` VARCHAR(100) NOT NULL DEFAULT '',
  `stok` INT NOT NULL DEFAULT 0,
  `stok_minimum` INT NOT NULL DEFAULT 0,
  `keterangan` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_items_kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transaksi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id` INT UNSIGNED NOT NULL,
  `tipe` ENUM('masuk', 'keluar') NOT NULL,
  `jumlah` INT NOT NULL,
  `catatan` VARCHAR(255) NOT NULL DEFAULT '',
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_transaksi_item` (`item_id`),
  KEY `idx_transaksi_user` (`user_id`),
  KEY `idx_transaksi_created` (`created_at`),
  CONSTRAINT `fk_transaksi_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Akun admin default: username "admin", password "admin123"
INSERT IGNORE INTO `users` (`username`, `password`, `nama_lengkap`, `role`) VALUES
('admin', '$2y$10$hqedC4dgeqnYoczh7fsZ9Oz9VmjAWDo2v8KWJzSMscQ6Vgtho5oV2', 'Administrator', 'admin');
