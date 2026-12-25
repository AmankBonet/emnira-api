<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Hasil pemeriksaan laboratorium (tab Pemeriksaan). Semua isian opsional.
 * Kunci harus sama dengan kolom t_kunjungan_lab (database/pemeriksaan_lab.sql).
 *
 * min/max hanya batas masuk akal untuk mencegah salah ketik, bukan nilai rujukan klinis.
 * Peringatan nilai kritis belum dibuat sampai batasnya disepakati tim klinis.
 */
$config['pemeriksaan_lab'] = [
    'hb_gdl' => [
        'label' => 'Hemoglobin (Hb)',
        'satuan' => 'g/dL',
        'tipe' => 'angka',
        'min' => 1,
        'max' => 25,
        'step' => 0.1,
        'contoh' => '10,5'
    ],
    'trombosit_ribu' => [
        'label' => 'Trombosit',
        'satuan' => '10³/µL',
        'tipe' => 'angka',
        'min' => 1,
        'max' => 2000,
        'step' => 1,
        'contoh' => '150'
    ],
    'leukosit_ribu' => [
        'label' => 'Leukosit',
        'satuan' => '10³/µL',
        'tipe' => 'angka',
        'min' => 0.1,
        'max' => 200,
        'step' => 0.1,
        'contoh' => '9,8'
    ],
    // Kunci pilihan sama dengan proteinuria di observasi MEOWS agar hasilnya mudah dibandingkan.
    'protein_urin' => [
        'label' => 'Protein urin',
        'satuan' => 'dipstick',
        'tipe' => 'pilihan',
        'pilihan' => [
            'negatif' => 'Negatif',
            'trace' => 'Trace',
            'plus_1' => '+1',
            'plus_2' => '+2',
            'plus_3' => '+3',
            'plus_4' => '+4'
        ]
    ],
    // "Tidak ada data" disimpan NULL agar tidak dihitung sebagai hasil yang sudah diperiksa.
    'hiv' => [
        'label' => 'HIV',
        'kelompok' => 'Triple eliminasi',
        'tipe' => 'pilihan',
        'pilihan_kosong' => 'Tidak ada data',
        'pilihan' => [
            'non_reaktif' => 'Non Reaktif',
            'reaktif' => 'Reaktif'
        ]
    ],
    'sifilis' => [
        'label' => 'Sifilis',
        'kelompok' => 'Triple eliminasi',
        'tipe' => 'pilihan',
        'pilihan_kosong' => 'Tidak ada data',
        'pilihan' => [
            'non_reaktif' => 'Non Reaktif',
            'reaktif' => 'Reaktif'
        ]
    ],
    'hbsag' => [
        'label' => 'Hepatitis B (HBsAg)',
        'kelompok' => 'Triple eliminasi',
        'tipe' => 'pilihan',
        'pilihan_kosong' => 'Tidak ada data',
        'pilihan' => [
            'non_reaktif' => 'Non Reaktif',
            'reaktif' => 'Reaktif'
        ]
    ]
];
