-- ============================================================
-- Database: db_karyawan (aplikasi karyawan-wa)
-- Import via phpMyAdmin atau: mysql -u root < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS db_karyawan
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_karyawan;

-- ------------------------------------------------------------
-- Tabel karyawan
-- ------------------------------------------------------------
DROP TABLE IF EXISTS absensi;
DROP TABLE IF EXISTS karyawan;

CREATE TABLE karyawan (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nik         VARCHAR(20)  NOT NULL UNIQUE,
  nama        VARCHAR(100) NOT NULL,
  jabatan     VARCHAR(100) NOT NULL,
  no_hp       VARCHAR(20)  NOT NULL,
  email       VARCHAR(100) NOT NULL UNIQUE,
  alamat      VARCHAR(255) NOT NULL,
  password    VARCHAR(255) NOT NULL,
  role        ENUM('admin','karyawan') NOT NULL DEFAULT 'karyawan',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel absensi (satu karyawan hanya boleh punya satu baris per tanggal)
-- ------------------------------------------------------------
CREATE TABLE absensi (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  id_karyawan INT NOT NULL,
  tanggal     DATE NOT NULL,
  jam_masuk   TIME NULL,
  jam_pulang  TIME NULL,
  status      VARCHAR(30) NOT NULL DEFAULT 'Hadir',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_karyawan_tanggal (id_karyawan, tanggal),
  CONSTRAINT fk_absensi_karyawan
    FOREIGN KEY (id_karyawan) REFERENCES karyawan (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Akun admin awal
--   Email   : admin@karyawan-wa.local
--   Password: admin123   (sudah di-hash dengan password_hash bcrypt)
-- ------------------------------------------------------------
INSERT INTO karyawan (nik, nama, jabatan, no_hp, email, alamat, password, role) VALUES
('198001011980010101', 'Administrator', 'Admin', '6281234567890',
 'admin@karyawan-wa.local', 'Kantor Pusat',
 '$2y$10$gHOjAlljMu9dKRzBVs2O3ebYE3Quz/SUABoXoWH9thQ31CyvbNLFW',
 'admin');
