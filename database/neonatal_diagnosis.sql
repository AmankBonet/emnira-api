-- Rujukan neonatal tahap 2d: checklist penyulit kehamilan & persalinan, klasifikasi lahir,
-- dan diagnosis rujukan (ICD-10) bayi baru lahir.
-- Jalankan setelah database/neonatal_dasar.sql.
-- Aman dijalankan ulang (CREATE TABLE IF NOT EXISTS; MariaDB 10.2+).
--
-- Daftar penyulit, klasifikasi, dan kode ICD-10 diatur di application/config/neonatal_diagnosis.php.
-- Nilai SET di bawah harus sama dengan kunci di config tersebut.

-- -----------------------------------------------------------------------------
-- 1. Penyulit dan klasifikasi lahir: satu baris per kunjungan bayi (relasi 1:1).
-- Pilihan pertama tiap kelompok ('tidak ada' / 'normal') tidak boleh dipilih bersama pilihan lain.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `t_neonatus_penyulit` (
    `id_kunjungan` int(11) NOT NULL,

    `penyulit_ketuban` set('tidak_ada','kpd_kurang_18','kpd_18','mekonium','keruh','ibu_demam','infeksi_ibu') DEFAULT NULL,
    `penyulit_kemajuan` set('normal','kala1_lama','kala2_lama','malpresentasi','distosia_bahu','tindakan') DEFAULT NULL,
    `penyulit_tali_pusat` set('tidak_ada','prolaps','lilitan','solusio','plasenta_previa','oligo_poli') DEFAULT NULL,
    `penyulit_janin` set('normal','gawat_janin','prematur','postmatur','ganda','kongenital') DEFAULT NULL,
    `penyulit_ibu` set('sehat','hipertensi','peb','eklamsia','dm','anemia','syok','hbsag','hiv','sifilis','tb','sedasi','mgso4','kortikosteroid','jantung','tiroid','lainnya') DEFAULT NULL,

    -- Isian pelengkap; hanya diisi bila pilihan terkait dicentang (dicek di aplikasi).
    `lilitan_kali` tinyint unsigned DEFAULT NULL,
    `kongenital_teks` varchar(255) DEFAULT NULL,
    `ibu_lain_teks` varchar(255) DEFAULT NULL,

    -- Klasifikasi lahir, contoh BBLC – CB – SMK.
    `klasifikasi_bb` varchar(10) DEFAULT NULL,
    `klasifikasi_gestasi` varchar(10) DEFAULT NULL,
    `klasifikasi_smk` varchar(10) DEFAULT NULL,

    `id_user_pencatat` int(11) DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id_kunjungan`),
    CONSTRAINT `fk_neonatus_penyulit_kunjungan` FOREIGN KEY (`id_kunjungan`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE CASCADE,
    CONSTRAINT `chk_neonatus_lilitan` CHECK (`lilitan_kali` IS NULL OR `lilitan_kali` BETWEEN 1 AND 10)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- 2. Diagnosis rujukan: urutan 0 = diagnosis utama, 1-3 = diagnosis penyerta.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `t_neonatus_diagnosis` (
    `id_kunjungan` int(11) NOT NULL,
    `urutan` tinyint unsigned NOT NULL,
    `kode_icd10` varchar(10) NOT NULL,
    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id_kunjungan`, `urutan`),
    UNIQUE KEY `uk_neonatus_diagnosis_kode` (`id_kunjungan`, `kode_icd10`),
    CONSTRAINT `fk_neonatus_diagnosis_kunjungan` FOREIGN KEY (`id_kunjungan`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE CASCADE,
    CONSTRAINT `chk_neonatus_diagnosis_urutan` CHECK (`urutan` <= 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
