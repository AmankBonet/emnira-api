<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Urutan kunci mengikuti enum m_stabilisasi_item.komponen.
$config['stabilisasi_komponen'] = [
    'red_flag' => 'Red flag / kriteria trigger',
    'oksigenasi_posisi' => 'A. Oksigenasi & posisi',
    'akses_iv_cairan' => 'B. Akses IV & resusitasi cairan',
    'medikamentosa' => 'C. Terapi medikamentosa spesifik',
    'monitoring' => 'D. Monitoring & kateter urin',
    'target_eskalasi' => 'E. Target waktu & eskalasi'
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
