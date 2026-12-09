<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Daftar bagan algoritma tatalaksana (halaman publik /algoritma).
 *
 * Kunci = kode pada URL sekaligus nama berkas di assets/algoritma:
 *   <kode>.webp  gambar bagan yang tampil di halaman; lebar idealnya sekitar 2400 piksel
 *   <kode>.pdf   dokumen asli dari penerbit, hanya bila 'pdf' => true
 * Bila PDF direvisi, gambar harus dibuat ulang agar keduanya tetap sama.
 * 'tahun' boleh null bila tahun terbit tidak tercantum pada bagan.
 * Seluruh berkas dapat dibuka tanpa login; pastikan penerbit mengizinkan bagannya ditampilkan.
 */
$config['algoritma_kelompok'] = [
    'maternal' => 'Maternal',
    'neonatal' => 'Neonatal',
    'tim' => 'Kerja Tim Emergensi'
];

// Poster program RISE hanya tersedia sebagai gambar 1131 x 1600 piksel, tanpa PDF.
$sumber_rise = 'Program RISE (Departemen Luar Negeri Amerika Serikat)';

$config['algoritma'] = [
    'skrining-risiko-hpp' => [
        'kelompok' => 'maternal',
        'judul' => 'Alur Skrining Risiko HPP saat Admisi dan Persalinan',
        'keterangan' => 'Faktor risiko rendah, medium, dan tinggi beserta persiapan darah, donor, dan rujukan.',
        'sumber' => $sumber_rise,
        'tahun' => null,
        'pdf' => false,
        'lebar' => 1131,
        'tinggi' => 1600
    ],
    'pencegahan-diagnosis-hpp' => [
        'kelompok' => 'maternal',
        'judul' => 'Pencegahan dan Diagnosis HPP',
        'keterangan' => 'Manajemen aktif kala III, penilaian plasenta, dan kewaspadaan perdarahan pasca persalinan.',
        'sumber' => $sumber_rise,
        'tahun' => null,
        'pdf' => false,
        'lebar' => 1131,
        'tinggi' => 1600
    ],
    'tatalaksana-hpp' => [
        'kelompok' => 'maternal',
        'judul' => 'Alur Tatalaksana HPP',
        'keterangan' => 'Algoritma kesiagaan HPP pada persalinan, uterotonika dan TXA, serta indikator outcome dan proses.',
        'sumber' => $sumber_rise,
        'tahun' => null,
        'pdf' => false,
        'lebar' => 1131,
        'tinggi' => 1600
    ],
    'preeklampsia-eklampsia' => [
        'kelompok' => 'maternal',
        'judul' => 'Tatalaksana Pre-eklampsia & Eklampsia',
        'keterangan' => 'Diagnosis, stabilisasi ABC, MgSO4, antihipertensi, monitoring, dan terminasi kehamilan.',
        'sumber' => $sumber_rise,
        'tahun' => null,
        'pdf' => false,
        'lebar' => 1131,
        'tinggi' => 1600
    ],
    'anemia-kehamilan' => [
        'kelompok' => 'maternal',
        'judul' => 'Algoritma Tatalaksana Anemia di FKTP dan FKRTL',
        'keterangan' => 'Pemeriksaan Hb trimester 1, pemberian TTD, evaluasi, dan penelusuran penyebab anemia di rumah sakit.',
        'sumber' => $sumber_rise,
        'tahun' => null,
        'pdf' => false,
        'lebar' => 1131,
        'tinggi' => 1600
    ],
    'resusitasi-neonatus' => [
        'kelompok' => 'neonatal',
        'judul' => 'Alur Resusitasi Neonatus',
        'keterangan' => 'Langkah awal, VTP, kompresi dada, CPAP, hingga perawatan pasca-resusitasi.',
        'sumber' => 'Ikatan Dokter Anak Indonesia (IDAI)',
        'tahun' => 2022,
        'pdf' => true,
        'lebar' => 2400,
        'tinggi' => 3394
    ],
    'skrining-resusitasi' => [
        'kelompok' => 'neonatal',
        'judul' => 'Skrining Admisi untuk Identifikasi Kebutuhan Resusitasi',
        'keterangan' => 'Risiko asfiksia dari aspek maternal, janin, dan persalinan beserta kesiapan tim resusitasi.',
        'sumber' => $sumber_rise,
        'tahun' => null,
        'pdf' => false,
        'lebar' => 1131,
        'tinggi' => 1600
    ],
    'peran-tim-emergensi' => [
        'kelompok' => 'tim',
        'judul' => 'Peran Tim dalam Tim Emergensi',
        'keterangan' => 'Pembagian tim merah, kuning, dan hijau serta prinsip closed loop communication.',
        'sumber' => $sumber_rise,
        'tahun' => null,
        'pdf' => false,
        'lebar' => 1131,
        'tinggi' => 1600
    ]
];
