-- ============================================================
-- MIGRASI: Midtrans Iris  ->  Xendit Disbursement
-- ------------------------------------------------------------
-- Jalankan skrip ini pada database `penggajian` yang SUDAH ADA
-- (yang sebelumnya memakai kolom midtrans_*) untuk berpindah ke
-- skema Xendit tanpa kehilangan data.
--
-- Untuk instalasi baru, cukup gunakan config/schema.sql.
-- ============================================================

USE penggajian;

-- 1. Ganti nama tabel batch
RENAME TABLE `midtrans_batch` TO `xendit_batch`;

-- 2. Rename & tambah kolom pada tabel penggajian
ALTER TABLE `penggajian`
  CHANGE COLUMN `midtrans_batch_id` `xendit_batch_id` int(10) DEFAULT NULL,
  CHANGE COLUMN `midtrans_ref_no`   `xendit_disbursement_id` varchar(100) DEFAULT NULL
        COMMENT 'ID disbursement dari Xendit',
  CHANGE COLUMN `midtrans_status`   `xendit_status` varchar(30) DEFAULT NULL
        COMMENT 'queued|processed|failed',
  ADD COLUMN `xendit_external_id` varchar(100) DEFAULT NULL
        COMMENT 'external_id unik yang dikirim ke Xendit'
        AFTER `xendit_disbursement_id`;

-- Selesai.
