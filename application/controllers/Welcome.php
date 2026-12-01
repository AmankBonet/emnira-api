<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Halaman depan publik (sebelum login): pilihan modul layanan EMNIRA.
 */
class Welcome extends CI_Controller
{
    public function index()
    {
        $this->load->view('web/landing', [
            'page_title' => 'Selamat datang'
        ]);
    }
}
