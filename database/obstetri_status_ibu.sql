-- Status ibu pada GPA: hamil, pascasalin, atau pascakeguguran.
-- Jalankan setelah database/obstetri.sql dan SEBELUM kode versi ini dipakai,
-- karena daftar pasien dan rekam medis langsung membaca kolom status_ibu.
-- Aman dijalankan ulang (butuh MariaDB 10.2+).
--
-- Ibu yang sudah tidak hamil ditulis tanpa G (contoh rujukan perdarahan postpartum: P1A0),
-- sehingga gravida NULL. P atau A sudah termasuk kehamilan yang baru berakhir.
-- Data lama dianggap hamil, sesuai aturan yang berlaku saat data itu diisi.

ALTER TABLE `t_kunjungan_obstetri`
    ADD COLUMN IF NOT EXISTS `status_ibu` enum('hamil','pascasalin','pascakeguguran') NOT NULL DEFAULT 'hamil'
        COMMENT 'Selain hamil: kode ditulis tanpa G'
        AFTER `id_kunjungan`;

-- Aturan lama dilepas lebih dulu karena mewajibkan G dan P + A < G.
ALTER TABLE `t_kunjungan_obstetri`
    DROP CONSTRAINT IF EXISTS `chk_obstetri_gravida`,
    DROP CONSTRAINT IF EXISTS `chk_obstetri_gpa`;

ALTER TABLE `t_kunjungan_obstetri`
    MODIFY COLUMN `gravida` tinyint unsigned DEFAULT NULL
        COMMENT 'SIMRS: obs_gravida; termasuk kehamilan saat ini; NULL bila tidak sedang hamil',
    MODIFY COLUMN `kode_gpa` varchar(20) AS (
        CONCAT(
            IF(`status_ibu` = 'hamil', CONCAT('G', `gravida`), ''),
            'P', `partus`, 'A', `abortus`
        )
    ) STORED COMMENT 'Contoh: G3P1A1 atau P1A0; disalin ke t_kunjungan.status_obstetri';

-- IS NOT NULL wajib ditulis: CHECK yang bernilai NULL dianggap lolos oleh database.
ALTER TABLE `t_kunjungan_obstetri`
    ADD CONSTRAINT `chk_obstetri_gravida` CHECK (
        (`status_ibu` = 'hamil' AND `gravida` IS NOT NULL AND `gravida` BETWEEN 1 AND 20)
        OR (`status_ibu` <> 'hamil' AND `gravida` IS NULL)
    ),
    ADD CONSTRAINT `chk_obstetri_gpa` CHECK (
        (`status_ibu` = 'hamil' AND `partus` + `abortus` < `gravida`)
        OR (`status_ibu` = 'pascasalin' AND `partus` >= 1 AND `partus` + `abortus` <= 20)
        OR (`status_ibu` = 'pascakeguguran' AND `abortus` >= 1 AND `partus` + `abortus` <= 20)
    );
