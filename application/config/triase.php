<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Triase ESI maternal (Emergency Severity Index v4, adaptasi obstetri) di IGD Puskesmas.
 * Satu-satunya sumber kriteria: dipakai form, perhitungan server, dan JavaScript realtime.
 * Naikkan 'versi' setiap kali kriteria diubah; level lama tetap tersimpan dengan versinya.
 *
 * Alur (sama dengan prototipe EMNIRA v7.0):
 *   A. Butuh intervensi penyelamatan nyawa segera?   ya → ESI 1
 *   B. Situasi risiko tinggi / impending eklampsia?   ya → ESI 2
 *   C. Jumlah kebutuhan sumber daya                   >= 2 → ESI 3, 1 → ESI 4, 0 → ESI 5
 *   D. Kandidat ESI 3 dengan tanda vital zona bahaya → petugas BOLEH menaikkan ke ESI 2
 *
 * Level hanya usulan: petugas dapat menetapkan level lain dengan alasan (keputusan klinis).
 *
 * PERLU VALIDASI KLINIS:
 *   - [ASUMSI] Zona bahaya titik D = parameter MEOWS observasi terakhir dengan skor > 0
 *     (ambang dari Formulir MEOWS FKTP). Prototipe tidak merinci daftar ambangnya.
 *   - [ASUMSI] Target ESI 1 "segera" dan ESI 4 <= 60 menit (tidak tampak di prototipe).
 *   - Tindak lanjut per level disesuaikan untuk Puskesmas, bukan zona IGD rumah sakit.
 */
$config['triase'] = [
    'versi' => 'esi-maternal-2026.11-draft',

    'titik' => [
        'a' => [
            'judul' => 'A. Butuh intervensi penyelamatan nyawa segera?',
            'keterangan' => 'Airway, breathing, circulation, kejang aktif. Satu saja → ESI 1.',
            'level' => 1,
            'kriteria' => [
                'eklamsia_kejang' => 'Eklamsia / kejang tonik-klonik aktif',
                'tidak_sadar' => 'Tidak sadar / penurunan kesadaran (AVPU: P / U)',
                'gagal_napas' => 'Edema paru akut / henti napas / SpO2 < 90%',
                'perdarahan_syok' => 'Perdarahan masif / syok hipovolemik berat'
            ]
        ],
        'b' => [
            'judul' => 'B. Situasi risiko tinggi / impending eklampsia?',
            'keterangan' => 'Disorientasi/letargi, nyeri/distres berat, atau gawat janin. Satu saja → ESI 2.',
            'level' => 2,
            'kriteria' => [
                'nyeri_kepala' => 'Nyeri kepala hebat menetap (refrakter analgesik)',
                'gangguan_penglihatan' => 'Gangguan penglihatan (pandangan kabur / skotoma)',
                'nyeri_epigastrium' => 'Nyeri epigastrium / kuadran kanan atas hebat',
                'hipertensi_berat' => 'Hipertensi berat (TD ≥ 160/110 mmHg)',
                'gawat_janin' => 'Gawat janin (DJJ < 110 atau > 160 bpm / deselerasi)',
                'bingung_letargi' => 'Bingung / letargi / gelisah (AVPU: V)'
            ]
        ],
        'c' => [
            'judul' => 'C. Prediksi kebutuhan sumber daya',
            'keterangan' => 'Dinilai bila A dan B negatif: ≥ 2 sumber daya → ESI 3, 1 → ESI 4, 0 → ESI 5.',
            'kriteria' => [
                'laboratorium' => 'Laboratorium darah & urin lengkap',
                'usg_ctg' => 'USG obstetri / kardiotokografi (CTG) / Doppler',
                'akses_iv' => 'Akses IV / terapi parenteral / antihipertensi',
                'konsultasi_spesialis' => 'Konsultasi spesialis (Sp.OG / anestesi)',
                'prosedur_invasif' => 'Prosedur invasif / pemasangan kateter urin (Foley)'
            ]
        ]
    ],

    // Ambang sumber daya titik C, diurutkan dari jumlah terbesar.
    'sumber_daya' => [
        ['min' => 2, 'level' => 3],
        ['min' => 1, 'level' => 4],
        ['min' => 0, 'level' => 5]
    ],

    'level' => [
        1 => [
            'label' => 'ESI 1 — Resusitasi',
            'warna' => 'danger',
            'target' => 'Segera (0 menit)',
            'tindak_lanjut' => 'Aktifkan tim kegawatdaruratan maternal, resusitasi & stabilisasi sesuai kewenangan FKTP, hubungi RS PONEK dan rujuk cito.'
        ],
        2 => [
            'label' => 'ESI 2 — Emergent',
            'warna' => 'danger',
            'target' => '≤ 10 menit',
            'tindak_lanjut' => 'Evaluasi dokter Puskesmas ≤ 10 menit, mulai stabilisasi pra-rujukan, siapkan rujukan ke RS PONEK.'
        ],
        3 => [
            'label' => 'ESI 3 — Urgent',
            'warna' => 'warning',
            'target' => '≤ 30 menit',
            'tindak_lanjut' => 'Pemeriksaan lengkap ≤ 30 menit, observasi MEOWS berkala, pertimbangkan rujukan sesuai temuan.'
        ],
        4 => [
            'label' => 'ESI 4 — Less urgent',
            'warna' => 'success',
            'target' => '≤ 60 menit',
            'tindak_lanjut' => 'Pemeriksaan dan tata laksana di Puskesmas; evaluasi ulang bila kondisi berubah.'
        ],
        5 => [
            'label' => 'ESI 5 — Non-urgent',
            'warna' => 'primary',
            'target' => '≤ 120 menit',
            'tindak_lanjut' => 'Pelayanan rawat jalan / KIA rutin; edukasi tanda bahaya.'
        ]
    ],

    // Saran otomatis dari observasi terakhir; tetap harus dikonfirmasi petugas.
    'saran_observasi' => [
        'tidak_sadar' => 'AVPU P atau U',
        'gagal_napas' => 'SpO2 < 90%',
        'hipertensi_berat' => 'TD ≥ 160/110',
        'gawat_janin' => 'DJJ < 110 atau > 160',
        'bingung_letargi' => 'AVPU V'
    ],

    // Padanan tanda bahaya MEOWS (kunci sama dengan config/meows.php) dengan kriteria titik A/B.
    // Dipakai sebagai saran dua arah berupa label; tidak pernah dicentang otomatis karena cakupannya
    // tidak persis sama (contoh: syok sepsis bukan syok hipovolemik).
    // [ASUMSI] Perlu validasi klinis, terutama untuk syok dan sesak berat.
    'padanan_tanda_bahaya' => [
        'kejang_kesadaran' => ['eklamsia_kejang', 'tidak_sadar'],
        'perdarahan_aktif' => ['perdarahan_syok'],
        'sesak_berat' => ['gagal_napas'],
        'syok' => ['perdarahan_syok'],
        'impending_eklampsia' => ['nyeri_kepala', 'gangguan_penglihatan', 'nyeri_epigastrium']
    ]
];
