<?php

// Uji red flag stabilisasi sebagai peringatan tanpa database.
define('BASEPATH', __DIR__);

class CI_Model
{
}

require dirname(__DIR__) . '/application/models/web/Stabilisasi_model.php';

function expect_sama($harapan, $hasil, $label)
{
    if ($harapan !== $hasil) {
        throw new RuntimeException($label . ': ' . json_encode($hasil));
    }
}

function butir($komponen, $jenis, $id_active = 1)
{
    return [
        'komponen' => $komponen,
        'jenis' => $jenis,
        'sifat' => 'wajib',
        'kode_aturan' => null,
        'teks_standar' => 'Butir',
        'id_active' => $id_active
    ];
}

function catatan($status, $detail = null)
{
    return [
        'status' => $status,
        'detail_tindakan' => $detail,
        'alasan' => null,
        'waktu_pelaksanaan' => null
    ];
}

$model = (new ReflectionClass('Stabilisasi_model'))->newInstanceWithoutConstructor();
$terpenuhi = [
    'terpenuhi' => true,
    'teks' => 'TDS 85 mmHg'
];

$items = [
    1 => butir('red_flag', 'kriteria'),
    2 => butir('red_flag', 'kriteria'),
    3 => butir('red_flag', 'kriteria'),
    4 => butir('red_flag', 'kriteria', 0),
    5 => butir('akses_iv_cairan', 'tindakan'),
    6 => butir('disposisi_esi', 'kriteria')
];
$pelaksanaan = [
    1 => catatan('tidak_terpenuhi'),
    2 => catatan('terpenuhi', 'pucat'),
    5 => catatan('dilakukan')
];
$aturan = [
    1 => $terpenuhi,
    2 => null,
    3 => ['terpenuhi' => false, 'teks' => 'TDS 120 mmHg'],
    4 => $terpenuhi,
    6 => $terpenuhi
];

$red_flag = $model->red_flag($items, $pelaksanaan, $aturan);
expect_sama([1, 2, 3, 4], array_keys($red_flag), 'Hanya komponen red flag');
expect_sama('terdeteksi dari data: TDS 85 mmHg', $red_flag[1]['keterangan'], 'Data terbaru didahulukan');
expect_sama('dicatat petugas: pucat', $red_flag[2]['keterangan'], 'Centang lama');
expect_sama(false, $red_flag[3]['aktif'], 'Tidak terdeteksi');
expect_sama(false, $red_flag[4]['aktif'], 'Butir nonaktif');

$sbar = $model->pisah_sbar($items, $pelaksanaan, [], $red_flag);
expect_sama(
    [
        'Butir (terdeteksi dari data: TDS 85 mmHg)',
        'Butir (dicatat petugas: pucat)'
    ],
    $sbar['kriteria'],
    'Red flag pada ringkasan'
);
expect_sama(1, count($sbar['dilakukan']), 'Tindakan tetap tercatat');

// Centang "Ditemukan": hanya perubahan nyata pada red flag aktif yang ditulis.
$dikirim = [
    1 => false,
    2 => false,
    3 => true,
    4 => true,
    5 => true
];
$rows = $model->perubahan_red_flag($items, $pelaksanaan, $dikirim, 7);
expect_sama([2, 3], array_keys($rows), 'Butir yang berubah');
expect_sama(null, $rows[2], 'Centang dilepas');
expect_sama('terpenuhi', $rows[3]['status'], 'Centang baru');
expect_sama([], $model->perubahan_red_flag($items, $pelaksanaan, [2 => true], 7), 'Centang lama tidak ditimpa');
expect_sama([], $model->perubahan_red_flag($items, $pelaksanaan, [], 7), 'Butir tidak dikirim');

echo "OK\n";
