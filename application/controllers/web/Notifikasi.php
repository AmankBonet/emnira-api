<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Web_Controller.php';

/**
 * Endpoint JSON notifikasi rujukan: rujukan baru untuk rumah sakit, jawaban rujukan untuk puskesmas.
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
     * Daftar yang perlu diberitahukan ke user: rujukan belum diterima (rumah sakit)
     * atau jawaban rujukan yang belum ditindaklanjuti (puskesmas).
     */
    public function rujukan()
    {
        $mode = $this->akses->mode_notifikasi();

        if ($mode === null) {
            return $this->json(403, ['message' => 'Notifikasi tidak tersedia untuk akun ini.']);
        }

        $this->load->model('web/Kunjungan_model', 'kunjungan');
        $faskes_id = $this->akses->faskes_id();

        $rujukan = $mode === 'jawaban'
            ? array_map([$this, 'item_jawaban'], $this->kunjungan->jawaban_rujukan($faskes_id))
            : array_map([$this, 'item_masuk'], $this->kunjungan->menunggu_diterima($faskes_id));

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

    private function item_masuk(array $row)
    {
        return [
            // Waktu kirim ikut menjadi kunci agar rujukan yang dikirim ulang diberitahukan lagi.
            'kunci' => $row['id_kunjungan'] . '|' . $row['waktu_dikirim'],
            'judul' => $row['nama_faskes_perujuk'] ?: 'Faskes perujuk',
            'rincian' => $this->jenis($row['jenis']) . ' · dikirim ' . $this->waktu($row['waktu_dikirim']),
            'warna' => 'danger',
            'tombol' => 'Buka rujukan',
            'url' => site_url('web/rujukan/' . (int) $row['id_kunjungan'])
        ];
    }

    private function item_jawaban(array $row)
    {
        $status = [
            'diterima' => ['DITERIMA', 'success', 'Siapkan keberangkatan'],
            'ditolak' => ['DITOLAK', 'danger', 'Lihat alasan'],
            'dialihkan' => ['DIALIHKAN', 'warning', 'Lihat faskes pengganti']
        ];
        list($label, $warna, $tombol) = $status[$row['status']];

        // Nama pasien ditampilkan karena puskesmas bisa merujuk beberapa pasien sekaligus.
        return [
            'kunci' => $row['kunci'],
            'judul' => ($row['nama'] ?: 'Pasien') . ' — ' . $label,
            'rincian' => $this->jenis($row['jenis']) . ' · ' . ($row['nama_faskes_tujuan'] ?: 'Faskes tujuan')
                . ' · ' . $this->waktu($row['waktu']),
            'warna' => $warna,
            'tombol' => $tombol,
            'url' => site_url('web/rm/' . (int) $row['id_kunjungan'])
        ];
    }

    private function jenis($jenis)
    {
        return $jenis === 'neonatal' ? 'Neonatal' : 'Maternal';
    }

    private function waktu($waktu)
    {
        return $waktu ? date('d/m/Y H:i', strtotime($waktu)) . ' WIB' : '-';
    }

    private function json($status, array $data)
    {
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data));
    }
}
