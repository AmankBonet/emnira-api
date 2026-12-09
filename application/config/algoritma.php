<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Daftar bagan algoritma tatalaksana (halaman publik /algoritma).
 *
 * Kunci = kode pada URL sekaligus nama berkas di assets/algoritma:
 *   <kode>.webp  gambar bagan yang tampil di halaman, lebar sekitar 2400 piksel
 *   <kode>.pdf   dokumen asli dari penerbit
 * Bila PDF direvisi, gambar harus dibuat ulang agar keduanya tetap sama.
 * Seluruh berkas dapat dibuka tanpa login; pastikan penerbit mengizinkan bagannya ditampilkan.
 */
$config['algoritma_kelompok'] = [
    'maternal' => 'Maternal',
    'neonatal' => 'Neonatal'
];

$config['algoritma'] = [
    'resusitasi-neonatus' => [
        'kelompok' => 'neonatal',
        'judul' => 'Alur Resusitasi Neonatus',
        'keterangan' => 'Langkah awal, VTP, kompresi dada, CPAP, hingga perawatan pasca-resusitasi.',
        'sumber' => 'Ikatan Dokter Anak Indonesia (IDAI)',
        'tahun' => 2022,
        'lebar' => 2400,
        'tinggi' => 3394
    ]
];
