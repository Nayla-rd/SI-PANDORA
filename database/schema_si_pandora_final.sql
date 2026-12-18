DROP DATABASE IF EXISTS si_pandora;
CREATE DATABASE si_pandora
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE si_pandora;

CREATE TABLE users (
  id_user    INT AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(100) NOT NULL,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('admin','petugas') NOT NULL DEFAULT 'petugas',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE stok_darah (
  id_stok         INT AUTO_INCREMENT PRIMARY KEY,
  golongan_darah  VARCHAR(3) NOT NULL UNIQUE,
  jumlah_stok     INT NOT NULL DEFAULT 0 CHECK (jumlah_stok >= 0)
) ENGINE=InnoDB;

CREATE TABLE pendonor (
  id_pendonor     INT AUTO_INCREMENT PRIMARY KEY,
  nama            VARCHAR(100) NOT NULL,
  nik             CHAR(16) NOT NULL UNIQUE,
  no_hp           VARCHAR(20),
  golongan_darah  VARCHAR(3) NOT NULL,
  terakhir_donor  DATE NULL,
  FOREIGN KEY (golongan_darah) REFERENCES stok_darah(golongan_darah)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE transaksi_darah (
  id_transaksi       INT AUTO_INCREMENT PRIMARY KEY,
  jenis_transaksi    ENUM('masuk','keluar') NOT NULL,
  golongan_darah     VARCHAR(3) NOT NULL,
  jumlah_kantong     INT NOT NULL CHECK (jumlah_kantong > 0),
  id_pendonor        INT NULL,
  keterangan_tujuan  VARCHAR(150) NOT NULL,
  tanggal            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_user            INT NOT NULL,
  FOREIGN KEY (golongan_darah) REFERENCES stok_darah(golongan_darah)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  FOREIGN KEY (id_pendonor) REFERENCES pendonor(id_pendonor)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  FOREIGN KEY (id_user) REFERENCES users(id_user)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO stok_darah (golongan_darah, jumlah_stok) VALUES
  ('A+', 0), ('A-', 0), ('B+', 0), ('B-', 0),
  ('AB+', 0), ('AB-', 0), ('O+', 0), ('O-', 0);
