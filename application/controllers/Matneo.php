<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Smart MatNeo: kalkulator klinis dan checklist stabilisasi yang terbuka tanpa login.
 *
 * Sengaja tidak memakai Web_Controller karena halaman ini tidak membaca atau menyimpan data
 * pasien. Seluruh perhitungan dan centang checklist berjalan di browser.
 */
class Matneo extends CI_Controller
{
    private $daftar_kalkulator;

    public function __construct()
    {
        parent::__construct();

        $this->config->load('matneo');
        $this->load->model('web/Stabilisasi_model', 'stabilisasi');

        $this->daftar_kalkulator = $this->config->item('matneo_kalkulator');
    }

    public function index()
    {
        $this->tampilkan('beranda', [
            'page_title' => 'Smart MatNeo',
            'menu_aktif' => 'beranda'
        ]);
    }

    public function decision($id_diagnosis = null)
    {
        $daftar_protokol = $this->daftar_protokol();

        if ($id_diagnosis === null) {
            $this->tampilkan('decision', [
                'page_title' => 'Smart Decision',
                'menu_aktif' => 'decision',
                'daftar_protokol' => $daftar_protokol
            ]);

            return;
        }

        // Hanya protokol maternal aktif yang boleh dibuka dari halaman publik.
        if (!isset($daftar_protokol[$id_diagnosis])) {
            show_404();
        }

        $komponen = [];
        foreach ($this->stabilisasi->items([(int) $id_diagnosis]) as $item) {
            $komponen[$item['komponen']][] = $item;
        }

        $this->tampilkan('protokol', [
            'page_title' => $daftar_protokol[$id_diagnosis]['judul'],
            'menu_aktif' => 'decision',
            'protokol' => $daftar_protokol[$id_diagnosis],
            'komponen' => $komponen,
            'label_komponen' => $this->config->item('stabilisasi_komponen'),
            'page_scripts' => [
                'assets/web/matneo-checklist.js'
            ]
        ]);
    }

    public function maternal()
    {
        $this->tampilkan_modul('maternal');
    }

    public function neonatal()
    {
        $this->tampilkan_modul('neonatal');
    }

    public function kalkulator($nomor = null)
    {
        if ($nomor === null || !isset($this->daftar_kalkulator[$nomor])) {
            show_404();
        }

        $kalkulator = $this->daftar_kalkulator[$nomor];
        $aturan = isset($kalkulator['aturan']) ? $kalkulator['aturan'] : [];

        // MEOWS dan APGAR memakai config rekam medis agar ambangnya tidak pernah berbeda.
        if ($kalkulator['kode'] === 'meows') {
            $this->config->load('meows');
            $aturan = $this->config->item('meows');
            $kalkulator['isian'] = $this->isian_meows($aturan);
        } elseif ($kalkulator['kode'] === 'apgar') {
            $this->config->load('neonatal_persalinan');
            $persalinan = $this->config->item('neonatal_persalinan');
            $aturan = [
                'kategori' => $persalinan['apgar_kategori']
            ];
            $kalkulator['isian'] = $this->isian_apgar($persalinan['apgar']);
        }

        $this->tampilkan('kalkulator', [
            'page_title' => $kalkulator['judul'],
            'menu_aktif' => $kalkulator['modul'],
            'nomor' => (int) $nomor,
            'kalkulator' => $kalkulator,
            'aturan' => $aturan,
            'page_scripts' => [
                'assets/web/matneo-rumus.js',
                'assets/web/matneo-kalkulator.js'
            ]
        ]);
    }

    private function tampilkan_modul($modul)
    {
        $daftar = array_filter($this->daftar_kalkulator, function ($item) use ($modul) {
            return $item['modul'] === $modul;
        });

        $this->tampilkan('modul', [
            'page_title' => $modul === 'maternal' ? 'Smart Maternal' : 'Smart Neonatal',
            'menu_aktif' => $modul,
            'daftar' => $daftar
        ]);
    }

    private function tampilkan($view, array $data)
    {
        $data['konten'] = 'web/matneo/' . $view;
        $data['page_styles'] = [
            'assets/web/matneo.css'
        ];

        $this->load->view('web/matneo/layout', $data);
    }

    /**
     * Protokol maternal yang memiliki butir checklist, urut nomor (MAT-1, MAT-2, ... MAT-16).
     *
     * @return array [id_diagnosis => protokol]
     */
    private function daftar_protokol()
    {
        $daftar = array_filter($this->stabilisasi->diagnosis_options('maternal'), function ($row) {
            return $row['jumlah_item'] > 0;
        });

        usort($daftar, function ($a, $b) {
            return strnatcmp($a['kode'], $b['kode']);
        });

        $daftar = array_map(function ($row) {
            // Nama di master berformat "Nama diagnosis [kode ICD-10]".
            $cocok = preg_match('/^(.*?)\s*\[([^\]]+)\]$/u', $row['nama'], $bagian);

            $row['judul'] = $cocok ? $bagian[1] : $row['nama'];
            $row['icd'] = $cocok ? $bagian[2] : '';

            return $row;
        }, $daftar);

        return array_column($daftar, null, 'id_diagnosis');
    }

    private function isian_meows(array $aturan)
    {
        $isian = [];

        foreach ($aturan['parameter'] as $nama => $parameter) {
            $isian[$nama] = [
                'label' => $parameter['label'],
                'tipe' => $parameter['tipe'],
                'wajib' => $parameter['wajib'],
                'grup' => $parameter['wajib'] ? 'Parameter wajib' : 'Parameter tambahan (bila diperiksa)'
            ];

            if ($parameter['tipe'] === 'pilihan') {
                $isian[$nama]['pilihan'] = array_map(function ($pilihan) {
                    return $pilihan['label'];
                }, $parameter['pilihan']);

                continue;
            }

            $isian[$nama]['satuan'] = $parameter['satuan'];
            $isian[$nama]['min'] = $parameter['min'];
            $isian[$nama]['max'] = $parameter['max'];
            $isian[$nama]['step'] = $parameter['step'];
        }

        foreach ($aturan['tanda_bahaya'] as $kode => $label) {
            $isian['bahaya_' . $kode] = [
                'label' => $label,
                'tipe' => 'centang',
                'wajib' => false,
                'grup' => 'Tanda bahaya klinis'
            ];
        }

        return $isian;
    }

    private function isian_apgar(array $kriteria)
    {
        $isian = [];

        foreach ([1, 5] as $menit) {
            foreach ($kriteria as $nama => $item) {
                $pilihan = [];
                foreach ($item['skor'] as $skor => $label) {
                    $pilihan[$skor] = $skor . ' — ' . $label;
                }

                // Menit ke-5 belum tersedia saat penilaian pertama, jadi tidak diwajibkan.
                $isian['menit' . $menit . '_' . $nama] = [
                    'label' => $item['label'],
                    'tipe' => 'pilihan',
                    'wajib' => $menit === 1,
                    'grup' => 'Menit ke-' . $menit,
                    'pilihan' => $pilihan
                ];
            }
        }

        return $isian;
    }
}
