<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Pemantauan berkala bayi baru lahir: skor Downes dan tanda vital.
 * Dipakai application/libraries/Downes.php (nilai tersimpan) dan assets/web/rm-neonatal.js (tampilan realtime).
 *
 * Batas normal mengikuti prototipe EMNIRA neonatal (Google Sites) dan WAJIB divalidasi tim klinis/Sp.A.
 * Ubah 'versi' setiap kali batas atau zona diubah agar observasi lama tetap dapat ditelusuri.
 */
$config['neonatal_monitoring'] = [
    'versi' => 'downes-2026.12',

    // Lima kriteria Downes; kunci = kolom t_neonatus_monitoring, nilai = label skor 0/1/2.
    'downes' => [
        'downes_napas' => [
            'label' => 'Frekuensi napas',
            'skor' => [
                0 => '< 60/menit',
                1 => '60–80/menit',
                2 => '> 80/menit'
            ]
        ],
        'downes_retraksi' => [
            'label' => 'Retraksi dada',
            'skor' => [
                0 => 'Tidak ada',
                1 => 'Ringan',
                2 => 'Berat'
            ]
        ],
        'downes_sianosis' => [
            'label' => 'Sianosis',
            'skor' => [
                0 => 'Tidak ada',
                1 => 'Hilang dengan O₂',
                2 => 'Menetap walau diberi O₂'
            ]
        ],
        'downes_air_entry' => [
            'label' => 'Air entry / suara napas',
            'skor' => [
                0 => 'Baik',
                1 => 'Menurun',
                2 => 'Tidak terdengar'
            ]
        ],
        'downes_merintih' => [
            'label' => 'Merintih (grunting)',
            'skor' => [
                0 => 'Tidak ada',
                1 => 'Terdengar dengan stetoskop',
                2 => 'Terdengar tanpa alat'
            ]
        ]
    ],

    // Zona dari total skor Downes (dicek berurutan, ambil yang pertama cocok).
    'downes_zona' => [
        ['maks' => 0, 'zona' => 'hijau', 'label' => 'Tidak ada distres napas', 'tindakan' => 'Observasi rutin.'],
        ['maks' => 3, 'zona' => 'hijau', 'label' => 'Distres napas ringan', 'tindakan' => 'O₂ nasal kanul, observasi.'],
        ['maks' => 5, 'zona' => 'kuning', 'label' => 'Distres napas sedang', 'tindakan' => 'O₂ / CPAP bila tersedia, puasakan, pasang OGT, segera rujuk.'],
        ['maks' => 10, 'zona' => 'merah', 'label' => 'Distres napas berat', 'tindakan' => 'Siapkan VTP/intubasi; rujuk ke RS dengan NICU/ventilator.']
    ],

    // Interval pemantauan berikutnya per zona akhir (menit).
    'interval_menit' => [
        'hijau' => 60,
        'kuning' => 30,
        'merah' => 15
    ],

    // Tanda vital. 'normal' = rentang hijau; di luar rentang diberi 'zona_abnormal'.
    // min/max = batas masuk akal input (mencegah salah ketik), sama dengan CHECK di database.
    'vital' => [
        'suhu_celsius' => [
            'label' => 'Suhu',
            'satuan' => '°C',
            'min' => 30,
            'max' => 43,
            'step' => 0.1,
            'normal' => [36.5, 37.5],
            'zona_abnormal' => 'merah'
        ],
        'napas_per_menit' => [
            'label' => 'Napas',
            'satuan' => 'x/menit',
            'min' => 0,
            'max' => 150,
            'step' => 1,
            'normal' => [40, 60],
            'zona_abnormal' => 'kuning'
        ],
        'nadi_per_menit' => [
            'label' => 'Nadi',
            'satuan' => 'x/menit',
            'min' => 0,
            'max' => 300,
            'step' => 1,
            'normal' => [120, 160],
            'zona_abnormal' => 'merah'
        ],
        'spo2_persen' => [
            'label' => 'SpO₂',
            'satuan' => '%',
            'min' => 30,
            'max' => 100,
            'step' => 1,
            'normal' => [90, 100],
            'zona_abnormal' => 'merah'
        ],
        'gds_mgdl' => [
            'label' => 'GDS',
            'satuan' => 'mg/dL',
            'min' => 5,
            'max' => 600,
            'step' => 1,
            'normal' => [47, 600],
            'zona_abnormal' => 'merah'
        ],
        'crt_detik' => [
            'label' => 'CRT',
            'satuan' => 'detik',
            'min' => 0,
            'max' => 15,
            'step' => 1,
            'normal' => [0, 2],
            'zona_abnormal' => 'merah'
        ]
    ],

    // Bayi dengan O₂ tambahan dan SpO₂ di atas batas ini diberi peringatan risiko hiperoksia.
    'spo2_atas_dengan_o2' => 95,

    'pilihan_label' => [
        'o2_tambahan' => 'Oksigen',
        'warna_kulit' => 'Warna kulit',
        'tonus' => 'Tonus & kesadaran'
    ],

    'pilihan' => [
        'o2_tambahan' => [
            'tidak' => ['label' => 'Udara ruangan', 'zona' => 'hijau'],
            'ya' => ['label' => 'O₂ tambahan', 'zona' => 'hijau']
        ],
        'warna_kulit' => [
            'kemerahan' => ['label' => 'Kemerahan', 'zona' => 'hijau'],
            'ikterik' => ['label' => 'Ikterik (kuning)', 'zona' => 'kuning'],
            'sianosis_perifer' => ['label' => 'Sianosis perifer', 'zona' => 'kuning'],
            'pucat' => ['label' => 'Pucat', 'zona' => 'merah'],
            'sianosis_sentral' => ['label' => 'Sianosis sentral', 'zona' => 'merah']
        ],
        'tonus' => [
            'aktif' => ['label' => 'Aktif, tangis kuat', 'zona' => 'hijau'],
            'lemah' => ['label' => 'Lemah', 'zona' => 'kuning'],
            'lunglai' => ['label' => 'Lunglai / tidak responsif', 'zona' => 'merah']
        ]
    ],

    // Tanda bahaya: satu saja menjadikan zona akhir merah walau skor rendah.
    'tanda_bahaya' => [
        'apnea' => 'Apnea',
        'kejang' => 'Kejang'
    ]
];
