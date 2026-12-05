<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Komponen protokol maternal (database/stabilisasi_maternal.sql), urut sesuai tampilan.
// Monitoring digabung ke komponen C pada dokumen baru; label 'monitoring' tetap ada untuk
// butir PEB versi lama yang masih tercatat di kunjungan sebelum migrasi.
$config['stabilisasi_komponen'] = [
    'red_flag' => 'Red flag / kriteria trigger MEOWS',
    'oksigenasi_posisi' => 'A. Oksigenasi & posisi',
    'akses_iv_cairan' => 'B. Resusitasi cairan & akses IV',
    'medikamentosa' => 'C. Terapi medikamentosa spesifik & monitoring',
    'monitoring' => 'Monitoring & kateter urin',
    'target_eskalasi' => 'D. Target waktu & eskalasi',
    'disposisi_esi' => 'D. Disposisi triase ESI'
];

// Komponen protokol neonatal (database/stabilisasi_neonatal.sql), urut sesuai tampilan.
$config['stabilisasi_komponen_neonatal'] = [
    'red_flag' => 'Red flag pemicu',
    'airway_breathing' => 'A. Airway & breathing (jalan napas & O2)',
    'termoregulasi' => 'B. Termoregulasi (Warm)',
    'sirkulasi_glukosa' => 'C. Circulation, akses IV & glukosa (Sweet)',
    'medikamentosa' => 'D. Terapi medikamentosa',
    'monitoring' => 'E. Monitoring & komunikasi',
    'disposisi_esi' => 'Disposisi triase ESI'
];

// Urutan gabungan untuk mengurutkan butir dari database. Enum komponen neonatal ditambahkan
// di akhir sehingga urutan bawaan enum tidak sesuai; daftar ini menjaga urutan maternal
// dan neonatal sekaligus.
$config['stabilisasi_urutan_komponen'] = [
    'red_flag',
    'oksigenasi_posisi',
    'airway_breathing',
    'termoregulasi',
    'akses_iv_cairan',
    'sirkulasi_glukosa',
    'medikamentosa',
    'monitoring',
    'target_eskalasi',
    'disposisi_esi'
];

/*
 * Saran protokol stabilisasi bayi dari diagnosis ICD-10 (config neonatal_diagnosis).
 * Kunci = kode ICD-10, nilai = kode protokol di m_diagnosis_ponek. Saran tetap dikonfirmasi petugas.
 *
 * PERLU VALIDASI KLINIS:
 *   - P07.0 dan P07.2 tidak tertulis di dokumen protokol 4, tetapi termasuk cakupan judulnya
 *     (BBLSR < 1.500 g dan prematuritas).
 *   - Rentang "Q39–Q79" protokol 8 baru dipetakan ke kode yang tersedia di daftar ICD-10 bayi.
 *   - Hipoglikemia dengan kejang (P70.4) dapat juga memerlukan protokol 7; dipilih manual.
 */
$config['stabilisasi_protokol_icd10'] = [
    'P21.0' => 'NEO-1',
    'P21.1' => 'NEO-1',
    'P22.0' => 'NEO-2',
    'P24.0' => 'NEO-3',
    'P23.9' => 'NEO-3',
    'P07.0' => 'NEO-4',
    'P07.1' => 'NEO-4',
    'P07.2' => 'NEO-4',
    'P07.3' => 'NEO-4',
    'P80.9' => 'NEO-5',
    'P70.4' => 'NEO-5',
    'P36.9' => 'NEO-6',
    'R57.2' => 'NEO-6',
    'P90' => 'NEO-7',
    'P91.6' => 'NEO-7',
    'P59.9' => 'NEO-8',
    'P57.9' => 'NEO-8',
    'Q39.1' => 'NEO-8',
    'Q42.3' => 'NEO-8',
    'Q79.0' => 'NEO-8',
    'Q79.2' => 'NEO-8',
    'Q79.3' => 'NEO-8'
];

// Level disposisi ESI bayi sesuai dokumen protokol neonatal (hanya level 1-3 yang dipakai).
$config['stabilisasi_esi_neonatal'] = [
    1 => [
        'label' => 'ESI 1 — BIRU',
        'warna' => 'primary',
        'target' => 'Segera (0 menit)'
    ],
    2 => [
        'label' => 'ESI 2 — MERAH',
        'warna' => 'danger',
        'target' => 'Rujuk CITO < 2 jam'
    ],
    3 => [
        'label' => 'ESI 3 — KUNING',
        'warna' => 'warning',
        'target' => 'Rujuk hari yang sama'
    ]
];

/*
 * Level disposisi ESI ibu sesuai dokumen protokol maternal (level 1-4).
 * PERLU VALIDASI KLINIS: target ESI 2 di dokumen ini "≤ 5 menit", sedangkan config triase
 * (tab Triase ESI) memakai "≤ 10 menit".
 */
$config['stabilisasi_esi_maternal'] = [
    1 => [
        'label' => 'ESI 1 — BIRU',
        'warna' => 'primary',
        'target' => 'Segera (0 menit) ke Resusitasi'
    ],
    2 => [
        'label' => 'ESI 2 — MERAH',
        'warna' => 'danger',
        'target' => '≤ 5 menit ke Zona Merah/PONEK'
    ],
    3 => [
        'label' => 'ESI 3 — KUNING',
        'warna' => 'warning',
        'target' => '≤ 30 menit ke Observasi'
    ],
    4 => [
        'label' => 'ESI 4 — HIJAU',
        'warna' => 'success',
        'target' => 'Rujuk terencana (poli/rawat inap)'
    ]
];

$config['stabilisasi_esi_alasan_maks'] = 255;

/*
 * Nilai klinis bayi yang dipakai penilaian otomatis butir neonatal.
 * Sumber: pemantauan (nilai terisi terakhir per parameter), persalinan, APGAR, dan penyulit.
 * [label, satuan]; satuan null = nilai ya/tidak.
 */
$config['stabilisasi_nilai_neonatal'] = [
    'downes_skor' => ['Skor Downes', ''],
    'napas_per_menit' => ['RR', '×/menit'],
    'nadi_per_menit' => ['LDJ', '×/menit'],
    'suhu_celsius' => ['Suhu', '°C'],
    'gds_mgdl' => ['GDS', 'mg/dL'],
    'crt_detik' => ['CRT', 'detik'],
    'bb_gram' => ['BB lahir', 'g'],
    'usia_gestasi_minggu' => ['Usia gestasi', 'minggu'],
    'apgar_1' => ['APGAR menit 1', ''],
    'apgar_5' => ['APGAR menit 5', ''],
    'ketuban_mekonium' => ['Ketuban bercampur mekonium', null],
    'ibu_demam' => ['Ibu demam', null],
    'ibu_dm' => ['Ibu DM', null]
];

/*
 * Aturan penilaian otomatis butir neonatal (kode_aturan pada m_stabilisasi_item).
 * Setiap aturan berisi daftar syarat [nilai, operator, ambang] yang digabung dengan "atau":
 *   - terpenuhi bila salah satu syarat terpenuhi;
 *   - tidak terpenuhi hanya bila semua syarat sudah terukur dan tidak ada yang terpenuhi;
 *   - selain itu belum dapat dinilai.
 * Ambang disalin dari dokumen protokol neonatal; hasilnya hanya saran untuk petugas.
 */
$config['stabilisasi_aturan_neonatal'] = [
    'apgar_0_6' => [['apgar_1', '<=', 6], ['apgar_5', '<=', 6]],
    'apgar_0_3' => [['apgar_1', '<=', 3], ['apgar_5', '<=', 3]],
    'rr_60' => [['napas_per_menit', '>', 60]],
    'ldj_100' => [['nadi_per_menit', '<', 100]],
    'downes_4' => [['downes_skor', '>=', 4]],
    'downes_6' => [['downes_skor', '>=', 6]],
    'rr60_downes4' => [['napas_per_menit', '>', 60], ['downes_skor', '>=', 4]],
    'prematur_ibu_dm' => [['usia_gestasi_minggu', '<', 37], ['ibu_dm', '=', true]],
    'bb1500_uk32' => [['bb_gram', '<', 1500], ['usia_gestasi_minggu', '<', 32]],
    'bb1500_downes4' => [['bb_gram', '<', 1500], ['downes_skor', '>=', 4]],
    'mekonium_demam_ibu' => [['ketuban_mekonium', '=', true], ['ibu_demam', '=', true]],
    'crt_3' => [['crt_detik', '>', 3]],
    'gds_45' => [['gds_mgdl', '<', 45]],
    'gds_25' => [['gds_mgdl', '<=', 25]],
    'suhu_36' => [['suhu_celsius', '<', 36.0]],
    'suhu_38' => [['suhu_celsius', '>', 38.0]],
    'suhu_infeksi' => [['suhu_celsius', '>', 37.5], ['suhu_celsius', '<', 36.5]],
    'syok_septik' => [['crt_detik', '>', 3], ['nadi_per_menit', '>', 180]],
    'gds25_suhu355' => [['gds_mgdl', '<=', 25], ['suhu_celsius', '<', 35.5]]
];

/*
 * Nilai klinis ibu yang dipakai penilaian otomatis butir maternal.
 * Sumber: observasi MEOWS (nilai terisi terakhir per parameter); nilai turunan dihitung
 * dari satu baris observasi yang sama (lihat Stabilisasi_model::konteks_maternal()).
 * [label, satuan]; satuan null = nilai ya/tidak, '+' = ditulis sebagai +n (proteinuria).
 */
$config['stabilisasi_nilai_maternal'] = [
    'td_sistolik_mmhg' => ['TDS', 'mmHg'],
    'td_diastolik_mmhg' => ['TDD', 'mmHg'],
    'nadi_per_menit' => ['Nadi', '×/menit'],
    'rr_per_menit' => ['RR', '×/menit'],
    'suhu_celsius' => ['Suhu', '°C'],
    'spo2_persen' => ['SpO2', '%'],
    'nyeri_nrs' => ['Nyeri NRS', ''],
    'djj_per_menit' => ['DJJ', '×/menit'],
    'urin_ml_jam' => ['Urin', 'mL/jam'],
    'meows_skor' => ['Skor MEOWS', ''],
    'shock_index' => ['Shock Index', ''],
    'proteinuria_plus' => ['Proteinuria', '+'],
    'td_140_159' => ['TD 140–159/90–109 mmHg', null],
    'meows_merah' => ['MEOWS zona merah', null],
    'avpu_pu' => ['Respons nyeri/tidak sadar (AVPU P/U)', null],
    'perdarahan_sedang' => ['Perdarahan sedang ke atas', null],
    'perdarahan_banyak' => ['Perdarahan banyak/masif', null],
    'perdarahan_masif' => ['Perdarahan masif', null],
    'ketuban_berbau' => ['Ketuban berbau', null],
    'ketuban_mekonium' => ['Ketuban keruh/mekonium', null],
    'tb_kejang' => ['Tanda bahaya kejang/penurunan kesadaran', null],
    'tb_sesak' => ['Tanda bahaya sesak berat', null],
    'tb_syok' => ['Tanda bahaya syok', null],
    'tb_impending' => ['Tanda bahaya impending eklampsia', null]
];

/*
 * Aturan penilaian otomatis butir maternal; format dan cara penilaian sama dengan
 * stabilisasi_aturan_neonatal. Ambang disalin dari dokumen protokol maternal
 * (database/stabilisasi_maternal.sql); hasilnya hanya saran untuk petugas.
 */
$config['stabilisasi_aturan_maternal'] = [
    'td_berat' => [
        ['td_sistolik_mmhg', '>=', 160],
        ['td_diastolik_mmhg', '>=', 110]
    ],
    'td_140_159' => [['td_140_159', '=', true]],
    'proteinuria_plus2' => [['proteinuria_plus', '>=', 2]],
    'impending_eklampsia' => [
        ['tb_impending', '=', true],
        ['tb_kejang', '=', true]
    ],
    'kejang_hipoksia' => [
        ['tb_kejang', '=', true],
        ['tb_sesak', '=', true],
        ['spo2_persen', '<', 95]
    ],
    'meows_5_merah' => [
        ['meows_skor', '>=', 5],
        ['meows_merah', '=', true]
    ],
    'rr12_urin30' => [
        ['rr_per_menit', '<', 12],
        ['urin_ml_jam', '<', 30]
    ],
    'spo2_95' => [['spo2_persen', '<', 95]],
    'tds_90' => [['td_sistolik_mmhg', '<', 90]],
    'demam_38' => [['suhu_celsius', '>', 38.0]],
    'suhu_38_36' => [
        ['suhu_celsius', '>', 38.0],
        ['suhu_celsius', '<', 36.0]
    ],
    'shock_index_09' => [['shock_index', '>', 0.9]],
    'syok_si09' => [
        ['nadi_per_menit', '>', 100],
        ['rr_per_menit', '>', 20],
        ['td_sistolik_mmhg', '<', 90],
        ['shock_index', '>', 0.9]
    ],
    'syok_kesadaran' => [
        ['td_sistolik_mmhg', '<', 90],
        ['avpu_pu', '=', true],
        ['tb_syok', '=', true],
        ['tb_kejang', '=', true]
    ],
    'syok_masif' => [
        ['td_sistolik_mmhg', '<', 90],
        ['avpu_pu', '=', true],
        ['tb_syok', '=', true],
        ['tb_kejang', '=', true],
        ['perdarahan_masif', '=', true]
    ],
    'perdarahan_sedang' => [['perdarahan_sedang', '=', true]],
    'perdarahan_banyak' => [['perdarahan_banyak', '=', true]],
    'perdarahan_si09' => [
        ['perdarahan_sedang', '=', true],
        ['shock_index', '>', 0.9]
    ],
    'perdarahan_nyeri7' => [
        ['perdarahan_sedang', '=', true],
        ['nyeri_nrs', '>=', 7]
    ],
    'sepsis_maternal' => [
        ['rr_per_menit', '>', 20],
        ['nadi_per_menit', '>', 100],
        ['shock_index', '>', 0.9],
        ['ketuban_berbau', '=', true]
    ],
    'syok_sepsis_120' => [
        ['td_sistolik_mmhg', '<', 90],
        ['nadi_per_menit', '>', 120],
        ['shock_index', '>', 0.9],
        ['suhu_celsius', '>', 38.0],
        ['suhu_celsius', '<', 36.0],
        ['ketuban_berbau', '=', true]
    ],
    'gawat_janin_ibu' => [
        ['djj_per_menit', '<', 100],
        ['djj_per_menit', '>', 180],
        ['ketuban_mekonium', '=', true],
        ['suhu_celsius', '>', 38.0],
        ['nadi_per_menit', '>', 100]
    ],
    'djj_gawat' => [
        ['djj_per_menit', '<', 100],
        ['djj_per_menit', '>', 180]
    ],
    'iufd_komplikasi' => [
        ['suhu_celsius', '>', 38.0],
        ['ketuban_berbau', '=', true],
        ['perdarahan_sedang', '=', true],
        ['shock_index', '>', 0.9]
    ]
];

// Status yang boleh dipilih bergantung pada jenis dan sifat butir.
$config['stabilisasi_status'] = [
    'kriteria' => [
        'belum' => 'Belum dinilai',
        'terpenuhi' => 'Terpenuhi',
        'tidak_terpenuhi' => 'Tidak terpenuhi'
    ],
    'tindakan' => [
        'belum' => 'Belum',
        'dilakukan' => 'Sudah dilakukan',
        'dalam_proses' => 'Dalam proses',
        'tidak_dilakukan' => 'Tidak dilakukan'
    ],
    // Hanya untuk butir kondisional/alternatif yang syaratnya tidak terpenuhi.
    'tidak_diperlukan' => 'Tidak diperlukan'
];

// Status yang wajib disertai alasan.
$config['stabilisasi_status_beralasan'] = [
    'tidak_dilakukan',
    'tidak_diperlukan'
];
