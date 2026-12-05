<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Imunisasi & profilaksis, perawatan awal, tindakan stabilisasi prarujukan, dan skala nyeri NIPS bayi.
 * Dipakai application/models/web/Neonatus_perawatan_model.php (nilai tersimpan) dan
 * assets/web/rm-perawatan.js (pratinjau skor NIPS).
 *
 * Kunci 'imunisasi' dan 'perawatan_awal' harus sama dengan nilai SET di database/neonatal_perawatan.sql.
 * Kategori NIPS mengikuti prototipe EMNIRA neonatal dan WAJIB divalidasi tim klinis/Sp.A.
 * Ubah 'versi' setiap kali item atau kategori NIPS diubah.
 */
$config['neonatal_perawatan'] = [
    'versi' => 'nips-2026.12',

    'imunisasi' => [
        'vit_k1' => 'Inj. Vit K1 (1 mg IM)',
        'salep_mata' => 'Salep mata antibiotik',
        'hb0' => 'Hepatitis B 0 (HB0)',
        'hbig' => 'HB Ig (HyperHEP B)',
        'polio1' => 'Polio I',
        'belum' => 'Belum diberikan'
    ],

    // Pilihan yang meniadakan pilihan lain dalam kelompok yang sama.
    'imunisasi_tunggal' => 'belum',

    'perawatan_awal' => [
        'tidak_ada' => 'Tidak ada / langsung dirujuk',
        'observasi' => 'Observasi kamar bersalin',
        'pmk' => 'Perawatan metode kanguru (PMK)',
        'penghangat' => 'Penghangatan (inkubator / infant warmer)',
        'o2' => 'Terapi oksigen pemeliharaan (nasal kanul / sungkup)',
        'bantuan_lanjut' => 'Bantuan napas lanjutan (CPAP / T-Piece / VTP lanjutan)',
        'infus' => 'Pemasangan akses cairan infus',
        'ogt' => 'Pemasangan OGT'
    ],

    'perawatan_awal_tunggal' => 'tidak_ada',

    // Tindakan stabilisasi prarujukan; 'contoh' menjadi placeholder isian metode/dosis.
    'tindakan' => [
        'termoregulasi' => [
            'label' => 'Termoregulasi',
            'contoh' => 'Metode: inkubator / PMK / plastik / topi / infant warmer'
        ],
        'oksigenasi' => [
            'label' => 'Oksigenasi',
            'contoh' => 'Alat: nasal kanul / sungkup / T-Piece — aliran: ... L/menit'
        ],
        'akses_vena' => [
            'label' => 'Akses vena & cairan',
            'contoh' => 'Jenis: D10% / NaCl 0,9% — tetesan: ... tpm (mikro)'
        ],
        'koreksi_gula' => [
            'label' => 'Koreksi gula darah',
            'contoh' => 'GDS awal: ... mg/dL | bolus D10% (2 mL/kgBB) = ... mL'
        ],
        'antibiotik' => [
            'label' => 'Antibiotik dosis awal',
            'contoh' => 'Nama & dosis (misal: ampisilin 50 mg/kgBB + gentamisin)'
        ]
    ],

    'tindakan_status' => [
        'ya' => 'Ya',
        'tidak' => 'Tidak'
    ],

    'tindakan_keterangan_maks' => 255,

    // Enam item NIPS; kunci = kolom t_neonatus_perawatan, nilai = label tiap skor.
    'nips' => [
        'nips_wajah' => [
            'label' => 'Ekspresi wajah',
            'skor' => [
                0 => 'Otot relaks, wajah tenang',
                1 => 'Meringis, otot wajah tegang'
            ]
        ],
        'nips_tangis' => [
            'label' => 'Tangisan',
            'skor' => [
                0 => 'Tenang, tidak menangis',
                1 => 'Merengek, intermiten',
                2 => 'Menangis keras, terus-menerus'
            ]
        ],
        'nips_napas' => [
            'label' => 'Pola napas',
            'skor' => [
                0 => 'Bernapas biasa / relaks',
                1 => 'Perubahan pola napas (tidak teratur, cepat, menahan napas)'
            ]
        ],
        'nips_lengan' => [
            'label' => 'Lengan (tangan)',
            'skor' => [
                0 => 'Relaks / gerakan biasa',
                1 => 'Fleksi / ekstensi kaku'
            ]
        ],
        'nips_tungkai' => [
            'label' => 'Tungkai (kaki)',
            'skor' => [
                0 => 'Relaks / gerakan biasa',
                1 => 'Fleksi / ekstensi kaku'
            ]
        ],
        'nips_kesadaran' => [
            'label' => 'Tingkat kesadaran',
            'skor' => [
                0 => 'Tidur lelap / bangun tenang',
                1 => 'Rewel, gelisah'
            ]
        ]
    ],

    // Kategori dari total skor NIPS (0-7), dicek berurutan dan diambil yang pertama cocok.
    'nips_kategori' => [
        [
            'maks' => 2,
            'zona' => 'hijau',
            'label' => 'Tidak nyeri / nyaman',
            'tindakan' => 'Lanjutkan perawatan rutin, nilai ulang bila ada prosedur.'
        ],
        [
            'maks' => 4,
            'zona' => 'kuning',
            'label' => 'Nyeri ringan–sedang',
            'tindakan' => 'Intervensi nonfarmakologis: bedong, posisi fleksi, kontak kulit, ASI / sukrosa oral bila tidak dipuasakan.'
        ],
        [
            'maks' => 7,
            'zona' => 'merah',
            'label' => 'Nyeri berat',
            'tindakan' => 'Intervensi nonfarmakologis dan konsultasi dokter untuk analgesik; nilai ulang setelah intervensi.'
        ]
    ]
];
