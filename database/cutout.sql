-- =========================================================
-- Database Cutout: pengelola foto produk tanpa background
-- Import file ini lewat phpMyAdmin (tab Import) atau:
--   mysql -u root < database/cutout.sql
-- =========================================================

CREATE DATABASE IF NOT EXISTS cutout
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cutout;

-- Hapus tabel lama supaya file ini bisa di-import ulang
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS foto;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------
-- 1. users: akun pemilik toko / pengguna
-- ---------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  dibuat_pada   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- 2. kategori: kelompok produk milik satu user
--    Relasi: users (1) ---- (N) kategori
-- ---------------------------------------------------------
CREATE TABLE kategori (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  nama        VARCHAR(60)  NOT NULL,
  dibuat_pada DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kategori_user_nama (user_id, nama),
  CONSTRAINT fk_kategori_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- 3. foto: foto produk yang sudah dihapus background-nya
--    Relasi: users (1) ---- (N) foto
--            kategori (1) ---- (N) foto  (boleh kosong)
--    Kalau kategori dihapus, fotonya jadi "Tanpa kategori".
-- ---------------------------------------------------------
CREATE TABLE foto (
  id          INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED      NOT NULL,
  kategori_id INT UNSIGNED      NULL,
  nama_produk VARCHAR(120)      NOT NULL,
  file_asli   VARCHAR(255)      NOT NULL,
  file_hasil  VARCHAR(255)      NOT NULL,
  warna_bg    CHAR(7)           NULL COMMENT 'Contoh: #ffffff. NULL = transparan',
  lebar       SMALLINT UNSIGNED NOT NULL,
  tinggi      SMALLINT UNSIGNED NOT NULL,
  dibuat_pada DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diubah_pada DATETIME          NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_foto_user (user_id),
  KEY idx_foto_kategori (kategori_id),
  CONSTRAINT fk_foto_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_foto_kategori FOREIGN KEY (kategori_id)
    REFERENCES kategori (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- Data contoh (dummy data)
-- Akun demo : demo@cutout.test / demo12345
--             sari@cutout.test / sari12345
-- =========================================================

INSERT INTO users (id, nama, email, password_hash, dibuat_pada) VALUES
  (1, 'Toko Demo', 'demo@cutout.test', '$2y$10$hvUDVHJlLI1EMqSVr5wxv.5/7cwQSzU1YwrLVH/MYS88QKOBu7f/.', '2026-11-20 09:00:00'),
  (2, 'Sari Craft', 'sari@cutout.test', '$2y$10$28EYk0t6RjuhLm7OhpULaOeLKL.C9RlxSlOI0eV/Tacf3SK37P6eW', '2026-11-21 10:30:00');

INSERT INTO kategori (id, user_id, nama, dibuat_pada) VALUES
  (1, 1, 'Makanan & Minuman', '2026-11-20 09:00:00'),
  (2, 1, 'Pakaian',           '2026-11-20 09:00:00'),
  (3, 1, 'Mainan',            '2026-11-20 09:05:00'),
  (4, 2, 'Kerajinan',         '2026-11-21 10:30:00');

INSERT INTO foto (id, user_id, kategori_id, nama_produk, file_asli, file_hasil, warna_bg, lebar, tinggi, dibuat_pada, diubah_pada) VALUES
  (1, 1, 1,    'Mug Kopi Lime',           'uploads/asli/contoh-mug.jpg',  'uploads/hasil/contoh-mug.png',  '#ffffff', 900, 900,  '2026-11-22 08:15:00', NULL),
  (2, 1, 2,    'Kaos Navy Lengan Pendek', 'uploads/asli/contoh-kaos.jpg', 'uploads/hasil/contoh-kaos.png', '#f4e9d8', 900, 900,  '2026-11-22 08:20:00', '2026-11-23 14:02:00'),
  (3, 1, 3,    'Boneka Apel',             'uploads/asli/contoh-apel.jpg', 'uploads/hasil/contoh-apel.png', '#c8f51a', 956, 1646, '2026-11-23 10:45:00', NULL),
  (4, 1, NULL, 'Kaos Navy (latar transparan)', 'uploads/asli/contoh-kaos-2.jpg', 'uploads/hasil/contoh-kaos-2.png', NULL, 900, 900, '2026-11-24 16:30:00', NULL);
