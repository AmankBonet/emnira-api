<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Riwayat persalinan, antropometri, APGAR, dan resusitasi bayi baru lahir.
 * Dipakai application/models/web/Neonatus_persalinan_model.php (nilai tersimpan dan peringatan)
 * dan assets/web/rm-persalinan.js (pratinjau skor APGAR dan lama ketuban pecah).
 *
 * Kunci 'tindakan_penyerta' dan 'resusitasi' harus sama dengan nilai SET di database/neonatal_persalinan.sql.
 * Ambang peringatan dan kategori APGAR mengikuti prototipe EMNIRA neonatal (standar IDAI 2022)
 * dan WAJIB divalidasi tim klinis/Sp.A. Ubah 'versi' setiap kali aturan diubah.
 */
$config['neonatal_persalinan'] = [
    'versi' => 'persalinan-2026.12',

    // Pilihan tunggal (select); kunci disimpan di kolom bernama sama.
    'pilihan' => [
        'penolong' => [
            'label' => 'Penolong persalinan',
            'opsi' => [
                'bidan' => 'Bidan',
                'dokter_umum' => 'Dokter umum',
                'dokter_spog' => 'Dokter Sp.OG',
                'perawat' => 'Perawat',
                'non_nakes' => 'Dukun / non-tenaga kesehatan',
                'tanpa_penolong' => 'Tanpa penolong / lahir di perjalanan'
            ]
        ],
        'steroid_antepartum' => [
            'label' => 'Terapi steroid antepartum',
            'opsi' => [
                'tidak' => 'Tidak diberikan / tidak ada indikasi',
                'lengkap' => 'Lengkap (dosis terakhir ≥ 24 jam sebelum lahir)',
                'tidak_lengkap' => 'Tidak lengkap / < 24 jam sebelum lahir',
                'tidak_tahu' => 'Tidak tahu'
            ]
        ],
        'cara_persalinan' => [
            'label' => 'Cara persalinan utama',
            'opsi' => [
                'spontan_bk' => 'Spontan belakang kepala (normal)',
                'sungsang' => 'Spontan sungsang',
                'vakum' => 'Ekstraksi vakum',
                'forsep' => 'Ekstraksi forsep',
                'sc_elektif' => 'Seksio sesarea elektif',
                'sc_darurat' => 'Seksio sesarea darurat'
            ]
        ],
        'warna_ketuban' => [
            'label' => 'Warna & kondisi ketuban',
            'opsi' => [
                'jernih' => 'Jernih',
                'mekonium_encer' => 'Bercampur mekonium encer',
                'mekonium_kental' => 'Bercampur mekonium kental',
                'darah' => 'Bercampur darah',
                'keruh' => 'Keruh / berbau',
                'tidak_tahu' => 'Tidak diketahui'
            ]
        ],
        'penyulit_utama' => [
            'label' => 'Indikasi / penyulit persalinan utama',
            'opsi' => [
                'tidak_ada' => 'Tidak ada penyulit / persalinan fisiologis',
                'kpd' => 'Ketuban pecah dini',
                'partus_lama' => 'Partus lama / macet',
                'gawat_janin' => 'Gawat janin',
                'malpresentasi' => 'Malpresentasi',
                'peb_eklamsia' => 'Preeklamsia berat / eklamsia',
                'perdarahan' => 'Perdarahan antepartum',
                'infeksi' => 'Demam / infeksi intrapartum',
                'prematur' => 'Persalinan prematur'
            ]
        ]
    ],

    // Skrining triple eliminasi ibu; hasil reaktif memunculkan peringatan beserta tindak lanjut bayi.
    'skrining' => [
        'skrining_hiv' => [
            'label' => 'HIV',
            'tindak_lanjut' => 'profilaksis ARV bayi dan konseling pemberian minum sesuai program PPIA'
        ],
        'skrining_hbsag' => [
            'label' => 'Hepatitis B (HBsAg)',
            'tindak_lanjut' => 'berikan HB0 dan HBIg dalam < 24 jam setelah lahir'
        ],
        'skrining_sifilis' => [
            'label' => 'Sifilis',
            'tindak_lanjut' => 'evaluasi sifilis kongenital dan terapi bayi sesuai pedoman'
        ]
    ],

    'skrining_hasil' => [
        'tidak_tahu' => 'Tidak tahu / belum diperiksa',
        'non_reaktif' => 'Non-reaktif',
        'reaktif' => 'Reaktif'
    ],

    'tindakan_penyerta' => [
        'induksi' => 'Induksi persalinan',
        'augmentasi' => 'Augmentasi persalinan (oksitosin drip)',
        'episiotomi' => 'Episiotomi',
        'manual_aid' => 'Manual aid (pertolongan sungsang)',
        'manual_plasenta' => 'Manual plasenta',
        'resusitasi_intrauterin' => 'Resusitasi intrauterin',
        'resusitasi_cairan' => 'Resusitasi cairan',
        'oksigenasi_ibu' => 'Oksigenasi nasal kanul',
        'antibiotik_profilaksis' => 'Injeksi antibiotik profilaksis',
        'lainnya' => 'Lainnya'
    ],

    'tindakan_penyerta_lain_maks' => 255,

    // Isian angka: min/max = batas masuk akal input (sama dengan CHECK di database).
    'angka' => [
        'usia_gestasi_minggu' => [
            'label' => 'Usia gestasi',
            'satuan' => 'minggu',
            'min' => 20,
            'max' => 45,
            'step' => 1,
            'kelompok' => 'kehamilan'
        ],
        'kala1_jam' => [
            'label' => 'Lama kala I',
            'satuan' => 'jam',
            'min' => 0,
            'max' => 72,
            'step' => 0.1,
            'kelompok' => 'kala'
        ],
        'kala2_menit' => [
            'label' => 'Lama kala II',
            'satuan' => 'menit',
            'min' => 0,
            'max' => 600,
            'step' => 1,
            'kelompok' => 'kala'
        ],
        'kala3_menit' => [
            'label' => 'Lama kala III',
            'satuan' => 'menit',
            'min' => 0,
            'max' => 240,
            'step' => 1,
            'kelompok' => 'kala'
        ],
        'kala4_jam' => [
            'label' => 'Lama kala IV / observasi',
            'satuan' => 'jam',
            'min' => 0,
            'max' => 24,
            'step' => 0.1,
            'kelompok' => 'kala'
        ],
        'bb_gram' => [
            'label' => 'Berat badan lahir (BB)',
            'satuan' => 'gram',
            'min' => 300,
            'max' => 7000,
            'step' => 1,
            'kelompok' => 'antropometri'
        ],
        'pb_cm' => [
            'label' => 'Panjang badan (PB)',
            'satuan' => 'cm',
            'min' => 20,
            'max' => 70,
            'step' => 0.1,
            'kelompok' => 'antropometri'
        ],
        'lk_cm' => [
            'label' => 'Lingkar kepala (LK)',
            'satuan' => 'cm',
            'min' => 15,
            'max' => 50,
            'step' => 0.1,
            'kelompok' => 'antropometri'
        ],
        'ld_cm' => [
            'label' => 'Lingkar dada (LD)',
            'satuan' => 'cm',
            'min' => 15,
            'max' => 50,
            'step' => 0.1,
            'kelompok' => 'antropometri'
        ]
    ],

    // Peringatan dari angka; dicek berurutan dan diambil yang pertama cocok.
    'peringatan_angka' => [
        'bb_gram' => [
            ['kurang_dari' => 1500, 'level' => 'bahaya', 'teks' => 'Berat lahir sangat rendah (< 1.500 g): risiko tinggi hipotermia, hipoglikemia, dan distres napas.'],
            ['kurang_dari' => 2500, 'level' => 'risiko', 'teks' => 'Berat lahir rendah (< 2.500 g): jaga kehangatan dan pantau gula darah.'],
            ['minimal' => 4000, 'level' => 'risiko', 'teks' => 'Bayi besar (≥ 4.000 g): pantau hipoglikemia dan trauma lahir.']
        ],
        'usia_gestasi_minggu' => [
            ['kurang_dari' => 32, 'level' => 'bahaya', 'teks' => 'Sangat prematur (< 32 minggu): rujuk ke RS dengan NICU.'],
            ['kurang_dari' => 37, 'level' => 'risiko', 'teks' => 'Prematur (< 37 minggu).'],
            ['minimal' => 42, 'level' => 'risiko', 'teks' => 'Postmatur (≥ 42 minggu): waspada aspirasi mekonium dan hipoglikemia.']
        ]
    ],

    // Ketuban pecah selama ini (jam) atau lebih sebelum lahir dianggap berisiko sepsis awitan dini.
    'ketuban_pecah_lama_jam' => 18,

    // Warna ketuban yang memunculkan peringatan.
    'peringatan_ketuban' => [
        'mekonium_encer' => 'Ketuban bercampur mekonium: waspada sindrom aspirasi mekonium.',
        'mekonium_kental' => 'Ketuban bercampur mekonium kental: risiko tinggi sindrom aspirasi mekonium.',
        'keruh' => 'Ketuban keruh / berbau: curiga korioamnionitis, risiko sepsis awitan dini.'
    ],

    // Lima kriteria APGAR; kunci = kolom t_neonatus_apgar, nilai = label skor 0/1/2.
    'apgar' => [
        'appearance' => [
            'label' => 'Appearance (warna kulit)',
            'skor' => [
                0 => 'Biru / pucat seluruh tubuh',
                1 => 'Badan merah, ekstremitas biru',
                2 => 'Merah seluruh tubuh'
            ]
        ],
        'pulse' => [
            'label' => 'Pulse (denyut jantung)',
            'skor' => [
                0 => 'Tidak ada',
                1 => '< 100x/menit',
                2 => '≥ 100x/menit'
            ]
        ],
        'grimace' => [
            'label' => 'Grimace (refleks / rangsangan)',
            'skor' => [
                0 => 'Tidak ada respons',
                1 => 'Meringis / gerakan sedikit',
                2 => 'Menangis kuat / batuk / bersin'
            ]
        ],
        'activity' => [
            'label' => 'Activity (tonus otot)',
            'skor' => [
                0 => 'Lunglai',
                1 => 'Fleksi ekstremitas sedikit',
                2 => 'Gerak aktif'
            ]
        ],
        'respiration' => [
            'label' => 'Respiration (usaha napas)',
            'skor' => [
                0 => 'Tidak ada',
                1 => 'Lemah / tidak teratur',
                2 => 'Menangis kuat, napas teratur'
            ]
        ]
    ],

    // Menit penilaian; menit 10-25 diisi bila resusitasi berlanjut.
    'apgar_menit' => [1, 5, 10, 15, 20, 25],

    // Kategori dari total skor APGAR, dicek berurutan dan diambil yang pertama cocok.
    'apgar_kategori' => [
        ['maks' => 3, 'zona' => 'merah', 'label' => 'Asfiksia berat'],
        ['maks' => 6, 'zona' => 'kuning', 'label' => 'Asfiksia sedang'],
        ['maks' => 10, 'zona' => 'hijau', 'label' => 'Normal']
    ],

    // Tahapan resusitasi berurutan (alur resusitasi neonatus IDAI 2022).
    // 'level' = peringatan bila tahapan ini dilakukan; null = tanpa peringatan.
    'resusitasi' => [
        'tidak_dilakukan' => [
            'label' => 'Tidak dilakukan resusitasi (perawatan rutin)',
            'level' => null
        ],
        'langkah_awal' => [
            'label' => 'Langkah awal (hangatkan, posisikan, isap lendir bila perlu, keringkan, rangsang taktil)',
            'level' => null
        ],
        'o2_aliran_bebas' => [
            'label' => 'Pemberian oksigen aliran bebas (free-flow O₂)',
            'level' => null
        ],
        'vtp' => [
            'label' => 'Ventilasi tekanan positif (VTP)',
            'level' => 'risiko'
        ],
        'vtp_mrsopa' => [
            'label' => 'VTP + langkah koreksi jalan napas (MR. SOPA)',
            'level' => 'risiko'
        ],
        'intubasi' => [
            'label' => 'Intubasi endotrakeal / pemasangan LMA',
            'level' => 'bahaya'
        ],
        'kompresi' => [
            'label' => 'Kompresi dada (rasio 3:1 dengan VTP)',
            'level' => 'bahaya'
        ],
        'cpap' => [
            'label' => 'CPAP dini (PEEP 5–8 cmH₂O)',
            'level' => 'risiko'
        ],
        'obat' => [
            'label' => 'Obat-obatan resusitasi (epinefrin / cairan kristaloid)',
            'level' => 'bahaya'
        ]
    ],

    'resusitasi_tunggal' => 'tidak_dilakukan'
];
