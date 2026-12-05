-- Protokol stabilisasi pra-rujukan & disposisi triase ESI kasus maternal (16 protokol).
-- Sumber: "Pedoman Klinis & Rule Engine Stabilisasi Pra-Rujukan Maternal-Neonatal" (EMNIRA,
-- Bagian I, protokol maternal 1-16). Teks butir disalin dari dokumen; jangan diubah tanpa tim klinis.
-- Jalankan setelah database/stabilisasi_neonatal_skema.sql (kolom jenis & esi_level).
-- Menggantikan database/stabilisasi_peb.sql; file tersebut jangan dijalankan lagi.
-- Aman dijalankan ulang (upsert berdasarkan kode).
--
-- Pola kode butir: mat<nomor protokol>_<komponen>_<nama>, dengan komponen
--   r = red flag / kriteria trigger MEOWS, a = oksigenasi & posisi, b = resusitasi cairan & akses IV,
--   c = terapi medikamentosa & monitoring, e = target waktu & eskalasi, x = disposisi triase ESI.
--
-- Penentuan sifat butir:
--   - butir dengan kata "bila/jika/karena" atau syarat klinis dalam kurung = kondisional;
--   - dua butir yang saling menggantikan sesuai kondisi ibu = alternatif;
--   - pemberian bertahap (Nifedipin ke-1/2/3, kristaloid 500 cc ke-1..4) = kelompok dosis;
--   - baris "Catatan" pada dokumen dicatat sebagai tindakan kepatuhan wajib.
--
-- target_menit dihitung sejak trigger merah MEOWS pertama:
--   "Lapor dokter < 10 menit" = 10, "lapor segera (< 5 menit)" = 5, antibiotik sepsis "< 1 jam" = 60.
--
-- kode_aturan = penilaian otomatis dari observasi MEOWS terakhir; diimplementasikan pada tahap
-- config/model berikutnya. Sebelum itu kode yang belum dikenal dinilai kosong (dicentang petugas).
--   td_berat              TDS ≥ 160 atau TDD ≥ 110 mmHg (sudah aktif)
--   td_140_159            TDS 140–159 atau TDD 90–109 mmHg, tanpa TD berat
--   proteinuria_plus2     proteinuria ≥ +2 (sudah aktif)
--   impending_eklampsia   tanda bahaya impending eklampsia atau kejang/penurunan kesadaran
--   kejang_hipoksia       tanda bahaya kejang/penurunan kesadaran atau sesak berat, atau SpO2 < 95%
--   meows_5_merah         skor MEOWS ≥ 5 atau zona merah
--   rr12_urin30           RR < 12×/menit atau urin < 30 mL/jam (toksisitas MgSO4)
--   spo2_95               SpO2 < 95%
--   tds_90                TDS < 90 mmHg
--   demam_38              suhu > 38,0°C
--   suhu_38_36            suhu > 38,0°C atau < 36,0°C
--   shock_index_09        Shock Index (nadi ÷ TDS) > 0,9
--   syok_si09             nadi > 100, RR > 20, TDS < 90, atau Shock Index > 0,9
--   syok_kesadaran        TDS < 90, AVPU P/U, atau tanda bahaya syok / kejang-penurunan kesadaran
--   syok_masif            syok_kesadaran atau perdarahan masif
--   perdarahan_sedang     perdarahan sedang, banyak, atau masif
--   perdarahan_banyak     perdarahan banyak atau masif
--   perdarahan_si09       perdarahan sedang ke atas atau Shock Index > 0,9
--   perdarahan_nyeri7     perdarahan sedang ke atas atau nyeri NRS ≥ 7
--   sepsis_maternal       RR > 20, nadi > 100, Shock Index > 0,9, atau ketuban berbau
--   syok_sepsis_120       TDS < 90, nadi > 120, Shock Index > 0,9, suhu > 38/< 36°C, atau ketuban berbau
--   gawat_janin_ibu       DJJ < 100/> 180, ketuban mekonium, suhu > 38°C, atau nadi ibu > 100
--   djj_gawat             DJJ < 100 atau > 180×/menit
--   iufd_komplikasi       suhu > 38°C, ketuban berbau, perdarahan sedang ke atas, atau Shock Index > 0,9
-- Kriteria dengan beberapa syarat "atau" hanya dinilai otomatis dari syarat yang terukur, sehingga
-- hasil "tidak terpenuhi" tetap berupa saran yang perlu dikonfirmasi petugas.
--
-- Catatan yang perlu dikonfirmasi tim klinis:
--   - Disposisi rentang "ESI 1–2", "ESI 2–3", dan "ESI 3–4" (MAT-13 s.d. MAT-16) disimpan sebagai
--     level yang lebih ringan (2, 3, 4), sama dengan NEO-5; petugas dapat menaikkan level dengan alasan.
--   - Target ESI 2 pada dokumen ini "≤ 5 menit", sedangkan konfigurasi tab Triase ESI "≤ 10 menit".
--   - Jeda Nifedipin 20 menit (batas bawah "20–30 menit" pada MAT-1); MAT-2 tidak menulis jeda.
--   - "Aktivasi Code Blue SEGERA (0 menit)" (MAT-6) dan target "≤ 15–30 menit" pada kondisi
--     non-merah tidak diberi target_menit karena tidak dapat dinilai dari trigger merah pertama.
--   - Disposisi AFE (MAT-6) dan kondisi "stabil" (ESI 3/4) tidak memiliki penilaian otomatis;
--     petugas mencentang kriteria tersebut secara manual.

-- -----------------------------------------------------------------------------
-- Diagnosa protokol maternal. Kode MAT-n dipakai karena satu protokol mencakup beberapa kode ICD-10.
-- Baris PEB lama (O14.1) diganti kodenya menjadi MAT-2 tanpa mengubah ID, sehingga diagnosa
-- kunjungan yang sudah ada dan t_rm.id_diagnosis tetap menunjuk baris yang sama.
-- Tabel turunan dipakai agar MariaDB mengizinkan subquery ke tabel yang sedang diubah.
-- -----------------------------------------------------------------------------
UPDATE `m_diagnosis_ponek`
SET `kode` = 'MAT-2'
WHERE `kode` = 'O14.1'
    AND NOT EXISTS (
        SELECT 1
        FROM (
            SELECT `kode`
            FROM `m_diagnosis_ponek`
            WHERE `kode` = 'MAT-2'
        ) AS `sudah_ada`
    );

-- O14.1 yang masih tersisa berarti stabilisasi_peb.sql terjalankan ulang setelah migrasi;
-- dinonaktifkan agar pilihan PEB tidak muncul dua kali (relasi kunjungan lama tetap utuh).
UPDATE `m_diagnosis_ponek`
SET `id_active` = 0
WHERE `kode` = 'O14.1';

INSERT INTO `m_diagnosis_ponek` (`kode`, `nama`, `jenis`, `id_active`)
VALUES
    ('MAT-1', 'Hipertensi dalam Kehamilan Non-Preeklampsia (Kronis / Gestasional) [O10 / O13]', 'maternal', 1),
    ('MAT-2', 'Preeklampsia Berat (PEB) / Eklampsia / Sindrom HELLP [O14.1 / O15]', 'maternal', 1),
    ('MAT-3', 'Perdarahan Postpartum (HPP) / Syok Hemoragik [O72 / R57.1]', 'maternal', 1),
    ('MAT-4', 'Sepsis Maternal / Korioamnionitis / KPD dengan Infeksi Berat [O85 / O41.1 / O42]', 'maternal', 1),
    ('MAT-5', 'Suspect KET / Kehamilan Ektopik Terganggu [O00.1 / O00.9]', 'maternal', 1),
    ('MAT-6', 'Emboli Air Ketuban (Amniotic Fluid Embolism / AFE) [O88.1]', 'maternal', 1),
    ('MAT-7', 'Abortus Imminens (Tanpa Syok/Sepsis) [O20.0 / O03]', 'maternal', 1),
    ('MAT-8', 'Abortus Insipiens / Inkompletus (Tanpa Syok/Sepsis) [O20.0 / O03]', 'maternal', 1),
    ('MAT-9', 'Abortus dengan Komplikasi (Perdarahan Profus / Syok / Sepsis) [O03.1 / O03.5 / O08]', 'maternal', 1),
    ('MAT-10', 'Kala I Lama (Persalinan Memanjang / Macet) [O63.0]', 'maternal', 1),
    ('MAT-11', 'Kala II Lama [O63.1]', 'maternal', 1),
    ('MAT-12', 'Distosia Bahu [O66.0]', 'maternal', 1),
    ('MAT-13', 'Malpresentasi: Letak Sungsang [O32.1]', 'maternal', 1),
    ('MAT-14', 'Malpresentasi: Letak Lintang / Oblique [O32.2]', 'maternal', 1),
    ('MAT-15', 'Riwayat Bekas Sesar (Bekas SC) [O34.2]', 'maternal', 1),
    ('MAT-16', 'Kematian Janin Dalam Rahim (IUFD) [O36.4]', 'maternal', 1)
ON DUPLICATE KEY UPDATE
    `nama` = VALUES(`nama`),
    `jenis` = VALUES(`jenis`),
    `id_active` = 1;

SET @mat1 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-1');
SET @mat2 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-2');
SET @mat3 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-3');
SET @mat4 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-4');
SET @mat5 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-5');
SET @mat6 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-6');
SET @mat7 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-7');
SET @mat8 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-8');
SET @mat9 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-9');
SET @mat10 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-10');
SET @mat11 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-11');
SET @mat12 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-12');
SET @mat13 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-13');
SET @mat14 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-14');
SET @mat15 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-15');
SET @mat16 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'MAT-16');

INSERT INTO `m_stabilisasi_item`
    (`kode`, `id_diagnosis`, `komponen`, `urutan`, `teks_standar`, `jenis`, `sifat`,
     `kelompok_alternatif`, `syarat`, `kelompok_dosis`, `dosis_ke`, `jeda_menit`,
     `target_menit`, `esi_level`, `kode_aturan`, `kode_terapi_rm`, `masuk_sbar`)
VALUES
    -- =========================================================================
    -- MAT-1. Hipertensi dalam Kehamilan Non-Preeklampsia [O10 / O13]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat1_r_td_berat', @mat1, 'red_flag', 10,
        'MEOWS Merah: TDS ≥ 160 mmHg atau TDD ≥ 110 mmHg tanpa proteinuria (konfirmasi interval singkat).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'td_berat', NULL, 1),
    ('mat1_r_gejala_bahaya', @mat1, 'red_flag', 20,
        'Hipertensi ≥ 140/90 + gejala bahaya: nyeri kepala berat menetap, gangguan penglihatan/skotoma, nyeri epigastrium, atau sesak.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat1_r_skor_meows', @mat1, 'red_flag', 30,
        'Skor MEOWS: total skor ≥ 5 atau ≥ 1 trigger merah.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'meows_5_merah', NULL, 1),

    -- A. Oksigenasi & posisi.
    ('mat1_a_oksigen', @mat1, 'oksigenasi_posisi', 10,
        'Memberikan oksigen nasal kanul 2–4 L/menit (atau NRM 6–10 L/menit bila SpO2 < 95% / sesak).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat1_a_posisi_lateral', @mat1, 'oksigenasi_posisi', 20,
        'Mengatur posisi miring kiri (Left Lateral) selama observasi dan transportasi.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat1_a_ukur_td', @mat1, 'oksigenasi_posisi', 30,
        'Mengukur tekanan darah standar (duduk tenang ≥ 5–10 menit, manset sesuai 80% lingkar lengan setinggi jantung).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat1_b_iv_kvo', @mat1, 'akses_iv_cairan', 10,
        'Memasang 1 jalur IV profilaksis 18G dengan cairan RL / NaCl 0,9% tetesan KVO atau rumatan pelan.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat1_b_tanpa_loading', @mat1, 'akses_iv_cairan', 20,
        'Catatan: tanpa loading cairan agresif dan tanpa diuretik rutin.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat1_c_metildopa', @mat1, 'medikamentosa', 10,
        'Memberikan Metildopa 250 mg oral (TD 140–159/90–109 mmHg tanpa gejala berat).',
        'tindakan', 'kondisional', NULL, 'TD 140–159/90–109 mmHg tanpa gejala berat', NULL, NULL, NULL,
        NULL, NULL, 'td_140_159', NULL, 1),
    ('mat1_c_nifedipin_1', @mat1, 'medikamentosa', 20,
        'Memberikan Nifedipin IR 10 mg oral dosis ke-1 (telan utuh, bila TDS ≥ 160 atau TDD ≥ 110 mmHg).',
        'tindakan', 'kondisional', NULL, 'TDS ≥ 160 atau TDD ≥ 110 mmHg', 'mat1_nifedipin', 1, NULL,
        NULL, NULL, 'td_berat', 'terapi_nifedipine', 1),
    ('mat1_c_nifedipin_2', @mat1, 'medikamentosa', 30,
        'Memberikan Nifedipin 10 mg oral dosis ke-2 setelah 20–30 menit (TD masih ≥ 160/110 mmHg).',
        'tindakan', 'kondisional', NULL, 'TD masih ≥ 160/110 mmHg 20–30 menit setelah dosis ke-1', 'mat1_nifedipin', 2, 20,
        NULL, NULL, 'td_berat', 'terapi_nifedipine', 1),
    ('mat1_c_nifedipin_3', @mat1, 'medikamentosa', 40,
        'Memberikan Nifedipin 10 mg oral dosis ke-3 setelah 20–30 menit (TD masih ≥ 160/110 mmHg).',
        'tindakan', 'kondisional', NULL, 'TD masih ≥ 160/110 mmHg 20–30 menit setelah dosis ke-2', 'mat1_nifedipin', 3, 20,
        NULL, NULL, 'td_berat', 'terapi_nifedipine', 1),
    ('mat1_c_proteinuria_ttv', @mat1, 'medikamentosa', 50,
        'Memeriksa ulang proteinuria dipstick serta memonitor TTV dan DJJ tiap 15–30 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat1_e_lapor_dokter', @mat1, 'target_eskalasi', 10,
        'Trigger MEOWS Merah: lapor dokter < 10 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        10, NULL, NULL, NULL, 1),
    ('mat1_e_rujuk_ponek', @mat1, 'target_eskalasi', 20,
        'Merujuk ke RS PONEK dengan target tiba < 2 jam.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat1_e_sbar', @mat1, 'target_eskalasi', 30,
        'Eskalasi: kirim SBAR pra-kedatangan sebelum berangkat.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI.
    ('mat1_x_esi2', @mat1, 'disposisi_esi', 10,
        'TD ≥ 160/110 mmHg atau gejala berat → ESI 2 (MERAH, ≤ 5 menit) ke Zona Merah/PONEK.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'td_berat', NULL, 1),
    ('mat1_x_esi3', @mat1, 'disposisi_esi', 20,
        'TD 140–159/90–109 mmHg stabil → ESI 3 (KUNING, ≤ 30 menit) ke Observasi.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 3, 'td_140_159', NULL, 1),

    -- =========================================================================
    -- MAT-2. Preeklampsia Berat (PEB) / Eklampsia / Sindrom HELLP [O14.1 / O15]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat2_r_td_berat', @mat2, 'red_flag', 10,
        'MEOWS Merah Mutlak: TDS ≥ 160 mmHg atau TDD ≥ 110 mmHg.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'td_berat', NULL, 1),
    ('mat2_r_kriteria_peb', @mat2, 'red_flag', 20,
        'Kriteria PEB/HELLP: proteinuria ≥ +2, trombosit < 100.000/µL, kreatinin > 1,1 mg/dL, SGOT/SGPT > 2× normal, atau edema paru.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'proteinuria_plus2', NULL, 1),
    ('mat2_r_impending', @mat2, 'red_flag', 30,
        'Impending / Eklampsia: nyeri kepala hebat, pandangan kabur, nyeri epigastrium, klonus, penurunan kesadaran, atau kejang.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'impending_eklampsia', NULL, 1),

    -- A. Oksigenasi & posisi.
    ('mat2_a_posisi_lateral', @mat2, 'oksigenasi_posisi', 10,
        'Mengatur posisi miring kiri (Left Lateral) dan mengamankan jalan napas/trauma saat kejang.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat2_a_suction', @mat2, 'oksigenasi_posisi', 20,
        'Melakukan suction sekret jalan napas.',
        'tindakan', 'kondisional', NULL, 'Bila terdapat sekret / sumbatan jalan napas', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat2_a_oksigen', @mat2, 'oksigenasi_posisi', 30,
        'Memberikan oksigen nasal kanul 2–4 L/menit atau NRM 6–10 L/menit (target SpO2 ≥ 95–97%).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat2_b_iv', @mat2, 'akses_iv_cairan', 10,
        'Memasang 1 jalur IV (18G) atau 2 jalur IV (bila terjadi kejang/eklampsia).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat2_b_batasi_cairan', @mat2, 'akses_iv_cairan', 20,
        'Membatasi cairan total ≤ 80 mL/jam (NaCl 0,9% / RL tetesan terkontrol, tanpa loading agresif).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat2_c_mgso4_loading_iv', @mat2, 'medikamentosa', 10,
        'Menyuntikkan loading MgSO4 4 g IV (dalam 100 mL NaCl 0,9%, habis dalam 20 menit).',
        'tindakan', 'alternatif', 'mat2_mgso4_loading', NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, 'terapi_mgso4_loading', 1),
    ('mat2_c_mgso4_loading_im', @mat2, 'medikamentosa', 20,
        'Menyuntikkan loading MgSO4 10 g IM (5 g bokong kanan + 5 g bokong kiri, bila akses IV sulit).',
        'tindakan', 'alternatif', 'mat2_mgso4_loading', 'Bila akses IV sulit', NULL, NULL, NULL,
        NULL, NULL, NULL, 'terapi_mgso4_loading', 1),
    ('mat2_c_mgso4_maintenance', @mat2, 'medikamentosa', 30,
        'Memberikan maintenance MgSO4 1 g/jam IV (dalam 500 mL NaCl 0,9%, 28 tpm) atau 5 g IM tiap 4 jam.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, 'terapi_mgso4_drips', 1),
    ('mat2_c_mgso4_bolus_kejang', @mat2, 'medikamentosa', 40,
        'Menyuntikkan bolus ulang MgSO4 2 g IV pelan 5–10 menit (bila kejang berulang).',
        'tindakan', 'kondisional', NULL, 'Bila kejang berulang', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat2_c_kalsium_glukonas', @mat2, 'medikamentosa', 50,
        'Menyuntikkan antidotum Kalsium Glukonas 1 g IV (10 mL larutan 10%, pelan 3–10 menit) dan menghentikan MgSO4 bila RR < 12×/menit, refleks patella (−), atau urin < 30 mL/jam.',
        'tindakan', 'kondisional', NULL, 'Bila RR < 12×/menit, refleks patella (−), atau urin < 30 mL/jam', NULL, NULL, NULL,
        NULL, NULL, 'rr12_urin30', NULL, 1),
    ('mat2_c_nifedipin_1', @mat2, 'medikamentosa', 60,
        'Memberikan Nifedipin IR 10 mg oral dosis ke-1 (bila TD ≥ 160/110 mmHg).',
        'tindakan', 'kondisional', NULL, 'TD ≥ 160/110 mmHg', 'mat2_nifedipin', 1, NULL,
        NULL, NULL, 'td_berat', 'terapi_nifedipine', 1),
    ('mat2_c_nifedipin_2', @mat2, 'medikamentosa', 70,
        'Memberikan Nifedipin IR 10 mg oral dosis ke-2 (bila TD masih ≥ 160/110 mmHg).',
        'tindakan', 'kondisional', NULL, 'TD masih ≥ 160/110 mmHg setelah dosis ke-1', 'mat2_nifedipin', 2, 20,
        NULL, NULL, 'td_berat', 'terapi_nifedipine', 1),
    ('mat2_c_nifedipin_3', @mat2, 'medikamentosa', 80,
        'Memberikan Nifedipin IR 10 mg oral dosis ke-3 (bila TD masih ≥ 160/110 mmHg).',
        'tindakan', 'kondisional', NULL, 'TD masih ≥ 160/110 mmHg setelah dosis ke-2', 'mat2_nifedipin', 3, 20,
        NULL, NULL, 'td_berat', 'terapi_nifedipine', 1),
    ('mat2_c_kateter_monitor', @mat2, 'medikamentosa', 90,
        'Memasang kateter urin menetap serta memonitor urin (≥ 30–35 mL/jam), RR, SpO2, TD, refleks patella, dan DJJ.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat2_e_lapor_dokter', @mat2, 'target_eskalasi', 10,
        'Trigger MEOWS Merah: lapor dokter < 10 menit dan mulai MgSO4 segera.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        10, NULL, NULL, NULL, 1),
    ('mat2_e_rujuk_ponek', @mat2, 'target_eskalasi', 20,
        'Merujuk ke RS PONEK dengan target tiba < 2 jam.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat2_e_code_blue_sbar', @mat2, 'target_eskalasi', 30,
        'Eskalasi: aktifkan Code Blue Maternal dan kirim SBAR sebelum rujuk.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI.
    ('mat2_x_esi1', @mat2, 'disposisi_esi', 10,
        'Eklampsia / edema paru / hipoksia → ESI 1 (BIRU, 0 menit) ke Resusitasi.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 1, 'kejang_hipoksia', NULL, 1),
    ('mat2_x_esi2', @mat2, 'disposisi_esi', 20,
        'PEB / Impending / HELLP → ESI 2 (MERAH, ≤ 5 menit) ke Zona Merah/PONEK.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'td_berat', NULL, 1),

    -- =========================================================================
    -- MAT-3. Perdarahan Postpartum (HPP) / Syok Hemoragik [O72 / R57.1]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat3_r_perdarahan', @mat3, 'red_flag', 10,
        'MEOWS Merah: perdarahan aktif/lochia sangat banyak (> 500 mL atau > 2 pembalut/jam).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'perdarahan_banyak', NULL, 1),
    ('mat3_r_syok', @mat3, 'red_flag', 20,
        'Tanda syok: nadi > 100 bpm, RR > 20×/menit, TDS < 90 mmHg, akral dingin/pucat, atau Shock Index (nadi ÷ TDS) > 0,9.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'syok_si09', NULL, 1),

    -- A. Oksigenasi & posisi.
    ('mat3_a_oksigen_nrm', @mat3, 'oksigenasi_posisi', 10,
        'Memberikan oksigen aliran tinggi via NRM 6–10 L/menit (target SpO2 > 95%).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat3_a_posisi_syok', @mat3, 'oksigenasi_posisi', 20,
        'Mengatur posisi datar / syok dengan elevasi tungkai (passive leg raising) bila hipotensi.',
        'tindakan', 'kondisional', NULL, 'Bila hipotensi', NULL, NULL, NULL,
        NULL, NULL, 'tds_90', NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat3_b_iv_jalur_1', @mat3, 'akses_iv_cairan', 10,
        'Memasang 1 jalur akses IV besar (Line 16G–18G).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat3_b_iv_jalur_2', @mat3, 'akses_iv_cairan', 20,
        'Memasang jalur ke-2 akses IV besar (Double Line 16G–18G).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat3_b_kristaloid_1', @mat3, 'akses_iv_cairan', 30,
        'Mengguyur kristaloid hangat (RL / NaCl 0,9%) 500 cc ke-1 + evaluasi respons hemodinamik.',
        'tindakan', 'wajib', NULL, NULL, 'mat3_kristaloid', 1, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat3_b_kristaloid_2', @mat3, 'akses_iv_cairan', 40,
        'Mengguyur kristaloid hangat 500 cc ke-2 + evaluasi respons hemodinamik.',
        'tindakan', 'kondisional', NULL, 'Bila hemodinamik belum membaik setelah 500 cc ke-1', 'mat3_kristaloid', 2, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat3_b_kristaloid_3', @mat3, 'akses_iv_cairan', 50,
        'Mengguyur kristaloid hangat 500 cc ke-3 + evaluasi respons hemodinamik.',
        'tindakan', 'kondisional', NULL, 'Bila hemodinamik belum membaik setelah 500 cc ke-2', 'mat3_kristaloid', 3, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat3_b_kristaloid_4', @mat3, 'akses_iv_cairan', 60,
        'Mengguyur kristaloid hangat 500 cc ke-4 (hingga 20–30 mL/kgBB sesuai respons).',
        'tindakan', 'kondisional', NULL, 'Bila hemodinamik belum membaik setelah 500 cc ke-3', 'mat3_kristaloid', 4, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat3_c_masase_eksplorasi', @mat3, 'medikamentosa', 10,
        'Melakukan masase fundus uteri dan eksplorasi jalan lahir (cek kelengkapan plasenta / robekan).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat3_c_oksitosin', @mat3, 'medikamentosa', 20,
        'Menyuntikkan Oksitosin 10–20 IU IV/IM dalam 500 cc RL (20–40 tpm).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, 'terapi_oksitosin', 1),
    ('mat3_c_ergometrin', @mat3, 'medikamentosa', 30,
        'Menyuntikkan Ergometrin 0,2 mg IM (sudah dipastikan tidak ada hipertensi/PEB dan atas instruksi tele-direction dokter).',
        'tindakan', 'kondisional', NULL, 'Tidak ada hipertensi/PEB dan atas instruksi tele-direction dokter', NULL, NULL, NULL,
        NULL, NULL, NULL, 'terapi_ergometrin', 1),
    ('mat3_c_misoprostol', @mat3, 'medikamentosa', 40,
        'Memberikan Misoprostol 800–1000 mcg rektal (sudah dipastikan tidak ada riwayat asma dan atas instruksi tele-direction dokter).',
        'tindakan', 'kondisional', NULL, 'Tidak ada riwayat asma dan atas instruksi tele-direction dokter', NULL, NULL, NULL,
        NULL, NULL, NULL, 'terapi_misoprostol', 1),
    ('mat3_c_traneksamat', @mat3, 'medikamentosa', 50,
        'Menyuntikkan Asam Traneksamat 1 g IV pelan (dalam ≤ 3 jam pertama pascasalin).',
        'tindakan', 'kondisional', NULL, 'Dalam ≤ 3 jam pertama pascasalin', NULL, NULL, NULL,
        NULL, NULL, NULL, 'terapi_traneksamat', 1),
    ('mat3_c_kbi_tampon', @mat3, 'medikamentosa', 60,
        'Melakukan tindakan KBI / KBE serta memasang Tampon Kondom Kateter selama rujukan.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, 'terapi_tampon', 1),
    ('mat3_c_kateter_monitor', @mat3, 'medikamentosa', 70,
        'Memasang kateter urin menetap serta memonitor diuresis (≥ 30–35 mL/jam), TTV, dan perdarahan.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat3_e_lapor_dokter', @mat3, 'target_eskalasi', 10,
        'Trigger MEOWS Merah: lapor dokter < 10 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        10, NULL, NULL, NULL, 1),
    ('mat3_e_rujuk_double_line', @mat3, 'target_eskalasi', 20,
        'Merujuk darurat dengan target tiba < 2 jam dan Double Line terpasang.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat3_e_code_blue_sbar', @mat3, 'target_eskalasi', 30,
        'Eskalasi: aktifkan Code Blue Maternal dan kirim SBAR pra-rujukan.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI.
    ('mat3_x_esi1', @mat3, 'disposisi_esi', 10,
        'Syok berat / penurunan kesadaran / perdarahan masif → ESI 1 (BIRU, 0 menit) ke Resusitasi.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 1, 'syok_masif', NULL, 1),
    ('mat3_x_esi2', @mat3, 'disposisi_esi', 20,
        'Perdarahan aktif stabil / Shock Index > 0,9 → ESI 2 (MERAH, ≤ 5 menit) ke Zona Merah/PONEK.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'perdarahan_si09', NULL, 1),

    -- =========================================================================
    -- MAT-4. Sepsis Maternal / Korioamnionitis / KPD dengan Infeksi Berat [O85 / O41.1 / O42]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat4_r_suhu', @mat4, 'red_flag', 10,
        'MEOWS Merah / Kuning: suhu > 38,0°C atau < 36,0°C (hipotermia = prognosis buruk).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'suhu_38_36', NULL, 1),
    ('mat4_r_tanda_sepsis', @mat4, 'red_flag', 20,
        'Tanda infeksi/sepsis: takipnea (RR > 20×/menit), takikardia (nadi > 100 bpm), Shock Index > 0,9, cairan ketuban/lochia berbau busuk/purulen, dan nyeri tekan uterus.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'sepsis_maternal', NULL, 1),

    -- A. Oksigenasi & posisi.
    ('mat4_a_oksigen_nrm', @mat4, 'oksigenasi_posisi', 10,
        'Memberikan oksigen via NRM 6–10 L/menit (target SpO2 > 95%).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat4_a_posisi', @mat4, 'oksigenasi_posisi', 20,
        'Mengatur posisi semi-Fowler (bila sesak) atau miring kiri (bila masih hamil).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat4_b_iv', @mat4, 'akses_iv_cairan', 10,
        'Memasang akses IV kaliber besar (16G–18G).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat4_b_kristaloid_30', @mat4, 'akses_iv_cairan', 20,
        'Melakukan resusitasi kristaloid 30 mL/kgBB dalam 1–3 jam pertama (bila TDS < 90 mmHg / hipoperfusi).',
        'tindakan', 'kondisional', NULL, 'Bila TDS < 90 mmHg / hipoperfusi', NULL, NULL, NULL,
        NULL, NULL, 'tds_90', NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat4_c_ampisilin', @mat4, 'medikamentosa', 10,
        'Menyuntikkan Ampisilin 2 g IV dosis pertama sebelum rujuk (Hour-1 Bundle).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        60, NULL, NULL, 'terapi_antibiotik', 1),
    ('mat4_c_parasetamol', @mat4, 'medikamentosa', 20,
        'Memberikan antipiretik Parasetamol 500–1000 mg oral (bila demam).',
        'tindakan', 'kondisional', NULL, 'Bila demam', NULL, NULL, NULL,
        NULL, NULL, 'demam_38', NULL, 1),
    ('mat4_c_kateter_monitor', @mat4, 'medikamentosa', 30,
        'Memasang kateter urin menetap serta memonitor diuresis (target ≥ 30–35 mL/jam), TTV, dan DJJ.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat4_e_lapor_dokter', @mat4, 'target_eskalasi', 10,
        'Trigger MEOWS Merah: lapor dokter < 10 menit dan antibiotik dosis 1 selesai < 1 jam.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        10, NULL, NULL, NULL, 1),
    ('mat4_e_rujuk_ponek', @mat4, 'target_eskalasi', 20,
        'Merujuk segera ke RS PONEK dengan target tiba < 2 jam.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat4_e_sbar', @mat4, 'target_eskalasi', 30,
        'Eskalasi: kirim SBAR pra-kedatangan.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI.
    ('mat4_x_esi1', @mat4, 'disposisi_esi', 10,
        'Syok septik / penurunan kesadaran → ESI 1 (BIRU, 0 menit) ke Resusitasi.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 1, 'syok_kesadaran', NULL, 1),
    ('mat4_x_esi2', @mat4, 'disposisi_esi', 20,
        'Sepsis maternal tanpa syok refrakter → ESI 2 (MERAH, ≤ 5 menit) ke Zona Merah/PONEK.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'sepsis_maternal', NULL, 1),

    -- =========================================================================
    -- MAT-5. Suspect KET / Kehamilan Ektopik Terganggu [O00.1 / O00.9]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat5_r_nyeri_akut', @mat5, 'red_flag', 10,
        'MEOWS Merah: nyeri abdomen bawah/pelvis akut hebat, nyeri goyang porsio (+), defans muskuler, kavum Douglasi menonjol.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat5_r_syok', @mat5, 'red_flag', 20,
        'Tanda syok akut: perdarahan bercak disertai sinkop/pingsan, pucat, akral dingin, takikardia, dan Shock Index > 0,9.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'shock_index_09', NULL, 1),

    -- A. Oksigenasi & posisi.
    ('mat5_a_oksigen_nrm', @mat5, 'oksigenasi_posisi', 10,
        'Memberikan oksigen aliran tinggi 8–10 L/menit via NRM (target SpO2 > 95%).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat5_a_posisi_plr', @mat5, 'oksigenasi_posisi', 20,
        'Mengatur posisi supinasi datar dengan elevasi tungkai (passive leg raising) untuk perfusi serebral dan koroner.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat5_b_iv_jalur_1', @mat5, 'akses_iv_cairan', 10,
        'Memasang 1 jalur akses IV besar (Line 16G–18G).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat5_b_iv_jalur_2', @mat5, 'akses_iv_cairan', 20,
        'Memasang jalur ke-2 akses IV besar (Double Line 16G–18G).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat5_b_kristaloid', @mat5, 'akses_iv_cairan', 30,
        'Mengguyur kristaloid hangat (RL / NaCl 0,9%) 20–30 mL/kgBB secara cepat (pertahankan TDS 90–100 mmHg).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat5_c_npo', @mat5, 'medikamentosa', 10,
        'Mempuasakan pasien (NPO) sebagai persiapan laparotomi cito di FKRTL.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat5_c_kateter', @mat5, 'medikamentosa', 20,
        'Memasang kateter urin menetap (target ≥ 0,5 mL/kgBB/jam).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat5_c_monitor', @mat5, 'medikamentosa', 30,
        'Memonitor nadi, TD, RR, dan kesadaran tiap 5–15 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat5_c_tanpa_uterotonika', @mat5, 'medikamentosa', 40,
        'Catatan: tanpa uterotonika dan tanpa analgesik narkotik dosis tinggi.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat5_e_lapor_dokter', @mat5, 'target_eskalasi', 10,
        'Trigger MEOWS Merah: lapor dokter segera.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat5_e_rujuk_cito', @mat5, 'target_eskalasi', 20,
        'Merujuk cito (tiba < 2 jam) setelah IV ganda terpasang.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat5_e_laparotomi', @mat5, 'target_eskalasi', 30,
        'Eskalasi: 100% suspek KET wajib dirujuk ke RS PONEK untuk laparotomi definitif.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI.
    ('mat5_x_esi1', @mat5, 'disposisi_esi', 10,
        'Syok berat / kolaps → ESI 1 (BIRU, 0 menit) ke Resusitasi.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 1, 'syok_kesadaran', NULL, 1),
    ('mat5_x_esi2', @mat5, 'disposisi_esi', 20,
        'Suspek KET hemodinamik terkompensasi → ESI 2 (MERAH, ≤ 5 menit) ke Zona Merah/OK Cito.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, NULL, NULL, 1),

    -- =========================================================================
    -- MAT-6. Emboli Air Ketuban (AFE) [O88.1]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat6_r_onset', @mat6, 'red_flag', 10,
        'MEOWS Merah Kritis: onset mendadak saat persalinan/pascasalin/tindakan.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat6_r_trias', @mat6, 'red_flag', 20,
        'Trias AFE: (a) kolaps kardiovaskular/henti jantung, (b) hipoksia akut/gagal napas/sianosis/kejang, (c) koagulopati/DIC dan bradikardia janin.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- A. Oksigenasi & posisi.
    ('mat6_a_airway_o2', @mat6, 'oksigenasi_posisi', 10,
        'Membebaskan jalan napas dan memberikan oksigenasi 100% via NRM 15 L/menit atau BVM/intubasi bila gagal napas.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat6_a_rjp', @mat6, 'oksigenasi_posisi', 20,
        'Melakukan tindakan RJP berkualitas tinggi segera dengan manual left uterine displacement dan aktivasi Code Blue (bila henti jantung).',
        'tindakan', 'kondisional', NULL, 'Bila henti jantung', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat6_b_iv_jalur_1', @mat6, 'akses_iv_cairan', 10,
        'Memasang 1 jalur akses IV besar (Line 16G–18G).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat6_b_iv_jalur_2', @mat6, 'akses_iv_cairan', 20,
        'Memasang jalur ke-2 akses IV besar (Double Line 16G–18G).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat6_b_kristaloid_bolus', @mat6, 'akses_iv_cairan', 30,
        'Melakukan resusitasi kristaloid bolus terukur 500 mL + evaluasi ulang (cegah overload cairan / edema paru).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat6_c_oksitosin', @mat6, 'medikamentosa', 10,
        'Menyuntikkan/drip Oksitosin 20 IU dalam 500 mL RL (antisipasi atonia uteri dan DIC).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, 'terapi_oksitosin', 1),
    ('mat6_c_traneksamat', @mat6, 'medikamentosa', 20,
        'Menyuntikkan Asam Traneksamat 1 g IV pelan selama 10 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, 'terapi_traneksamat', 1),
    ('mat6_c_pendampingan', @mat6, 'medikamentosa', 30,
        'Melakukan pendampingan medis penuh dengan alat resusitasi selama transfer rujukan (tanpa menunggu hasil laboratorium).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat6_e_code_blue', @mat6, 'target_eskalasi', 10,
        'Trigger MEOWS Merah: aktivasi Code Blue SEGERA (0 menit) dan rujuk darurat tingkat tertinggi.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat6_e_tim_multidisiplin', @mat6, 'target_eskalasi', 20,
        'Eskalasi: siapkan tim multidisiplin RS PONEK (Sp.OG, Sp.An, ICU, Bank Darah, dan SC Resusitatif).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI.
    ('mat6_x_esi1', @mat6, 'disposisi_esi', 10,
        'Emboli air ketuban → ESI 1 (BIRU, 0 menit) ke Ruang Resusitasi.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 1, NULL, NULL, 1),

    -- =========================================================================
    -- MAT-7. Abortus Imminens (Tanpa Syok/Sepsis) [O20.0 / O03]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat7_r_perdarahan_ringan', @mat7, 'red_flag', 10,
        'MEOWS Putih / Kuning Muda: amenore < 20 minggu dengan perdarahan pervaginam ringan–sedang (< 2 pembalut/jam) dan kram perut bawah.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat7_r_stabil', @mat7, 'red_flag', 20,
        'Kondisi stabil: hemodinamik stabil (TDS ≥ 90 mmHg, nadi ≤ 100 bpm, Shock Index ≤ 0,9, suhu normal, tanpa sekret berbau).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- A. Oksigenasi & posisi.
    ('mat7_a_oksigen', @mat7, 'oksigenasi_posisi', 10,
        'Memberikan oksigen nasal kanul 2–4 L/menit (bila tampak pucat/cemas atau SpO2 < 95%).',
        'tindakan', 'kondisional', NULL, 'Bila tampak pucat/cemas atau SpO2 < 95%', NULL, NULL, NULL,
        NULL, NULL, 'spo2_95', NULL, 1),
    ('mat7_a_bed_rest', @mat7, 'oksigenasi_posisi', 20,
        'Mengatur posisi tirah baring (bed rest) nyaman selama observasi dan transportasi.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat7_b_iv', @mat7, 'akses_iv_cairan', 10,
        'Memasang 1 jalur IV (18G) cairan RL / NaCl 0,9% 20 tpm (bila ada perdarahan aktif sedang).',
        'tindakan', 'kondisional', NULL, 'Bila ada perdarahan aktif sedang', NULL, NULL, NULL,
        NULL, NULL, 'perdarahan_sedang', NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat7_c_edukasi', @mat7, 'medikamentosa', 10,
        'Memberikan edukasi tirah baring dan pembatasan aktivitas/hubungan seksual.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat7_c_parasetamol', @mat7, 'medikamentosa', 20,
        'Memberikan analgetik oral Parasetamol 500 mg (bila nyeri).',
        'tindakan', 'kondisional', NULL, 'Bila nyeri', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat7_c_usg', @mat7, 'medikamentosa', 30,
        'Menyiapkan rujukan USG untuk konfirmasi viabilitas janin di FKRTL.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat7_e_evaluasi_dokter', @mat7, 'target_eskalasi', 10,
        'Trigger MEOWS Putih / Kuning Muda: evaluasi dokter ≤ 15–30 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat7_e_rujuk_usg', @mat7, 'target_eskalasi', 20,
        'Merujuk terencana/segera (< 2 jam) bila belum ada fasilitas USG.',
        'tindakan', 'kondisional', NULL, 'Bila FKTP belum memiliki fasilitas USG', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat7_e_rujuk_segera', @mat7, 'target_eskalasi', 30,
        'Eskalasi: rujuk segera bila perdarahan bertambah atau muncul tanda syok.',
        'tindakan', 'kondisional', NULL, 'Bila perdarahan bertambah atau muncul tanda syok', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI.
    ('mat7_x_esi2', @mat7, 'disposisi_esi', 10,
        'Perdarahan aktif sedang / nyeri hebat (≥ 7) → naik ke ESI 2 (MERAH, ≤ 5 menit) dan MEOWS Merah.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'perdarahan_nyeri7', NULL, 1),
    ('mat7_x_esi3', @mat7, 'disposisi_esi', 20,
        'Perdarahan ringan stabil (butuh USG/lab) → ESI 3 (KUNING, ≤ 30 menit) ke Observasi.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 3, NULL, NULL, 1),

    -- =========================================================================
    -- MAT-8. Abortus Insipiens / Inkompletus (Tanpa Syok/Sepsis) [O20.0 / O03]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat8_r_perdarahan_ringan', @mat8, 'red_flag', 10,
        'MEOWS Putih / Kuning Muda: amenore < 20 minggu dengan perdarahan pervaginam ringan–sedang (< 2 pembalut/jam) dan kram perut bawah.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat8_r_stabil', @mat8, 'red_flag', 20,
        'Kondisi stabil: hemodinamik stabil (TDS ≥ 90 mmHg, nadi ≤ 100 bpm, Shock Index ≤ 0,9, suhu normal, tanpa sekret berbau).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- A. Oksigenasi & posisi.
    ('mat8_a_oksigen', @mat8, 'oksigenasi_posisi', 10,
        'Memberikan oksigen nasal kanul 2–4 L/menit (bila tampak pucat/cemas atau SpO2 < 95%).',
        'tindakan', 'kondisional', NULL, 'Bila tampak pucat/cemas atau SpO2 < 95%', NULL, NULL, NULL,
        NULL, NULL, 'spo2_95', NULL, 1),
    ('mat8_a_bed_rest', @mat8, 'oksigenasi_posisi', 20,
        'Mengatur posisi tirah baring (bed rest) nyaman selama observasi dan transportasi.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat8_b_iv', @mat8, 'akses_iv_cairan', 10,
        'Memasang 1 jalur IV (18G) cairan RL / NaCl 0,9% 20 tpm (bila ada perdarahan aktif sedang).',
        'tindakan', 'kondisional', NULL, 'Bila ada perdarahan aktif sedang', NULL, NULL, NULL,
        NULL, NULL, 'perdarahan_sedang', NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat8_c_parasetamol', @mat8, 'medikamentosa', 10,
        'Memberikan analgetik oral Parasetamol 500 mg bila nyeri (tanpa uterotonika dosis tinggi sebelum evakuasi jaringan).',
        'tindakan', 'kondisional', NULL, 'Bila nyeri', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat8_c_monitor_pembalut', @mat8, 'medikamentosa', 20,
        'Memonitor jumlah pembalut dan TTV tiap 30 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat8_c_rujukan_evakuasi', @mat8, 'medikamentosa', 30,
        'Menyiapkan rujukan evaluasi dan evakuasi (AVM / kuretase) di FKRTL.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat8_e_evaluasi_dokter', @mat8, 'target_eskalasi', 10,
        'Trigger MEOWS Putih / Kuning Muda: evaluasi dokter ≤ 15–30 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat8_e_rujuk_avm', @mat8, 'target_eskalasi', 20,
        'Merujuk segera (< 2 jam) bila FKTP tidak memiliki fasilitas AVM/kuretase.',
        'tindakan', 'kondisional', NULL, 'Bila FKTP tidak memiliki fasilitas AVM/kuretase', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat8_e_rujuk_ponek', @mat8, 'target_eskalasi', 30,
        'Eskalasi: rujuk segera ke RS PONEK untuk evakuasi sisa konsepsi.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI.
    ('mat8_x_esi2', @mat8, 'disposisi_esi', 10,
        'Perdarahan aktif sedang / nyeri hebat (≥ 7) → naik ke ESI 2 (MERAH, ≤ 5 menit) dan MEOWS Merah.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'perdarahan_nyeri7', NULL, 1),
    ('mat8_x_esi3', @mat8, 'disposisi_esi', 20,
        'Perdarahan ringan stabil (butuh USG/lab) → ESI 3 (KUNING, ≤ 30 menit) ke Observasi.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 3, NULL, NULL, 1),

    -- =========================================================================
    -- MAT-9. Abortus dengan Komplikasi (Perdarahan Profus / Syok / Sepsis) [O03.1 / O03.5 / O08]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat9_r_perdarahan_profus', @mat9, 'red_flag', 10,
        'MEOWS Merah: perdarahan profus (> 2 pembalut penuh dalam 1 jam).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'perdarahan_banyak', NULL, 1),
    ('mat9_r_syok_sepsis', @mat9, 'red_flag', 20,
        'Syok / sepsis: TDS < 90 mmHg, nadi > 120 bpm, Shock Index > 0,9, akral dingin, atau suhu > 38°C / < 36°C, sekret berbau busuk, nyeri tekan abdomen bawah.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'syok_sepsis_120', NULL, 1),

    -- A. Oksigenasi & posisi.
    ('mat9_a_oksigen_nrm', @mat9, 'oksigenasi_posisi', 10,
        'Memberikan oksigen 8–10 L/menit via NRM (bila ada tanda syok / perdarahan masif).',
        'tindakan', 'kondisional', NULL, 'Bila ada tanda syok / perdarahan masif', NULL, NULL, NULL,
        NULL, NULL, 'syok_si09', NULL, 1),
    ('mat9_a_posisi', @mat9, 'oksigenasi_posisi', 20,
        'Mengatur posisi supinasi dengan elevasi tungkai (modified Trendelenburg) jika hipotensi.',
        'tindakan', 'kondisional', NULL, 'Bila hipotensi', NULL, NULL, NULL,
        NULL, NULL, 'tds_90', NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat9_b_iv_jalur_1', @mat9, 'akses_iv_cairan', 10,
        'Memasang 1 jalur akses IV besar (Line 16G–18G).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat9_b_iv_jalur_2', @mat9, 'akses_iv_cairan', 20,
        'Memasang jalur ke-2 akses IV besar karena pasien syok (Double Line 16G–18G).',
        'tindakan', 'kondisional', NULL, 'Bila pasien syok', NULL, NULL, NULL,
        NULL, NULL, 'syok_si09', NULL, 1),
    ('mat9_b_kristaloid', @mat9, 'akses_iv_cairan', 30,
        'Melakukan resusitasi cepat kristaloid (RL / NaCl 0,9%) 1–2 liter dalam jam pertama sesuai respons hemodinamik.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat9_c_ampisilin', @mat9, 'medikamentosa', 10,
        'Menyuntikkan Ampisilin 2 g IV (curiga infeksi/sepsis).',
        'tindakan', 'kondisional', NULL, 'Bila curiga infeksi/sepsis', NULL, NULL, NULL,
        NULL, NULL, NULL, 'terapi_antibiotik', 1),
    ('mat9_c_kateter', @mat9, 'medikamentosa', 20,
        'Memasang kateter urin menetap (target ≥ 30 mL/jam).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat9_c_monitor', @mat9, 'medikamentosa', 30,
        'Memonitor TTV, kesadaran, dan volume perdarahan secara ketat.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat9_e_lapor_dokter', @mat9, 'target_eskalasi', 10,
        'Trigger MEOWS Merah: lapor dokter < 10 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        10, NULL, NULL, NULL, 1),
    ('mat9_e_stabil_sebelum_berangkat', @mat9, 'target_eskalasi', 20,
        'Stabilisasi hemodinamik dan antibiotik dosis 1 selesai sebelum berangkat; tiba di RS < 2 jam.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat9_e_sbar_cito', @mat9, 'target_eskalasi', 30,
        'Eskalasi: kirim SBAR dan rujuk cito ke RS PONEK.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI.
    ('mat9_x_esi1', @mat9, 'disposisi_esi', 10,
        'Syok berat / penurunan kesadaran → ESI 1 (BIRU, 0 menit) ke Resusitasi.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 1, 'syok_kesadaran', NULL, 1),
    ('mat9_x_esi2', @mat9, 'disposisi_esi', 20,
        'Perdarahan profus / sepsis terkompensasi → ESI 2 (MERAH, ≤ 5 menit) ke Zona Merah/PONEK.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'perdarahan_banyak', NULL, 1),

    -- =========================================================================
    -- MAT-10. Kala I Lama (Persalinan Memanjang / Macet) [O63.0]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat10_r_partograf', @mat10, 'red_flag', 10,
        'MEOWS Kuning Muda/Tua (Merah bila gawat janin/sepsis): garis waspada/bertindak partograf terlewati; pembukaan (< 1–1,5 cm/jam) atau penurunan kepala tidak maju.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat10_r_tanda_bahaya', @mat10, 'red_flag', 20,
        'Tanda bahaya: gawat janin (DJJ < 100 atau > 180 bpm), ketuban mekonium kental, demam (> 38°C), atau takikardia ibu.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'gawat_janin_ibu', NULL, 1),

    -- A. Oksigenasi & posisi.
    ('mat10_a_oksigen', @mat10, 'oksigenasi_posisi', 10,
        'Memberikan oksigen nasal kanul 4–6 L/menit (atau NRM 8–10 L/menit bila gawat janin).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat10_a_posisi_lateral', @mat10, 'oksigenasi_posisi', 20,
        'Mengatur posisi miring kiri (left lateral tilt) untuk mengoptimalkan perfusi uteroplasenta.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat10_b_iv', @mat10, 'akses_iv_cairan', 10,
        'Memasang akses IV kateter besar (16G–18G).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat10_b_rehidrasi', @mat10, 'akses_iv_cairan', 20,
        'Melakukan rehidrasi kristaloid (RL / NaCl 0,9%) 500–1000 mL untuk koreksi dehidrasi/ketosis.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat10_b_stop_oksitosin', @mat10, 'akses_iv_cairan', 30,
        'Menghentikan oksitosin drip bila sedang terpasang (tidak lanjut drip).',
        'tindakan', 'kondisional', NULL, 'Bila oksitosin drip sedang terpasang', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat10_c_partograf_djj', @mat10, 'medikamentosa', 10,
        'Mengevaluasi dan memantau ketat partograf (HIS, pembukaan serviks, penurunan kepala) serta DJJ tiap 15–30 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat10_c_ampisilin', @mat10, 'medikamentosa', 20,
        'Menyuntikkan antibiotik profilaksis Ampisilin 2 g IV (bila ketuban pecah lama > 18 jam atau demam).',
        'tindakan', 'kondisional', NULL, 'Bila ketuban pecah lama > 18 jam atau demam', NULL, NULL, NULL,
        NULL, NULL, NULL, 'terapi_antibiotik', 1),
    ('mat10_c_kateter_monitor', @mat10, 'medikamentosa', 30,
        'Memasang kateter urin menetap serta memonitor output urin dan TTV/MEOWS.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi. Waktu lapor berbeda menurut zona MEOWS.
    ('mat10_e_lapor_stabil', @mat10, 'target_eskalasi', 10,
        'Stabil tanpa gawat janin (MEOWS Kuning Muda/Tua): lapor dokter ≤ 15–30 menit; rujuk terencana/segera (< 2 jam).',
        'tindakan', 'alternatif', 'mat10_lapor', 'Stabil tanpa gawat janin (MEOWS kuning)', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat10_e_lapor_merah', @mat10, 'target_eskalasi', 20,
        'Gawat janin / sepsis / macet (MEOWS Merah): lapor dokter < 10 menit; rujuk cito (< 2 jam).',
        'tindakan', 'alternatif', 'mat10_lapor', 'Gawat janin / sepsis / macet (MEOWS merah)', NULL, NULL, NULL,
        10, NULL, NULL, NULL, 1),
    ('mat10_e_sbar', @mat10, 'target_eskalasi', 30,
        'Eskalasi: kirim SBAR pra-kedatangan sebelum berangkat.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI.
    ('mat10_x_esi2', @mat10, 'disposisi_esi', 10,
        'Gawat janin / sepsis / macet (MEOWS Merah) → ESI 2 (MERAH, ≤ 5 menit) ke Zona Merah/PONEK.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'gawat_janin_ibu', NULL, 1),
    ('mat10_x_esi3', @mat10, 'disposisi_esi', 20,
        'Stabil tanpa gawat janin (MEOWS Kuning Muda/Tua) → ESI 3 (KUNING, ≤ 30 menit) ke Observasi.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 3, NULL, NULL, 1),

    -- =========================================================================
    -- MAT-11. Kala II Lama [O63.1]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat11_r_kala2', @mat11, 'red_flag', 10,
        'MEOWS Kuning Tua / Merah: pembukaan lengkap namun kepala belum turun/lahir sesuai batas waktu Kala II.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat11_r_tanda_bahaya', @mat11, 'red_flag', 20,
        'Tanda bahaya: kelelahan ibu berat, takikardia/demam, Bandl''s ring (ancaman ruptura uteri), atau gawat janin (DJJ < 100 / > 180 bpm).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'gawat_janin_ibu', NULL, 1),

    -- A. Oksigenasi & posisi.
    ('mat11_a_oksigen', @mat11, 'oksigenasi_posisi', 10,
        'Memberikan oksigen nasal kanul 4–6 L/menit (atau NRM 8–10 L/menit bila gawat janin).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat11_a_posisi_lateral', @mat11, 'oksigenasi_posisi', 20,
        'Mengatur posisi miring kiri (left lateral tilt) untuk mengoptimalkan perfusi uteroplasenta.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat11_b_iv', @mat11, 'akses_iv_cairan', 10,
        'Memasang akses IV kateter besar (16G–18G).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat11_b_rehidrasi', @mat11, 'akses_iv_cairan', 20,
        'Melakukan rehidrasi kristaloid (RL / NaCl 0,9%) 500–1000 mL untuk koreksi dehidrasi/ketosis.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat11_b_stop_oksitosin', @mat11, 'akses_iv_cairan', 30,
        'Menghentikan oksitosin drip bila sedang terpasang (tidak lanjut drip).',
        'tindakan', 'kondisional', NULL, 'Bila oksitosin drip sedang terpasang', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat11_c_periksa_15', @mat11, 'medikamentosa', 10,
        'Memeriksa penurunan kepala, kekuatan HIS, dan DJJ tiap 15 menit serta tanda obstruksi/ruptura uteri.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat11_c_kateter_hematuria', @mat11, 'medikamentosa', 20,
        'Memasang kateter urin menetap (pemeriksaan volume dan warna urin/hematuria sebagai tanda ancaman ruptura uteri).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat11_c_monitor_meows', @mat11, 'medikamentosa', 30,
        'Memonitor ketat TTV dan skor MEOWS selama observasi dan persiapan rujukan.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat11_e_lapor_dokter', @mat11, 'target_eskalasi', 10,
        'Trigger MEOWS Kuning Tua / Merah: lapor dokter < 10 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        10, NULL, NULL, NULL, 1),
    ('mat11_e_rujuk_cito', @mat11, 'target_eskalasi', 20,
        'Merujuk cito ke RS PONEK (< 2 jam).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat11_e_sbar', @mat11, 'target_eskalasi', 30,
        'Eskalasi: kirim SBAR dan rujuk cito bila persalinan tidak aman pervaginam.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI.
    ('mat11_x_esi1', @mat11, 'disposisi_esi', 10,
        'Disertai syok / kolaps / ancaman ruptura berat → ESI 1 (BIRU, 0 menit) ke Resusitasi.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 1, 'syok_kesadaran', NULL, 1),
    ('mat11_x_esi2', @mat11, 'disposisi_esi', 20,
        'Kala II lama / Bandl''s ring / gawat janin → ESI 2 (MERAH, ≤ 5 menit) ke Zona Merah/PONEK.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'djj_gawat', NULL, 1),

    -- =========================================================================
    -- MAT-12. Distosia Bahu [O66.0]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat12_r_bahu_terjepit', @mat12, 'red_flag', 10,
        'MEOWS Merah: kepala janin telah lahir tetapi bahu anterior terjepit dan gagal lahir dengan traksi lembut.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat12_r_risiko', @mat12, 'red_flag', 20,
        'Risiko komplikasi: gawat janin/asfiksia neonatorum, HPP pascasalin, dan robekan jalan lahir luas.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- A. Oksigenasi & posisi.
    ('mat12_a_oksigen', @mat12, 'oksigenasi_posisi', 10,
        'Memberikan oksigen nasal kanul 4–6 L/menit (atau NRM 8–10 L/menit bila gawat janin).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat12_a_posisi_lateral', @mat12, 'oksigenasi_posisi', 20,
        'Mengatur posisi miring kiri (left lateral tilt) untuk mengoptimalkan perfusi uteroplasenta.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat12_b_iv', @mat12, 'akses_iv_cairan', 10,
        'Memasang akses IV kateter besar (16G–18G).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat12_b_rehidrasi', @mat12, 'akses_iv_cairan', 20,
        'Melakukan rehidrasi kristaloid (RL / NaCl 0,9%) 500–1000 mL untuk koreksi dehidrasi/ketosis.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat12_b_stop_oksitosin', @mat12, 'akses_iv_cairan', 30,
        'Menghentikan oksitosin drip bila sedang terpasang (tidak lanjut drip).',
        'tindakan', 'kondisional', NULL, 'Bila oksitosin drip sedang terpasang', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat12_c_mcroberts', @mat12, 'medikamentosa', 10,
        'Melakukan manuver McRoberts dan penekanan suprapubik segera (dilanjutkan manuver internal/rotasi sesuai kompetensi bila belum lahir).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat12_c_mak3', @mat12, 'medikamentosa', 20,
        'Melakukan manajemen aktif kala III / menyuntikkan uterotonika segera setelah bayi lahir untuk pencegahan HPP.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat12_c_eksplorasi_resusitasi', @mat12, 'medikamentosa', 30,
        'Mengeksplorasi robekan jalan lahir, meresusitasi neonatus, serta memonitor ketat TTV/MEOWS ibu-bayi.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat12_e_lapor_dokter', @mat12, 'target_eskalasi', 10,
        'Trigger MEOWS Merah: lapor dokter segera (< 5 menit) dan aktifkan kegawatdaruratan maternal-neonatal.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        5, NULL, NULL, NULL, 1),
    ('mat12_e_rujuk_cito', @mat12, 'target_eskalasi', 20,
        'Eskalasi: rujuk cito (< 2 jam) bila distosia tidak teratasi atau timbul komplikasi berat ibu/bayi.',
        'tindakan', 'kondisional', NULL, 'Bila distosia tidak teratasi atau timbul komplikasi berat ibu/bayi', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI.
    ('mat12_x_esi1', @mat12, 'disposisi_esi', 10,
        'Disertai syok hemoragik / kolaps / asfiksia berat → ESI 1 (BIRU, 0 menit) ke Resusitasi.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 1, 'syok_kesadaran', NULL, 1),
    ('mat12_x_esi2', @mat12, 'disposisi_esi', 20,
        'Pasca-distosia bahu / gawat janin → ESI 2 (MERAH, ≤ 5 menit) ke Zona Merah/PONEK.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, NULL, NULL, 1),

    -- =========================================================================
    -- MAT-13. Malpresentasi: Letak Sungsang [O32.1]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat13_r_emergensi', @mat13, 'red_flag', 10,
        'MEOWS Merah (Emergensi): inpartu aktif dengan presentasi kaki/bokong tidak sempurna, tali pusat menumbung (prolaps funikuli), KPD, atau gawat janin (DJJ < 100 / > 180 bpm).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'djj_gawat', NULL, 1),
    ('mat13_r_terencana', @mat13, 'red_flag', 20,
        'MEOWS Putih (Terencana): UK ≥ 36–38 minggu belum inpartu atau fase laten awal dengan TTV ibu dan DJJ normal.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- A. Oksigenasi & posisi: posisi stabil atau posisi emergensi tali pusat menumbung.
    ('mat13_a_posisi_lateral', @mat13, 'oksigenasi_posisi', 10,
        'Mengatur posisi miring kiri (left lateral) pada kondisi stabil saat observasi dan transportasi.',
        'tindakan', 'alternatif', 'mat13_posisi', 'Pada kondisi stabil', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat13_a_knee_chest', @mat13, 'oksigenasi_posisi', 20,
        'Memberikan oksigen NRM 8–10 L/menit dan mengatur posisi knee-chest / Trendelenburg disertai penahanan bagian terbawah janin ke atas secara manual hingga OK (bila tali pusat menumbung/gawat janin).',
        'tindakan', 'alternatif', 'mat13_posisi', 'Bila tali pusat menumbung / gawat janin', NULL, NULL, NULL,
        NULL, NULL, 'djj_gawat', NULL, 1),

    -- B. Resusitasi cairan & akses IV: persiapan SC cito atau rujukan terencana.
    ('mat13_b_iv_npo', @mat13, 'akses_iv_cairan', 10,
        'Memasang akses IV (18G) cairan RL / NaCl 0,9% 20 tpm dan mempuasakan (NPO) persiapan SC cito (bila inpartu/emergensi).',
        'tindakan', 'alternatif', 'mat13_persiapan', 'Bila inpartu / emergensi', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat13_b_observasi', @mat13, 'akses_iv_cairan', 20,
        'Mengobservasi TTV dan kelengkapan dokumen rujukan (bila belum inpartu / rujukan terencana).',
        'tindakan', 'alternatif', 'mat13_persiapan', 'Bila belum inpartu / rujukan terencana', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat13_c_presentasi_tbj', @mat13, 'medikamentosa', 10,
        'Memeriksa jenis presentasi bokong dan taksiran berat janin (identifikasi kontraindikasi pervaginam: presentasi kaki, TBJ > 4000 g, IUGR).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat13_c_monitor_djj', @mat13, 'medikamentosa', 20,
        'Memonitor DJJ dan HIS tiap 15–30 menit selama transfer (tanpa induksi/akselerasi oksitosin/misoprostol).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat13_e_lapor_segera', @mat13, 'target_eskalasi', 10,
        'Tali pusat menumbung / gawat janin / presentasi kaki inpartu (MEOWS Merah): lapor segera (< 5 menit); rujuk cito (< 2 jam).',
        'tindakan', 'kondisional', NULL, 'Bila tali pusat menumbung / gawat janin / presentasi kaki inpartu (MEOWS merah)', NULL, NULL, NULL,
        5, NULL, 'djj_gawat', NULL, 1),
    ('mat13_e_rujuk', @mat13, 'target_eskalasi', 20,
        'Merujuk sesuai kondisi: inpartu stabil dirujuk segera (< 2 jam); belum inpartu stabil dirujuk terencana ke poli/rawat inap.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI. Rentang ESI disimpan sebagai level yang lebih ringan (lihat catatan).
    ('mat13_x_esi12', @mat13, 'disposisi_esi', 10,
        'Tali pusat menumbung / gawat janin / presentasi kaki inpartu (MEOWS Merah) → ESI 1–2 (BIRU/MERAH, ≤ 5 menit).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'djj_gawat', NULL, 1),
    ('mat13_x_esi23', @mat13, 'disposisi_esi', 20,
        'Sungsang inpartu stabil → ESI 2–3 (MERAH/KUNING).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 3, NULL, NULL, 1),
    ('mat13_x_esi34', @mat13, 'disposisi_esi', 30,
        'Belum inpartu UK ≥ 37–38 minggu stabil (MEOWS Putih) → ESI 3–4 (KUNING/HIJAU).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 4, NULL, NULL, 1),

    -- =========================================================================
    -- MAT-14. Malpresentasi: Letak Lintang / Oblique [O32.2]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat14_r_emergensi', @mat14, 'red_flag', 10,
        'MEOWS Merah (Emergensi): inpartu aktif dengan letak lintang/bahu, ketuban pecah dini (risiko tinggi prolaps tali pusat/tangan), letak lintang kasep, atau gawat janin.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'djj_gawat', NULL, 1),
    ('mat14_r_terencana', @mat14, 'red_flag', 20,
        'MEOWS Putih (Terencana): UK ≥ 36–38 minggu belum inpartu dengan TTV ibu dan DJJ normal.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- A. Oksigenasi & posisi: posisi stabil atau posisi emergensi prolaps.
    ('mat14_a_posisi_lateral', @mat14, 'oksigenasi_posisi', 10,
        'Mengatur posisi miring kiri (left lateral) pada kondisi stabil saat observasi dan transportasi.',
        'tindakan', 'alternatif', 'mat14_posisi', 'Pada kondisi stabil', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat14_a_knee_chest', @mat14, 'oksigenasi_posisi', 20,
        'Memberikan oksigen NRM 8–10 L/menit dan mengatur posisi knee-chest / Trendelenburg disertai penahanan bagian janin agar tidak menekan tali pusat hingga OK (bila prolaps/gawat janin).',
        'tindakan', 'alternatif', 'mat14_posisi', 'Bila prolaps / gawat janin', NULL, NULL, NULL,
        NULL, NULL, 'djj_gawat', NULL, 1),

    -- B. Resusitasi cairan & akses IV: persiapan SC cito atau rujukan terencana.
    ('mat14_b_iv_npo', @mat14, 'akses_iv_cairan', 10,
        'Memasang akses IV (18G) cairan RL / NaCl 0,9% 20 tpm dan mempuasakan (NPO) persiapan SC cito (bila inpartu/KPD).',
        'tindakan', 'alternatif', 'mat14_persiapan', 'Bila inpartu / KPD', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat14_b_observasi', @mat14, 'akses_iv_cairan', 20,
        'Mengobservasi TTV dan kelengkapan dokumen rujukan (bila belum inpartu / rujukan terencana).',
        'tindakan', 'alternatif', 'mat14_persiapan', 'Bila belum inpartu / rujukan terencana', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat14_c_leopold', @mat14, 'medikamentosa', 10,
        'Melakukan pemeriksaan luar (Leopold) dan inspekulo steril bila KPD (membatasi pemeriksaan dalam berulang untuk mencegah prolaps tali pusat dan infeksi).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat14_c_monitor_djj', @mat14, 'medikamentosa', 20,
        'Memonitor DJJ dan HIS tiap 15–30 menit selama transfer ke RS PONEK (tanpa induksi/akselerasi).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat14_e_lapor_segera', @mat14, 'target_eskalasi', 10,
        'Inpartu / KPD / prolaps / gawat janin (MEOWS Merah): lapor segera (< 5 menit); rujuk cito (< 2 jam) untuk SC.',
        'tindakan', 'kondisional', NULL, 'Bila inpartu / KPD / prolaps / gawat janin (MEOWS merah)', NULL, NULL, NULL,
        5, NULL, 'djj_gawat', NULL, 1),
    ('mat14_e_rujuk_terencana', @mat14, 'target_eskalasi', 20,
        'Belum inpartu UK ≥ 37–38 minggu stabil: rujuk terencana poli/rawat inap untuk SC elektif.',
        'tindakan', 'kondisional', NULL, 'Bila belum inpartu dan stabil (MEOWS putih)', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat14_e_wajib_rujuk', @mat14, 'target_eskalasi', 30,
        'Eskalasi: 100% letak lintang aterm/inpartu wajib dirujuk ke RS PONEK.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI. Rentang ESI disimpan sebagai level yang lebih ringan (lihat catatan).
    ('mat14_x_esi12', @mat14, 'disposisi_esi', 10,
        'Inpartu / KPD / prolaps / gawat janin (MEOWS Merah) → ESI 1–2 (BIRU/MERAH, ≤ 5 menit).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'djj_gawat', NULL, 1),
    ('mat14_x_esi34', @mat14, 'disposisi_esi', 20,
        'Belum inpartu UK ≥ 37–38 minggu stabil (MEOWS Putih) → ESI 3–4 (KUNING/HIJAU).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 4, NULL, NULL, 1),

    -- =========================================================================
    -- MAT-15. Riwayat Bekas Sesar (Bekas SC) [O34.2]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat15_r_ruptura', @mat15, 'red_flag', 10,
        'MEOWS Merah (Suspek Ruptura Uteri / Emergensi): nyeri menetap/nyeri tekan di area bekas luka SC, hematuria, perdarahan pervaginam, gawat janin, atau bekas SC ≥ 2× / klasik inpartu.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'djj_gawat', NULL, 1),
    ('mat15_r_terencana', @mat15, 'red_flag', 20,
        'MEOWS Putih (Terencana): UK ≥ 37–38 minggu belum inpartu dengan TTV ibu dan DJJ normal.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- A. Oksigenasi & posisi: posisi stabil atau posisi emergensi suspek ruptura uteri.
    ('mat15_a_posisi_lateral', @mat15, 'oksigenasi_posisi', 10,
        'Mengatur posisi miring kiri (left lateral) pada kondisi stabil saat observasi dan transportasi.',
        'tindakan', 'alternatif', 'mat15_posisi', 'Pada kondisi stabil', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat15_a_oksigen_nrm', @mat15, 'oksigenasi_posisi', 20,
        'Memberikan oksigen NRM 8–10 L/menit dan mengatur posisi miring kiri (atau elevasi tungkai bila syok pada suspek ruptura uteri/gawat janin).',
        'tindakan', 'alternatif', 'mat15_posisi', 'Bila suspek ruptura uteri / gawat janin / syok', NULL, NULL, NULL,
        NULL, NULL, 'djj_gawat', NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat15_b_iv_npo', @mat15, 'akses_iv_cairan', 10,
        'Memasang akses IV (18G) cairan besar (16G–18G) dan mempuasakan (NPO) persiapan SC cito.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat15_b_iv_jalur_2', @mat15, 'akses_iv_cairan', 20,
        'Memasang jalur ke-2 akses IV besar karena pasien syok (Double Line 16G–18G).',
        'tindakan', 'kondisional', NULL, 'Bila pasien syok', NULL, NULL, NULL,
        NULL, NULL, 'syok_si09', NULL, 1),
    ('mat15_b_observasi', @mat15, 'akses_iv_cairan', 30,
        'Mengobservasi TTV dan kelengkapan dokumen rujukan (bila belum inpartu / rujukan terencana).',
        'tindakan', 'kondisional', NULL, 'Bila belum inpartu / rujukan terencana', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat15_c_tanda_ruptura', @mat15, 'medikamentosa', 10,
        'Memeriksa tanda dini ancaman ruptura uteri (nyeri segmen bawah rahim, perubahan kontur uterus, hematuria, dan deselerasi DJJ).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat15_c_monitor_djj', @mat15, 'medikamentosa', 20,
        'Memonitor DJJ dan HIS tiap 15–30 menit selama transfer (tanpa induksi/akselerasi oksitosin/misoprostol).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat15_e_lapor_segera', @mat15, 'target_eskalasi', 10,
        'Suspek ruptura uteri / gawat janin / syok (MEOWS Merah): lapor segera (< 5 menit); rujuk cito (< 2 jam) ke RS PONEK.',
        'tindakan', 'kondisional', NULL, 'Bila suspek ruptura uteri / gawat janin / syok (MEOWS merah)', NULL, NULL, NULL,
        5, NULL, 'djj_gawat', NULL, 1),
    ('mat15_e_rujuk', @mat15, 'target_eskalasi', 20,
        'Merujuk sesuai kondisi: bekas SC inpartu stabil dirujuk segera (< 2 jam); belum inpartu stabil dirujuk terencana ke poli/rawat inap.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI. Rentang ESI disimpan sebagai level yang lebih ringan (lihat catatan).
    ('mat15_x_esi12', @mat15, 'disposisi_esi', 10,
        'Suspek ruptura uteri / gawat janin / syok (MEOWS Merah) → ESI 1–2 (BIRU/MERAH, ≤ 5 menit).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'djj_gawat', NULL, 1),
    ('mat15_x_esi23', @mat15, 'disposisi_esi', 20,
        'Bekas SC inpartu stabil → ESI 2–3 (MERAH/KUNING).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 3, NULL, NULL, 1),
    ('mat15_x_esi34', @mat15, 'disposisi_esi', 30,
        'Belum inpartu UK ≥ 37–38 minggu stabil (MEOWS Putih) → ESI 3–4 (KUNING/HIJAU).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 4, NULL, NULL, 1),

    -- =========================================================================
    -- MAT-16. Kematian Janin Dalam Rahim (IUFD) [O36.4]
    -- =========================================================================

    -- Red flag / kriteria trigger MEOWS.
    ('mat16_r_identifikasi', @mat16, 'red_flag', 10,
        'Identifikasi: tidak terdengar DJJ pada auskultasi/Doppler dan tidak ada gerakan janin (perlu konfirmasi USG).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat16_r_komplikasi', @mat16, 'red_flag', 20,
        'MEOWS Merah (Komplikasi DIC/Sepsis): demam (> 38°C), ketuban berbau busuk, perdarahan pervaginam merembes, atau Shock Index > 0,9.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'iufd_komplikasi', NULL, 1),

    -- A. Oksigenasi & posisi.
    ('mat16_a_oksigen', @mat16, 'oksigenasi_posisi', 10,
        'Memberikan oksigen nasal kanul 2–4 L/menit (atau NRM 6–10 L/menit bila demam tinggi, sesak, atau syok).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat16_a_posisi', @mat16, 'oksigenasi_posisi', 20,
        'Mengatur posisi nyaman / miring kiri selama observasi dan transportasi.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Resusitasi cairan & akses IV.
    ('mat16_b_iv', @mat16, 'akses_iv_cairan', 10,
        'Memasang akses IV (18G) kristaloid (RL / NaCl 0,9%) 20 tpm.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat16_b_loading_30', @mat16, 'akses_iv_cairan', 20,
        'Memberikan loading 30 mL/kgBB (pasien kondisi sepsis/hipoperfusi).',
        'tindakan', 'kondisional', NULL, 'Bila sepsis / hipoperfusi', NULL, NULL, NULL,
        NULL, NULL, 'tds_90', NULL, 1),

    -- C. Terapi medikamentosa & monitoring.
    ('mat16_c_edukasi', @mat16, 'medikamentosa', 10,
        'Memberikan edukasi dan dukungan psikologis/empati kepada ibu dan keluarga (penjelasan perlunya konfirmasi USG serta pemeriksaan koagulasi: trombosit, PT/APTT, fibrinogen di RS PONEK).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat16_c_monitor', @mat16, 'medikamentosa', 20,
        'Memonitor TTV, tanda infeksi/sepsis, dan perdarahan (tanpa induksi terminasi di FKTP).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Target waktu & eskalasi.
    ('mat16_e_lapor_dokter', @mat16, 'target_eskalasi', 10,
        'Dengan sepsis / perdarahan DIC / inpartu (MEOWS Merah): lapor dokter < 10 menit; rujuk segera (< 2 jam).',
        'tindakan', 'kondisional', NULL, 'Bila sepsis / perdarahan DIC / inpartu (MEOWS merah)', NULL, NULL, NULL,
        10, NULL, 'iufd_komplikasi', NULL, 1),
    ('mat16_e_rujuk_terencana', @mat16, 'target_eskalasi', 20,
        'Stabil tanpa penyulit akut (MEOWS Putih): rujuk terencana pada hari yang sama.',
        'tindakan', 'kondisional', NULL, 'Bila stabil tanpa penyulit akut (MEOWS putih)', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('mat16_e_sbar', @mat16, 'target_eskalasi', 30,
        'Eskalasi: kirim SBAR dan koordinasi RS PONEK.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Disposisi triase ESI. Rentang ESI disimpan sebagai level yang lebih ringan (lihat catatan).
    ('mat16_x_esi12', @mat16, 'disposisi_esi', 10,
        'Dengan sepsis / perdarahan DIC / inpartu (MEOWS Merah) → ESI 1–2 (BIRU/MERAH, ≤ 5 menit) ke Zona Merah/PONEK.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'iufd_komplikasi', NULL, 1),
    ('mat16_x_esi3', @mat16, 'disposisi_esi', 20,
        'Stabil tanpa penyulit akut (MEOWS Putih) → ESI 3 (KUNING, ≤ 30 menit) ke Observasi/Penunjang.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 3, NULL, NULL, 1)
ON DUPLICATE KEY UPDATE
    `id_diagnosis` = VALUES(`id_diagnosis`),
    `komponen` = VALUES(`komponen`),
    `urutan` = VALUES(`urutan`),
    `teks_standar` = VALUES(`teks_standar`),
    `jenis` = VALUES(`jenis`),
    `sifat` = VALUES(`sifat`),
    `kelompok_alternatif` = VALUES(`kelompok_alternatif`),
    `syarat` = VALUES(`syarat`),
    `kelompok_dosis` = VALUES(`kelompok_dosis`),
    `dosis_ke` = VALUES(`dosis_ke`),
    `jeda_menit` = VALUES(`jeda_menit`),
    `target_menit` = VALUES(`target_menit`),
    `esi_level` = VALUES(`esi_level`),
    `kode_aturan` = VALUES(`kode_aturan`),
    `kode_terapi_rm` = VALUES(`kode_terapi_rm`),
    `masuk_sbar` = VALUES(`masuk_sbar`),
    `id_active` = 1;

-- -----------------------------------------------------------------------------
-- Butir PEB versi dokumen lama (peb_*) digantikan butir mat2_*. Butir lama hanya dinonaktifkan,
-- tidak dihapus, karena checklist kunjungan lama (t_kunjungan_stabilisasi) masih menunjuk ke sana.
-- Butir lama dikembalikan ke MAT-2 karena stabilisasi_peb.sql yang terjalankan ulang memindahkannya
-- ke baris O14.1 baru, sehingga riwayatnya tidak tampil di checklist PEB kunjungan lama.
-- -----------------------------------------------------------------------------
UPDATE `m_stabilisasi_item`
SET
    `id_active` = 0,
    `id_diagnosis` = @mat2
WHERE `kode` LIKE 'peb\_%';
