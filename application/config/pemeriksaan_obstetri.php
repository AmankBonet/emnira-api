<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Anamnesis keluhan & his, pemeriksaan Leopold, dan Vaginal Toucher (VT).
 * Satu-satunya sumber daftar isian: dipakai untuk render form, validasi server, dan ringkasan.
 * Kunci pilihan harus sama dengan enum di database/pemeriksaan_obstetri.sql.
 * Interpretasi otomatis his belum dibuat; menunggu daftar lengkap dari tim klinis.
 *
 * Struktur per field:
 *   tipe 'pilihan' : 'pilihan' => [kunci => label]
 *   tipe 'angka'   : 'min', 'max', 'step', 'satuan' (step >= 1 berarti bilangan bulat)
 *   tipe 'teks'    : 'maks' (jumlah karakter)
 *   tipe 'waktu'   : tanggal dan jam, tidak boleh melewati waktu pemeriksaan
 *   'tampil_bila'  : [field_acuan => [nilai, ...]] — field hanya berlaku bila acuan bernilai salah satunya;
 *                    di luar itu nilainya dikosongkan server.
 *   'wajib_bila_tampil' : true bila field wajib diisi saat kondisi tampil_bila terpenuhi.
 *
 * PERLU VALIDASI KLINIS — pilihan berikut ditambahkan karena spesifikasi hanya memberi satu nilai:
 *   - Dinding vagina "Teraba massa / kelainan" (spesifikasi hanya "Licin")
 *   - Bau cairan ketuban dipisah dari warna (spesifikasi: "..., tidak berbau")
 */
$config['pemeriksaan_obstetri'] = [
    'anamnesis' => [
        'judul' => 'Anamnesis keluhan & his',
        'kelompok' => [
            'Keluhan' => [
                'keluhan_utama' => [
                    'label' => 'Keluhan',
                    'tipe' => 'teks',
                    'maks' => 500
                ],
                'keluhan_sejak' => [
                    'label' => 'Sejak (tanggal / jam)',
                    'tipe' => 'waktu'
                ]
            ],
            'Kenceng-kenceng / his' => [
                'his_status' => [
                    'label' => 'Kenceng-kenceng / mules',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'tidak_ada' => 'Tidak ada',
                        'jarang' => 'Ada, jarang',
                        'teratur' => 'Ada, teratur makin sering',
                        'berkurang' => 'Ada, berkurang'
                    ]
                ],
                'his_frekuensi' => [
                    'label' => 'Frekuensi his',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        '1' => '1 kali / 10 menit',
                        '2' => '2 kali / 10 menit',
                        '3' => '3 kali / 10 menit',
                        '4' => '4 kali / 10 menit',
                        '5' => '5 kali / 10 menit',
                        'gt_5' => '> 5 kali / 10 menit'
                    ],
                    'tampil_bila' => ['his_status' => ['jarang', 'teratur', 'berkurang']]
                ],
                'his_frekuensi_jumlah' => [
                    'label' => 'Jumlah his (bila > 5 kali)',
                    'tipe' => 'angka',
                    'min' => 6,
                    'max' => 20,
                    'step' => 1,
                    'satuan' => 'kali / 10 menit',
                    'tampil_bila' => [
                        'his_status' => ['jarang', 'teratur', 'berkurang'],
                        'his_frekuensi' => ['gt_5']
                    ]
                ],
                'his_durasi' => [
                    'label' => 'Lamanya his (durasi kontraksi)',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'lt_20' => '< 20 detik',
                        '20_40' => '20–40 detik',
                        'gt_40' => '> 40 detik'
                    ],
                    'tampil_bila' => ['his_status' => ['jarang', 'teratur', 'berkurang']]
                ],
                'his_intensitas' => [
                    'label' => 'Intensitas his',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'lemah' => 'Lemah',
                        'sedang' => 'Sedang',
                        'kuat' => 'Kuat'
                    ],
                    'tampil_bila' => ['his_status' => ['jarang', 'teratur', 'berkurang']]
                ]
            ]
        ]
    ],

    'leopold' => [
        'judul' => 'Pemeriksaan Leopold',
        'kelompok' => [
            'Leopold I' => [
                'leopold1_fundus' => [
                    'label' => 'Bagian janin di fundus',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'bokong' => 'Bulat, lunak, tidak melenting — kesan bokong',
                        'kepala' => 'Bulat, keras, melenting — kesan kepala'
                    ]
                ]
            ],
            'Leopold II' => [
                'leopold2_kanan' => [
                    'label' => 'Sisi kanan perut ibu',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'punggung' => 'Tahanan memanjang, keras seperti papan — punggung kanan (PUKA)',
                        'ekstremitas' => 'Bagian-bagian kecil janin (ekstremitas)'
                    ]
                ],
                'leopold2_kiri' => [
                    'label' => 'Sisi kiri perut ibu',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'ekstremitas' => 'Bagian-bagian kecil janin (ekstremitas)',
                        'punggung' => 'Tahanan memanjang, keras seperti papan — punggung kiri (PUKI)'
                    ]
                ]
            ],
            'Leopold III' => [
                'leopold3_terbawah' => [
                    'label' => 'Bagian terbawah janin',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'kepala' => 'Bulat, keras, melenting — kesan kepala',
                        'bokong' => 'Kesan bokong'
                    ]
                ],
                'leopold3_mobilitas' => [
                    'label' => 'Mobilitas (goyangan)',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'goyang' => 'Masih dapat digoyangkan (belum masuk PAP)',
                        'tidak_goyang' => 'Tidak dapat digoyangkan (sudah masuk PAP)'
                    ]
                ]
            ],
            'Leopold IV' => [
                'leopold4_tangan' => [
                    'label' => 'Posisi tangan pemeriksa',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'konvergen' => 'Konvergen — kepala belum masuk PAP',
                        'sejajar' => 'Sejajar — sebagian kepala sudah masuk PAP',
                        'divergen' => 'Divergen — kepala sudah masuk PAP'
                    ]
                ],
                'leopold4_perlimaan' => [
                    'label' => 'Penurunan kepala (perlimaan)',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        '5' => '5/5 teraba di atas simfisis',
                        '4' => '4/5 teraba di atas simfisis',
                        '3' => '3/5 teraba di atas simfisis',
                        '2' => '2/5 teraba di atas simfisis',
                        '1' => '1/5 teraba di atas simfisis',
                        '0' => '0/5 (tidak teraba)'
                    ]
                ]
            ]
        ]
    ],

    'vt' => [
        'judul' => 'Vaginal toucher (VT)',
        'kelompok' => [
            'Indikasi' => [
                'vt_indikasi' => [
                    'label' => 'Indikasi VT',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'kemajuan_persalinan' => 'Evaluasi kemajuan persalinan',
                        'ketuban_pecah' => 'Ketuban pecah',
                        'masuk_vk' => 'Masuk kamar bersalin',
                        'penegakan_diagnosa' => 'Penegakan diagnosa'
                    ]
                ]
            ],
            '1. Vulva dan vagina' => [
                'vt_vulva' => [
                    'label' => 'Keadaan vulva / perineum',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'tenang' => 'Tenang / tidak ada kelainan',
                        'edema' => 'Edema',
                        'varises' => 'Varises',
                        'jaringan_parut' => 'Jaringan parut'
                    ]
                ],
                'vt_pengeluaran' => [
                    'label' => 'Pengeluaran pervaginam',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'lendir_darah' => 'Lendir darah (bloody show)',
                        'ketuban' => 'Cairan ketuban',
                        'perdarahan' => 'Perdarahan',
                        'tidak_ada' => 'Tidak ada'
                    ]
                ],
                'vt_dinding_vagina' => [
                    'label' => 'Dinding vagina',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'licin' => 'Licin / tidak teraba massa atau kelainan',
                        'kelainan' => 'Teraba massa / kelainan'
                    ]
                ]
            ],
            '2. Portio dan serviks' => [
                'vt_portio_posisi' => [
                    'label' => 'Posisi portio',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'anterior' => 'Anterior',
                        'tengah' => 'Tengah (midposition)',
                        'posterior' => 'Posterior'
                    ]
                ],
                'vt_konsistensi' => [
                    'label' => 'Konsistensi serviks',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'lunak' => 'Lunak',
                        'sedang' => 'Sedang',
                        'kaku' => 'Kaku'
                    ]
                ],
                'vt_penipisan_persen' => [
                    'label' => 'Penipisan (effacement)',
                    'tipe' => 'angka',
                    'min' => 0,
                    'max' => 100,
                    'step' => 1,
                    'satuan' => '%'
                ],
                'vt_pembukaan_cm' => [
                    'label' => 'Pembukaan (dilatasi)',
                    'tipe' => 'angka',
                    'min' => 0,
                    'max' => 10,
                    'step' => 1,
                    'satuan' => 'cm'
                ]
            ],
            '3. Selaput ketuban' => [
                'vt_ketuban_status' => [
                    'label' => 'Status selaput ketuban',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'utuh' => 'Utuh (U)',
                        'pecah_spontan' => 'Pecah spontan (P)',
                        'amniotomi' => 'Amniotomi'
                    ]
                ],
                'vt_ketuban_warna' => [
                    'label' => 'Warna cairan ketuban',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'jernih' => 'Jernih (J)',
                        'mekonium' => 'Mekonium (M)',
                        'darah' => 'Bercampur darah (D)'
                    ],
                    'tampil_bila' => ['vt_ketuban_status' => ['pecah_spontan', 'amniotomi']],
                    'wajib_bila_tampil' => true
                ],
                'vt_ketuban_bau' => [
                    'label' => 'Bau cairan ketuban',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'tidak_berbau' => 'Tidak berbau',
                        'berbau' => 'Berbau'
                    ],
                    'tampil_bila' => ['vt_ketuban_status' => ['pecah_spontan', 'amniotomi']]
                ]
            ],
            '4. Presentasi dan penurunan janin' => [
                'vt_presentasi' => [
                    'label' => 'Presentasi / bagian terbawah',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'kepala' => 'Kepala',
                        'bokong' => 'Bokong',
                        'bagian_kecil' => 'Bagian kecil',
                        'tidak_teraba' => 'Tidak teraba'
                    ]
                ],
                'vt_denominator' => [
                    'label' => 'Penunjuk (denominator)',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'uuk' => 'UUK',
                        'uub' => 'UUB',
                        'sakrum' => 'Sakrum',
                        'bahu' => 'Bahu',
                        'bagian_kecil' => 'Bagian kecil janin',
                        'tidak_teraba' => 'Tidak teraba'
                    ]
                ],
                'vt_hodge' => [
                    'label' => 'Penurunan kepala (Hodge)',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        '1' => 'Hodge I',
                        '2' => 'Hodge II',
                        '3' => 'Hodge III',
                        '4' => 'Hodge IV'
                    ]
                ],
                'vt_molase' => [
                    'label' => 'Penyusupan (molase)',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        '0' => '0 — tulang terpisah',
                        '1' => '1 — saling bersentuhan',
                        '2' => '2 — tumpang tindih, bisa dipisah',
                        '3' => '3 — tumpang tindih, tidak bisa dipisah'
                    ]
                ],
                'vt_menumbung' => [
                    'label' => 'Bagian menumbung',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'tidak_ada' => 'Tidak ada',
                        'tali_pusat' => 'Teraba tali pusat',
                        'bagian_kecil' => 'Teraba bagian kecil janin'
                    ]
                ]
            ],
            '5. Evaluasi panggul dalam (pelvimetri klinis)' => [
                'pel_promontorium' => [
                    'label' => 'Promontorium',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'tidak_teraba' => 'Tidak teraba',
                        'teraba' => 'Teraba'
                    ]
                ],
                'pel_konjugata_diagonalis_cm' => [
                    'label' => 'Konjugata diagonalis',
                    'tipe' => 'angka',
                    'min' => 5,
                    'max' => 15,
                    'step' => 0.1,
                    'satuan' => 'cm',
                    'tampil_bila' => ['pel_promontorium' => ['teraba']],
                    'wajib_bila_tampil' => true
                ],
                'pel_linea_inominata' => [
                    'label' => 'Linea inominata',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'kurang_setengah' => 'Teraba < 1/2 bagian',
                        'lebih_setengah' => 'Teraba > 1/2 bagian',
                        'kurang_dua_pertiga' => 'Teraba < 2/3 bagian',
                        'lebih_dua_pertiga' => 'Teraba > 2/3 bagian'
                    ]
                ],
                'pel_spina_ischiadica' => [
                    'label' => 'Spina ischiadica',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'tumpul' => 'Tumpul',
                        'menonjol' => 'Menonjol'
                    ]
                ],
                'pel_sakrum' => [
                    'label' => 'Kelengkungan sakrum',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'cekung' => 'Cukup cekung',
                        'datar' => 'Datar'
                    ]
                ],
                'pel_arcus_pubis' => [
                    'label' => 'Arcus pubis',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'lebih_90' => '> 90°',
                        'kurang_90' => '< 90°'
                    ]
                ],
                'pel_kesan' => [
                    'label' => 'Kesan panggul',
                    'tipe' => 'pilihan',
                    'pilihan' => [
                        'luas' => 'Luas',
                        'cukup' => 'Cukup',
                        'sempit_relatif' => 'Sempit relatif'
                    ]
                ]
            ]
        ]
    ]
];
