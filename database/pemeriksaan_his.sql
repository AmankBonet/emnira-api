-- Anamnesis keluhan dan kenceng-kenceng / his pada tab Pemeriksaan.
-- Jalankan setelah database/pemeriksaan_obstetri.sql dan SEBELUM kode versi ini dipakai,
-- karena form pemeriksaan langsung menyimpan kolom-kolom ini.
-- Aman dijalankan ulang (IF NOT EXISTS; butuh MariaDB 10.2+).
--
-- Kunci enum harus sama dengan application/config/pemeriksaan_obstetri.php.
-- Pemeriksaan lama dibiarkan NULL karena saat itu keluhan dan his belum dicatat.

ALTER TABLE `t_kunjungan_pemeriksaan_obstetri`
    ADD COLUMN IF NOT EXISTS `keluhan_utama` varchar(500) DEFAULT NULL
        AFTER `id_user_pemeriksa`,
    ADD COLUMN IF NOT EXISTS `keluhan_sejak` datetime DEFAULT NULL
        AFTER `keluhan_utama`,
    ADD COLUMN IF NOT EXISTS `his_status` enum('tidak_ada','jarang','teratur','berkurang') DEFAULT NULL COMMENT 'Kenceng-kenceng / mules'
        AFTER `keluhan_sejak`,
    ADD COLUMN IF NOT EXISTS `his_frekuensi` enum('1','2','3','4','5','gt_5') DEFAULT NULL COMMENT 'Kali per 10 menit'
        AFTER `his_status`,
    ADD COLUMN IF NOT EXISTS `his_frekuensi_jumlah` tinyint unsigned DEFAULT NULL COMMENT 'Jumlah pasti bila his_frekuensi = gt_5'
        AFTER `his_frekuensi`,
    ADD COLUMN IF NOT EXISTS `his_durasi` enum('lt_20','20_40','gt_40') DEFAULT NULL COMMENT 'Detik'
        AFTER `his_frekuensi_jumlah`,
    ADD COLUMN IF NOT EXISTS `his_intensitas` enum('lemah','sedang','kuat') DEFAULT NULL
        AFTER `his_durasi`,
    ADD CONSTRAINT IF NOT EXISTS `chk_pemeriksaan_his_jumlah`
        CHECK (`his_frekuensi_jumlah` IS NULL OR `his_frekuensi_jumlah` BETWEEN 6 AND 20);
