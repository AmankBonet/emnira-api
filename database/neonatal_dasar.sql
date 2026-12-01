-- Fondasi rujukan neonatal (tahap 1): jenis pasien dan identitas bayi baru lahir.
-- Jalankan sebelum memakai versi aplikasi yang memuat menu bayi baru lahir.
-- Aman dijalankan ulang (ADD COLUMN IF NOT EXISTS, CREATE TABLE IF NOT EXISTS; MariaDB 10.2+).
--
-- Rancangan: alur rujukan (status, faskes, kirim/terima, audit) tetap satu di t_kunjungan;
-- data klinis bayi disimpan di tabel t_neonatus* sendiri agar tidak bercampur dengan data ibu.

-- -----------------------------------------------------------------------------
-- 1. Jenis pasien. Data lama otomatis menjadi 'maternal'.
-- -----------------------------------------------------------------------------
ALTER TABLE `t_kunjungan`
    ADD COLUMN IF NOT EXISTS `jenis` enum('maternal','neonatal') NOT NULL DEFAULT 'maternal'
        COMMENT 'maternal = ibu hamil/bersalin/nifas; neonatal = bayi baru lahir'
        AFTER `id_kunjungan`,
    ADD KEY IF NOT EXISTS `idx_kunjungan_jenis` (`jenis`);

-- -----------------------------------------------------------------------------
-- 2. Identitas bayi baru lahir, satu baris per kunjungan neonatal (relasi 1:1).
-- Nama bayi, no. RM, alamat, tanggal registrasi, dan faskes tetap di t_kunjungan.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `t_neonatus` (
    `id_kunjungan` int(11) NOT NULL,

    -- Ibu yang tercatat di EMNIRA (opsional). Data ibu terisi dari sini bila ditautkan.
    `id_kunjungan_ibu` int(11) DEFAULT NULL,

    `waktu_lahir` datetime NOT NULL COMMENT 'Tanggal dan jam lahir; tanggalnya disalin ke t_kunjungan.tgl_lahir',
    `jenis_kelamin` enum('L','P','ambigu') DEFAULT NULL COMMENT 'ambigu = belum dapat ditentukan',

    -- Tetap disimpan walau ibu ditautkan, agar data bayi utuh bila RM ibu kelak dihapus.
    `nama_ibu` varchar(255) NOT NULL,
    `nik_ibu` char(16) DEFAULT NULL,
    `nama_ayah` varchar(255) DEFAULT NULL,

    -- Kehamilan ganda: bayi ke-x dari y.
    `bayi_ke` tinyint unsigned NOT NULL DEFAULT 1,
    `jumlah_bayi` tinyint unsigned NOT NULL DEFAULT 1,

    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id_kunjungan`),
    KEY `idx_neonatus_ibu` (`id_kunjungan_ibu`),
    CONSTRAINT `fk_neonatus_kunjungan` FOREIGN KEY (`id_kunjungan`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE CASCADE,
    -- RM ibu dihapus: tautan dilepas, data bayi tetap ada.
    CONSTRAINT `fk_neonatus_ibu` FOREIGN KEY (`id_kunjungan_ibu`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE SET NULL,

    CONSTRAINT `chk_neonatus_jumlah` CHECK (`jumlah_bayi` BETWEEN 1 AND 5),
    CONSTRAINT `chk_neonatus_urutan` CHECK (`bayi_ke` BETWEEN 1 AND `jumlah_bayi`),
    CONSTRAINT `chk_neonatus_nik` CHECK (`nik_ibu` IS NULL OR `nik_ibu` REGEXP '^[0-9]{16}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
