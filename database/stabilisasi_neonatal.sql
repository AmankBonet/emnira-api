-- Protokol stabilisasi pra-rujukan & disposisi triase ESI kasus neonatal (8 protokol).
-- Sumber: "Panduan Checklist Stabilisasi Pra-Rujukan Neonatal di FKTP / Puskesmas" (EMNIRA,
-- Bagian II, lembar 1-8). Teks butir disalin dari dokumen; jangan diubah tanpa tim klinis/Sp.A.
-- Jalankan setelah database/stabilisasi_neonatal_skema.sql.
-- Aman dijalankan ulang (upsert berdasarkan kode).
--
-- Pola kode butir: neo<nomor protokol>_<komponen>_<nama>, dengan komponen
--   r = red flag, a = airway & breathing, b = termoregulasi, c = sirkulasi & glukosa,
--   d = medikamentosa, e = monitoring & komunikasi, x = disposisi ESI.
--
-- Penentuan sifat butir:
--   - butir dengan kata "bila/jika/karena" atau syarat klinis dalam kurung = kondisional;
--   - dua butir yang saling menggantikan sesuai kondisi bayi = alternatif;
--   - tindakan bertahap (GDS ke-1/ke-2, bolus D10% ulang, Fenobarbital ulang) = kelompok dosis.
--
-- kode_aturan = penilaian otomatis yang akan diimplementasikan pada tahap model (belum aktif):
--   apgar_0_6 / apgar_0_3   APGAR menit 1 atau 5 ≤ 6 / ≤ 3 (tab APGAR)
--   rr_60                   napas > 60×/menit (pemantauan terakhir)
--   ldj_100                 LDJ < 100×/menit (pemantauan terakhir)
--   downes_4 / downes_6     skor Downes ≥ 4 / ≥ 6 (pemantauan terakhir)
--   rr60_downes4            napas > 60×/menit atau skor Downes ≥ 4
--   prematur_ibu_dm         usia gestasi < 37 minggu atau ibu DM (tab persalinan & penyulit)
--   bb1500_uk32             BB lahir < 1.500 g atau usia gestasi < 32 minggu (tab persalinan)
--   bb1500_downes4          BB lahir < 1.500 g atau skor Downes ≥ 4
--   mekonium_demam_ibu      ketuban bercampur mekonium atau ibu demam (tab penyulit)
--   crt_3                   CRT > 3 detik (pemantauan terakhir)
--   gds_45 / gds_25         GDS < 45 / ≤ 25 mg/dL (pemantauan terakhir)
--   suhu_36                 suhu aksila < 36,0°C
--   suhu_38                 suhu aksila > 38,0°C
--   suhu_infeksi            suhu aksila > 37,5°C atau < 36,5°C
--   syok_septik             CRT > 3 detik atau LDJ > 180×/menit
--   gds25_suhu355           GDS ≤ 25 mg/dL atau suhu aksila < 35,5°C
-- Kriteria dengan beberapa syarat "atau" hanya dinilai otomatis dari syarat yang terukur, sehingga
-- hasil "tidak terpenuhi" tetap berupa saran yang perlu dikonfirmasi petugas.
--
-- Catatan yang perlu dikonfirmasi tim klinis:
--   - NEO-5: disposisi tertulis "ESI LEVEL 1–2 (BIRU/MERAH)" tanpa batas antarlevel; di sini
--     disimpan sebagai level 2 (batas minimal) dan petugas dapat menaikkan ke level 1 dengan alasan.
--   - NEO-8: rentang ICD "Q39–Q79" belum dipetakan per kode; pemetaan ICD ke protokol diatur
--     di config pada tahap berikutnya.
--   - target_menit dibiarkan kosong: "evaluasi ulang dalam 30 menit" dan "rujuk CITO < 2 jam"
--     belum memiliki titik nol yang disepakati (zona merah pertama atau waktu lahir).
--   - NEO-1 "Melanjutkan infus D10%" diberi syarat setelah bolus D10% atau saat bayi dipuasakan,
--     karena dokumen tidak menuliskan syaratnya.

-- -----------------------------------------------------------------------------
-- Diagnosa protokol neonatal. Kode NEO-n dipakai karena satu protokol mencakup beberapa kode ICD-10.
-- -----------------------------------------------------------------------------
INSERT INTO `m_diagnosis_ponek` (`kode`, `nama`, `jenis`, `id_active`)
VALUES
    ('NEO-1', 'Asfiksia Neonatorum (Sedang–Berat) / Gagal Transisi [P21.0 / P21.1]', 'neonatal', 1),
    ('NEO-2', 'Sindrom Gawat Napas Neonatus (RDS / HMD) [P22.0]', 'neonatal', 1),
    ('NEO-3', 'Sindrom Aspirasi Mekonium (MAS) / Pneumonia Neonatal [P24.0 / P23.9]', 'neonatal', 1),
    ('NEO-4', 'Prematuritas & BBLSR (< 1.500 g) / BBLR dengan Penyulit [P07.1 / P07.3]', 'neonatal', 1),
    ('NEO-5', 'Hipotermia Berat & Hipoglikemia Simptomatik Neonatus [P80.9 / P70.4]', 'neonatal', 1),
    ('NEO-6', 'Neonatal Infeksi (Awitan Dini/Lanjut & Syok Septik) [P36.9 / R57.2]', 'neonatal', 1),
    ('NEO-7', 'Kejang Neonatus (HIE / Hipoglikemia / Infeksi SSP) [P90 / P91.6]', 'neonatal', 1),
    ('NEO-8', 'Hiperbilirubinemia Berat / Kernikterus & Kelainan Kongenital Gawat [P59.9 / P57.9 / Q39–Q79]', 'neonatal', 1)
ON DUPLICATE KEY UPDATE
    `nama` = VALUES(`nama`),
    `jenis` = VALUES(`jenis`),
    `id_active` = 1;

SET @neo1 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'NEO-1');
SET @neo2 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'NEO-2');
SET @neo3 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'NEO-3');
SET @neo4 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'NEO-4');
SET @neo5 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'NEO-5');
SET @neo6 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'NEO-6');
SET @neo7 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'NEO-7');
SET @neo8 := (SELECT `id_diagnosis` FROM `m_diagnosis_ponek` WHERE `kode` = 'NEO-8');

INSERT INTO `m_stabilisasi_item`
    (`kode`, `id_diagnosis`, `komponen`, `urutan`, `teks_standar`, `jenis`, `sifat`,
     `kelompok_alternatif`, `syarat`, `kelompok_dosis`, `dosis_ke`, `jeda_menit`,
     `target_menit`, `esi_level`, `kode_aturan`, `kode_terapi_rm`, `masuk_sbar`)
VALUES
    -- =========================================================================
    -- NEO-1. Asfiksia Neonatorum (Sedang–Berat) / Gagal Transisi [P21.0 / P21.1]
    -- =========================================================================

    -- Red flag pemicu.
    ('neo1_r_apgar', @neo1, 'red_flag', 10,
        'APGAR M1/M5: 0–6 (ringan–sedang 4–6; berat ≤ 3).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'apgar_0_6', NULL, 1),
    ('neo1_r_apnea', @neo1, 'red_flag', 20,
        'Apnea / gasping / tonus lunglai; atau napas tidak teratur / RR > 60×/menit.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'rr_60', NULL, 1),
    ('neo1_r_ldj', @neo1, 'red_flag', 30,
        'LDJ < 100×/menit atau < 60×/menit, sianosis sentral / SpO2 di bawah target usia.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'ldj_100', NULL, 1),

    -- A. Airway & breathing.
    ('neo1_a_posisi', @neo1, 'airway_breathing', 10,
        'Memposisikan kepala setengah ekstensi (menghidu) dengan ganjal bahu.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_a_suction', @neo1, 'airway_breathing', 20,
        'Membersihkan jalan napas dengan mengisap lendir mulut lalu hidung secara lembut bila perlu (suction 80–100 mmHg; menghindari faring dalam).',
        'tindakan', 'kondisional', NULL, 'Bila terdapat lendir / sumbatan jalan napas', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_a_keringkan_taktil', @neo1, 'airway_breathing', 30,
        'Mengeringkan badan dan melakukan rangsang taktil punggung/telapak kaki (< 30 detik) serta mengevaluasi usaha napas.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_a_o2_cpap', @neo1, 'airway_breathing', 40,
        'Memberikan O2 aliran bebas (5 L/menit) atau CPAP dini (PEEP 5–7 cmH2O, FiO2 21–30%) sejak tanda bila napas spontan namun sianosis sentral / SpO2 di bawah target usia.',
        'tindakan', 'kondisional', NULL, 'Napas spontan namun sianosis sentral / SpO2 di bawah target usia', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_a_vtp', @neo1, 'airway_breathing', 50,
        'Melakukan VTP segera (40–60×/menit, PIP 25–30 cmH2O; FiO2 21% aterm / 21–30% prematur) bila bayi masih apnea/gasping atau LDJ turun < 100×/menit.',
        'tindakan', 'kondisional', NULL, 'Masih apnea/gasping atau LDJ < 100×/menit', NULL, NULL, NULL,
        NULL, NULL, 'ldj_100', NULL, 1),
    ('neo1_a_sribta', @neo1, 'airway_breathing', 60,
        'Mengevaluasi VTP 15 detik dan melakukan koreksi SRIBTA karena dada tidak mengembang.',
        'tindakan', 'kondisional', NULL, 'Dada tidak mengembang saat VTP', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_a_kompresi', @neo1, 'airway_breathing', 70,
        'Melakukan kompresi dada + VTP (3:1 = 90 kompresi : 30 ventilasi/menit) karena LDJ tetap < 60×/menit setelah 30 detik VTP efektif.',
        'tindakan', 'kondisional', NULL, 'LDJ tetap < 60×/menit setelah 30 detik VTP efektif', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_a_ett_lma', @neo1, 'airway_breathing', 80,
        'Memasang ETT/LMA (bila tersedia dan terlatih) + OGT dekompresi, serta menaikkan FiO2 100%.',
        'tindakan', 'kondisional', NULL, 'Bila alat tersedia dan petugas terlatih', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Termoregulasi (Warm).
    ('neo1_b_infant_warmer', @neo1, 'termoregulasi', 10,
        'Menyalakan infant warmer (suhu ruang 24–26°C).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_b_plastik', @neo1, 'termoregulasi', 20,
        'Membungkus bayi < 32 minggu / < 1.500 g dengan plastik polietilen tanpa dikeringkan + memasang topi.',
        'tindakan', 'alternatif', 'neo1_penghangatan', 'Bayi < 32 minggu / < 1.500 g', NULL, NULL, NULL,
        NULL, NULL, 'bb1500_uk32', NULL, 1),
    ('neo1_b_keringkan', @neo1, 'termoregulasi', 30,
        'Mengeringkan seluruh tubuh dengan handuk hangat dan mengganti kain basah, serta memakaikan topi dan selimut hangat.',
        'tindakan', 'alternatif', 'neo1_penghangatan', 'Bayi ≥ 32 minggu dan ≥ 1.500 g', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_b_pmk', @neo1, 'termoregulasi', 40,
        'Menerapkan Perawatan Metode Kanguru (PMK) bila bayi sudah napas stabil (RR ≤ 60×/menit).',
        'tindakan', 'kondisional', NULL, 'Napas stabil (RR ≤ 60×/menit)', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_b_suhu', @neo1, 'termoregulasi', 50,
        'Mempertahankan suhu aksila 36,5–37,5°C selama stabilisasi dan di ambulans.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Circulation, akses IV & glukosa (Sweet).
    ('neo1_c_akses_iv', @neo1, 'sirkulasi_glukosa', 10,
        'Memasang akses IV perifer (24G) atau kateter vena umbilikalis darurat (3,5F/5F arah jam 12 kedalaman 2–4 cm).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_c_gds', @neo1, 'sirkulasi_glukosa', 20,
        'Memeriksa GDS bedside segera (pada usia 30–60 menit atau segera bila asfiksia berat).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_c_nutrisi', @neo1, 'sirkulasi_glukosa', 30,
        'Memberikan ASI/PASI bertahap bila bayi bugar dan RR ≤ 60×/menit; mempuasakan (NPO) + memasang OGT terbuka dan infus D10% 60 mL/kgBB/hari bila RR > 60×/menit atau Skor Downe ≥ 4.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_c_bolus_nacl', @neo1, 'sirkulasi_glukosa', 40,
        'Memberikan bolus NaCl 0,9% 10 mL/kgBB IV pelan 10–15 menit (CRT bayi masih > 3 detik / pucat syok).',
        'tindakan', 'kondisional', NULL, 'CRT > 3 detik / pucat syok', NULL, NULL, NULL,
        NULL, NULL, 'crt_3', NULL, 1),
    ('neo1_c_bolus_d10', @neo1, 'sirkulasi_glukosa', 50,
        'Memberikan bolus Dekstrosa 10% 2 mL/kgBB IV karena GDS < 45 mg/dL.',
        'tindakan', 'kondisional', NULL, 'GDS < 45 mg/dL', NULL, NULL, NULL,
        NULL, NULL, 'gds_45', NULL, 1),
    ('neo1_c_infus_d10', @neo1, 'sirkulasi_glukosa', 60,
        'Melanjutkan memberikan infus D10% 60 mL/kgBB/hari.',
        'tindakan', 'kondisional', NULL, 'Setelah bolus D10% atau saat bayi dipuasakan (NPO)', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Terapi medikamentosa.
    ('neo1_d_adrenalin', @neo1, 'medikamentosa', 10,
        'Menyuntikkan Adrenalin IV (1:10.000) 0,1–0,3 mL/kgBB + bilas NaCl 0,9% 0,5–1 mL (indikasi LDJ tetap < 60×/menit setelah 60 detik VTP + kompresi).',
        'tindakan', 'kondisional', NULL, 'LDJ tetap < 60×/menit setelah 60 detik VTP + kompresi', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_d_vitk_salep', @neo1, 'medikamentosa', 20,
        'Menyuntikkan Vitamin K1 1 mg IM (0,5 mg jika BB < 1.500 g) dan memberikan salep mata antibiotik profilaksis.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_d_antibiotik', @neo1, 'medikamentosa', 30,
        'Menyuntikkan Ampisilin 50 mg/kgBB IV/IM dan Gentamisin 4–5 mg/kgBB IV/IM bila ada riwayat KPD/demam ibu/risiko infeksi.',
        'tindakan', 'kondisional', NULL, 'Riwayat KPD / demam ibu / risiko infeksi', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- E. Monitoring & komunikasi.
    ('neo1_e_pulse_oximeter', @neo1, 'monitoring', 10,
        'Memasang pulse oximeter di tangan kanan (preduktal) dengan target SpO2 90–95% pada usia ≥ 15 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_e_pantau', @neo1, 'monitoring', 20,
        'Memantau LDJ, napas, SpO2, suhu, dan CRT tiap 5–10 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo1_e_sbar_cito', @neo1, 'monitoring', 30,
        'Mengirim notifikasi dan SBAR CITO ke RS PONEK serta mengevaluasi ulang dalam 30 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- Disposisi triase ESI.
    ('neo1_x_esi1', @neo1, 'disposisi_esi', 10,
        'Asfiksia berat / VTP / apnea / bradikardia → ESI LEVEL 1 (BIRU, 0 menit).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 1, 'apgar_0_3', NULL, 1),
    ('neo1_x_esi2', @neo1, 'disposisi_esi', 20,
        'APGAR 4–6 + Downe ≥ 4 / tidak membaik < 2 jam → ESI LEVEL 2 (MERAH) dengan pendamping kompeten + BVM/O2.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, NULL, NULL, 1),

    -- =========================================================================
    -- NEO-2. Sindrom Gawat Napas Neonatus (RDS / HMD) [P22.0]
    -- =========================================================================

    -- Red flag pemicu.
    ('neo2_r_prematur_dm', @neo2, 'red_flag', 10,
        'Prematur (< 37 minggu) / ibu DM.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'prematur_ibu_dm', NULL, 1),
    ('neo2_r_downes', @neo2, 'red_flag', 20,
        'Skor Downe ≥ 4.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'downes_4', NULL, 1),
    ('neo2_r_distres', @neo2, 'red_flag', 30,
        'Merintih, retraksi dalam, RR > 60×/menit.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'rr_60', NULL, 1),

    -- A. Airway & breathing.
    ('neo2_a_posisi', @neo2, 'airway_breathing', 10,
        'Memposisikan kepala setengah ekstensi (ganjal bahu tipis).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo2_a_cpap', @neo2, 'airway_breathing', 20,
        'Memasang CPAP dini (Bubble/TPAE CPAP PEEP 7 cmH2O, FiO2 awal 30%) sejak tanda merintih/retraksi muncul (bila tersedia di Puskesmas).',
        'tindakan', 'alternatif', 'neo2_bantuan_napas', 'Bila CPAP tersedia di Puskesmas', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo2_a_o2', @neo2, 'airway_breathing', 30,
        'Memberikan O2 nasal kanul 1–2 L/menit atau sungkup O2 (5 L/menit) bila CPAP belum tersedia.',
        'tindakan', 'alternatif', 'neo2_bantuan_napas', 'Bila CPAP belum tersedia', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo2_a_titrasi_o2', @neo2, 'airway_breathing', 40,
        'Menitrasi O2 untuk menjaga SpO2 preduktal 90–95%.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Termoregulasi (Warm).
    ('neo2_b_suhu', @neo2, 'termoregulasi', 10,
        'Mempertahankan suhu tubuh dalam infant warmer / inkubator transpor (36,5–37,5°C).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo2_b_topi_selimut', @neo2, 'termoregulasi', 20,
        'Memakaikan topi dan selimut hangat; menghindari hipotermia karena memperberat konsumsi O2.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Circulation, akses IV & glukosa (Sweet).
    ('neo2_c_npo', @neo2, 'sirkulasi_glukosa', 10,
        'Mempuasakan (NPO) penuh untuk mencegah aspirasi.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo2_c_ogt', @neo2, 'sirkulasi_glukosa', 20,
        'Memasang OGT ukuran 8F terbuka untuk mengeluarkan udara lambung.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo2_c_infus_d10', @neo2, 'sirkulasi_glukosa', 30,
        'Memasang akses IV perifer (24G) cairan rumatan D10% 60–80 mL/kgBB/hari.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo2_c_gds', @neo2, 'sirkulasi_glukosa', 40,
        'Memeriksa GDS bedside dan mengulang tiap 2 jam (target 50–110 mg/dL).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Terapi medikamentosa.
    ('neo2_d_antibiotik', @neo2, 'medikamentosa', 10,
        'Menyuntikkan antibiotik empiris dosis pertama: Ampisilin 50 mg/kgBB IV/IM + Gentamisin 4–5 mg/kgBB IV/IM.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo2_d_vitk', @neo2, 'medikamentosa', 20,
        'Menyuntikkan Vitamin K1 sesuai berat lahir bila belum diberikan.',
        'tindakan', 'kondisional', NULL, 'Bila Vitamin K1 belum diberikan', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- E. Monitoring & komunikasi.
    ('neo2_e_pantau', @neo2, 'monitoring', 10,
        'Menghitung dan mencatat Skor Downe, RR, LDJ, SpO2, dan suhu tiap 15 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo2_e_komunikasi', @neo2, 'monitoring', 20,
        'Melakukan komunikasi 2 arah dengan dokter IGD PONEK untuk kesiapan CPAP/NICU.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- Disposisi triase ESI.
    ('neo2_x_esi1', @neo2, 'disposisi_esi', 10,
        'Downe ≥ 6 → ESI LEVEL 1 (BIRU).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 1, 'downes_6', NULL, 1),
    ('neo2_x_esi2', @neo2, 'disposisi_esi', 20,
        'Downe 4–5 → ESI LEVEL 2 (MERAH).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'downes_4', NULL, 1),

    -- =========================================================================
    -- NEO-3. Sindrom Aspirasi Mekonium (MAS) / Pneumonia Neonatal [P24.0 / P23.9]
    -- =========================================================================

    -- Red flag pemicu.
    ('neo3_r_mekonium_demam', @neo3, 'red_flag', 10,
        'Ketuban mekonium kental / demam ibu.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'mekonium_demam_ibu', NULL, 1),
    ('neo3_r_rr', @neo3, 'red_flag', 20,
        'RR > 60×/menit menetap.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'rr_60', NULL, 1),
    ('neo3_r_downes', @neo3, 'red_flag', 30,
        'Retraksi, grunting, Skor Downe ≥ 4.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'downes_4', NULL, 1),

    -- A. Airway & breathing.
    ('neo3_a_posisi', @neo3, 'airway_breathing', 10,
        'Memposisikan kepala menghidu di bawah pemancar panas.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo3_a_suction', @neo3, 'airway_breathing', 20,
        'Mengisap lendir/mekonium dari mulut lalu hidung dengan suction lembut (80–100 mmHg).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo3_a_hindari_suction_trakea', @neo3, 'airway_breathing', 30,
        'Menghindari penghisapan trakea rutin sebelum VTP pada bayi lahir tidak bugar (IDAI 2022).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo3_a_o2_cpap', @neo3, 'airway_breathing', 40,
        'Memberikan O2 nasal kanul 1–2 L/menit atau CPAP PEEP 5–6 cmH2O (target SpO2 90–95%).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Termoregulasi (Warm).
    ('neo3_b_suhu', @neo3, 'termoregulasi', 10,
        'Mengeringkan bayi dan menjaga suhu aksila ketat 36,5–37,5°C.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo3_b_transpor', @neo3, 'termoregulasi', 20,
        'Menggunakan inkubator transpor atau selimut hangat berlapis + topi selama perjalanan.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Circulation, akses IV & glukosa (Sweet).
    ('neo3_c_npo', @neo3, 'sirkulasi_glukosa', 10,
        'Mempuasakan (NPO) sementara bila RR > 60×/menit atau Skor Downe ≥ 4.',
        'tindakan', 'kondisional', NULL, 'RR > 60×/menit atau Skor Downe ≥ 4', NULL, NULL, NULL,
        NULL, NULL, 'rr60_downes4', NULL, 1),
    ('neo3_c_ogt', @neo3, 'sirkulasi_glukosa', 20,
        'Memasang OGT terbuka untuk dekompresi lambung.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo3_c_infus_d10', @neo3, 'sirkulasi_glukosa', 30,
        'Memasang akses IV perifer (24G) infus D10% 60–80 mL/kgBB/hari.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo3_c_bolus_nacl', @neo3, 'sirkulasi_glukosa', 40,
        'Memberikan bolus NaCl 0,9% 10 mL/kgBB IV bila ada tanda syok (CRT > 3 detik).',
        'tindakan', 'kondisional', NULL, 'Tanda syok (CRT > 3 detik)', NULL, NULL, NULL,
        NULL, NULL, 'crt_3', NULL, 1),

    -- D. Terapi medikamentosa.
    ('neo3_d_antibiotik', @neo3, 'medikamentosa', 10,
        'Menyuntikkan antibiotik dosis pertama sebelum berangkat: Ampisilin 50 mg/kgBB IV/IM + Gentamisin 4–5 mg/kgBB IV/IM.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo3_d_vitk', @neo3, 'medikamentosa', 20,
        'Menyuntikkan Vitamin K1 1 mg IM bila belum diberikan.',
        'tindakan', 'kondisional', NULL, 'Bila Vitamin K1 belum diberikan', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- E. Monitoring & komunikasi.
    ('neo3_e_pantau', @neo3, 'monitoring', 10,
        'Memantau Skor Downe, SpO2, RR, LDJ, dan suara napas (mewaspadai pneumotoraks mendadak) tiap 15 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo3_e_rujuk_cito', @neo3, 'monitoring', 20,
        'Merujuk CITO (< 2 jam) ke RS PONEK/NICU.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- Disposisi triase ESI.
    ('neo3_x_esi1', @neo3, 'disposisi_esi', 10,
        'Downe ≥ 6 / apnea → ESI LEVEL 1 (BIRU).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 1, 'downes_6', NULL, 1),
    ('neo3_x_esi2', @neo3, 'disposisi_esi', 20,
        'Downe 4–5 → ESI LEVEL 2 (MERAH).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'downes_4', NULL, 1),

    -- =========================================================================
    -- NEO-4. Prematuritas & BBLSR (< 1.500 g) / BBLR dengan Penyulit [P07.1 / P07.3]
    -- =========================================================================

    -- Red flag pemicu.
    ('neo4_r_bblsr', @neo4, 'red_flag', 10,
        'BB < 1.500 g atau UK < 32 minggu.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'bb1500_uk32', NULL, 1),
    ('neo4_r_bblr_penyulit', @neo4, 'red_flag', 20,
        'BBLR 1.500–< 2.000 g + hipotermia / hipoglikemia / Downe ≥ 4.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- A. Airway & breathing.
    ('neo4_a_posisi', @neo4, 'airway_breathing', 10,
        'Memposisikan kepala setengah ekstensi dengan ganjal bahu.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo4_a_o2_cpap', @neo4, 'airway_breathing', 20,
        'Memberikan O2 aliran rendah (0,5–1 L/menit via nasal kanul) atau CPAP dini bila terdapat retraksi/merintih (Downe ≥ 4).',
        'tindakan', 'kondisional', NULL, 'Retraksi / merintih (Downe ≥ 4)', NULL, NULL, NULL,
        NULL, NULL, 'downes_4', NULL, 1),
    ('neo4_a_spo2', @neo4, 'airway_breathing', 30,
        'Mempertahankan SpO2 preduktal 90–95% (menghindari O2 berlebih pada bayi prematur).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Termoregulasi (Warm).
    ('neo4_b_plastik', @neo4, 'termoregulasi', 10,
        'Membungkus bayi < 32 minggu / < 1.500 g dengan plastik polietilen tanpa dikeringkan + memasang topi + matras hangat.',
        'tindakan', 'kondisional', NULL, 'Bayi < 32 minggu / < 1.500 g', NULL, NULL, NULL,
        NULL, NULL, 'bb1500_uk32', NULL, 1),
    ('neo4_b_pmk', @neo4, 'termoregulasi', 20,
        'Menerapkan Perawatan Metode Kanguru (PMK) kontinu pada BBLR ≥ 1.500 g yang stabil tanpa distres napas.',
        'tindakan', 'kondisional', NULL, 'BBLR ≥ 1.500 g stabil tanpa distres napas', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo4_b_cek_suhu', @neo4, 'termoregulasi', 30,
        'Mengecek suhu aksila tiap 30 menit (target 36,5–37,5°C).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Circulation, akses IV & glukosa (Sweet).
    ('neo4_c_gds_1', @neo4, 'sirkulasi_glukosa', 10,
        'Memeriksa GDS bedside pada usia 30–60 menit.',
        'tindakan', 'wajib', NULL, NULL, 'neo4_gds', 1, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo4_c_gds_2', @neo4, 'sirkulasi_glukosa', 20,
        'Memeriksa GDS bedside ke-2 (2 jam setelah pemeriksaan ke-1) dan diulang setiap 2 jam.',
        'tindakan', 'wajib', NULL, NULL, 'neo4_gds', 2, 120,
        NULL, NULL, NULL, NULL, 1),
    ('neo4_c_infus_ogt', @neo4, 'sirkulasi_glukosa', 30,
        'Memasang akses IV perifer (24G) infus D10% 80 mL/kgBB/hari + OGT pada BBLSR < 1.500 g atau bayi dengan distres napas.',
        'tindakan', 'alternatif', 'neo4_nutrisi', 'BBLSR < 1.500 g atau bayi dengan distres napas', NULL, NULL, NULL,
        NULL, NULL, 'bb1500_downes4', NULL, 1),
    ('neo4_c_asi', @neo4, 'sirkulasi_glukosa', 40,
        'Memberikan ASI/PASI dini 60–80 mL/kgBB/hari (via cangkir/OGT) pada BBLR ≥ 1.500 g yang bugar.',
        'tindakan', 'alternatif', 'neo4_nutrisi', 'BBLR ≥ 1.500 g yang bugar', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Terapi medikamentosa.
    ('neo4_d_vitk', @neo4, 'medikamentosa', 10,
        'Menyuntikkan Vitamin K1 0,5 mg IM (BB < 1.500 g) atau 1 mg IM (BB ≥ 1.500 g).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo4_d_salep_mata', @neo4, 'medikamentosa', 20,
        'Mengoleskan salep mata antibiotik profilaksis.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo4_d_antibiotik', @neo4, 'medikamentosa', 30,
        'Menyuntikkan Ampisilin 50 mg/kgBB IV/IM + Gentamisin 4–5 mg/kgBB IV/IM bila UK < 35 minggu dengan KPD/risiko infeksi.',
        'tindakan', 'kondisional', NULL, 'UK < 35 minggu dengan KPD / risiko infeksi', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- E. Monitoring & komunikasi.
    ('neo4_e_apnea', @neo4, 'monitoring', 10,
        'Memantau episode apnea prematuritas (melakukan rangsang taktil lembut bila berhenti napas > 20 detik; menyiapkan BVM).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo4_e_pantau_transfer', @neo4, 'monitoring', 20,
        'Memantau suhu, GDS, LDJ, dan SpO2 selama transfer.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- Disposisi triase ESI.
    ('neo4_x_esi2', @neo4, 'disposisi_esi', 10,
        'BBLSR < 1.500 g / Downe ≥ 4 → ESI LEVEL 2 (MERAH).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'bb1500_downes4', NULL, 1),

    -- =========================================================================
    -- NEO-5. Hipotermia Berat & Hipoglikemia Simptomatik Neonatus [P80.9 / P70.4]
    -- =========================================================================

    -- Red flag pemicu.
    ('neo5_r_suhu', @neo5, 'red_flag', 10,
        'Suhu aksila < 36,0°C (< 35,5°C berat).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'suhu_36', NULL, 1),
    ('neo5_r_gds', @neo5, 'red_flag', 20,
        'GDS < 45 mg/dL (≤ 25 mg/dL berat).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'gds_45', NULL, 1),
    ('neo5_r_gejala', @neo5, 'red_flag', 30,
        'Tremor, letargi, tangis lemah, apnea.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- A. Airway & breathing.
    ('neo5_a_jalan_napas', @neo5, 'airway_breathing', 10,
        'Membebaskan jalan napas.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo5_a_o2', @neo5, 'airway_breathing', 20,
        'Memberikan O2 nasal kanul 1–2 L/menit (target SpO2 92–95%) karena hipotermia/hipoglikemia meningkatkan kebutuhan O2 jaringan.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Termoregulasi (Warm).
    ('neo5_b_hangatkan', @neo5, 'termoregulasi', 10,
        'Menghangatkan bertahap (0,5°C/jam) di bawah infant warmer / inkubator transpor (36,5–37,5°C).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo5_b_ganti_kain', @neo5, 'termoregulasi', 20,
        'Mengganti kain basah serta memakaikan topi, kaus kaki, dan selimut hangat.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo5_b_pmk', @neo5, 'termoregulasi', 30,
        'Menerapkan PMK jika suhu ≥ 35,5°C dan bayi tidak dalam distres napas berat (menghindari tempelan botol air panas langsung ke kulit bayi).',
        'tindakan', 'kondisional', NULL, 'Suhu ≥ 35,5°C dan tidak dalam distres napas berat', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Circulation, akses IV & glukosa (Sweet).
    ('neo5_c_akses_iv', @neo5, 'sirkulasi_glukosa', 10,
        'Memasang akses IV perifer (24G) segera.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo5_c_bolus_d10_1', @neo5, 'sirkulasi_glukosa', 20,
        'Memberikan bolus IV Dekstrosa 10% 2 mL/kgBB pelan (1 mL/menit) jika GDS ≤ 25 mg/dL atau ada gejala (tremor/letargi/kejang), dilanjutkan infus D10% 60–80 mL/kgBB/hari.',
        'tindakan', 'kondisional', NULL, 'GDS ≤ 25 mg/dL atau ada gejala (tremor/letargi/kejang)', 'neo5_bolus_d10', 1, NULL,
        NULL, NULL, 'gds_25', NULL, 1),
    ('neo5_c_asi', @neo5, 'sirkulasi_glukosa', 30,
        'Memberikan ASI/PASI 10–15 mL/kgBB jika GDS 26–44 mg/dL tanpa gejala dan bayi bugar, serta mengecek GDS ulang 30–60 menit.',
        'tindakan', 'kondisional', NULL, 'GDS 26–44 mg/dL tanpa gejala dan bayi bugar', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Terapi medikamentosa.
    ('neo5_d_bolus_d10_2', @neo5, 'medikamentosa', 10,
        'Mengulangi bolus D10% 2 mL/kgBB IV jika GDS kontrol 30 menit masih < 45 mg/dL.',
        'tindakan', 'kondisional', NULL, 'GDS kontrol 30 menit masih < 45 mg/dL', 'neo5_bolus_d10', 2, 30,
        NULL, NULL, 'gds_45', NULL, 1),
    ('neo5_d_fenobarbital', @neo5, 'medikamentosa', 20,
        'Menyuntikkan Fenobarbital 20 mg/kgBB IV pelan bila kejang tetap berlanjut setelah koreksi glukosa.',
        'tindakan', 'kondisional', NULL, 'Kejang tetap berlanjut setelah koreksi glukosa', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- E. Monitoring & komunikasi.
    ('neo5_e_gds_ulang', @neo5, 'monitoring', 10,
        'Memeriksa ulang GDS 30 menit pasca-bolus D10% hingga mencapai target Sweet (50–110 mg/dL).',
        'tindakan', 'kondisional', NULL, 'Setelah bolus D10%', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo5_e_suhu', @neo5, 'monitoring', 20,
        'Mengukur suhu aksila tiap 30 menit hingga mencapai target Warm (36,5–37,5°C).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- Disposisi triase ESI (level 1–2 pada dokumen; lihat catatan di kepala file).
    ('neo5_x_esi12', @neo5, 'disposisi_esi', 10,
        'GDS ≤ 25 / Suhu < 35,5°C / kejang → ESI LEVEL 1–2 (BIRU/MERAH).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, 'gds25_suhu355', NULL, 1),

    -- =========================================================================
    -- NEO-6. Neonatal Infeksi (Awitan Dini/Lanjut & Syok Septik) [P36.9 / R57.2]
    -- =========================================================================

    -- Red flag pemicu.
    ('neo6_r_suhu', @neo6, 'red_flag', 10,
        'Demam (> 37,5°C) atau hipotermia (< 36,5°C).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'suhu_infeksi', NULL, 1),
    ('neo6_r_klinis', @neo6, 'red_flag', 20,
        'Malas minum/muntah, letargi, takipnea (RR > 60×/menit), merintih, atau kemerahan tali pusat meluas.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'rr_60', NULL, 1),
    ('neo6_r_syok', @neo6, 'red_flag', 30,
        'Syok septik: CRT > 3 detik, akral dingin pucat, LDJ > 180×/menit.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, 'syok_septik', NULL, 1),

    -- A. Airway & breathing.
    ('neo6_a_jalan_napas', @neo6, 'airway_breathing', 10,
        'Membebaskan jalan napas (mempertahankan posisi menghidu).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo6_a_o2_cpap', @neo6, 'airway_breathing', 20,
        'Memberikan O2 nasal kanul 1–2 L/menit atau CPAP bila Skor Downe ≥ 4 (target SpO2 92–95%).',
        'tindakan', 'kondisional', NULL, 'Skor Downe ≥ 4', NULL, NULL, NULL,
        NULL, NULL, 'downes_4', NULL, 1),

    -- B. Termoregulasi (Warm).
    ('neo6_b_suhu_netral', @neo6, 'termoregulasi', 10,
        'Mempertahankan suhu netral 36,5–37,5°C di dalam inkubator transpor / selimut hangat.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo6_b_kompres', @neo6, 'termoregulasi', 20,
        'Melakukan kompres hangat bila demam > 38,0°C (menghindari kompres alkohol/air dingin).',
        'tindakan', 'kondisional', NULL, 'Demam > 38,0°C', NULL, NULL, NULL,
        NULL, NULL, 'suhu_38', NULL, 1),

    -- C. Circulation, akses IV & glukosa (Sweet).
    ('neo6_c_akses_iv', @neo6, 'sirkulasi_glukosa', 10,
        'Memasang akses IV perifer (24G) (atau vena umbilikalis bila syok dan akses perifer sulit).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo6_c_bolus_cairan', @neo6, 'sirkulasi_glukosa', 20,
        'Memberikan bolus NaCl 0,9% atau RL 10 mL/kgBB IV dalam 10–15 menit bila ada tanda syok septik (CRT > 3 detik, pucat, nadi lemah; dapat diulang 1× sambil mengevaluasi ronki/pembesaran hati).',
        'tindakan', 'kondisional', NULL, 'Tanda syok septik (CRT > 3 detik, pucat, nadi lemah)', NULL, NULL, NULL,
        NULL, NULL, 'crt_3', NULL, 1),
    ('neo6_c_rumatan', @neo6, 'sirkulasi_glukosa', 30,
        'Memasang cairan rumatan D10% (hari ke-1) atau D5% ¼ NS (hari > 1) 60–80 mL/kgBB/hari.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo6_c_gds', @neo6, 'sirkulasi_glukosa', 40,
        'Memeriksa GDS bedside dan mengoreksi bila < 45 mg/dL.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Terapi medikamentosa.
    ('neo6_d_antibiotik', @neo6, 'medikamentosa', 10,
        'Menyuntikkan antibiotik spektrum luas dosis pertama sebelum rujuk: Ampisilin 50 mg/kgBB IV/IM + Gentamisin 4–5 mg/kgBB IV/IM.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo6_d_meningitis', @neo6, 'medikamentosa', 20,
        'Meningkatkan dosis Ampisilin menjadi 100 mg/kgBB IV + Sefotaksim 50 mg/kgBB IV (bila tersedia) jika ubun-ubun membonjol / curiga meningitis.',
        'tindakan', 'kondisional', NULL, 'Ubun-ubun membonjol / curiga meningitis', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- E. Monitoring & komunikasi.
    ('neo6_e_pantau', @neo6, 'monitoring', 10,
        'Memantau CRT, LDJ, RR, SpO2, suhu, dan produksi urin tiap 15 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo6_e_rujuk_cito', @neo6, 'monitoring', 20,
        'Melakukan rujukan CITO (< 2 jam) ke RS PONEK/NICU.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- Disposisi triase ESI.
    ('neo6_x_esi1', @neo6, 'disposisi_esi', 10,
        'Syok septik (CRT > 3 detik) → ESI LEVEL 1 (BIRU).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 1, 'crt_3', NULL, 1),
    ('neo6_x_esi2', @neo6, 'disposisi_esi', 20,
        'Suspek neonatal infeksi stabil → ESI LEVEL 2 (MERAH).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, NULL, NULL, 1),

    -- =========================================================================
    -- NEO-7. Kejang Neonatus (HIE / Hipoglikemia / Infeksi SSP) [P90 / P91.6]
    -- =========================================================================

    -- Red flag pemicu.
    ('neo7_r_kejang', @neo7, 'red_flag', 10,
        'Gerakan klonik/tonik/mioklonik berulang.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo7_r_kejang_samar', @neo7, 'red_flag', 20,
        'Kejang samar (mengunyah, mengayuh, deviasi mata, apnea).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- A. Airway & breathing.
    ('neo7_a_posisi', @neo7, 'airway_breathing', 10,
        'Memiringkan kepala ringan / memposisikan menghidu untuk mencegah aspirasi.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo7_a_suction', @neo7, 'airway_breathing', 20,
        'Mengisap sekret mulut dengan suction lembut.',
        'tindakan', 'kondisional', NULL, 'Bila terdapat sekret mulut', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo7_a_o2', @neo7, 'airway_breathing', 30,
        'Memberikan O2 nasal kanul / aliran bebas 2 L/menit selama dan pasca-kejang (target SpO2 92–95%).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo7_a_bvm', @neo7, 'airway_breathing', 40,
        'Menyiapkan BVM dan melakukan VTP segera bila terjadi apnea pasca-kejang.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Termoregulasi (Warm).
    ('neo7_b_normotermia', @neo7, 'termoregulasi', 10,
        'Menjaga suhu tubuh tetap normotermia (36,5–37,5°C) (menghindari hipertermia karena memperberat kerusakan otak).',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Circulation, akses IV & glukosa (Sweet).
    ('neo7_c_akses_iv', @neo7, 'sirkulasi_glukosa', 10,
        'Memasang akses IV perifer (24G) segera.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo7_c_gds', @neo7, 'sirkulasi_glukosa', 20,
        'Memeriksa GDS bedside segera sebelum memberi obat kejang.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo7_c_bolus_d10', @neo7, 'sirkulasi_glukosa', 30,
        'Memberikan bolus IV Dekstrosa 10% 2 mL/kgBB pelan segera jika GDS < 45 mg/dL.',
        'tindakan', 'kondisional', NULL, 'GDS < 45 mg/dL', NULL, NULL, NULL,
        NULL, NULL, 'gds_45', NULL, 1),
    ('neo7_c_infus_d10', @neo7, 'sirkulasi_glukosa', 40,
        'Memasang infus rumatan D10% 60–80 mL/kgBB/hari.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Terapi medikamentosa.
    ('neo7_d_fenobarbital_1', @neo7, 'medikamentosa', 10,
        'Menyuntikkan Fenobarbital 20 mg/kgBB IV (diencerkan 1:1 dengan NaCl 0,9%) pelan dalam 10–15 menit bila kejang masih berlangsung.',
        'tindakan', 'kondisional', NULL, 'Kejang masih berlangsung', 'neo7_fenobarbital', 1, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo7_d_fenobarbital_2', @neo7, 'medikamentosa', 20,
        'Mengulangi injeksi Fenobarbital 10 mg/kgBB IV bila kejang berlanjut setelah 15–30 menit (maksimal 40 mg/kgBB).',
        'tindakan', 'kondisional', NULL, 'Kejang berlanjut 15–30 menit setelah dosis ke-1', 'neo7_fenobarbital', 2, 15,
        NULL, NULL, NULL, NULL, 1),
    ('neo7_d_antibiotik', @neo7, 'medikamentosa', 30,
        'Menyuntikkan Ampisilin 50–100 mg/kgBB IV + Gentamisin 4–5 mg/kgBB IV/IM bila dicurigai infeksi SSP.',
        'tindakan', 'kondisional', NULL, 'Dicurigai infeksi SSP', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- E. Monitoring & komunikasi.
    ('neo7_e_depresi_napas', @neo7, 'monitoring', 10,
        'Memantau frekuensi napas dan SpO2 ketat pasca-pemberian Fenobarbital (mewaspadai depresi napas).',
        'tindakan', 'kondisional', NULL, 'Setelah Fenobarbital diberikan', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo7_e_catat_kejang', @neo7, 'monitoring', 20,
        'Mencatat durasi dan tipe kejang pada SBAR EMNIRA.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- Disposisi triase ESI.
    ('neo7_x_esi1', @neo7, 'disposisi_esi', 10,
        'Kejang aktif / status epileptikus → ESI LEVEL 1 (BIRU).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 1, NULL, NULL, 1),
    ('neo7_x_esi2', @neo7, 'disposisi_esi', 20,
        'Kejang terkontrol stabil → ESI LEVEL 2 (MERAH).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, NULL, NULL, 1),

    -- =========================================================================
    -- NEO-8. Hiperbilirubinemia Berat / Kernikterus & Kelainan Kongenital Gawat
    --        [P59.9 / P57.9 / Q39–Q79]
    -- =========================================================================

    -- Red flag pemicu.
    ('neo8_r_ikterus', @neo8, 'red_flag', 10,
        'Ikterus < 24 jam / Kramer IV–V.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo8_r_neurologis', @neo8, 'red_flag', 20,
        'Letargi berat, tangis melengking, opistotonus.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo8_r_kongenital', @neo8, 'red_flag', 30,
        'Defek abdomen/atresia esofagus/hernia diafragmatika.',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- A. Airway & breathing.
    ('neo8_a_o2', @neo8, 'airway_breathing', 10,
        'Memberikan O2 nasal kanul 1–2 L/menit pada ikterus dengan letargi berat/takipnea.',
        'tindakan', 'kondisional', NULL, 'Ikterus dengan letargi berat / takipnea', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo8_a_atresia_esofagus', @neo8, 'airway_breathing', 20,
        'Memposisikan kepala elevasi 30° dan mengisap lendir faring berkala (pada atresia esofagus).',
        'tindakan', 'kondisional', NULL, 'Atresia esofagus', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo8_a_hernia_diafragmatika', @neo8, 'airway_breathing', 30,
        'Melakukan intubasi ETT langsung (bila mampu) dan memasang OGT pada hernia diafragmatika (menghindari VTP sungkup).',
        'tindakan', 'kondisional', NULL, 'Hernia diafragmatika', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- B. Termoregulasi (Warm).
    ('neo8_b_suhu', @neo8, 'termoregulasi', 10,
        'Mempertahankan suhu tubuh 36,5–37,5°C dalam inkubator transpor / selimut hangat.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo8_b_bowel_bag', @neo8, 'termoregulasi', 20,
        'Membungkus organ usus dengan kasa steril dibasahi NaCl 0,9% hangat lalu melapisi plastik bersih (bowel bag) pada gastroskisis / omfalokel.',
        'tindakan', 'kondisional', NULL, 'Gastroskisis / omfalokel', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- C. Circulation, akses IV & glukosa (Sweet).
    ('neo8_c_asi', @neo8, 'sirkulasi_glukosa', 10,
        'Memberikan ASI sesering mungkin (tiap 2 jam) pada ikterus sadar tanpa bahaya neurologis.',
        'tindakan', 'alternatif', 'neo8_nutrisi', 'Ikterus sadar tanpa bahaya neurologis', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo8_c_npo_infus', @neo8, 'sirkulasi_glukosa', 20,
        'Mempuasakan (NPO), memasang OGT terbuka, dan memasang infus IV D10% 70–90 mL/kgBB/hari pada ikterus letargi / dehidrasi / kelainan kongenital saluran cerna.',
        'tindakan', 'alternatif', 'neo8_nutrisi', 'Ikterus letargi / dehidrasi / kelainan kongenital saluran cerna', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- D. Terapi medikamentosa.
    ('neo8_d_antibiotik', @neo8, 'medikamentosa', 10,
        'Menyuntikkan Ampisilin 50 mg/kgBB IV/IM + Gentamisin 4–5 mg/kgBB IV/IM bila disertai tanda neonatal infeksi atau defek dinding abdomen terbuka.',
        'tindakan', 'kondisional', NULL, 'Tanda neonatal infeksi atau defek dinding abdomen terbuka', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),
    ('neo8_d_golongan_darah', @neo8, 'medikamentosa', 20,
        'Mencatat golongan darah dan Rhesus ibu/bayi serta usia jam muncul kuning (menghindari menjemur bayi di bawah matahari sebagai pengganti fototerapi medis).',
        'tindakan', 'kondisional', NULL, 'Pada kasus ikterus', NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- E. Monitoring & komunikasi.
    ('neo8_e_pantau', @neo8, 'monitoring', 10,
        'Memantau kesadaran, refleks isap, tonus otot, suhu, dan hidrasi tiap 30 menit.',
        'tindakan', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, NULL, NULL, NULL, 1),

    -- Disposisi triase ESI.
    ('neo8_x_esi2', @neo8, 'disposisi_esi', 10,
        'Kernikterus / kelainan kongenital gawat → ESI LEVEL 2 (MERAH, rujuk < 2 jam).',
        'kriteria', 'wajib', NULL, NULL, NULL, NULL, NULL,
        NULL, 2, NULL, NULL, 1),
    ('neo8_x_esi3', @neo8, 'disposisi_esi', 20,
        'Ikterus non-fisiologis sadar → ESI LEVEL 3 (KUNING, rujuk hari yang sama).',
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
