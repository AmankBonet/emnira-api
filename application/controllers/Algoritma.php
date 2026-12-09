<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Bagan algoritma tatalaksana yang terbuka tanpa login.
 * Halaman ini hanya menampilkan dokumen panduan dan tidak memakai data pasien.
 */
class Algoritma extends CI_Controller
{
    private $daftar;

    public function __construct()
    {
        parent::__construct();

        $this->config->load('algoritma');
        $this->daftar = $this->config->item('algoritma');
    }

    public function index()
    {
        $kelompok = [];

        foreach ($this->daftar as $kode => $item) {
            $kelompok[$item['kelompok']][$kode] = $item;
        }

        $this->tampilkan('index', [
            'page_title' => 'Algoritma Tatalaksana',
            'label_kelompok' => $this->config->item('algoritma_kelompok'),
            'kelompok' => $kelompok
        ]);
    }

    public function lihat($kode = null)
    {
        if ($kode === null || !isset($this->daftar[$kode])) {
            show_404();
        }

        $this->tampilkan('lihat', [
            'page_title' => $this->daftar[$kode]['judul'],
            'kode' => $kode,
            'item' => $this->daftar[$kode],
            'page_scripts' => [
                'assets/web/algoritma.js'
            ]
        ]);
    }

    private function tampilkan($view, array $data)
    {
        $data['konten'] = 'web/algoritma/' . $view;

        // Kerangka halaman publik (bilah atas, kartu, footer) memakai gaya yang sama dengan Smart MatNeo.
        $data['page_styles'] = [
            'assets/web/matneo.css',
            'assets/web/algoritma.css'
        ];

        $this->load->view('web/algoritma/layout', $data);
    }
}
