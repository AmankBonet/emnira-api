-- Rujukan neonatal tahap 2c: riwayat persalinan, antropometri, APGAR, dan resusitasi bayi baru lahir.
-- Jalankan setelah database/neonatal_dasar.sql.
-- Aman dijalankan ulang (CREATE TABLE IF NOT EXISTS; MariaDB 10.2+).
--
-- Daftar pilihan, batas angka, kriteria APGAR, dan tahapan resusitasi diatur di
-- application/config/neonatal_persalinan.php. Pilihan tunggal disimpan sebagai kunci config (varchar)
-- agar daftar dapat ditambah tanpa mengubah tabel; nilai SET harus sama dengan kunci config.

-- -----------------------------------------------------------------------------
-- 1. Riwayat persalinan dan antropometri: satu baris per kunjungan bayi (relasi 1:1).
-- Kolom resusitasi diisi dari tab APGAR & resusitasi.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `t_neonatus_persalinan` (
    `id_kunjungan` int(11) NOT NULL,

    -- Data ibu dan kehamilan.
    `gravida_ibu` varchar(20) DEFAULT NULL COMMENT 'Contoh: G2P1A0',
    `usia_gestasi_minggu` tinyint unsigned DEFAULT NULL,
    `penolong` varchar(30) DEFAULT NULL,
    `steroid_antepartum` varchar(30) DEFAULT NULL,

    -- Skrining triple eliminasi ibu.
    `skrining_hiv` varchar(20) DEFAULT NULL,
    `skrining_hbsag` varchar(20) DEFAULT NULL,
    `skrining_sifilis` varchar(20) DEFAULT NULL,

    -- Proses persalinan.
    `cara_persalinan` varchar(30) DEFAULT NULL,
    `tindakan_penyerta` set('induksi','augmentasi','episiotomi','manual_aid','manual_plasenta','resusitasi_intrauterin','resusitasi_cairan','oksigenasi_ibu','antibiotik_profilaksis','lainnya') DEFAULT NULL,
    `tindakan_penyerta_lain` varchar(255) DEFAULT NULL,
    `waktu_ketuban_pecah` datetime DEFAULT NULL COMMENT 'Lama ketuban pecah dihitung dari waktu lahir bayi',
    `warna_ketuban` varchar(30) DEFAULT NULL,
    `penyulit_utama` varchar(30) DEFAULT NULL,

    -- Lama kala persalinan.
    `kala1_jam` decimal(4,1) DEFAULT NULL,
    `kala2_menit` smallint unsigned DEFAULT NULL,
    `kala3_menit` smallint unsigned DEFAULT NULL,
    `kala4_jam` decimal(3,1) DEFAULT NULL,

    -- Antropometri saat lahir.
    `bb_gram` smallint unsigned DEFAULT NULL,
    `pb_cm` decimal(4,1) DEFAULT NULL,
    `lk_cm` decimal(4,1) DEFAULT NULL,
    `ld_cm` decimal(4,1) DEFAULT NULL,

    -- Tahapan resusitasi saat lahir; 'tidak_dilakukan' tidak boleh dipilih bersama tahapan lain.
    `resusitasi` set('tidak_dilakukan','langkah_awal','o2_aliran_bebas','vtp','vtp_mrsopa','intubasi','kompresi','cpap','obat') DEFAULT NULL,

    `id_user_pencatat` int(11) DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id_kunjungan`),
    CONSTRAINT `fk_neonatus_persalinan_kunjungan` FOREIGN KEY (`id_kunjungan`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE CASCADE,

    -- Batas masuk akal (mencegah salah ketik), bukan batas normal klinis; sama dengan config.
    CONSTRAINT `chk_neonatus_persalinan_angka` CHECK (
        (`usia_gestasi_minggu` IS NULL OR `usia_gestasi_minggu` BETWEEN 20 AND 45)
        AND (`kala1_jam` IS NULL OR `kala1_jam` <= 72)
        AND (`kala2_menit` IS NULL OR `kala2_menit` <= 600)
        AND (`kala3_menit` IS NULL OR `kala3_menit` <= 240)
        AND (`kala4_jam` IS NULL OR `kala4_jam` <= 24)
        AND (`bb_gram` IS NULL OR `bb_gram` BETWEEN 300 AND 7000)
        AND (`pb_cm` IS NULL OR `pb_cm` BETWEEN 20 AND 70)
        AND (`lk_cm` IS NULL OR `lk_cm` BETWEEN 15 AND 50)
        AND (`ld_cm` IS NULL OR `ld_cm` BETWEEN 15 AND 50)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- 2. Skor APGAR: satu baris per menit penilaian (1, 5, 10, 15, 20, 25).
-- Menit yang tidak dinilai tidak memiliki baris.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `t_neonatus_apgar` (
    `id_kunjungan` int(11) NOT NULL,
    `menit` tinyint unsigned NOT NULL,
    `appearance` tinyint unsigned NOT NULL,
    `pulse` tinyint unsigned NOT NULL,
    `grimace` tinyint unsigned NOT NULL,
    `activity` tinyint unsigned NOT NULL,
    `respiration` tinyint unsigned NOT NULL,
    `skor` tinyint unsigned NOT NULL,
    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id_kunjungan`, `menit`),
    CONSTRAINT `fk_neonatus_apgar_kunjungan` FOREIGN KEY (`id_kunjungan`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE CASCADE,
    CONSTRAINT `chk_neonatus_apgar` CHECK (
        `menit` IN (1, 5, 10, 15, 20, 25)
        AND `appearance` <= 2
        AND `pulse` <= 2
        AND `grimace` <= 2
        AND `activity` <= 2
        AND `respiration` <= 2
        AND `skor` = `appearance` + `pulse` + `grimace` + `activity` + `respiration`
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
