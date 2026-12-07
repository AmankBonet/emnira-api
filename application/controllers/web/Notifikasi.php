<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Web_Controller.php';

/**
 * Endpoint JSON untuk notifikasi rujukan baru di halaman web rumah sakit.
 */
class Notifikasi extends Web_Controller
{
    public function __construct()
    {
        parent::__construct();

        // Request latar belakang tidak boleh menghabiskan pesan flash milik halaman berikutnya.
        $flash = array_keys($this->session->flashdata());

        if ($flash) {
            $this->session->keep_flashdata($flash);
        }
    }

    /**
     * Rujukan yang belum diterima oleh faskes user.
     */
    public function rujukan()
    {
        if (!$this->akses->terima_notifikasi()) {
            return $this->json(403, ['message' => 'Notifikasi tidak tersedia untuk akun ini.']);
        }

        $this->load->model('web/Kunjungan_model', 'kunjungan');
        $rows = $this->kunjungan->menunggu_diterima($this->akses->faskes_id());

        $rujukan = array_map(function ($row) {
            return [
                // Waktu kirim ikut menjadi kunci agar rujukan yang dikirim ulang diberitahukan lagi.
                'kunci' => $row['id_kunjungan'] . '|' . $row['waktu_dikirim'],
                'jenis' => $row['jenis'] === 'neonatal' ? 'Neonatal' : 'Maternal',
                'faskes_asal' => $row['nama_faskes_perujuk'] ?: 'Faskes perujuk',
                'waktu' => $row['waktu_dikirim'] ? date('d/m/Y H:i', strtotime($row['waktu_dikirim'])) : '-',
                'url' => site_url('web/rujukan/' . (int) $row['id_kunjungan'])
            ];
        }, $rows);

        return $this->json(200, ['rujukan' => $rujukan]);
    }

    /**
     * Otorisasi private channel: user hanya boleh mendengarkan channel faskesnya sendiri.
     */
    public function otorisasi()
    {
        if ($this->input->method() !== 'post') {
            $this->output->set_header('Allow: POST');

            return $this->json(405, ['message' => 'Gunakan metode POST.']);
        }

        $this->load->library('notifikasi_rujukan');

        $socket_id = $this->input->post('socket_id');
        $channel = $this->input->post('channel_name');

        $boleh = $this->akses->terima_notifikasi()
            && is_string($socket_id)
            && $channel === $this->notifikasi_rujukan->channel($this->akses->faskes_id());
        $auth = $boleh ? $this->notifikasi_rujukan->otorisasi($socket_id, $channel) : null;

        if ($auth === null) {
            return $this->json(403, ['message' => 'Channel tidak diizinkan.']);
        }

        return $this->json(200, ['auth' => $auth]);
    }

    private function json($status, array $data)
    {
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data));
    }
}
