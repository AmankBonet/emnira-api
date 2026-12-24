<?php

// Uji validasi dan perhitungan usia kehamilan tanpa database.
define('BASEPATH', __DIR__);

require dirname(__DIR__) . '/application/libraries/Kehamilan.php';

function expect_sama($harapan, $hasil, $label)
{
    if ($harapan !== $hasil) {
        throw new RuntimeException($label . ': ' . json_encode($hasil));
    }
}

$kehamilan = new Kehamilan();
$reg = '2026-09-17';

$hpht = $kehamilan->ambil(['hpht' => '2026-01-01']);
expect_sama([], $kehamilan->validasi($hpht, $reg), 'HPHT sah');
expect_sama(
    [
        'hpl' => '2026-10-08',
        'usia_kehamilan' => '37 minggu 0 hari'
    ],
    $kehamilan->hitung($hpht, $reg),
    'Hitung HPHT'
);
expect_sama(1, count($kehamilan->validasi($hpht, '2025-12-31')), 'HPHT setelah registrasi');

$usg = $kehamilan->ambil([
    'dasar_usia_kehamilan' => 'usg',
    'tgl_usg' => '2026-03-12',
    'usg_minggu' => 10,
    'usg_hari' => 0
]);
expect_sama([], $kehamilan->validasi($usg, $reg), 'USG sah');
expect_sama(
    [
        'hpht' => null,
        'dasar_usia_kehamilan' => 'usg',
        'tgl_usg' => '2026-03-12',
        'usg_minggu' => 10,
        'usg_hari' => 0,
        'hpl' => '2026-10-08',
        'usia_kehamilan' => '37 minggu 0 hari'
    ],
    $kehamilan->kolom_simpan($usg, $reg),
    'Simpan USG'
);

$kosong = $kehamilan->ambil([]);
expect_sama([], $kehamilan->validasi($kosong, $reg), 'Kosong boleh');
expect_sama(null, $kehamilan->hitung($kosong, $reg)['hpl'], 'Kosong tanpa HPL');

$tidak_lengkap = $kehamilan->ambil(['dasar_usia_kehamilan' => 'usg']);
expect_sama(1, count($kehamilan->validasi($tidak_lengkap, $reg)), 'USG tidak lengkap');

$di_luar_batas = array_merge($usg, ['usg_minggu' => '43', 'usg_hari' => '7']);
expect_sama(2, count($kehamilan->validasi($di_luar_batas, $reg)), 'USG di luar batas');

echo "OK\n";
