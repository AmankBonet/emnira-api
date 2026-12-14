<?php

// Uji aturan GPA untuk ibu hamil, pascasalin, dan pascakeguguran tanpa database.
define('BASEPATH', __DIR__);

class CI_Model
{
}

require dirname(__DIR__) . '/application/models/web/Obstetri_model.php';
require dirname(__DIR__) . '/application/models/web/Kunjungan_model.php';

function expect_sama($harapan, $hasil, $label)
{
    if ($harapan !== $hasil) {
        throw new RuntimeException($label . ': ' . json_encode($hasil));
    }
}

function gpa($status, $gravida, $partus, $abortus)
{
    return [
        'status_ibu' => $status,
        'gravida' => $gravida,
        'partus' => $partus,
        'abortus' => $abortus,
        'anak_hidup' => 0
    ];
}

$model = new Obstetri_model();

expect_sama('G3P1A1', $model->kode_gpa(gpa('hamil', 3, 1, 1)), 'Kode ibu hamil tetap memakai G');
expect_sama('P1A0', $model->kode_gpa(gpa('pascasalin', null, 1, 0)), 'Kode pascasalin tanpa G');
expect_sama('P0A1', $model->kode_gpa(gpa('pascakeguguran', null, 0, 1)), 'Kode pascakeguguran tanpa G');

expect_sama(0, $model->jumlah_riwayat(null), 'GPA belum diisi');
expect_sama(0, $model->jumlah_riwayat(gpa('hamil', 1, 0, 0)), 'Primigravida tanpa riwayat');
expect_sama(2, $model->jumlah_riwayat(gpa('hamil', 3, 1, 1)), 'Hamil: kehamilan ini tidak dihitung');
expect_sama(1, $model->jumlah_riwayat(gpa('pascasalin', null, 1, 0)), 'Pascasalin: persalinan terakhir ikut dicatat');
expect_sama(3, $model->jumlah_riwayat(gpa('pascasalin', null, 2, 1)), 'Pascasalin: P + A');

expect_sama([], $model->validasi_gpa(gpa('hamil', 1, 0, 0), 20), 'G1P0A0 valid');
expect_sama(1, count($model->validasi_gpa(gpa('hamil', 1, 1, 0), 20)), 'G1P1A0 tetap ditolak');
expect_sama([], $model->validasi_gpa(gpa('pascasalin', null, 1, 0), 20), 'P1A0 valid');
expect_sama(1, count($model->validasi_gpa(gpa('pascasalin', null, 0, 1), 20)), 'Pascasalin wajib P minimal 1');
expect_sama([], $model->validasi_gpa(gpa('pascakeguguran', null, 0, 1), 20), 'P0A1 valid');
expect_sama(1, count($model->validasi_gpa(gpa('pascakeguguran', null, 1, 0), 20)), 'Pascakeguguran wajib A minimal 1');
expect_sama(1, count($model->validasi_gpa(gpa('pascasalin', null, 15, 10), 20)), 'Total kehamilan dibatasi');

$usia = ['usia_kehamilan' => '39 minggu 3 hari'];
expect_sama('39 minggu 3 hari', Kunjungan_model::label_usia_kehamilan($usia), 'GPA belum diisi: usia kehamilan');
expect_sama('39 minggu 3 hari', Kunjungan_model::label_usia_kehamilan($usia + ['status_ibu' => 'hamil']), 'Hamil: usia kehamilan');
expect_sama('Pascasalin', Kunjungan_model::label_usia_kehamilan($usia + ['status_ibu' => 'pascasalin']), 'Pascasalin');
expect_sama(null, Kunjungan_model::label_usia_kehamilan(['usia_kehamilan' => null]), 'Tanpa data');

echo "19 pemeriksaan status GPA berhasil.\n";
