<?php

// Uji saran dua arah Triase ESI dan tanda bahaya MEOWS tanpa database.
define('BASEPATH', __DIR__);

$app = dirname(__DIR__) . '/application/';
require $app . 'libraries/Meows.php';
require $app . 'libraries/Triase.php';

class Config_uji
{
    private $items = [];

    public function load($nama)
    {
        $config = [];
        require dirname(__DIR__) . '/application/config/' . $nama . '.php';
        $this->items = array_merge($this->items, $config);
    }

    public function item($nama)
    {
        return $this->items[$nama];
    }
}

class Loader_uji
{
    public function library($nama)
    {
        get_instance()->$nama = new Meows();
    }
}

$ci = new stdClass();
$ci->config = new Config_uji();
$ci->load = new Loader_uji();

function &get_instance()
{
    return $GLOBALS['ci'];
}

function expect_sama($harapan, $hasil, $label)
{
    if ($harapan !== $hasil) {
        throw new RuntimeException($label . ': ' . json_encode($hasil));
    }
}

$triase = new Triase();
$rules = $triase->rules();
$kriteria = $rules['titik']['a']['kriteria'] + $rules['titik']['b']['kriteria'];

// Salah ketik kode padanan akan membuat saran hilang tanpa pesan.
expect_sama(
    array_keys($ci->meows->rules()['tanda_bahaya']),
    array_keys($rules['padanan_tanda_bahaya']),
    'Semua tanda bahaya punya padanan'
);
foreach ($rules['padanan_tanda_bahaya'] as $padanan) {
    expect_sama([], array_diff($padanan, array_keys($kriteria)), 'Kode kriteria padanan');
}

$row = [
    'waktu_triase' => '2026-01-01 10:00:00',
    'kriteria_a' => 'perdarahan_syok',
    'kriteria_b' => 'nyeri_kepala,gawat_janin'
];
expect_sama(
    ['perdarahan_aktif', 'syok', 'impending_eklampsia'],
    array_keys($triase->saran_tanda_bahaya($row, null)),
    'Triase ke MEOWS'
);
expect_sama([], $triase->saran_tanda_bahaya(null, null), 'Belum ada triase');
expect_sama(
    3,
    count($triase->saran_tanda_bahaya($row, ['waktu_observasi' => '2026-01-01 09:00:00'])),
    'Observasi sebelum triase'
);
expect_sama(
    [],
    $triase->saran_tanda_bahaya($row, ['waktu_observasi' => '2026-01-01 10:05:00']),
    'Observasi sesudah triase'
);

expect_sama(
    ['gagal_napas', 'perdarahan_syok'],
    array_keys($triase->saran_dari_tanda_bahaya(['tanda_bahaya' => 'sesak_berat,syok'])),
    'MEOWS ke triase'
);
expect_sama([], $triase->saran_dari_tanda_bahaya(['tanda_bahaya' => null]), 'Tanpa tanda bahaya');
expect_sama([], $triase->saran_dari_tanda_bahaya(null), 'Belum ada observasi');

echo "OK\n";
