<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Sinyal realtime rujukan melalui Pusher Channels: rujukan baru ke faskes tujuan,
 * dan jawaban (diterima/ditolak/dialihkan) ke faskes perujuk.
 *
 * Pusher adalah layanan pihak ketiga, jadi yang dikirim hanya ID kunjungan. Browser
 * mengambil rinciannya dari server EMNIRA dengan sesi login masing-masing.
 */
class Notifikasi_rujukan
{
    const EVENT_BARU = 'rujukan-baru';
    const EVENT_JAWABAN = 'rujukan-dijawab';

    private $app_id;
    private $key;
    private $secret;
    private $cluster;

    public function __construct()
    {
        $ci = &get_instance();
        $ci->config->load('pusher');

        $this->app_id = (string) $ci->config->item('pusher_app_id');
        $this->key = (string) $ci->config->item('pusher_key');
        $this->secret = (string) $ci->config->item('pusher_secret');
        $this->cluster = (string) $ci->config->item('pusher_cluster');
    }

    public function aktif()
    {
        return $this->app_id !== ''
            && $this->key !== ''
            && $this->secret !== ''
            && $this->cluster !== '';
    }

    public function channel($id_faskes)
    {
        return 'private-faskes-' . (int) $id_faskes;
    }

    /**
     * Konfigurasi yang aman dibuka di browser (tanpa secret).
     *
     * @param string $mode masuk (rumah sakit) | jawaban (puskesmas), dari Akses_rujukan::mode_notifikasi()
     */
    public function konfigurasi_browser($id_faskes, $mode = 'masuk')
    {
        return [
            'key' => $this->aktif() ? $this->key : '',
            'cluster' => $this->cluster,
            'channel' => $this->channel($id_faskes),
            'mode' => $mode,
            'event' => $mode === 'jawaban' ? self::EVENT_JAWABAN : self::EVENT_BARU
        ];
    }

    /**
     * Tanda tangan langganan private channel; null bila socket ID tidak valid.
     */
    public function otorisasi($socket_id, $channel)
    {
        if (!$this->aktif() || preg_match('/^[0-9]+\.[0-9]+$/D', $socket_id) !== 1) {
            return null;
        }

        return $this->key . ':' . hash_hmac('sha256', $socket_id . ':' . $channel, $this->secret);
    }

    public function kirim_baru($id_kunjungan, $id_faskes_tujuan)
    {
        return $this->kirim(self::EVENT_BARU, $id_kunjungan, $id_faskes_tujuan);
    }

    /**
     * Dipanggil saat faskes tujuan menerima, menolak, atau mengalihkan rujukan.
     */
    public function kirim_jawaban($id_kunjungan, $id_faskes_perujuk)
    {
        return $this->kirim(self::EVENT_JAWABAN, $id_kunjungan, $id_faskes_perujuk);
    }

    /**
     * Kegagalan hanya dicatat ke log: status rujukan sudah tersimpan dan browser penerima
     * tetap menemukannya lewat pengecekan berkala.
     */
    private function kirim($event, $id_kunjungan, $id_faskes)
    {
        if (!$this->aktif() || (int) $id_faskes <= 0) {
            return false;
        }

        $body = json_encode([
            'name' => $event,
            'channels' => [$this->channel($id_faskes)],
            'data' => json_encode(['id_kunjungan' => (int) $id_kunjungan])
        ]);

        $ch = curl_init($this->url_event($body, time()));

        // Timeout pendek agar perujuk tidak menunggu saat Pusher bermasalah.
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 3
        ]);

        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false || $status !== 200) {
            log_message(
                'error',
                'Notifikasi Pusher gagal untuk kunjungan ' . (int) $id_kunjungan
                    . ': HTTP ' . $status . ' ' . ($response === false ? curl_error($ch) : $response)
            );

            return false;
        }

        return true;
    }

    /**
     * URL bertanda tangan sesuai protokol HTTP API Pusher; parameter wajib urut abjad.
     */
    private function url_event($body, $waktu)
    {
        $path = '/apps/' . $this->app_id . '/events';
        $query = http_build_query([
            'auth_key' => $this->key,
            'auth_timestamp' => $waktu,
            'auth_version' => '1.0',
            'body_md5' => md5($body)
        ], '', '&');
        $signature = hash_hmac('sha256', "POST\n" . $path . "\n" . $query, $this->secret);

        return 'https://api-' . $this->cluster . '.pusher.com' . $path
            . '?' . $query . '&auth_signature=' . $signature;
    }
}
