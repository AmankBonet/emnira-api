-- Hasil pemeriksaan laboratorium yang sudah dilaksanakan di faskes perujuk (tab Pemeriksaan).
-- Semua hasil opsional: puskesmas tidak selalu memiliki fasilitas lab lengkap.
-- Satu baris = satu kali pemeriksaan; boleh dicatat berulang (contoh Hb ulang setelah perdarahan).
-- Jalankan setelah database/observasi_meows.sql. Aman dijalankan ulang (CREATE TABLE IF NOT EXISTS).
--
-- Batas nilai di CHECK hanya batas masuk akal untuk mencegah salah ketik, bukan nilai rujukan klinis.
-- Nilai protein_urin sama dengan kolom proteinuria pada t_kunjungan_observasi.

CREATE TABLE IF NOT EXISTS `t_kunjungan_lab` (
    `id_lab` int(11) NOT NULL AUTO_INCREMENT,
    `id_kunjungan` int(11) NOT NULL,
    `waktu_pemeriksaan` datetime NOT NULL,
    `id_user_pemeriksa` int(11) DEFAULT NULL,

    `hb_gdl` decimal(4,1) DEFAULT NULL COMMENT 'LOINC 718-7; hemoglobin g/dL',
    `trombosit_ribu` smallint unsigned DEFAULT NULL COMMENT 'LOINC 777-3; trombosit 10^3/uL',
    `leukosit_ribu` decimal(5,1) DEFAULT NULL COMMENT 'LOINC 6690-2; leukosit 10^3/uL',
    `protein_urin` enum('negatif','trace','plus_1','plus_2','plus_3','plus_4') DEFAULT NULL
        COMMENT 'LOINC 5804-0; dipstick',

    -- Triple eliminasi; NULL = tidak ada data.
    `hiv` enum('non_reaktif','reaktif') DEFAULT NULL,
    `sifilis` enum('non_reaktif','reaktif') DEFAULT NULL,
    `hbsag` enum('non_reaktif','reaktif') DEFAULT NULL COMMENT 'Hepatitis B',

    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id_lab`),
    KEY `idx_lab_kunjungan_waktu` (`id_kunjungan`, `waktu_pemeriksaan`),
    CONSTRAINT `fk_lab_kunjungan` FOREIGN KEY (`id_kunjungan`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE CASCADE,

    -- Batas sama dengan application/config/pemeriksaan_lab.php.
    CONSTRAINT `chk_lab_hb` CHECK (`hb_gdl` IS NULL OR `hb_gdl` BETWEEN 1 AND 25),
    CONSTRAINT `chk_lab_trombosit` CHECK (`trombosit_ribu` IS NULL OR `trombosit_ribu` BETWEEN 1 AND 2000),
    CONSTRAINT `chk_lab_leukosit` CHECK (`leukosit_ribu` IS NULL OR `leukosit_ribu` BETWEEN 0.1 AND 200),

    -- Pemeriksaan tanpa satu pun hasil tidak bermakna.
    CONSTRAINT `chk_lab_terisi` CHECK (
        `hb_gdl` IS NOT NULL
        OR `trombosit_ribu` IS NOT NULL
        OR `leukosit_ribu` IS NOT NULL
        OR `protein_urin` IS NOT NULL
        OR `hiv` IS NOT NULL
        OR `sifilis` IS NOT NULL
        OR `hbsag` IS NOT NULL
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
