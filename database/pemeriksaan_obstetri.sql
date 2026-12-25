-- Tab "Pemeriksaan his, Leopold, VT & lab": anamnesis keluhan & his, pemeriksaan Leopold I–IV dan vaginal toucher (VT).
-- Satu baris = satu kali pemeriksaan, karena VT diulang untuk memantau kemajuan persalinan.
-- Jalankan setelah database/observasi_meows.sql. Aman dijalankan ulang (CREATE TABLE IF NOT EXISTS).
-- Dibutuhkan MariaDB 10.2+ (CHECK constraint).
--
-- Kunci enum harus sama dengan application/config/pemeriksaan_obstetri.php.
-- TFU dan DJJ tidak disimpan di sini; keduanya tetap dicatat di t_kunjungan_observasi
-- (tab Tanda vital) dan hanya ditampilkan di tab ini agar tidak tercatat dua kali.

CREATE TABLE IF NOT EXISTS `t_kunjungan_pemeriksaan_obstetri` (
    `id_pemeriksaan` int(11) NOT NULL AUTO_INCREMENT,
    `id_kunjungan` int(11) NOT NULL,
    `waktu_pemeriksaan` datetime NOT NULL,
    `id_user_pemeriksa` int(11) DEFAULT NULL,

    -- Anamnesis keluhan dan his; rincian his hanya diisi bila kenceng-kenceng ada.
    `keluhan_utama` varchar(500) DEFAULT NULL,
    `keluhan_sejak` datetime DEFAULT NULL,
    `his_status` enum('tidak_ada','jarang','teratur','berkurang') DEFAULT NULL COMMENT 'Kenceng-kenceng / mules',
    `his_frekuensi` enum('1','2','3','4','5','gt_5') DEFAULT NULL COMMENT 'Kali per 10 menit',
    `his_frekuensi_jumlah` tinyint unsigned DEFAULT NULL COMMENT 'Jumlah pasti bila his_frekuensi = gt_5',
    `his_durasi` enum('lt_20','20_40','gt_40') DEFAULT NULL COMMENT 'Detik',
    `his_intensitas` enum('lemah','sedang','kuat') DEFAULT NULL,

    -- Leopold I–IV.
    `leopold1_fundus` enum('bokong','kepala') DEFAULT NULL,
    `leopold2_kanan` enum('punggung','ekstremitas') DEFAULT NULL,
    `leopold2_kiri` enum('punggung','ekstremitas') DEFAULT NULL,
    `leopold3_terbawah` enum('kepala','bokong') DEFAULT NULL,
    `leopold3_mobilitas` enum('goyang','tidak_goyang') DEFAULT NULL COMMENT 'goyang = belum masuk PAP',
    `leopold4_tangan` enum('konvergen','sejajar','divergen') DEFAULT NULL,
    `leopold4_perlimaan` tinyint unsigned DEFAULT NULL COMMENT 'Bagian kepala teraba di atas simfisis, 0-5 per lima',

    -- VT: indikasi, vulva & vagina, portio & serviks.
    `vt_indikasi` enum('kemajuan_persalinan','ketuban_pecah','masuk_vk','penegakan_diagnosa') DEFAULT NULL,
    `vt_vulva` enum('tenang','edema','varises','jaringan_parut') DEFAULT NULL,
    `vt_pengeluaran` enum('lendir_darah','ketuban','perdarahan','tidak_ada') DEFAULT NULL,
    `vt_dinding_vagina` enum('licin','kelainan') DEFAULT NULL,
    `vt_portio_posisi` enum('anterior','tengah','posterior') DEFAULT NULL,
    `vt_konsistensi` enum('lunak','sedang','kaku') DEFAULT NULL,
    `vt_penipisan_persen` tinyint unsigned DEFAULT NULL,
    `vt_pembukaan_cm` tinyint unsigned DEFAULT NULL,

    -- VT: selaput ketuban; warna & bau hanya diisi bila ketuban sudah pecah.
    `vt_ketuban_status` enum('utuh','pecah_spontan','amniotomi') DEFAULT NULL,
    `vt_ketuban_warna` enum('jernih','mekonium','darah') DEFAULT NULL,
    `vt_ketuban_bau` enum('tidak_berbau','berbau') DEFAULT NULL,

    -- VT: presentasi dan penurunan janin.
    `vt_presentasi` enum('kepala','bokong','bagian_kecil','tidak_teraba') DEFAULT NULL,
    `vt_denominator` enum('uuk','uub','sakrum','bahu','bagian_kecil','tidak_teraba') DEFAULT NULL,
    `vt_hodge` tinyint unsigned DEFAULT NULL COMMENT 'Bidang Hodge I-IV',
    `vt_molase` tinyint unsigned DEFAULT NULL COMMENT 'Penyusupan 0-3',
    `vt_menumbung` enum('tidak_ada','tali_pusat','bagian_kecil') DEFAULT NULL,

    -- VT: evaluasi panggul dalam (pelvimetri klinis).
    `pel_promontorium` enum('tidak_teraba','teraba') DEFAULT NULL,
    `pel_konjugata_diagonalis_cm` decimal(3,1) DEFAULT NULL COMMENT 'Diisi bila promontorium teraba',
    `pel_linea_inominata` enum('kurang_setengah','lebih_setengah','kurang_dua_pertiga','lebih_dua_pertiga') DEFAULT NULL,
    `pel_spina_ischiadica` enum('tumpul','menonjol') DEFAULT NULL,
    `pel_sakrum` enum('cekung','datar') DEFAULT NULL,
    `pel_arcus_pubis` enum('lebih_90','kurang_90') DEFAULT NULL,
    `pel_kesan` enum('luas','cukup','sempit_relatif') DEFAULT NULL,

    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id_pemeriksaan`),
    KEY `idx_pemeriksaan_obstetri_kunjungan_waktu` (`id_kunjungan`, `waktu_pemeriksaan`),
    CONSTRAINT `fk_pemeriksaan_obstetri_kunjungan` FOREIGN KEY (`id_kunjungan`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE CASCADE,

    -- Batas nilai sama dengan config; menolak data di luar rentang walau tidak lewat aplikasi.
    CONSTRAINT `chk_pemeriksaan_his_jumlah` CHECK (`his_frekuensi_jumlah` IS NULL OR `his_frekuensi_jumlah` BETWEEN 6 AND 20),
    CONSTRAINT `chk_pemeriksaan_perlimaan` CHECK (`leopold4_perlimaan` IS NULL OR `leopold4_perlimaan` BETWEEN 0 AND 5),
    CONSTRAINT `chk_pemeriksaan_penipisan` CHECK (`vt_penipisan_persen` IS NULL OR `vt_penipisan_persen` BETWEEN 0 AND 100),
    CONSTRAINT `chk_pemeriksaan_pembukaan` CHECK (`vt_pembukaan_cm` IS NULL OR `vt_pembukaan_cm` BETWEEN 0 AND 10),
    CONSTRAINT `chk_pemeriksaan_hodge` CHECK (`vt_hodge` IS NULL OR `vt_hodge` BETWEEN 1 AND 4),
    CONSTRAINT `chk_pemeriksaan_molase` CHECK (`vt_molase` IS NULL OR `vt_molase` BETWEEN 0 AND 3),
    CONSTRAINT `chk_pemeriksaan_konjugata` CHECK (
        `pel_konjugata_diagonalis_cm` IS NULL OR `pel_konjugata_diagonalis_cm` BETWEEN 5 AND 15
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
