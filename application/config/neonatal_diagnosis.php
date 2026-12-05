<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Checklist penyulit kehamilan & persalinan, klasifikasi lahir, dan diagnosis rujukan (ICD-10) bayi.
 * Dipakai application/models/web/Neonatus_diagnosis_model.php.
 *
 * Kunci penyulit harus sama dengan nilai SET di database/neonatal_diagnosis.sql.
 * DRAF: daftar ICD-10 disusun dari diagnosis rujukan neonatal yang umum (ICD-10 WHO versi 2010,
 * yang dipakai INA-CBG) dan WAJIB divalidasi tim klinis/Sp.A serta petugas rekam medis (koder).
 */
$config['neonatal_diagnosis'] = [
    // Lima kategori checklist; kunci = akhiran kolom penyulit_<kunci>.
    // 'tunggal' = pilihan "tidak ada / normal" yang meniadakan pilihan lain di kategorinya.
    'penyulit' => [
        'ketuban' => [
            'label' => 'Faktor ketuban & infeksi maternal',
            'tunggal' => 'tidak_ada',
            'opsi' => [
                'tidak_ada' => 'Tidak ada penyulit infeksi / ketuban',
                'kpd_kurang_18' => 'KPD (ketuban pecah dini) < 18 jam',
                'kpd_18' => 'KPD ≥ 18 jam (risiko tinggi sepsis)',
                'mekonium' => 'Ketuban bercampur mekonium',
                'keruh' => 'Ketuban keruh / berbau busuk',
                'ibu_demam' => 'Ibu demam (> 38°C) / suspek korioamnionitis',
                'infeksi_ibu' => 'Riwayat infeksi ibu (ISK, HIV, sifilis, HBsAg+)'
            ]
        ],
        'kemajuan' => [
            'label' => 'Kemajuan & mekanisme persalinan',
            'tunggal' => 'normal',
            'opsi' => [
                'normal' => 'Persalinan normal tanpa hambatan',
                'kala1_lama' => 'Kala I memanjang',
                'kala2_lama' => 'Kala II memanjang / partus macet',
                'malpresentasi' => 'Malpresentasi: sungsang / lintang / muka / dahi',
                'distosia_bahu' => 'Distosia bahu',
                'tindakan' => 'Persalinan dengan tindakan (vakum / forseps / SC)'
            ]
        ],
        'tali_pusat' => [
            'label' => 'Tali pusat & plasenta',
            'tunggal' => 'tidak_ada',
            'opsi' => [
                'tidak_ada' => 'Tidak ada kelainan tali pusat / plasenta',
                'prolaps' => 'Prolaps tali pusat (tali pusat menumbung)',
                'lilitan' => 'Lilitan tali pusat',
                'solusio' => 'Solusio plasenta',
                'plasenta_previa' => 'Plasenta previa / perdarahan masif',
                'oligo_poli' => 'Oligohidramnion / polihidramnion'
            ]
        ],
        'janin' => [
            'label' => 'Kondisi janin & kehamilan',
            'tunggal' => 'normal',
            'opsi' => [
                'normal' => 'Janin tunggal cukup bulan tanpa gawat janin',
                'gawat_janin' => 'Gawat janin (fetal distress)',
                'prematur' => 'Prematuritas (< 37 minggu)',
                'postmatur' => 'Postmatur (> 42 minggu)',
                'ganda' => 'Kehamilan ganda',
                'kongenital' => 'Kelainan kongenital'
            ]
        ],
        'ibu' => [
            'label' => 'Kondisi medis ibu',
            'tunggal' => 'sehat',
            'opsi' => [
                'sehat' => 'Ibu sehat tanpa komorbid',
                'hipertensi' => 'Hipertensi dalam kehamilan',
                'peb' => 'Preeklamsia berat (PEB)',
                'eklamsia' => 'Eklamsia',
                'dm' => 'Diabetes melitus',
                'anemia' => 'Anemia berat ibu (Hb < 8 g/dL)',
                'syok' => 'Syok pada ibu',
                'hbsag' => 'HBsAg reaktif (hepatitis B)',
                'hiv' => 'HIV reaktif',
                'sifilis' => 'Sifilis reaktif (TPHA / RPR +)',
                'tb' => 'Tuberkulosis (TB) aktif pada ibu',
                'sedasi' => 'Pemberian sedasi / narkotika ibu (< 4 jam sebelum lahir)',
                'mgso4' => 'Pemberian MgSO₄ pada ibu',
                'kortikosteroid' => 'Pemberian kortikosteroid antenatal (deksametason)',
                'jantung' => 'Penyakit jantung pada ibu',
                'tiroid' => 'Penyakit tiroid (hipertiroid / hipotiroid) pada ibu',
                'lainnya' => 'Lainnya'
            ]
        ]
    ],

    // Isian pelengkap: [kategori, opsi pemicu, label, panjang maksimal / batas angka].
    'pelengkap' => [
        'lilitan_kali' => [
            'kategori' => 'tali_pusat',
            'opsi' => 'lilitan',
            'label' => 'Jumlah lilitan tali pusat',
            'min' => 1,
            'max' => 10
        ],
        'kongenital_teks' => [
            'kategori' => 'janin',
            'opsi' => 'kongenital',
            'label' => 'Kelainan kongenital',
            'maks' => 255
        ],
        'ibu_lain_teks' => [
            'kategori' => 'ibu',
            'opsi' => 'lainnya',
            'label' => 'Kondisi medis ibu lainnya',
            'maks' => 255
        ]
    ],

    // Klasifikasi lahir. Kategori berat dan masa gestasi disarankan otomatis dari tab persalinan
    // (dicek berurutan, ambil yang pertama cocok); kesesuaian masa kehamilan dinilai dengan kurva pertumbuhan.
    'klasifikasi' => [
        'klasifikasi_bb' => [
            'label' => 'Kategori berat lahir',
            'sumber' => 'bb_gram',
            'opsi' => [
                'BBLASR' => ['label' => 'BBLASR — amat sangat rendah (< 1.000 g)', 'kurang_dari' => 1000],
                'BBLSR' => ['label' => 'BBLSR — sangat rendah (1.000–1.499 g)', 'kurang_dari' => 1500],
                'BBLR' => ['label' => 'BBLR — rendah (1.500–2.499 g)', 'kurang_dari' => 2500],
                'BBLC' => ['label' => 'BBLC — cukup (2.500–3.999 g)', 'kurang_dari' => 4000],
                'BBLL' => ['label' => 'BBLL — lebih (≥ 4.000 g)', 'kurang_dari' => null]
            ]
        ],
        'klasifikasi_gestasi' => [
            'label' => 'Masa gestasi',
            'sumber' => 'usia_gestasi_minggu',
            'opsi' => [
                'KB' => ['label' => 'KB — kurang bulan (< 37 minggu)', 'kurang_dari' => 37],
                'CB' => ['label' => 'CB — cukup bulan (37–41 minggu)', 'kurang_dari' => 42],
                'LB' => ['label' => 'LB — lebih bulan (≥ 42 minggu)', 'kurang_dari' => null]
            ]
        ],
        'klasifikasi_smk' => [
            'label' => 'Kesesuaian masa kehamilan',
            'sumber' => null,
            'opsi' => [
                'KMK' => ['label' => 'KMK — kecil masa kehamilan (< persentil 10)'],
                'SMK' => ['label' => 'SMK — sesuai masa kehamilan (persentil 10–90)'],
                'BMK' => ['label' => 'BMK — besar masa kehamilan (> persentil 90)']
            ]
        ]
    ],

    'diagnosis_penyerta_maks' => 3,

    // DRAF daftar diagnosis rujukan neonatal, dikelompokkan untuk pilihan.
    'icd10' => [
        'Gangguan napas' => [
            'P22.0' => 'Sindrom gawat napas neonatus / RDS (penyakit membran hialin)',
            'P22.1' => 'Takipnea transien pada bayi baru lahir (TTN)',
            'P22.9' => 'Distres napas neonatus, tidak spesifik',
            'P24.0' => 'Aspirasi mekonium neonatus (SAM)',
            'P23.9' => 'Pneumonia kongenital, tidak spesifik',
            'P25.1' => 'Pneumotoraks perinatal',
            'P28.4' => 'Apnea pada bayi baru lahir (termasuk apnea prematuritas)',
            'P29.3' => 'Hipertensi pulmonal persisten (PPHN)'
        ],
        'Asfiksia' => [
            'P21.0' => 'Asfiksia lahir berat',
            'P21.1' => 'Asfiksia lahir ringan–sedang'
        ],
        'Berat lahir & masa gestasi' => [
            'P07.0' => 'Berat lahir amat sangat rendah (< 1.000 g)',
            'P07.1' => 'Berat lahir rendah lainnya (1.000–2.499 g)',
            'P07.2' => 'Imaturitas ekstrem (< 28 minggu)',
            'P07.3' => 'Bayi prematur lainnya (28–36 minggu)',
            'P05.1' => 'Kecil masa kehamilan (KMK)',
            'P08.0' => 'Bayi besar luar biasa (≥ 4.500 g)',
            'P08.1' => 'Bayi besar lainnya untuk masa kehamilan (BMK)',
            'P08.2' => 'Bayi lewat bulan (≥ 42 minggu), tidak besar'
        ],
        'Infeksi' => [
            'P36.9' => 'Sepsis bakterial neonatus, tidak spesifik',
            'P38' => 'Omfalitis neonatus',
            'P39.1' => 'Konjungtivitis dan dakriosistitis neonatus',
            'R57.2' => 'Syok septik',
            'A50.9' => 'Sifilis kongenital, tidak spesifik'
        ],
        'Metabolik & suhu' => [
            'P70.4' => 'Hipoglikemia neonatus',
            'P70.1' => 'Sindrom bayi dari ibu diabetes',
            'P80.9' => 'Hipotermia neonatus, tidak spesifik',
            'P81.9' => 'Gangguan regulasi suhu neonatus (hipertermia), tidak spesifik'
        ],
        'Ikterus & hematologi' => [
            'P59.9' => 'Ikterus neonatorum, tidak spesifik',
            'P59.0' => 'Ikterus neonatus terkait kelahiran prematur',
            'P57.9' => 'Kernikterus, tidak spesifik',
            'P55.1' => 'Inkompatibilitas ABO pada janin dan bayi baru lahir',
            'P53' => 'Penyakit perdarahan pada bayi baru lahir (defisiensi vitamin K)'
        ],
        'Neurologis & trauma lahir' => [
            'P90' => 'Kejang pada bayi baru lahir',
            'P91.6' => 'Ensefalopati hipoksik-iskemik (HIE) bayi baru lahir',
            'P52.9' => 'Perdarahan intrakranial nontraumatik neonatus, tidak spesifik',
            'P15.9' => 'Trauma lahir, tidak spesifik'
        ],
        'Saluran cerna & minum' => [
            'P77' => 'Enterokolitis nekrotikans (NEC)',
            'P92.9' => 'Masalah pemberian minum pada bayi baru lahir, tidak spesifik'
        ],
        'Kelainan kongenital' => [
            'Q24.9' => 'Penyakit jantung bawaan, tidak spesifik',
            'Q39.1' => 'Atresia esofagus dengan fistula trakeoesofagus',
            'Q42.3' => 'Atresia ani tanpa fistula',
            'Q79.0' => 'Hernia diafragmatika kongenital',
            'Q79.2' => 'Omfalokel',
            'Q79.3' => 'Gastroskisis',
            'Q05.9' => 'Spina bifida, tidak spesifik',
            'Q03.9' => 'Hidrosefalus kongenital, tidak spesifik',
            'Q37.9' => 'Celah langit-langit dengan celah bibir, tidak spesifik',
            'Q90.9' => 'Sindrom Down, tidak spesifik',
            'Q89.9' => 'Kelainan kongenital lain, tidak spesifik'
        ],
        'Faktor ibu & kehamilan (penyerta)' => [
            'P01.1' => 'Janin / bayi terpengaruh ketuban pecah dini',
            'P02.7' => 'Janin / bayi terpengaruh korioamnionitis',
            'P01.5' => 'Janin / bayi terpengaruh kehamilan ganda',
            'Z20.6' => 'Kontak dan paparan HIV (bayi dari ibu HIV)',
            'Z20.5' => 'Kontak dan paparan hepatitis virus (bayi dari ibu HBsAg+)'
        ]
    ]
];
