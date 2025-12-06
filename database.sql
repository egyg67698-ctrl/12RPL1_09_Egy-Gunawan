CREATE DATABASE IF NOT EXISTS `aplikasi_cuti` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `aplikasi_cuti`;

-- Drop existing tables if they exist (untuk reset database)
DROP TABLE IF EXISTS saldo_cuti;
DROP TABLE IF EXISTS pengajuan_cuti;
DROP TABLE IF EXISTS jenis_cuti;
DROP TABLE IF EXISTS pengguna;

CREATE TABLE IF NOT EXISTS pengguna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  hash_password VARCHAR(255) NOT NULL,
  peran ENUM('karyawan','atasan','admin') NOT NULL DEFAULT 'karyawan',
  id_atasan INT NULL,
  departemen VARCHAR(100) NULL,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_email (email),
  INDEX idx_peran (peran)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS jenis_cuti (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  deskripsi VARCHAR(255) NULL,
  kuota_default INT NOT NULL DEFAULT 12,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pengajuan_cuti (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_pengguna INT NOT NULL,
  id_jenis_cuti INT NOT NULL,
  tanggal_mulai DATE NOT NULL,
  tanggal_selesai DATE NOT NULL,
  jumlah_hari INT NOT NULL,
  alasan TEXT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  id_atasan INT NULL,
  catatan_atasan TEXT NULL,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_pengguna_status (id_pengguna, status),
  INDEX idx_atasan_status (id_atasan, status),
  INDEX idx_tanggal (tanggal_mulai, tanggal_selesai)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS saldo_cuti (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_pengguna INT NOT NULL,
  id_jenis_cuti INT NOT NULL,
  tahun INT NOT NULL,
  kuota INT NOT NULL,
  UNIQUE KEY uq_saldo (id_pengguna, id_jenis_cuti, tahun),
  INDEX idx_pengguna_tahun (id_pengguna, tahun)
) ENGINE=InnoDB;

-- Add foreign key constraints (setelah semua tabel dibuat)
ALTER TABLE pengguna ADD CONSTRAINT fk_pengguna_atasan FOREIGN KEY (id_atasan) REFERENCES pengguna(id) ON DELETE SET NULL;
ALTER TABLE pengajuan_cuti ADD CONSTRAINT fk_pc_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna(id) ON DELETE CASCADE;
ALTER TABLE pengajuan_cuti ADD CONSTRAINT fk_pc_jenis_cuti FOREIGN KEY (id_jenis_cuti) REFERENCES jenis_cuti(id);
ALTER TABLE pengajuan_cuti ADD CONSTRAINT fk_pc_atasan FOREIGN KEY (id_atasan) REFERENCES pengguna(id) ON DELETE SET NULL;
ALTER TABLE saldo_cuti ADD CONSTRAINT fk_sc_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna(id) ON DELETE CASCADE;
ALTER TABLE saldo_cuti ADD CONSTRAINT fk_sc_jenis_cuti FOREIGN KEY (id_jenis_cuti) REFERENCES jenis_cuti(id) ON DELETE CASCADE;

-- Seed data (menggunakan IGNORE untuk menghindari duplikasi)
INSERT IGNORE INTO jenis_cuti (nama, deskripsi, kuota_default) VALUES
  ('Cuti Tahunan', 'Cuti tahunan reguler', 12),
  ('Cuti Sakit', 'Cuti karena sakit', 0),
  ('Cuti Melahirkan', 'Cuti melahirkan', 90),
  ('Cuti Haid', 'Cuti haid', 2);

-- Seed users (password untuk semua: 'password')
INSERT IGNORE INTO pengguna (nama, email, hash_password, peran, id_atasan, departemen) VALUES
  ('Admin HR', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, 'HR'),
  ('Atasan Satu', 'atasan@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'atasan', NULL, 'Engineering'),
  ('Karyawan Satu', 'karyawan@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'karyawan', 2, 'Engineering'),
  ('Karyawan Dua', 'karyawan2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'karyawan', 2, 'Marketing');

-- Seed balances for current year
SET @year := YEAR(CURDATE());
INSERT IGNORE INTO saldo_cuti (id_pengguna, id_jenis_cuti, tahun, kuota) VALUES
  (3, 1, @year, 12),
  (4, 1, @year, 12); 