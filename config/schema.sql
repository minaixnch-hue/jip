-- ============================================================
-- SISTEM INFORMASI PENGGAJIAN KARYAWAN
-- Berdasarkan Skripsi: Deni Irawan (107091002960)
-- Database: penggajian
-- ============================================================

CREATE DATABASE IF NOT EXISTS penggajian CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE penggajian;

-- 1. Tabel JABATAN
CREATE TABLE IF NOT EXISTS `jabatan` (
  `kd_jabatan` varchar(4) NOT NULL,
  `nm_jabatan` varchar(100) NOT NULL,
  `gaji_pokok` int(10) NOT NULL DEFAULT 0,
  `uang_transport` int(10) NOT NULL DEFAULT 0,
  `uang_makan` int(10) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`kd_jabatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. Tabel PTKP (Penghasilan Tidak Kena Pajak)
CREATE TABLE IF NOT EXISTS `ptkp` (
  `id_ptkp` int(4) NOT NULL AUTO_INCREMENT,
  `kd_ptkp` varchar(12) NOT NULL,
  `total_ptkp` int(10) NOT NULL DEFAULT 0,
  `keterangan` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_ptkp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Tabel KARYAWAN
CREATE TABLE IF NOT EXISTS `karyawan` (
  `kd_karyawan` varchar(5) NOT NULL,
  `nik` varchar(20) NOT NULL,
  `nm_karyawan` varchar(100) NOT NULL,
  `kd_jabatan` varchar(4) DEFAULT NULL,
  `kelamin` varchar(10) DEFAULT NULL,
  `agama` varchar(20) DEFAULT NULL,
  `alamat` varchar(100) DEFAULT NULL,
  `no_telp` varchar(20) DEFAULT NULL,
  `tempat_lahir` varchar(20) DEFAULT NULL,
  `tgl_lahir` date DEFAULT NULL,
  `status_kawin` enum('Kawin','Belum Kawin') DEFAULT 'Belum Kawin',
  `jumlah_anak` int(3) DEFAULT 0,
  `id_ptkp` int(4) DEFAULT NULL,
  `tgl_masuk` date DEFAULT NULL,
  `no_rekening` varchar(30) DEFAULT NULL,
  `nama_bank` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`kd_karyawan`),
  UNIQUE KEY `nik` (`nik`),
  KEY `kd_jabatan` (`kd_jabatan`),
  KEY `id_ptkp` (`id_ptkp`),
  CONSTRAINT `karyawan_ibfk_1` FOREIGN KEY (`kd_jabatan`) REFERENCES `jabatan` (`kd_jabatan`) ON DELETE SET NULL,
  CONSTRAINT `karyawan_ibfk_2` FOREIGN KEY (`id_ptkp`) REFERENCES `ptkp` (`id_ptkp`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Tabel USERS
CREATE TABLE IF NOT EXISTS `users` (
  `kd_user` varchar(3) NOT NULL,
  `kd_karyawan` varchar(5) DEFAULT NULL,
  `nm_user` varchar(100) NOT NULL,
  `username` char(20) NOT NULL,
  `password` varchar(200) NOT NULL,
  `level` int(10) NOT NULL DEFAULT 5 COMMENT '1=Admin, 2=HRD, 3=Accounting&Finance, 4=Direktur, 5=Karyawan',
  PRIMARY KEY (`kd_user`),
  UNIQUE KEY `username` (`username`),
  KEY `kd_karyawan` (`kd_karyawan`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`kd_karyawan`) REFERENCES `karyawan` (`kd_karyawan`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Tabel ABSENSI
CREATE TABLE IF NOT EXISTS `absensi` (
  `id` int(4) NOT NULL AUTO_INCREMENT,
  `kd_karyawan` varchar(12) NOT NULL,
  `tanggal` date NOT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_keluar` time DEFAULT NULL,
  `status_masuk` enum('0','1','2','3') DEFAULT '0' COMMENT '0=Hadir, 1=Izin, 2=Sakit, 3=Alpha',
  `keterangan` varchar(100) DEFAULT NULL,
  `kd_user` varchar(12) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_absensi` (`kd_karyawan`,`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 6. Tabel LEMBUR
CREATE TABLE IF NOT EXISTS `lembur` (
  `id` int(4) NOT NULL AUTO_INCREMENT,
  `kd_karyawan` varchar(12) NOT NULL,
  `tanggal` date NOT NULL,
  `jam_masuk` time NOT NULL,
  `jam_keluar` time NOT NULL,
  `jml_jam` int(3) DEFAULT 0,
  `uang_lembur` int(50) DEFAULT 0,
  `total_upah` int(50) DEFAULT 0,
  `keterangan` varchar(100) DEFAULT NULL,
  `kd_user` varchar(12) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 7. Tabel XENDIT_BATCH (batch transfer gaji via Xendit)
CREATE TABLE IF NOT EXISTS `xendit_batch` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `periode` varchar(7) NOT NULL,
  `total_karyawan` int(5) DEFAULT 0,
  `total_nominal` bigint(20) DEFAULT 0,
  `status` enum('pending','processing','done','failed') DEFAULT 'pending',
  `kd_user` varchar(4) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 8. Tabel PEMINJAMAN
CREATE TABLE IF NOT EXISTS `peminjaman` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_pinjaman` varchar(20) DEFAULT NULL,
  `kd_karyawan` varchar(5) NOT NULL,
  `tanggal` date NOT NULL,
  `besar_pinjaman` int(10) NOT NULL DEFAULT 0,
  `keterangan` varchar(100) DEFAULT NULL,
  `status_lunas` enum('Hutang','Lunas') DEFAULT 'Hutang',
  `status` enum('Pending','Disetujui','Ditolak') DEFAULT 'Pending',
  `kd_user` varchar(4) DEFAULT NULL,
  `no_penggajian` int(10) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kd_karyawan` (`kd_karyawan`),
  CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`kd_karyawan`) REFERENCES `karyawan` (`kd_karyawan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 9. Tabel PENGGAJIAN
CREATE TABLE IF NOT EXISTS `penggajian` (
  `no_penggajian` int(10) NOT NULL AUTO_INCREMENT,
  `kd_karyawan` varchar(5) NOT NULL,
  `periode_penggajian` varchar(7) NOT NULL COMMENT 'Format: YYYY-MM',
  `tanggal` date NOT NULL,
  `gaji_pokok` int(10) DEFAULT 0,
  `tunj_transport` int(10) DEFAULT 0,
  `tunj_makan` int(10) DEFAULT 0,
  `total_lembur` int(10) DEFAULT 0,
  `total_bonus` int(10) DEFAULT 0,
  `total_pinjaman` int(10) DEFAULT 0,
  `pph21_sebulan` int(10) DEFAULT 0,
  `gaji_bersih` int(10) DEFAULT 0,
  `status_bayar` enum('Belum','Sudah') DEFAULT 'Belum',
  `tanggal_bayar` date DEFAULT NULL,
  `kd_user` varchar(4) DEFAULT NULL,
  `xendit_batch_id` int(10) DEFAULT NULL,
  `xendit_disbursement_id` varchar(100) DEFAULT NULL COMMENT 'ID disbursement dari Xendit',
  `xendit_external_id` varchar(100) DEFAULT NULL COMMENT 'external_id unik yang dikirim ke Xendit',
  `xendit_status` varchar(30) DEFAULT NULL COMMENT 'queued|processed|failed',
  `waktu_transfer` datetime DEFAULT NULL,
  PRIMARY KEY (`no_penggajian`),
  UNIQUE KEY `unique_penggajian` (`kd_karyawan`,`periode_penggajian`),
  CONSTRAINT `penggajian_ibfk_1` FOREIGN KEY (`kd_karyawan`) REFERENCES `karyawan` (`kd_karyawan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 10. Tabel PPH21
CREATE TABLE IF NOT EXISTS `pph21` (
  `no_pph21` int(10) NOT NULL AUTO_INCREMENT,
  `kd_karyawan` varchar(5) NOT NULL,
  `periode_gaji` varchar(7) NOT NULL COMMENT 'Format: YYYY-MM',
  `tanggal` date NOT NULL,
  `gaji_pokok` int(10) DEFAULT 0,
  `tunj_transport` int(10) DEFAULT 0,
  `tunj_makan` int(10) DEFAULT 0,
  `total_lembur` int(10) DEFAULT 0,
  `total_bonus` int(10) DEFAULT 0,
  `bruto` int(10) DEFAULT 0,
  `biaya_jabatan` int(10) DEFAULT 0,
  `netto_sebulan` int(10) DEFAULT 0,
  `netto_setahun` int(10) DEFAULT 0,
  `total_ptkp` int(10) DEFAULT 0,
  `pkp` int(10) DEFAULT 0,
  `pph21_setahun` int(10) DEFAULT 0,
  `pph21_sebulan` int(10) DEFAULT 0,
  `kd_user` varchar(4) DEFAULT NULL,
  PRIMARY KEY (`no_pph21`),
  UNIQUE KEY `unique_pph21` (`kd_karyawan`,`periode_gaji`),
  CONSTRAINT `pph21_ibfk_1` FOREIGN KEY (`kd_karyawan`) REFERENCES `karyawan` (`kd_karyawan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
