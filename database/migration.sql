-- ========================================================
-- SISTEM INFORMASI AKADEMIK & KESISWAAN (SIAKAD)
-- PONDOK PESANTREN MIFTAHUL ARIFIN PATOKAN BANTARAN
-- Database Schema Migration
-- ========================================================

CREATE DATABASE IF NOT EXISTS `mifa_siakad` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `mifa_siakad`;

-- 1. TABEL PENGGUNA & MULTI-ROLE
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(150) NOT NULL,
  `role` ENUM('admin', 'guru', 'guru_piket', 'yayasan', 'wali') NOT NULL DEFAULT 'admin',
  `email_wa` VARCHAR(100) NULL,
  `status` ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. TABEL DATA SANTRI (UMUM & MONDOK)
CREATE TABLE IF NOT EXISTS `santri` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nis` VARCHAR(30) NOT NULL UNIQUE,
  `nama` VARCHAR(150) NOT NULL,
  `gender` ENUM('Putra', 'Putri') NOT NULL DEFAULT 'Putra',
  `tempat_lahir` VARCHAR(100) NULL,
  `tanggal_lahir` DATE NULL,
  `sekolah_formal` VARCHAR(100) NOT NULL,
  `kelas_madin` VARCHAR(100) NOT NULL,
  `status_mondok` ENUM('Mondok', 'Tidak Mondok') NOT NULL DEFAULT 'Mondok',
  `asrama` VARCHAR(100) NOT NULL DEFAULT 'Asrama Al-Ghazali 01',
  `wali` VARCHAR(150) NOT NULL,
  `wa_wali` VARCHAR(30) NOT NULL,
  `alamat` TEXT NULL,
  `foto` VARCHAR(255) NULL,
  `qr_token` VARCHAR(64) NULL,
  `uid_rfid` VARCHAR(50) NULL UNIQUE,
  `status` ENUM('Aktif', 'Lulus', 'Keluar') NOT NULL DEFAULT 'Aktif',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. TABEL RELASI WALI SANTRI (SUPPORT MULTI-ANAK)
CREATE TABLE IF NOT EXISTS `wali_santri_relasi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `santri_nis` VARCHAR(30) NOT NULL,
  `hubungan` VARCHAR(50) DEFAULT 'Wali Santri',
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. TABEL PENDAFTAR PSB ONLINE
CREATE TABLE IF NOT EXISTS `psb_pendaftar` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `no_daftar` VARCHAR(40) NOT NULL UNIQUE,
  `nama` VARCHAR(150) NOT NULL,
  `nik` VARCHAR(30) NULL,
  `gender` ENUM('Putra', 'Putri') NOT NULL,
  `tempat_lahir` VARCHAR(100) NULL,
  `tanggal_lahir` DATE NULL,
  `asal_sekolah` VARCHAR(150) NOT NULL,
  `pilihan_program` TEXT NOT NULL COMMENT 'JSON array atau string program: asrama, madin, smp, sma',
  `pilihan_formal` VARCHAR(50) NULL,
  `pilihan_madin` VARCHAR(50) NULL,
  `nama_wali` VARCHAR(150) NOT NULL,
  `wa_wali` VARCHAR(30) NOT NULL,
  `alamat` TEXT NULL,
  `berkas_kk` VARCHAR(255) NULL,
  `berkas_akta` VARCHAR(255) NULL,
  `berkas_ijazah` VARCHAR(255) NULL,
  `status` ENUM('Menunggu Validasi', 'Diterima', 'Ditolak') NOT NULL DEFAULT 'Menunggu Validasi',
  `catatan` TEXT NULL,
  `tanggal` DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. TABEL JADWAL PELAJARAN (MADIN, SMP, SMA)
CREATE TABLE IF NOT EXISTS `jadwal_pelajaran` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `jenjang` ENUM('Madin', 'SMP', 'SMA') NOT NULL,
  `kelas` VARCHAR(50) NOT NULL,
  `hari` ENUM('Sabtu', 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat') NOT NULL,
  `jam_mulai` TIME NOT NULL,
  `jam_selesai` TIME NOT NULL,
  `mata_pelajaran` VARCHAR(100) NOT NULL,
  `guru_nama` VARCHAR(150) NOT NULL,
  `ruang` VARCHAR(50) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. TABEL JURNAL MENGAJAR HARIAN GURU
CREATE TABLE IF NOT EXISTS `jurnal_mengajar` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `guru_username` VARCHAR(60) NOT NULL,
  `guru_nama` VARCHAR(150) NOT NULL,
  `tanggal` DATE NOT NULL,
  `jenjang` VARCHAR(50) NOT NULL,
  `kelas` VARCHAR(50) NOT NULL,
  `mata_pelajaran` VARCHAR(100) NOT NULL,
  `jam_ke` VARCHAR(30) NOT NULL,
  `materi` TEXT NOT NULL,
  `catatan_kelas` TEXT NULL,
  `hadir` INT DEFAULT 0,
  `sakit` INT DEFAULT 0,
  `izin` INT DEFAULT 0,
  `alpa` INT DEFAULT 0,
  `status_pertemuan` ENUM('Selesai', 'Terkendala', 'Ujian', 'Diganti') NOT NULL DEFAULT 'Selesai',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. TABEL ABSENSI KELAS (AKADEMIK NILAI PER MAPEL)
CREATE TABLE IF NOT EXISTS `absensi_kelas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `jadwal_id` INT NULL,
  `santri_nis` VARCHAR(30) NOT NULL,
  `tanggal` DATE NOT NULL,
  `mata_pelajaran` VARCHAR(100) NOT NULL,
  `status` ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') NOT NULL DEFAULT 'Hadir',
  `catatan` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. TABEL ABSENSI GERBANG QR (GURU PIKET DATANG & PULANG)
CREATE TABLE IF NOT EXISTS `absensi_gerbang_qr` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `santri_nis` VARCHAR(30) NOT NULL,
  `nama_santri` VARCHAR(150) NOT NULL,
  `tanggal` DATE NOT NULL,
  `jam_datang` TIME NULL,
  `jam_pulang` TIME NULL,
  `status` ENUM('Hadir', 'Terlambat', 'Alpa', 'Izin') NOT NULL DEFAULT 'Hadir',
  `notif_datang_sent` TINYINT(1) NOT NULL DEFAULT 0,
  `notif_pulang_sent` TINYINT(1) NOT NULL DEFAULT 0,
  `notif_alpa_sent` TINYINT(1) NOT NULL DEFAULT 0,
  `waktu_scan_datang` DATETIME NULL,
  `waktu_scan_pulang` DATETIME NULL,
  `pembina_scan` VARCHAR(100) NULL,
  UNIQUE KEY `nis_tanggal` (`santri_nis`, `tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. TABEL TAGIHAN & PEMBAYARAN SPP MULTI-UNIT
CREATE TABLE IF NOT EXISTS `tagihan_spp` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `santri_nis` VARCHAR(30) NOT NULL,
  `nama_santri` VARCHAR(150) NOT NULL,
  `jenis_unit` ENUM('Pondok/Asrama', 'Madin', 'SMP', 'SMA') NOT NULL,
  `periode_bulan` INT NOT NULL,
  `periode_tahun` INT NOT NULL,
  `nominal` DECIMAL(12, 2) NOT NULL,
  `status` ENUM('Belum Lunas', 'Lunas') NOT NULL DEFAULT 'Belum Lunas',
  `tanggal_bayar` DATETIME NULL,
  `metode` VARCHAR(50) NULL,
  `no_kwitansi` VARCHAR(50) NULL,
  `petugas` VARCHAR(100) NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. TABEL PENGATURAN WHATSAPP GATEWAY
CREATE TABLE IF NOT EXISTS `pengaturan_wa` (
  `id` INT PRIMARY KEY,
  `provider` ENUM('fonnte', 'wablas') NOT NULL DEFAULT 'fonnte',
  `api_token` TEXT NOT NULL,
  `sender_number` VARCHAR(30) NULL,
  `jam_masuk_batas` TIME NOT NULL DEFAULT '07:15:00',
  `jam_pulang_mulai` TIME NOT NULL DEFAULT '14:30:00',
  `template_datang` TEXT NOT NULL,
  `template_pulang` TEXT NOT NULL,
  `template_alpa` TEXT NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ========================================================
-- MIGRATION PATCH: INTEGRASI KARTU RFID-RC522 (ESP32) & FOTO/TTL SANTRI
-- ========================================================
ALTER TABLE `santri` 
  ADD COLUMN IF NOT EXISTS `tempat_lahir` VARCHAR(100) NULL AFTER `gender`,
  ADD COLUMN IF NOT EXISTS `tanggal_lahir` DATE NULL AFTER `tempat_lahir`,
  ADD COLUMN IF NOT EXISTS `foto` VARCHAR(255) NULL AFTER `alamat`,
  ADD COLUMN IF NOT EXISTS `uid_rfid` VARCHAR(50) UNIQUE NULL AFTER `qr_token`;

