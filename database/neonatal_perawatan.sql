-- Rujukan neonatal tahap 2b: imunisasi & profilaksis, perawatan awal, tindakan stabilisasi
-- prarujukan, dan asesmen nyeri NIPS bayi baru lahir.
-- Jalankan setelah database/neonatal_dasar.sql.
-- Aman dijalankan ulang (CREATE TABLE IF NOT EXISTS; MariaDB 10.2+).
--
-- Daftar pilihan, tindakan, dan kategori NIPS diatur di application/config/neonatal_perawatan.php.
-- Nilai SET di bawah harus sama dengan kunci di config tersebut.

-- -----------------------------------------------------------------------------
-- 1. Imunisasi, perawatan awal, dan NIPS: satu baris per kunjungan bayi (relasi 1:1).
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `t_neonatus_perawatan` (
    `id_kunjungan` int(11) NOT NULL,

    -- 'belum' tidak boleh dipilih bersama imunisasi lain (dicek di aplikasi).
    `imunisasi` set('vit_k1','salep_mata','hb0','hbig','polio1','belum') DEFAULT NULL,

    -- 'tidak_ada' tidak boleh dipilih bersama perawatan lain (dicek di aplikasi).
    `perawatan_awal` set('tidak_ada','observasi','pmk','penghangat','o2','bantuan_lanjut','infus','ogt') DEFAULT NULL,

    -- Enam item NIPS: tangisan 0-2, lainnya 0-1. Diisi lengkap atau dikosongkan semua.
    `nips_wajah` tinyint unsigned DEFAULT NULL,
    `nips_tangis` tinyint unsigned DEFAULT NULL,
    `nips_napas` tinyint unsigned DEFAULT NULL,
    `nips_lengan` tinyint unsigned DEFAULT NULL,
    `nips_tungkai` tinyint unsigned DEFAULT NULL,
    `nips_kesadaran` tinyint unsigned DEFAULT NULL,
    `nips_waktu` datetime DEFAULT NULL,

    -- Hasil hitung disimpan bersama versi aturan agar hasil lama tetap dapat ditelusuri.
    `nips_skor` tinyint unsigned DEFAULT NULL,
    `nips_zona` enum('hijau','kuning','merah') DEFAULT NULL,
    `versi_aturan` varchar(40) DEFAULT NULL,

    `id_user_pencatat` int(11) DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id_kunjungan`),
    CONSTRAINT `fk_neonatus_perawatan_kunjungan` FOREIGN KEY (`id_kunjungan`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE CASCADE,

    CONSTRAINT `chk_neonatus_nips` CHECK (
        (`nips_wajah` IS NULL OR `nips_wajah` <= 1)
        AND (`nips_tangis` IS NULL OR `nips_tangis` <= 2)
        AND (`nips_napas` IS NULL OR `nips_napas` <= 1)
        AND (`nips_lengan` IS NULL OR `nips_lengan` <= 1)
        AND (`nips_tungkai` IS NULL OR `nips_tungkai` <= 1)
        AND (`nips_kesadaran` IS NULL OR `nips_kesadaran` <= 1)
        AND (`nips_skor` IS NULL OR `nips_skor` <= 7)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- 2. Tindakan stabilisasi prarujukan bayi: satu baris per tindakan yang sudah dinilai.
-- Tindakan yang belum dinilai tidak memiliki baris.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `t_neonatus_tindakan` (
    `id_kunjungan` int(11) NOT NULL,
    `kode` varchar(30) NOT NULL COMMENT 'Kunci tindakan di config neonatal_perawatan',
    `status` enum('ya','tidak') NOT NULL,
    `keterangan` varchar(255) DEFAULT NULL COMMENT 'Metode / alat / dosis',
    `waktu` datetime DEFAULT NULL COMMENT 'Waktu pemberian; hanya bila status ya',
    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id_kunjungan`, `kode`),
    CONSTRAINT `fk_neonatus_tindakan_kunjungan` FOREIGN KEY (`id_kunjungan`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE CASCADE,
    CONSTRAINT `chk_neonatus_tindakan_waktu` CHECK (`waktu` IS NULL OR `status` = 'ya')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
