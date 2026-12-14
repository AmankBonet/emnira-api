<?php

// Uji logika status pengkajian kondisi medis ibu tanpa database.
define('BASEPATH', __DIR__);

class CI_Model
{
}

require dirname(__DIR__) . '/application/models/web/Obstetri_model.php';

function expect_sama($harapan, $hasil, $label)
{
    if ($harapan !== $hasil) {
        throw new RuntimeException($label . ': ' . json_encode($hasil));
    }
}

$model = new Obstetri_model();

expect_sama('alergi', $model->bagian_kondisi('ibu_alergi_obat'), 'Alergi obat masuk bagian alergi');
expect_sama('penyakit', $model->bagian_kondisi('ibu_psikologis'), 'Psikologis masuk bagian penyakit');

$belum = ['penyakit' => 'belum', 'alergi' => 'belum'];
$tidak_ada = ['penyakit' => 'tidak_ada', 'alergi' => 'tidak_ada'];
$ada = ['penyakit' => 'ada', 'alergi' => 'belum'];

// Data lama tanpa pilihan tidak boleh dianggap "tidak ada".
expect_sama($belum, $model->status_kondisi([], []), 'Data lama kosong = belum dikaji');
expect_sama($ada, $model->status_kondisi([], ['ibu_asma_paru' => null]), 'Data lama terisi = ada');
expect_sama(
    $tidak_ada,
    $model->status_kondisi(['tanpa_penyakit_penyerta' => '1', 'tanpa_alergi' => '1'], []),
    'Keduanya dinyatakan tidak ada'
);

expect_sama([], $model->validasi_status_kondisi($tidak_ada, []), 'Tidak ada tanpa pilihan valid');
expect_sama([], $model->validasi_status_kondisi($belum, []), 'Belum dikaji boleh disimpan');
expect_sama([], $model->validasi_status_kondisi($ada, ['ibu_asma_paru' => null]), 'Ada dengan pilihan valid');
expect_sama(1, count($model->validasi_status_kondisi($ada, [])), 'Ada tanpa pilihan ditolak');
expect_sama(
    1,
    count($model->validasi_status_kondisi($tidak_ada, ['ibu_alergi_obat' => 'Amoksisilin'])),
    'Tidak ada alergi bertentangan dengan alergi yang dicentang'
);

expect_sama(null, $model->label_langkah_kondisi($belum, 0), 'Langkah kosong');
expect_sama('Belum', $model->label_langkah_kondisi($ada, 1), 'Alergi belum dikaji = belum lengkap');
expect_sama('Tidak ada', $model->label_langkah_kondisi($tidak_ada, 0), 'Langkah selesai tanpa kondisi');
expect_sama(
    '2',
    $model->label_langkah_kondisi(['penyakit' => 'ada', 'alergi' => 'tidak_ada'], 2),
    'Langkah selesai menampilkan jumlah kondisi'
);

echo "14 pemeriksaan status kondisi ibu berhasil.\n";
