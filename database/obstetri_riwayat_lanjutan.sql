-- Bagian 2B: pilihan tambahan riwayat per kehamilan (penyulit kehamilan, persalinan, nifas).
-- Jalankan setelah database/obstetri.sql dan database/obstetri_kondisi_ibu.sql.
-- Aman dijalankan ulang (MODIFY COLUMN idempoten dan INSERT ... ON DUPLICATE KEY UPDATE).
--
-- Item yang sudah tercatat lewat dropdown riwayat (KET/mola, prematur, lahir mati, makrosomia,
-- bekas SC, vakum/forsep, kematian neonatal dini, abortus berulang) sengaja TIDAK dibuat pilihan
-- agar tidak dobel; penandanya dihitung otomatis di Obstetri_model::analisis().
--
-- Kode ICD-10, tingkat risiko, dan rekomendasi WAJIB divalidasi tim klinis sebelum dieksekusi.

-- -----------------------------------------------------------------------------
-- 1. Struktur: kelompok baru 'komplikasi_nifas'.
-- Nilai lama 'komplikasi_persalinan_nifas' dipertahankan agar data tersimpan tidak perlu
-- dimigrasi; label tampilannya kini "Komplikasi persalinan" (config/master.php).
-- -----------------------------------------------------------------------------
ALTER TABLE `m_obstetri_pilihan`
    MODIFY COLUMN `kelompok` enum(
        'penyakit_hamil',
        'komplikasi_persalinan_nifas',
        'komplikasi_nifas',
        'kondisi_ibu'
    ) NOT NULL;

-- -----------------------------------------------------------------------------
-- 2. Data pilihan.
-- -----------------------------------------------------------------------------
INSERT INTO `m_obstetri_pilihan`
    (`kode`, `kelompok`, `label`, `tingkat_risiko`, `rekomendasi`, `kode_icd10`, `urutan`, `id_active`)
VALUES
    -- Penyakit / penyulit kehamilan
    ('riwayat_dmg', 'penyakit_hamil',
        'Diabetes melitus gestasional (DMG)', 'risiko',
        'Skrining TTGO lebih awal, risiko DMG berulang dan makrosomia.',
        'O24.4', 40, 1),
    ('riwayat_kelainan_kongenital', 'penyakit_hamil',
        'Kelainan kongenital pada bayi', 'risiko',
        'Konseling, asam folat prakonsepsi, USG skrining anomali.',
        'Q00–Q99', 50, 1),

    -- Komplikasi persalinan
    ('riwayat_distosia_partus_macet', 'komplikasi_persalinan_nifas',
        'Distosia bahu / partus macet', 'risiko',
        'Evaluasi taksiran berat janin dan panggul, rencanakan persalinan di FKRTL.',
        'O66.0 / O66.9', 30, 1),
    ('riwayat_plasenta_previa_solusio', 'komplikasi_persalinan_nifas',
        'Plasenta previa / solusio plasenta', 'bahaya',
        'USG lokasi plasenta, siapkan darah, persalinan di FKRTL.',
        'O44 / O45', 40, 1),
    ('riwayat_ruptur_perineum_3_4', 'komplikasi_persalinan_nifas',
        'Ruptur perineum derajat III–IV', 'risiko',
        'Evaluasi fungsi sfingter, pertimbangkan cara persalinan bersama SpOG.',
        'O70.2 / O70.3', 50, 1),

    -- Komplikasi nifas
    ('tidak_ada_komplikasi_nifas', 'komplikasi_nifas',
        'Tidak ada komplikasi nifas', 'normal',
        NULL,
        NULL, 0, 1),
    ('riwayat_hpp_atonia', 'komplikasi_nifas',
        'Perdarahan pascasalin (HPP) / atonia uteri', 'bahaya',
        'Risiko berulang tinggi: siapkan uterotonika, akses IV, dan darah; persalinan di FKRTL.',
        'O72.1', 10, 1),
    ('riwayat_retensio_plasenta', 'komplikasi_nifas',
        'Retensio plasenta / manual plasenta', 'risiko',
        'Waspada plasenta akreta dan HPP, persalinan di fasilitas dengan kesiapan transfusi.',
        'O72.0 / O73', 20, 1),
    ('riwayat_infeksi_nifas', 'komplikasi_nifas',
        'Infeksi nifas / sepsis puerperalis', 'risiko',
        'Skrining infeksi saat hamil, pencegahan infeksi saat persalinan.',
        'O85 / O86', 30, 1),
    ('riwayat_depresi_pascasalin', 'komplikasi_nifas',
        'Depresi / psikosis pascasalin', 'risiko',
        'Skrining EPDS antenatal, libatkan keluarga, rujuk psikiater bila perlu.',
        'F53', 40, 1)
ON DUPLICATE KEY UPDATE
    `kelompok` = VALUES(`kelompok`),
    `label` = VALUES(`label`),
    `tingkat_risiko` = VALUES(`tingkat_risiko`),
    `rekomendasi` = VALUES(`rekomendasi`),
    `kode_icd10` = VALUES(`kode_icd10`),
    `urutan` = VALUES(`urutan`),
    `id_active` = VALUES(`id_active`);
