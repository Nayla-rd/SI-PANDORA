-- Skema database: Manajemen Stok Obat dan Transaksi Apotek
-- Import lewat phpMyAdmin (tab Import) atau: mysql -u root < schema.sql

CREATE DATABASE IF NOT EXISTS apotek
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE apotek;

-- 1. Pengguna dengan 3 peran
CREATE TABLE users (
  id_user       INT AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(100) NOT NULL,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','apoteker','kasir') NOT NULL DEFAULT 'kasir',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Kategori obat
CREATE TABLE kategori (
  id_kategori   INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 3. Supplier
CREATE TABLE supplier (
  id_supplier   INT AUTO_INCREMENT PRIMARY KEY,
  nama_supplier VARCHAR(100) NOT NULL,
  telepon       VARCHAR(20),
  alamat        VARCHAR(255)
) ENGINE=InnoDB;

-- 4. Katalog obat (data master)
CREATE TABLE obat (
  id_obat      INT AUTO_INCREMENT PRIMARY KEY,
  kode_obat    VARCHAR(30)  NOT NULL UNIQUE,
  nama_obat    VARCHAR(120) NOT NULL,
  id_kategori  INT NOT NULL,
  satuan       VARCHAR(20)  NOT NULL,          -- tablet, botol, strip, dll
  harga_jual   DECIMAL(12,2) NOT NULL CHECK (harga_jual >= 0),
  stok_minimum INT NOT NULL DEFAULT 10,
  FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5. Stok per batch (dasar FEFO dan peringatan kedaluwarsa)
CREATE TABLE batch_obat (
  id_batch         INT AUTO_INCREMENT PRIMARY KEY,
  id_obat          INT NOT NULL,
  id_supplier      INT NOT NULL,
  no_batch         VARCHAR(50) NOT NULL,
  tgl_kedaluwarsa  DATE NOT NULL,
  stok             INT NOT NULL DEFAULT 0 CHECK (stok >= 0),
  harga_beli       DECIMAL(12,2) NOT NULL CHECK (harga_beli >= 0),
  tgl_masuk        DATE NOT NULL,
  UNIQUE KEY uq_obat_batch (id_obat, no_batch),
  FOREIGN KEY (id_obat) REFERENCES obat(id_obat)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 6. Transaksi penjualan (header)
CREATE TABLE transaksi (
  id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
  no_transaksi VARCHAR(30) NOT NULL UNIQUE,
  id_user      INT NOT NULL,                   -- kasir yang melayani
  tanggal      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total        DECIMAL(14,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (id_user) REFERENCES users(id_user)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 7. Detail transaksi (item per batch)
CREATE TABLE detail_transaksi (
  id_detail     INT AUTO_INCREMENT PRIMARY KEY,
  id_transaksi  INT NOT NULL,
  id_batch      INT NOT NULL,
  jumlah        INT NOT NULL CHECK (jumlah > 0),
  harga_satuan  DECIMAL(12,2) NOT NULL,
  subtotal      DECIMAL(14,2) NOT NULL,
  FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi)
    ON UPDATE CASCADE ON DELETE CASCADE,
  FOREIGN KEY (id_batch) REFERENCES batch_obat(id_batch)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 8. Riwayat perubahan stok (audit trail)
CREATE TABLE log_stok (
  id_log      INT AUTO_INCREMENT PRIMARY KEY,
  id_batch    INT NOT NULL,
  id_user     INT NOT NULL,
  jenis       ENUM('masuk','keluar','koreksi') NOT NULL,
  jumlah      INT NOT NULL,
  keterangan  VARCHAR(255),
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_batch) REFERENCES batch_obat(id_batch)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  FOREIGN KEY (id_user) REFERENCES users(id_user)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Data awal (contoh)
INSERT INTO kategori (nama_kategori) VALUES
  ('Analgesik'), ('Antibiotik'), ('Vitamin'), ('Obat Batuk dan Flu');

INSERT INTO supplier (nama_supplier, telepon, alamat) VALUES
  ('PT Sehat Farma', '081234567890', 'Ponorogo');

-- Catatan: akun admin dibuat lewat PHP agar password di-hash, contoh:
--   echo password_hash('admin123', PASSWORD_DEFAULT);
-- lalu tempel hasilnya ke INSERT INTO users (...) di bawah ini.
