-- Perluasan skema checklist stabilisasi pra-rujukan untuk protokol neonatal dan disposisi triase ESI
-- per protokol (ibu dan bayi; protokol maternal di database/stabilisasi_maternal.sql).
-- Sumber: "Panduan Checklist Stabilisasi Pra-Rujukan Neonatal di FKTP / Puskesmas" (EMNIRA, Bagian II, 8 lembar).
-- Jalankan setelah database/stabilisasi.sql dan database/neonatal_dasar.sql,
-- lalu lanjutkan dengan database/stabilisasi_neonatal.sql.
-- Aman dijalankan ulang (IF NOT EXISTS; MariaDB 10.2+).

-- -----------------------------------------------------------------------------
-- 1. Jenis diagnosa: pilihan protokol ibu dan bayi tidak boleh tercampur.
-- Diagnosa lama otomatis bernilai 'maternal'.
-- -----------------------------------------------------------------------------
ALTER TABLE `m_diagnosis_ponek`
    ADD COLUMN IF NOT EXISTS `jenis` enum('maternal','neonatal') NOT NULL DEFAULT 'maternal'
        COMMENT 'Menentukan pasien (ibu/bayi) yang dapat memakai checklist diagnosa ini'
        AFTER `nama`,
    ADD KEY IF NOT EXISTS `idx_diagnosis_jenis` (`jenis`, `id_active`);

-- -----------------------------------------------------------------------------
-- 2. Komponen checklist neonatal mengikuti kelompok A-E protokol bayi:
--    A. Airway & Breathing, B. Termoregulasi (Warm), C. Circulation, akses IV & glukosa (Sweet),
--    D. Medikamentosa, E. Monitoring & komunikasi, ditambah kriteria disposisi triase ESI.
-- 'red_flag', 'medikamentosa', dan 'monitoring' dipakai bersama protokol maternal.
-- Nilai baru ditambahkan di akhir agar indeks enum lama tidak bergeser; urutan tampilan
-- neonatal diatur di aplikasi, bukan dari urutan enum.
-- -----------------------------------------------------------------------------
ALTER TABLE `m_stabilisasi_item`
    MODIFY `komponen` enum(
        'red_flag',
        'oksigenasi_posisi',
        'akses_iv_cairan',
        'medikamentosa',
        'monitoring',
        'target_eskalasi',
        'airway_breathing',
        'termoregulasi',
        'sirkulasi_glukosa',
        'disposisi_esi'
    ) NOT NULL COMMENT 'red_flag & disposisi_esi = kriteria; lainnya = komponen A-E protokol maternal/neonatal',
    ADD COLUMN IF NOT EXISTS `esi_level` tinyint unsigned DEFAULT NULL
        COMMENT 'Level ESI bila kriteria disposisi terpenuhi (1 = paling gawat)'
        AFTER `target_menit`;

-- Kriteria disposisi wajib membawa level ESI, dan level ESI hanya bermakna pada kriteria disposisi.
-- IS NOT NULL ditulis eksplisit karena CHECK yang bernilai NULL dianggap lolos.
ALTER TABLE `m_stabilisasi_item`
    ADD CONSTRAINT IF NOT EXISTS `chk_stabilisasi_esi` CHECK (
        (
            `komponen` = 'disposisi_esi'
            AND `jenis` = 'kriteria'
            AND `esi_level` IS NOT NULL
            AND `esi_level` BETWEEN 1 AND 5
        )
        OR (`komponen` <> 'disposisi_esi' AND `esi_level` IS NULL)
    );

-- -----------------------------------------------------------------------------
-- 3. Disposisi triase ESI per protokol: satu baris per kunjungan (relasi 1:1), untuk ibu dan bayi.
-- Aplikasi menyarankan level paling gawat dari kriteria disposisi yang terpenuhi;
-- petugas menetapkan level akhir dan wajib memberi alasan bila berbeda dari saran.
--
-- Server yang sudah menjalankan versi awal file ini memiliki tabel t_neonatus_disposisi_esi;
-- ganti namanya sekali secara manual sebelum menjalankan ulang file ini:
--   RENAME TABLE `t_neonatus_disposisi_esi` TO `t_kunjungan_disposisi_esi`;
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `t_kunjungan_disposisi_esi` (
    `id_kunjungan` int(11) NOT NULL,

    -- Saran disimpan bersama keputusan agar perbedaan keduanya dapat diaudit.
    `esi_level_saran` tinyint unsigned DEFAULT NULL COMMENT 'NULL = belum ada kriteria disposisi terpenuhi',
    `esi_level` tinyint unsigned NOT NULL COMMENT 'Level ESI akhir yang ditetapkan petugas',
    `alasan_beda` varchar(255) DEFAULT NULL COMMENT 'Wajib bila esi_level berbeda dari esi_level_saran',

    `id_user` int(11) DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
    `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id_kunjungan`),
    CONSTRAINT `fk_kunjungan_disposisi_kunjungan` FOREIGN KEY (`id_kunjungan`)
        REFERENCES `t_kunjungan` (`id_kunjungan`) ON DELETE CASCADE,
    CONSTRAINT `chk_kunjungan_disposisi_level` CHECK (
        `esi_level` BETWEEN 1 AND 5
        AND (`esi_level_saran` IS NULL OR `esi_level_saran` BETWEEN 1 AND 5)
    ),
    CONSTRAINT `chk_kunjungan_disposisi_alasan` CHECK (
        `esi_level_saran` IS NULL
        OR `esi_level` = `esi_level_saran`
        OR (`alasan_beda` IS NOT NULL AND `alasan_beda` <> '')
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
