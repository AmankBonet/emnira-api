-- Triple eliminasi (HIV, sifilis, hepatitis B) pada hasil lab di tab Pemeriksaan.
-- Jalankan setelah database/pemeriksaan_lab.sql dan SEBELUM kode versi ini dipakai,
-- karena form lab, detail rujukan, dan PDF langsung memakai kolom-kolom ini.
-- Aman dijalankan ulang (butuh MariaDB 10.2+).
--
-- Kunci enum harus sama dengan application/config/pemeriksaan_lab.php.
-- NULL = tidak ada data, termasuk untuk semua hasil lab lama.

ALTER TABLE `t_kunjungan_lab`
    ADD COLUMN IF NOT EXISTS `hiv` enum('non_reaktif','reaktif') DEFAULT NULL
        AFTER `protein_urin`,
    ADD COLUMN IF NOT EXISTS `sifilis` enum('non_reaktif','reaktif') DEFAULT NULL
        AFTER `hiv`,
    ADD COLUMN IF NOT EXISTS `hbsag` enum('non_reaktif','reaktif') DEFAULT NULL COMMENT 'Hepatitis B'
        AFTER `sifilis`;

-- Aturan lama menolak catatan yang hanya berisi hasil triple eliminasi.
ALTER TABLE `t_kunjungan_lab`
    DROP CONSTRAINT IF EXISTS `chk_lab_terisi`;

ALTER TABLE `t_kunjungan_lab`
    ADD CONSTRAINT `chk_lab_terisi` CHECK (
        `hb_gdl` IS NOT NULL
        OR `trombosit_ribu` IS NOT NULL
        OR `leukosit_ribu` IS NOT NULL
        OR `protein_urin` IS NOT NULL
        OR `hiv` IS NOT NULL
        OR `sifilis` IS NOT NULL
        OR `hbsag` IS NOT NULL
    );
