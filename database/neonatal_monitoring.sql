-- Rujukan neonatal tahap 2a: pemantauan berkala bayi (skor Downes + tanda vital) dan
-- data pendamping saat berangkat (berlaku untuk rujukan ibu dan bayi).
-- Jalankan setelah database/neonatal_dasar.sql.
-- Aman dijalankan ulang (CREATE TABLE IF NOT EXISTS, ADD COLUMN IF NOT EXISTS; MariaDB 10.2+).
--
-- Batas tanda vital, zona, dan interval pemantauan diatur di application/config/neonatal_monitoring.php.
-- Skor dan zona disimpan bersama versi aturan agar hasil lama tetap dapat ditelusuri.

-- -----------------------------------------------------------------------------
-- 1. Pemantauan berkala bayi: satu baris = satu kali penilaian (prarujukan dan transport).
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `t_neonatus_monitoring` (
    `id_monitoring` int(11) NOT NULL AUTO_INCREMENT,
    `id_kunjungan` int(11) NOT NULL,
    `waktu_monitoring` datetime NOT NULL,
    `id_user_pencatat` int(11) DEFAULT NULL,

    -- Lima kriteria skor Downes, masing-masing 0-2.
    `downes_napas` tinyint unsigned DEFAULT NULL COMMENT 'Frekuensi napas: 0 <60, 1 60-80, 2 >80',
    `downes_retraksi` tinyint unsigned DEFAULT NULL,
    `downes_sianosis` tinyint unsigned DEFAULT NULL,
    `downes_air_entry` tinyint unsigned DEFAULT NULL,
    `downes_merintih` tinyint unsigned DEFAULT NULL,

    -- Tanda vital.
    `suhu_celsius` decimal(3,1) DEFAULT NULL COMMENT 'Suhu aksila',
    `napas_per_menit` smallint unsigned DEFAULT NULL,
    `nadi_per_menit` smallint unsigned DEFAULT NULL,
    `spo2_persen` tinyint unsigned DEFAULT NULL,
    `o2_tambahan` enum('tidak','ya') DEFAULT NULL COMMENT 'Sedang mendapat oksigen tambahan',
    `gds_mgdl` smallint unsigned DEFAULT NULL COMMENT 'Gula darah sewaktu mg/dL',
    `warna_kulit` enum('kemerahan','sianosis_perifer','sianosis_sentral','pucat','ikterik') DEFAULT NULL,
    `crt_detik` tinyint unsigned DEFAULT NULL COMMENT 'Capillary refill time',
    `tonus` enum('aktif','lemah','lunglai') DEFAULT NULL,
    `tanda_bahaya` set('apnea','kejang') DEFAULT NULL COMMENT 'Satu saja = pemicu merah',
    `keterangan` varchar(500) DEFAULT NULL COMMENT 'Tindakan yang diberikan',

    -- Hasil hitung (application/libraries/Downes.php).
    `downes_skor` tinyint unsigned DEFAULT NULL,
    `downes_zona` enum('hijau','kuning','merah') DEFAULT NULL COMMENT 'Zona dari skor Downes saja',
    `zona` enum('hijau','kuning','merah') NOT NULL COMMENT 'Zona akhir: Downes dan tanda vital',
    `versi_aturan` varchar(40) NOT NULL,

    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id_monitoring`),
    KEY `idx_neonatus_monitoring_waktu` (`id_kunjungan`, `waktu_monitoring`),
    CONSTRAINT `fk_neonatus_monitoring_kunjungan` FOREIGN KEY (`id_kunjungan`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE CASCADE,

    CONSTRAINT `chk_neonatus_downes` CHECK (
        (`downes_napas` IS NULL OR `downes_napas` <= 2)
        AND (`downes_retraksi` IS NULL OR `downes_retraksi` <= 2)
        AND (`downes_sianosis` IS NULL OR `downes_sianosis` <= 2)
        AND (`downes_air_entry` IS NULL OR `downes_air_entry` <= 2)
        AND (`downes_merintih` IS NULL OR `downes_merintih` <= 2)
    ),
    -- Batas masuk akal (mencegah salah ketik), bukan batas normal klinis.
    CONSTRAINT `chk_neonatus_vital` CHECK (
        (`suhu_celsius` IS NULL OR `suhu_celsius` BETWEEN 30 AND 43)
        AND (`napas_per_menit` IS NULL OR `napas_per_menit` <= 150)
        AND (`nadi_per_menit` IS NULL OR `nadi_per_menit` <= 300)
        AND (`spo2_persen` IS NULL OR `spo2_persen` BETWEEN 30 AND 100)
        AND (`gds_mgdl` IS NULL OR `gds_mgdl` BETWEEN 5 AND 600)
        AND (`crt_detik` IS NULL OR `crt_detik` <= 15)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- 2. Pendamping saat berangkat. Petugas pendamping bisa berbeda dengan petugas yang login.
-- -----------------------------------------------------------------------------
ALTER TABLE `t_kunjungan`
    ADD COLUMN IF NOT EXISTS `pendamping_petugas` varchar(255) DEFAULT NULL
        COMMENT 'Nama dan gelar petugas yang mendampingi di ambulans'
        AFTER `id_user_berangkat`,
    ADD COLUMN IF NOT EXISTS `pendamping_petugas_nip` varchar(50) DEFAULT NULL
        COMMENT 'NIP / No. STR petugas pendamping'
        AFTER `pendamping_petugas`,
    ADD COLUMN IF NOT EXISTS `pendamping_keluarga` varchar(255) DEFAULT NULL
        COMMENT 'Nama keluarga / wali pendamping'
        AFTER `pendamping_petugas_nip`,
    ADD COLUMN IF NOT EXISTS `pendamping_keluarga_hubungan` varchar(50) DEFAULT NULL
        COMMENT 'Contoh: suami, ayah, nenek'
        AFTER `pendamping_keluarga`;
