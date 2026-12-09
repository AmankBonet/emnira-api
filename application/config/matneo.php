<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Definisi kalkulator Smart MatNeo (halaman publik /matneo).
 * Berkas ini mengatur kartu, isian formulir, dan teks rumus; perhitungannya ada di
 * assets/web/matneo-rumus.js dengan kunci fungsi yang sama dengan 'kode'.
 *
 * Isian MEOWS (#4) dan APGAR (#16) dibentuk controller dari config meows dan
 * neonatal_persalinan, sehingga ambangnya selalu sama dengan rekam medis.
 *
 * Tabel dan ambang di berkas ini WAJIB divalidasi tim klinis sebelum dipakai pelayanan.
 *
 * Kunci isian:
 *   tipe         angka | tanggal | pilihan | centang
 *   wajib        hasil belum dihitung selama isian wajib masih kosong
 *   tampil_bila  [nama isian, nilai]; isian hanya muncul dan dihitung bila nilainya cocok
 *   bawaan       nilai awal; 'hari_ini' untuk tanggal
 */
$isian_bb = [
    'label' => 'Berat badan',
    'tipe' => 'angka',
    'satuan' => 'kg',
    'min' => 0.4,
    'max' => 250,
    'step' => 'any',
    'wajib' => true
];

$isian_tds = [
    'label' => 'Tekanan darah sistolik (TDS)',
    'tipe' => 'angka',
    'satuan' => 'mmHg',
    'min' => 30,
    'max' => 300,
    'step' => 1,
    'wajib' => true
];

$isian_tdd = [
    'label' => 'Tekanan darah diastolik (TDD)',
    'tipe' => 'angka',
    'satuan' => 'mmHg',
    'min' => 10,
    'max' => 200,
    'step' => 1,
    'wajib' => true
];

$config['matneo_kalkulator'] = [
    1 => [
        'kode' => 'usia_kehamilan',
        'modul' => 'maternal',
        'judul' => 'Usia Kehamilan & HPL',
        'deskripsi' => 'HPHT atau hasil USG → usia kehamilan, taksiran persalinan & trimester',
        'rumus' => 'HPL = HPHT + 280 hari (siklus 28 hari). Dengan USG: HPL = tanggal USG + (280 − usia kehamilan saat USG dalam hari).',
        'isian' => [
            'dasar' => [
                'label' => 'Dasar perhitungan',
                'tipe' => 'pilihan',
                'wajib' => true,
                'bawaan' => 'hpht',
                'pilihan' => [
                    'hpht' => 'HPHT (hari pertama haid terakhir)',
                    'usg' => 'Hasil USG'
                ]
            ],
            'hpht' => [
                'label' => 'HPHT',
                'tipe' => 'tanggal',
                'wajib' => true,
                'tampil_bila' => ['dasar', 'hpht']
            ],
            'tanggal_usg' => [
                'label' => 'Tanggal USG',
                'tipe' => 'tanggal',
                'wajib' => true,
                'tampil_bila' => ['dasar', 'usg']
            ],
            'usg_minggu' => [
                'label' => 'Usia kehamilan saat USG',
                'tipe' => 'angka',
                'satuan' => 'minggu',
                'min' => 4,
                'max' => 42,
                'step' => 1,
                'wajib' => true,
                'tampil_bila' => ['dasar', 'usg']
            ],
            'usg_hari' => [
                'label' => 'Kelebihan hari saat USG',
                'tipe' => 'angka',
                'satuan' => 'hari',
                'min' => 0,
                'max' => 6,
                'step' => 1,
                'wajib' => true,
                'bawaan' => 0,
                'tampil_bila' => ['dasar', 'usg']
            ],
            'tanggal_periksa' => [
                'label' => 'Tanggal pemeriksaan',
                'tipe' => 'tanggal',
                'wajib' => true,
                'bawaan' => 'hari_ini'
            ]
        ]
    ],
    2 => [
        'kode' => 'tbj',
        'modul' => 'maternal',
        'judul' => 'Taksiran Berat Janin (TBJ)',
        'deskripsi' => 'TFU cm & penurunan kepala → taksiran berat janin metode Johnson-Toshach',
        'rumus' => 'TBJ (gram) = (TFU − N) × 155; N = 13 bila kepala belum masuk panggul, 12 setinggi spina ischiadika, 11 di bawah spina.',
        'catatan' => 'Untuk janin tunggal presentasi kepala pada trimester III. Kurang akurat pada obesitas, polihidramnion, atau ketuban sudah pecah.',
        'isian' => [
            'tfu' => [
                'label' => 'Tinggi fundus uteri (TFU)',
                'tipe' => 'angka',
                'satuan' => 'cm',
                'min' => 20,
                'max' => 50,
                'step' => 'any',
                'wajib' => true
            ],
            'n' => [
                'label' => 'Posisi kepala janin',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    13 => 'Belum masuk panggul (N = 13)',
                    12 => 'Setinggi spina ischiadika (N = 12)',
                    11 => 'Di bawah spina ischiadika (N = 11)'
                ]
            ]
        ]
    ],
    3 => [
        'kode' => 'imt_hamil',
        'modul' => 'maternal',
        'judul' => 'IMT & Kenaikan Berat Badan Hamil',
        'deskripsi' => 'BB pra-hamil, TB & BB sekarang → IMT dan target kenaikan berat badan',
        'rumus' => 'IMT = BB pra-hamil (kg) ÷ TB² (m). Target kenaikan total hamil tunggal mengikuti IOM 2009.',
        'catatan' => 'Target berlaku untuk total kenaikan sampai aterm, bukan pada usia kehamilan saat ini.',
        'aturan' => [
            'kategori' => [
                [
                    'kurang_dari' => 18.5,
                    'label' => 'Berat badan kurang',
                    'target' => [12.5, 18],
                    'zona' => 'kuning'
                ],
                [
                    'kurang_dari' => 25,
                    'label' => 'Normal',
                    'target' => [11.5, 16],
                    'zona' => 'normal'
                ],
                [
                    'kurang_dari' => 30,
                    'label' => 'Berat badan lebih',
                    'target' => [7, 11.5],
                    'zona' => 'kuning'
                ],
                [
                    'kurang_dari' => null,
                    'label' => 'Obesitas',
                    'target' => [5, 9],
                    'zona' => 'merah'
                ]
            ]
        ],
        'isian' => [
            'bb_awal' => array_merge($isian_bb, [
                'label' => 'Berat badan sebelum hamil',
                'min' => 25
            ]),
            'tb' => [
                'label' => 'Tinggi badan',
                'tipe' => 'angka',
                'satuan' => 'cm',
                'min' => 100,
                'max' => 220,
                'step' => 'any',
                'wajib' => true
            ],
            'bb_sekarang' => array_merge($isian_bb, [
                'label' => 'Berat badan sekarang',
                'min' => 25,
                'wajib' => false
            ])
        ]
    ],
    4 => [
        'kode' => 'meows',
        'modul' => 'maternal',
        'judul' => 'Skor MEOWS',
        'deskripsi' => 'Tanda vital & tanda bahaya ibu → skor total, 4 level trigger & instruksi',
        'rumus' => 'Total skor seluruh parameter. Satu parameter zona merah atau satu tanda bahaya klinis langsung menjadi red trigger.',
        'catatan' => 'Ambang mengikuti Formulir Master Penilaian MEOWS FKTP Dinkes Banyumas.',
        // Red trigger harus langsung tampil tanpa menunggu seluruh parameter wajib terisi.
        'hitung_sebagian' => true
    ],
    5 => [
        'kode' => 'map',
        'modul' => 'maternal',
        'judul' => 'MAP & Klasifikasi Tekanan Darah',
        'deskripsi' => 'TDS & TDD → mean arterial pressure dan klasifikasi hipertensi kehamilan',
        'rumus' => 'MAP = (TDS + 2 × TDD) ÷ 3. Hipertensi: TDS ≥ 140 atau TDD ≥ 90 mmHg; hipertensi berat: TDS ≥ 160 atau TDD ≥ 110 mmHg.',
        'catatan' => 'Ukur setelah ibu duduk tenang ≥ 5–10 menit dengan manset sesuai, lalu konfirmasi dengan pengukuran ulang.',
        'isian' => [
            'tds' => $isian_tds,
            'tdd' => $isian_tdd
        ]
    ],
    6 => [
        'kode' => 'mgso4',
        'modul' => 'maternal',
        'judul' => 'Dosis MgSO4 (PEB / Eklampsia)',
        'deskripsi' => 'Sediaan 20%/40%, RR, refleks patella & urin → volume loading, maintenance & syarat',
        'rumus' => 'Volume (mL) = dosis (g) × 100 ÷ kadar (%). Loading 4 g IV dalam 100 mL NaCl 0,9% selama 20 menit; '
            . 'maintenance 6 g dalam 500 mL NaCl 0,9% selama 6 jam (1 g/jam, 28 tpm pada set 20 tetes/mL).',
        'catatan' => 'Syarat pemberian: RR ≥ 16 x/menit, refleks patella (+), dan urin ≥ 30 mL/jam. '
            . 'Siapkan kalsium glukonas 10% 1 g IV sebagai antidotum.',
        'isian' => [
            'kadar' => [
                'label' => 'Sediaan MgSO4',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    40 => '40% (0,4 g/mL)',
                    20 => '20% (0,2 g/mL)'
                ]
            ],
            'rr' => [
                'label' => 'Laju respirasi (RR)',
                'tipe' => 'angka',
                'satuan' => 'x/menit',
                'min' => 0,
                'max' => 80,
                'step' => 1,
                'wajib' => true
            ],
            'patella' => [
                'label' => 'Refleks patella',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    'ada' => 'Positif (+)',
                    'tidak' => 'Negatif (−)'
                ]
            ],
            'urin' => [
                'label' => 'Produksi urin',
                'tipe' => 'angka',
                'satuan' => 'mL/jam',
                'min' => 0,
                'max' => 2000,
                'step' => 'any',
                'wajib' => true
            ]
        ]
    ],
    7 => [
        'kode' => 'tetesan',
        'modul' => 'maternal',
        'judul' => 'Tetesan Infus',
        'deskripsi' => 'Volume cairan, lama pemberian & faktor tetes → tetes/menit & mL/jam',
        'rumus' => 'Tetes/menit = volume (mL) × faktor tetes ÷ waktu (menit). mL/jam = volume ÷ waktu (jam).',
        'isian' => [
            'volume' => [
                'label' => 'Volume cairan',
                'tipe' => 'angka',
                'satuan' => 'mL',
                'min' => 1,
                'max' => 10000,
                'step' => 'any',
                'wajib' => true
            ],
            'faktor' => [
                'label' => 'Faktor tetes infus set',
                'tipe' => 'pilihan',
                'wajib' => true,
                'bawaan' => 20,
                'pilihan' => [
                    15 => 'Makro 15 tetes/mL',
                    20 => 'Makro 20 tetes/mL',
                    60 => 'Mikro 60 tetes/mL'
                ]
            ],
            'jam' => [
                'label' => 'Lama pemberian: jam',
                'tipe' => 'angka',
                'satuan' => 'jam',
                'min' => 0,
                'max' => 48,
                'step' => 'any',
                'wajib' => true
            ],
            'menit' => [
                'label' => 'Lama pemberian: menit',
                'tipe' => 'angka',
                'satuan' => 'menit',
                'min' => 0,
                'max' => 59,
                'step' => 1,
                'wajib' => true,
                'bawaan' => 0
            ]
        ]
    ],
    8 => [
        'kode' => 'perdarahan',
        'modul' => 'maternal',
        'judul' => 'Estimasi Kehilangan Darah',
        'deskripsi' => 'Berat kasa/underpad, darah terukur & BB → total perdarahan & % volume darah',
        'rumus' => 'Perdarahan (mL) = (berat basah − berat kering) gram + darah terukur; 1 g ≈ 1 mL. '
            . 'Volume darah ibu hamil aterm ≈ 100 mL/kgBB.',
        'catatan' => 'Perkiraan sering lebih rendah dari perdarahan sebenarnya. Nilai juga tanda vital, Shock Index, dan kontraksi uterus.',
        'isian' => [
            'bb' => array_merge($isian_bb, [
                'min' => 25
            ]),
            'basah' => [
                'label' => 'Berat kasa/underpad basah',
                'tipe' => 'angka',
                'satuan' => 'gram',
                'min' => 0,
                'max' => 20000,
                'step' => 'any',
                'wajib' => true
            ],
            'kering' => [
                'label' => 'Berat kasa/underpad kering',
                'tipe' => 'angka',
                'satuan' => 'gram',
                'min' => 0,
                'max' => 20000,
                'step' => 'any',
                'wajib' => true
            ],
            'terukur' => [
                'label' => 'Darah terukur (wadah/suction)',
                'tipe' => 'angka',
                'satuan' => 'mL',
                'min' => 0,
                'max' => 10000,
                'step' => 'any',
                'wajib' => true,
                'bawaan' => 0
            ]
        ]
    ],
    9 => [
        'kode' => 'bishop',
        'modul' => 'maternal',
        'judul' => 'Skor Bishop',
        'deskripsi' => 'Pembukaan, penipisan, station, konsistensi & posisi serviks → kematangan serviks',
        'rumus' => 'Jumlah 5 komponen (0–13). ≤ 6 = serviks belum matang; 7–8 = cukup matang; > 8 = matang.',
        'isian' => [
            'pembukaan' => [
                'label' => 'Pembukaan serviks',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    0 => '0 — Tertutup',
                    1 => '1 — 1–2 cm',
                    2 => '2 — 3–4 cm',
                    3 => '3 — ≥ 5 cm'
                ]
            ],
            'penipisan' => [
                'label' => 'Penipisan serviks (effacement)',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    0 => '0 — 0–30%',
                    1 => '1 — 40–50%',
                    2 => '2 — 60–70%',
                    3 => '3 — ≥ 80%'
                ]
            ],
            'station' => [
                'label' => 'Station',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    0 => '0 — Station −3',
                    1 => '1 — Station −2',
                    2 => '2 — Station −1 / 0',
                    3 => '3 — Station +1 / +2'
                ]
            ],
            'konsistensi' => [
                'label' => 'Konsistensi serviks',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    0 => '0 — Keras',
                    1 => '1 — Sedang',
                    2 => '2 — Lunak'
                ]
            ],
            'posisi' => [
                'label' => 'Posisi serviks',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    0 => '0 — Posterior',
                    1 => '1 — Medial',
                    2 => '2 — Anterior'
                ]
            ]
        ]
    ],
    10 => [
        'kode' => 'cairan',
        'modul' => 'neonatal',
        'judul' => 'Kebutuhan Cairan Neonatal',
        'deskripsi' => 'BB, usia hari ke-1 sampai ≥ 7 atau metode 4-2-1 anak → mL/hari & mL/jam',
        'rumus' => 'Neonatus: BB × kebutuhan harian. Hari ke-1 s.d. ≥ 7 untuk BB ≥ 1.500 g: 60, 80, 100, 120, 140, 150, 160 mL/kg; '
            . 'BB < 1.500 g: 80, 100, 120, 140, 150, 160, 160 mL/kg. '
            . 'Anak 4-2-1: 4 mL/kg/jam untuk 10 kg pertama, 2 mL/kg/jam untuk 10 kg kedua, 1 mL/kg/jam selebihnya.',
        'catatan' => 'Kebutuhan total termasuk minum. Sesuaikan pada asfiksia, gagal jantung/ginjal, fototerapi, atau dehidrasi.',
        'aturan' => [
            'batas_bb_kg' => 1.5,
            'ml_kg_hari' => [
                'bb_kurang' => [80, 100, 120, 140, 150, 160, 160],
                'bb_cukup' => [60, 80, 100, 120, 140, 150, 160]
            ]
        ],
        'isian' => [
            'metode' => [
                'label' => 'Metode',
                'tipe' => 'pilihan',
                'wajib' => true,
                'bawaan' => 'neonatus',
                'pilihan' => [
                    'neonatus' => 'Neonatus (menurut hari usia)',
                    'anak' => 'Anak (rumatan 4-2-1)'
                ]
            ],
            'bb_gram' => [
                'label' => 'Berat badan bayi',
                'tipe' => 'angka',
                'satuan' => 'gram',
                'min' => 400,
                'max' => 7000,
                'step' => 'any',
                'wajib' => true,
                'tampil_bila' => ['metode', 'neonatus']
            ],
            'hari' => [
                'label' => 'Usia bayi',
                'tipe' => 'pilihan',
                'wajib' => true,
                'tampil_bila' => ['metode', 'neonatus'],
                'pilihan' => [
                    1 => 'Hari ke-1',
                    2 => 'Hari ke-2',
                    3 => 'Hari ke-3',
                    4 => 'Hari ke-4',
                    5 => 'Hari ke-5',
                    6 => 'Hari ke-6',
                    7 => 'Hari ke-7 atau lebih'
                ]
            ],
            'bb_kg' => [
                'label' => 'Berat badan anak',
                'tipe' => 'angka',
                'satuan' => 'kg',
                'min' => 3,
                'max' => 100,
                'step' => 'any',
                'wajib' => true,
                'tampil_bila' => ['metode', 'anak']
            ]
        ]
    ],
    11 => [
        'kode' => 'dosis',
        'modul' => 'neonatal',
        'judul' => 'Dosis Obat & Pengenceran',
        'deskripsi' => 'BB kg, dosis mg atau mcg/kgBB, konsentrasi sediaan & pelarut → dosis total & mL pemberian',
        'rumus' => 'Dosis total = BB × dosis/kgBB. Volume obat (mL) = dosis total (mg) ÷ konsentrasi (mg/mL). '
            . 'Konsentrasi akhir = dosis total ÷ (volume obat + pelarut).',
        'catatan' => 'Hasil untuk satu kali pemberian. Periksa kembali dosis maksimal, rute, dan konsentrasi pada label obat.',
        'isian' => [
            'bb' => $isian_bb,
            'konsentrasi' => [
                'label' => 'Konsentrasi sediaan',
                'tipe' => 'angka',
                'satuan' => 'mg/mL',
                'min' => 0.0001,
                'max' => 10000,
                'step' => 'any',
                'wajib' => true
            ],
            'dosis' => [
                'label' => 'Dosis per kgBB',
                'tipe' => 'angka',
                'min' => 0.0001,
                'max' => 100000,
                'step' => 'any',
                'wajib' => true
            ],
            'satuan_dosis' => [
                'label' => 'Satuan dosis',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    'mg' => 'mg/kgBB',
                    'mcg' => 'mcg/kgBB'
                ]
            ],
            'pelarut' => [
                'label' => 'Volume pelarut yang ditambahkan',
                'tipe' => 'angka',
                'satuan' => 'mL',
                'min' => 0,
                'max' => 5000,
                'step' => 'any',
                'wajib' => false
            ],
            'maksimal' => [
                'label' => 'Dosis maksimal sekali beri',
                'tipe' => 'angka',
                'satuan' => 'mg',
                'min' => 0.0001,
                'max' => 100000,
                'step' => 'any',
                'wajib' => false
            ]
        ]
    ],
    12 => [
        'kode' => 'kalori',
        'modul' => 'neonatal',
        'judul' => 'Kebutuhan Kalori & Nutrisi Anak',
        'deskripsi' => 'BB kg, usia/kondisi → estimasi kkal/hari & volume susu/ASI',
        'rumus' => 'Kalori = BB × kkal/kg/hari menurut usia: prematur 110–135, neonatus aterm 100–120, '
            . '1–6 bulan 108, 7–12 bulan 98, 1–3 tahun 102, 4–6 tahun 90, 7–10 tahun 70. '
            . 'Volume susu (mL) = kalori × 100 ÷ kkal per 100 mL.',
        'catatan' => 'Target kebutuhan penuh. Pada hari-hari pertama kehidupan minum dinaikkan bertahap sesuai toleransi. '
            . 'Gunakan berat badan ideal pada anak obesitas atau gizi kurang.',
        'aturan' => [
            'prematur' => ['kkal' => [110, 135], 'susu' => true],
            'neonatus' => ['kkal' => [100, 120], 'susu' => true],
            'bayi_1_6' => ['kkal' => [108, 108], 'susu' => true],
            'bayi_7_12' => ['kkal' => [98, 98], 'susu' => false],
            'anak_1_3' => ['kkal' => [102, 102], 'susu' => false],
            'anak_4_6' => ['kkal' => [90, 90], 'susu' => false],
            'anak_7_10' => ['kkal' => [70, 70], 'susu' => false]
        ],
        'isian' => [
            'bb' => array_merge($isian_bb, [
                'max' => 80
            ]),
            'kelompok' => [
                'label' => 'Usia / kondisi',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    'prematur' => 'Bayi prematur',
                    'neonatus' => 'Neonatus aterm (0–28 hari)',
                    'bayi_1_6' => 'Bayi 1–6 bulan',
                    'bayi_7_12' => 'Bayi 7–12 bulan',
                    'anak_1_3' => 'Anak 1–3 tahun',
                    'anak_4_6' => 'Anak 4–6 tahun',
                    'anak_7_10' => 'Anak 7–10 tahun'
                ]
            ],
            'kkal_susu' => [
                'label' => 'Jenis susu (untuk bayi 0–6 bulan)',
                'tipe' => 'pilihan',
                'wajib' => true,
                'bawaan' => 67,
                'pilihan' => [
                    67 => 'ASI / formula standar (67 kkal/100 mL)',
                    80 => 'Formula prematur / ASI + fortifier (80 kkal/100 mL)'
                ]
            ]
        ]
    ],
    13 => [
        'kode' => 'transfusi',
        'modul' => 'neonatal',
        'judul' => 'Transfusi Darah Anak (PRC)',
        'deskripsi' => 'BB kg, Hb saat ini, Hb target → volume PRC = ΔHb × BB × 3 atau 10–15 mL/kgBB',
        'rumus' => 'Volume PRC (mL) = (Hb target − Hb saat ini) × BB × 3. Pembanding: 10–15 mL/kgBB per pemberian.',
        'catatan' => 'Selesaikan setiap kantong dalam ≤ 4 jam. Pada anemia berat atau risiko gagal jantung, berikan bertahap dengan volume lebih kecil.',
        'isian' => [
            'bb' => array_merge($isian_bb, [
                'max' => 80
            ]),
            'hb' => [
                'label' => 'Hb saat ini',
                'tipe' => 'angka',
                'satuan' => 'g/dL',
                'min' => 1,
                'max' => 25,
                'step' => 'any',
                'wajib' => true
            ],
            'hb_target' => [
                'label' => 'Hb target',
                'tipe' => 'angka',
                'satuan' => 'g/dL',
                'min' => 1,
                'max' => 25,
                'step' => 'any',
                'wajib' => true
            ]
        ]
    ],
    14 => [
        'kode' => 'shock_index',
        'modul' => 'neonatal',
        'judul' => 'Shock Index & Pulse Pressure',
        'deskripsi' => 'Nadi, TDS, TDD → Shock Index = HR ÷ TDS & Pulse Pressure = TDS − TDD',
        'rumus' => 'Shock Index = nadi ÷ TDS. Pulse Pressure = TDS − TDD. Waspada: maternal/dewasa > 0,9; '
            . 'anak 4–6 tahun > 1,22; 7–12 tahun > 1,0; 13–16 tahun > 0,9.',
        'catatan' => 'Nilai normal tidak menyingkirkan syok. Nilai juga perfusi, kesadaran, CRT, dan produksi urin. '
            . 'Ambang ini tidak berlaku untuk neonatus dan anak di bawah 4 tahun.',
        // Ambang maternal sama dengan 'shock_index_waspada' di config meows.
        'aturan' => [
            'maternal' => 0.9,
            'dewasa' => 0.9,
            'anak_4_6' => 1.22,
            'anak_7_12' => 1.0,
            'anak_13_16' => 0.9
        ],
        'isian' => [
            'kelompok' => [
                'label' => 'Kelompok pasien',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    'maternal' => 'Maternal (hamil / nifas)',
                    'dewasa' => 'Dewasa tidak hamil',
                    'anak_4_6' => 'Anak 4–6 tahun',
                    'anak_7_12' => 'Anak 7–12 tahun',
                    'anak_13_16' => 'Anak 13–16 tahun'
                ]
            ],
            'nadi' => [
                'label' => 'Nadi (HR)',
                'tipe' => 'angka',
                'satuan' => 'x/menit',
                'min' => 20,
                'max' => 300,
                'step' => 1,
                'wajib' => true
            ],
            'tds' => $isian_tds,
            'tdd' => $isian_tdd
        ]
    ],
    15 => [
        'kode' => 'bsa',
        'modul' => 'neonatal',
        'judul' => 'Body Surface Area (BSA) & BBI',
        'deskripsi' => 'TB cm, BB kg, usia/jenis kelamin → BSA Mosteller m² & berat badan ideal',
        'rumus' => 'BSA = √(TB × BB ÷ 3600). BBI bayi < 1 tahun = (bulan + 9) ÷ 2; 1–6 tahun = 2 × tahun + 8; '
            . '7–12 tahun = (7 × tahun − 5) ÷ 2; > 12 tahun memakai Broca: (TB − 100) dikurangi 10%.',
        'catatan' => 'Pengurangan 10% Broca tidak dipakai pada laki-laki dengan TB < 160 cm dan perempuan dengan TB < 150 cm.',
        'isian' => [
            'tb' => [
                'label' => 'Tinggi / panjang badan',
                'tipe' => 'angka',
                'satuan' => 'cm',
                'min' => 25,
                'max' => 220,
                'step' => 'any',
                'wajib' => true
            ],
            'bb' => $isian_bb,
            'usia' => [
                'label' => 'Usia',
                'tipe' => 'angka',
                'min' => 0,
                'max' => 120,
                'step' => 1,
                'wajib' => true
            ],
            'satuan_usia' => [
                'label' => 'Satuan usia',
                'tipe' => 'pilihan',
                'wajib' => true,
                'bawaan' => 'tahun',
                'pilihan' => [
                    'tahun' => 'Tahun',
                    'bulan' => 'Bulan'
                ]
            ],
            'kelamin' => [
                'label' => 'Jenis kelamin',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    'L' => 'Laki-laki',
                    'P' => 'Perempuan'
                ]
            ]
        ]
    ],
    16 => [
        'kode' => 'apgar',
        'modul' => 'neonatal',
        'judul' => 'Skor APGAR Bayi Baru Lahir',
        'deskripsi' => '5 komponen 0–2 untuk menit ke-1 & ke-5 → total 0–10 & interpretasi asfiksia',
        'rumus' => 'Jumlah Appearance, Pulse, Grimace, Activity, dan Respiration (masing-masing 0–2). '
            . '0–3 asfiksia berat; 4–6 asfiksia sedang; 7–10 normal.',
        'catatan' => 'Jangan menunda resusitasi untuk menghitung APGAR. Bila menit ke-5 < 7, ulangi tiap 5 menit sampai menit ke-20.'
    ],
    17 => [
        'kode' => 'persalinan',
        'modul' => 'neonatal',
        'judul' => 'Presentasi Janin (PAP 5/5) & Kala',
        'deskripsi' => 'Penurunan kepala 5/5 s.d. 0/5, pembukaan cm → fase persalinan & evaluasi kemajuan',
        'rumus' => 'Fase laten < 4 cm; fase aktif 4–9 cm; kala II = 10 cm. Kemajuan fase aktif diharapkan ≥ 1 cm/jam. '
            . 'Kepala masuk panggul bila teraba ≤ 2/5. Kala II lama: primigravida > 2 jam, multigravida > 1 jam.',
        'catatan' => 'Untuk presentasi kepala. Keputusan tetap memakai partograf lengkap: kontraksi, DJJ, ketuban, dan kondisi ibu.',
        'isian' => [
            'perlimaan' => [
                'label' => 'Penurunan kepala (perlimaan)',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    5 => '5/5 — Seluruh kepala di atas PAP',
                    4 => '4/5 — Sebagian kecil masuk PAP',
                    3 => '3/5 — Sebagian masuk rongga panggul',
                    2 => '2/5 — Bagian terbesar sudah masuk panggul',
                    1 => '1/5 — Kepala di rongga panggul',
                    0 => '0/5 — Kepala tidak teraba dari luar'
                ]
            ],
            'pembukaan' => [
                'label' => 'Pembukaan sekarang',
                'tipe' => 'angka',
                'satuan' => 'cm',
                'min' => 0,
                'max' => 10,
                'step' => 1,
                'wajib' => true
            ],
            'pembukaan_awal' => [
                'label' => 'Pembukaan pemeriksaan sebelumnya',
                'tipe' => 'angka',
                'satuan' => 'cm',
                'min' => 0,
                'max' => 10,
                'step' => 1,
                'wajib' => false
            ],
            'selang' => [
                'label' => 'Selang waktu antarpemeriksaan',
                'tipe' => 'angka',
                'satuan' => 'jam',
                'min' => 0.25,
                'max' => 48,
                'step' => 'any',
                'wajib' => false
            ],
            'paritas' => [
                'label' => 'Paritas',
                'tipe' => 'pilihan',
                'wajib' => true,
                'tampil_bila' => ['pembukaan', '10'],
                'pilihan' => [
                    'primi' => 'Primigravida',
                    'multi' => 'Multigravida'
                ]
            ],
            'lama_kala2' => [
                'label' => 'Lama sejak pembukaan lengkap',
                'tipe' => 'angka',
                'satuan' => 'menit',
                'min' => 0,
                'max' => 1440,
                'step' => 1,
                'wajib' => true,
                'tampil_bila' => ['pembukaan', '10']
            ]
        ]
    ],
    18 => [
        'kode' => 'konversi',
        'modul' => 'neonatal',
        'judul' => 'Konversi Satuan Klinis Cepat',
        'deskripsi' => 'Konversi kg ↔ g ↔ mg ↔ mcg, L ↔ mL, jam ↔ menit ↔ detik',
        'rumus' => '1 kg = 1.000 g; 1 g = 1.000 mg; 1 mg = 1.000 mcg; 1 L = 1.000 mL; 1 jam = 60 menit = 3.600 detik.',
        'isian' => [
            'nilai' => [
                'label' => 'Nilai',
                'tipe' => 'angka',
                'min' => 0,
                'max' => 1000000000,
                'step' => 'any',
                'wajib' => true
            ],
            'satuan' => [
                'label' => 'Satuan asal',
                'tipe' => 'pilihan',
                'wajib' => true,
                'pilihan' => [
                    'kg' => 'Kilogram (kg)',
                    'g' => 'Gram (g)',
                    'mg' => 'Miligram (mg)',
                    'mcg' => 'Mikrogram (mcg)',
                    'L' => 'Liter (L)',
                    'mL' => 'Mililiter (mL)',
                    'jam' => 'Jam',
                    'menit' => 'Menit',
                    'detik' => 'Detik'
                ]
            ]
        ]
    ]
];
