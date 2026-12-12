<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Aturan MEOWS (Modified Early Obstetric Warning Score).
 * Satu-satunya sumber ambang batas: dipakai server saat menyimpan dan dikirim ke browser
 * untuk perhitungan realtime. Naikkan 'versi' setiap kali ambang batas diubah.
 *
 * Sumber: Formulir Master Penilaian MEOWS FKTP Dinkes Banyumas (versi final 2026-11).
 * Formulir, aplikasi, dan PDF harus memakai tabel yang sama; jangan ubah satu sisi saja.
 *
 * Catatan penyesuaian:
 *   - Urin merah ditulis "<= 10 mL/jam"; dipakai < 11 agar nilai 10,1–10,9 tidak jatuh di celah.
 *   - Proteinuria >= +2 bernilai kuning (2) dan baru merah (3) bila disertai TD >= 140/90
 *     (lihat 'naik_bila_td'); proteinuria saja tidak dianggap tanda bahaya.
 *
 * Rentang min/max bersifat inklusif; null berarti tidak dibatasi.
 */
$config['meows'] = [
    'versi' => 'meows-fktp-2026.11',

    'parameter' => [
        'rr_per_menit' => [
            'label' => 'Laju respirasi (RR)',
            'satuan' => 'x/menit',
            'tipe' => 'angka',
            'min' => 0,
            'max' => 80,
            'step' => 1,
            'wajib' => true,
            'rentang' => [
                ['min' => null, 'max' => 9, 'zona' => 'merah', 'skor' => 3],
                ['min' => 10, 'max' => 11, 'zona' => 'kuning', 'skor' => 1],
                ['min' => 12, 'max' => 20, 'zona' => 'normal', 'skor' => 0],
                ['min' => 21, 'max' => 24, 'zona' => 'kuning', 'skor' => 1],
                ['min' => 25, 'max' => 29, 'zona' => 'kuning', 'skor' => 2],
                ['min' => 30, 'max' => null, 'zona' => 'merah', 'skor' => 3]
            ]
        ],
        'spo2_persen' => [
            'label' => 'Saturasi oksigen (SpO2)',
            'satuan' => '%',
            'tipe' => 'angka',
            'min' => 0,
            'max' => 100,
            'step' => 1,
            'wajib' => true,
            'rentang' => [
                ['min' => null, 'max' => 91, 'zona' => 'merah', 'skor' => 3],
                ['min' => 92, 'max' => 95, 'zona' => 'kuning', 'skor' => 2],
                ['min' => 96, 'max' => null, 'zona' => 'normal', 'skor' => 0]
            ]
        ],
        // Ibu yang butuh terapi O2 dinilai kuning walau SpO2 tampak normal.
        'suplemen_o2' => [
            'label' => 'Suplemen oksigen',
            'satuan' => 'Terapi O2',
            'tipe' => 'pilihan',
            'wajib' => true,
            'pilihan' => [
                'tidak' => ['label' => 'Tidak (udara ruangan)', 'zona' => 'normal', 'skor' => 0],
                'ya' => ['label' => 'Ya (terapi O2)', 'zona' => 'kuning', 'skor' => 2]
            ]
        ],
        'suhu_celsius' => [
            'label' => 'Suhu tubuh',
            'satuan' => '°C',
            'tipe' => 'angka',
            'min' => 25,
            'max' => 45,
            'step' => 0.1,
            'wajib' => true,
            'rentang' => [
                ['min' => null, 'max' => 34.9, 'zona' => 'merah', 'skor' => 3],
                ['min' => 35.0, 'max' => 35.9, 'zona' => 'kuning', 'skor' => 1],
                ['min' => 36.0, 'max' => 37.4, 'zona' => 'normal', 'skor' => 0],
                ['min' => 37.5, 'max' => 37.9, 'zona' => 'kuning', 'skor' => 1],
                ['min' => 38.0, 'max' => 38.9, 'zona' => 'kuning', 'skor' => 2],
                ['min' => 39.0, 'max' => null, 'zona' => 'merah', 'skor' => 3]
            ]
        ],
        'td_sistolik_mmhg' => [
            'label' => 'Tekanan darah sistolik (TDS)',
            'satuan' => 'mmHg',
            'tipe' => 'angka',
            'min' => 30,
            'max' => 300,
            'step' => 1,
            'wajib' => true,
            'rentang' => [
                ['min' => null, 'max' => 69, 'zona' => 'merah', 'skor' => 3],
                ['min' => 70, 'max' => 79, 'zona' => 'kuning', 'skor' => 2],
                ['min' => 80, 'max' => 89, 'zona' => 'kuning', 'skor' => 1],
                ['min' => 90, 'max' => 139, 'zona' => 'normal', 'skor' => 0],
                ['min' => 140, 'max' => 149, 'zona' => 'kuning', 'skor' => 1],
                ['min' => 150, 'max' => 159, 'zona' => 'kuning', 'skor' => 2],
                ['min' => 160, 'max' => null, 'zona' => 'merah', 'skor' => 3]
            ]
        ],
        'td_diastolik_mmhg' => [
            'label' => 'Tekanan darah diastolik (TDD)',
            'satuan' => 'mmHg',
            'tipe' => 'angka',
            'min' => 10,
            'max' => 200,
            'step' => 1,
            'wajib' => true,
            'rentang' => [
                ['min' => null, 'max' => 49, 'zona' => 'merah', 'skor' => 3],
                ['min' => 50, 'max' => 89, 'zona' => 'normal', 'skor' => 0],
                ['min' => 90, 'max' => 99, 'zona' => 'kuning', 'skor' => 1],
                ['min' => 100, 'max' => 109, 'zona' => 'kuning', 'skor' => 2],
                ['min' => 110, 'max' => null, 'zona' => 'merah', 'skor' => 3]
            ]
        ],
        'nadi_per_menit' => [
            'label' => 'Frekuensi nadi (HR)',
            'satuan' => 'bpm',
            'tipe' => 'angka',
            'min' => 0,
            'max' => 300,
            'step' => 1,
            'wajib' => true,
            'rentang' => [
                ['min' => null, 'max' => 39, 'zona' => 'merah', 'skor' => 3],
                ['min' => 40, 'max' => 49, 'zona' => 'kuning', 'skor' => 2],
                ['min' => 50, 'max' => 99, 'zona' => 'normal', 'skor' => 0],
                ['min' => 100, 'max' => 109, 'zona' => 'kuning', 'skor' => 1],
                ['min' => 110, 'max' => 129, 'zona' => 'kuning', 'skor' => 2],
                ['min' => 130, 'max' => null, 'zona' => 'merah', 'skor' => 3]
            ]
        ],
        'avpu' => [
            'label' => 'Tingkat kesadaran (AVPU)',
            'satuan' => 'AVPU',
            'tipe' => 'pilihan',
            'wajib' => true,
            'pilihan' => [
                'A' => ['label' => 'Alert (A)', 'zona' => 'normal', 'skor' => 0],
                'V' => ['label' => 'Verbal (V)', 'zona' => 'kuning', 'skor' => 2],
                'P' => ['label' => 'Pain (P)', 'zona' => 'merah', 'skor' => 3],
                'U' => ['label' => 'Unresponsive (U)', 'zona' => 'merah', 'skor' => 3]
            ]
        ],
        'urin_ml_jam' => [
            'label' => 'Produksi urin',
            'satuan' => 'mL/jam',
            'tipe' => 'angka',
            'min' => 0,
            'max' => 2000,
            'step' => 0.1,
            'wajib' => false,
            'rentang' => [
                ['min' => null, 'max' => 10.9, 'zona' => 'merah', 'skor' => 3],
                ['min' => 11, 'max' => 30, 'zona' => 'kuning', 'skor' => 2],
                ['min' => 30.1, 'max' => null, 'zona' => 'normal', 'skor' => 0]
            ]
        ],
        'perdarahan' => [
            'label' => 'Lochia / perdarahan pervaginam',
            'satuan' => 'Kategori',
            'tipe' => 'pilihan',
            'wajib' => false,
            'pilihan' => [
                'minimal' => ['label' => 'Normal / minimal', 'zona' => 'normal', 'skor' => 0],
                'sedang' => ['label' => 'Sedang', 'zona' => 'kuning', 'skor' => 1],
                'banyak' => ['label' => 'Banyak / berbau', 'zona' => 'kuning', 'skor' => 2],
                'masif' => ['label' => 'Sangat banyak / aktif', 'zona' => 'merah', 'skor' => 3]
            ]
        ],
        'proteinuria' => [
            'label' => 'Protein urin (dipstick)',
            'satuan' => 'Dipstick',
            'tipe' => 'pilihan',
            'wajib' => false,
            'pilihan' => [
                'negatif' => ['label' => 'Negatif', 'zona' => 'normal', 'skor' => 0],
                'trace' => ['label' => 'Trace', 'zona' => 'normal', 'skor' => 0],
                'plus_1' => ['label' => '+1', 'zona' => 'kuning', 'skor' => 1],
                'plus_2' => ['label' => '+2', 'zona' => 'kuning', 'skor' => 2],
                'plus_3' => ['label' => '+3', 'zona' => 'kuning', 'skor' => 2],
                'plus_4' => ['label' => '+4', 'zona' => 'kuning', 'skor' => 2]
            ],
            // >= +2 disertai TD >= 140/90 (sistolik ATAU diastolik) naik menjadi merah (3).
            'naik_bila_td' => [
                'pilihan' => ['plus_2', 'plus_3', 'plus_4'],
                'min_sistolik' => 140,
                'min_diastolik' => 90,
                'zona' => 'merah',
                'skor' => 3
            ]
        ],
        'nyeri_nrs' => [
            'label' => 'Tingkat nyeri (NRS)',
            'satuan' => 'Skor 0–10',
            'satuan_tampil' => '/10',
            'tipe' => 'angka',
            'min' => 0,
            'max' => 10,
            'step' => 1,
            'wajib' => false,
            'rentang' => [
                ['min' => 0, 'max' => 0, 'zona' => 'normal', 'skor' => 0],
                ['min' => 1, 'max' => 3, 'zona' => 'kuning', 'skor' => 1],
                ['min' => 4, 'max' => 6, 'zona' => 'kuning', 'skor' => 2],
                ['min' => 7, 'max' => null, 'zona' => 'merah', 'skor' => 3]
            ]
        ]
    ],

    // Kategori menurut total skor; teks judul, keterangan, dan instruksi disalin apa adanya dari
    // tabel "Algoritma Instruksi & Frekuensi Monitoring" pada formulir agar hasil aplikasi sama
    // dengan formulir kertas. 'label' dan 'ringkas' dipakai di tampilan singkat (penanda, PDF).
    'kategori' => [
        'normal' => [
            'min' => 0,
            'max' => 0,
            'zona' => 'normal',
            'judul' => 'NORMAL',
            'rentang' => 'Total Skor 0',
            'keterangan' => 'Risiko Rendah',
            'label' => 'Normal (risiko rendah)',
            'ringkas' => 'Lanjutkan asuhan dan observasi standar.',
            'instruksi' => [
                'Lanjutkan asuhan dan observasi fisiologis standar sesuai standar pelayanan KIA/persalinan/nifas di Puskesmas (umumnya tiap 2–4 jam pada masa pemantauan aktif/rawat inap, atau sesuai jadwal kunjungan/observasi klinis)',
                'Pastikan edukasi tanda bahaya maternal kepada ibu dan keluarga diberikan secara jelas.',
                'Dokumentasikan seluruh hasil pada rekam medis / buku KIA / partograf.'
            ]
        ],
        'kuning_rendah' => [
            'min' => 1,
            'max' => 2,
            'zona' => 'kuning',
            'judul' => 'LOW-YELLOW TRIGGER',
            'rentang' => 'Total Skor 1 – 2',
            'keterangan' => 'Kewaspadaan Dini / Risiko Ringan-Sedang',
            'label' => 'Low-yellow trigger (kewaspadaan dini)',
            'ringkas' => 'Segera lapor bidan/perawat penanggung jawab & dokter Puskesmas; observasi tiap 15–30 menit.',
            'instruksi' => [
                'Segera lapor Bidan/Perawat Penanggung Jawab Shift & Dokter Puskesmas (evaluasi/konsultasi medis maksimal 15–30 menit; bila dokter tidak di tempat, lakukan konsultasi jarak jauh/telemedisin segera sesuai alur Puskesmas dan siapkan rencana rujukan).',
                'Tingkatkan frekuensi observasi menjadi tiap 15–30 menit (termasuk parameter yang menyumbang skor kuning).',
                'Lakukan koreksi faktor reversibel sederhana sesuai kompetensi FKTP (misalnya: posisi nyaman/miring kiri, rehidrasi oral/IV sesuai indikasi, manajemen nyeri dasar, evaluasi kandung kemih).',
                'Evaluasi ulang setelah 30–60 menit: jika skor naik, menetap disertai keluhan/gejala klinis, atau tidak membaik, segera eskalasi ke Red Trigger / siapkan rujukan dini ke RS PONEK sebelum terjadi perburukan.'
            ]
        ],
        'kuning_tinggi' => [
            'min' => 3,
            'max' => 4,
            'zona' => 'kuning',
            'judul' => 'HIGH-YELLOW TRIGGER',
            'rentang' => 'Total Skor 3 – 4',
            'keterangan' => 'Risiko Tinggi — Ambang Pra-Rujukan',
            'label' => 'High-yellow trigger (ambang pra-rujukan)',
            'ringkas' => 'Segera lapor dokter Puskesmas (≤ 10–15 menit); observasi tiap 10–15 menit; siapkan rujukan aktif.',
            'instruksi' => [
                'Segera lapor Dokter Puskesmas (respon/evaluasi medis segera, maksimal 10–15 menit) dan siapkan tim jaga Puskesmas.',
                'Tingkatkan frekuensi observasi menjadi tiap 10–15 menit (pantau tanda vital, kesadaran, perdarahan/lochia, dan urin output).',
                'Mulai tata laksana awal & stabilisasi pra-rujukan sesuai kompetensi FKTP dan standar PONEK dasar (akses IV line lancar, oksigen bila perlu, cairan kristaloid sesuai indikasi, dosis awal MgSO4 bila memenuhi kriteria PEB/eklampsia sesuai SPO Puskesmas, uterotonika awal bila perdarahan).',
                // Formulir tertulis "menjadi ≥atau"; ambang yang dimaksud adalah red trigger (≥ 5).
                'Lakukan persiapan rujukan aktif sejak awal (komunikasi dengan keluarga, siapkan ambulans/transportasi, hubungi RS PONEK / jejaring rujukan) agar waktu tempuh tidak terbuang bila skor meningkat menjadi ≥ 5 atau kondisi tidak membaik dalam 30 menit.'
            ]
        ],
        'merah' => [
            'min' => 5,
            'max' => null,
            'zona' => 'merah',
            'judul' => 'RED TRIGGER',
            'rentang' => 'Total Skor ≥ 5',
            'keterangan' => 'Kritis / Emergency — Wajib Rujuk Cito',
            'label' => 'Red trigger (kritis — wajib rujuk cito)',
            'ringkas' => 'Aktifkan kegawatdaruratan maternal (< 5 menit), stabilisasi dan rujuk cito ke RS PONEK.',
            'instruksi' => [
                'Aktifkan kegawatdaruratan maternal & tim jaga Puskesmas segera (< 5 menit); lapor Dokter Puskesmas dan hubungi RS PONEK tujuan',
                'Observasi ketat berkelanjutan / tiap 5–10 menit sampai pasien diberangkatkan/diserahterimakan.',
                'Lakukan resusitasi & stabilisasi darurat pra-rujukan sesuai batas kewenangan FKTP: jaga jalan napas & oksigenasi, pasang/pastikan akses IV line memadai, tata laksana awal syok/perdarahan (uterotonika, kompresi bimanual/eksternal sementara sesuai kompetensi), atau MgSO4/ antihipertensi darurat sesuai protokol PEB/eklampsia FKTP.',
                'Rujuk SEGERA (Cito) ke RS PONEK melalui sistem rujukan terintegrasi (EMNIRA/ SISRUTE / SPGDT) dengan pendampingan tenaga kesehatan kompeten (bidan/perawat/dokter sesuai kondisi dan regulasi setempat) beserta kelengkapan rekam medis/rujukan.'
            ]
        ]
    ],

    // Kotak peringatan di bawah tabel algoritma pada formulir.
    'peringatan_pemicu_tunggal' => [
        'judul' => 'JANGAN TUNGGU TOTAL SKOR ≥ 5!',
        'pembuka' => 'Apabila ditemukan 1 (SATU) SAJA parameter Zona Merah (Skor 3) ATAU salah satu tanda bahaya kritis berikut:',
        'penutup' => 'SEGERA PERLAKUKAN SEBAGAI RED TRIGGER: LAKUKAN STABILISASI PRA-RUJUKAN & RUJUK CITO KE RS PONEK!'
    ],

    // Tanda bahaya klinis: satu saja langsung red trigger walau total skor rendah.
    // Kunci harus sama dengan SET t_kunjungan_observasi.tanda_bahaya.
    'tanda_bahaya' => [
        'kejang_kesadaran' => 'Kejang atau penurunan kesadaran',
        'perdarahan_aktif' => 'Perdarahan pervaginam aktif / deras',
        'sesak_berat' => 'Sesak napas berat',
        'syok' => 'Tanda syok (akral dingin, pucat, nadi cepat/lemah)',
        'impending_eklampsia' => 'Gejala impending eclampsia (nyeri kepala hebat, pandangan kabur, atau nyeri ulu hati pada hipertensi)'
    ],

    // Catatan khusus formulir: syarat pemberian/lanjut MgSO4.
    'catatan_mgso4' => 'Syarat pemberian/lanjut MgSO4: RR ≥ 16 x/menit, refleks patella (+), dan urin ≥ 30 mL/jam. '
        . 'RR < 16: tunda dosis berikutnya dan lapor dokter. RR < 12: hentikan MgSO4, berikan kalsium glukonas 10% '
        . '1 g IV pelan, dan rujuk cito ke RS PONEK.',

    // Ambang nilai turunan untuk interpretasi tampilan.
    'turunan' => [
        'map_normal' => [70, 100],
        'djj_normal' => [120, 160],
        'shock_index_waspada' => 0.9,
        'urin_oliguria_ml_kg_jam' => 0.5,
        // [ASUMSI] Rumus spesifikasi (99 - SpO2) / 4 dengan aliran minimal 2 L/menit bila SpO2 < 97.
        'o2_spo2_target' => 99,
        'o2_pembagi' => 4,
        'o2_min_lpm' => 2,
        'o2_mulai_bila_spo2_kurang_dari' => 97,
        'cairan_ml_kg' => [20, 30]
    ]
];

// Pilihan data obstetri pendukung; nilai harus sama dengan enum t_kunjungan_observasi.
$config['observasi_pilihan'] = [
    'vt_pembukaan' => [
        'belum' => 'Belum ada pembukaan',
        '1_3' => '1–3 cm (Fase laten)',
        '4_7' => '4–7 cm (Fase aktif)',
        '8_9' => '8–9 cm (Fase aktif lanjut)',
        'lengkap' => '10 cm (Lengkap)'
    ],
    'ketuban' => [
        'utuh' => 'Utuh (+)',
        'pecah_jernih' => 'Pecah, jernih',
        'pecah_keruh_meconium' => 'Pecah, keruh / mekonium',
        'pecah_berbau' => 'Pecah, berbau'
    ],
    'kepala_masuk_panggul' => [
        '1' => 'Ya (sudah masuk panggul)',
        '0' => 'Belum masuk panggul'
    ],
    // Kategori durasi sama dengan isian his di tab Pemeriksaan agar keduanya mudah dibandingkan.
    'his_durasi' => [
        'lt_20' => '< 20 detik',
        '20_40' => '20–40 detik',
        'gt_40' => '> 40 detik'
    ]
];
