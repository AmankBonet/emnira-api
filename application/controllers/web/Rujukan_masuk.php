<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Web_Controller.php';

/**
 * Rujukan masuk untuk faskes tujuan: daftar, ringkasan SBAR (baca saja),
 * menerima / menolak / mengalihkan rujukan, mencatat kedatangan, dan mengisi umpan balik.
 */
class Rujukan_masuk extends Web_Controller
{
    // Toleransi jam perangkat yang sedikit berbeda dengan server.
    const TOLERANSI_WAKTU_DETIK = 300;

    const MAKS_UMPAN_BALIK = 2000;

    // Urutan kegawatan untuk mengurutkan daftar: zona merah paling atas.
    private $urutan_zona = [
        'merah' => 0,
        'kuning' => 1,
        'normal' => 2
    ];

    public function __construct()
    {
        parent::__construct();

        // Rujukan masuk adalah menu rumah sakit (FKRTL).
        $this->require_menu('fkrtl');

        $this->config->load('rujukan_status');
        $this->config->load('obstetri');
        $this->config->load('stabilisasi');
        $this->load->model('web/Kunjungan_model', 'kunjungan');
        $this->load->model('web/Dokter_model', 'dokter_m');
        $this->load->model('web/Obstetri_model', 'obstetri');
        $this->load->model('web/Observasi_model', 'observasi');
        $this->load->model('web/Stabilisasi_model', 'stabilisasi');
        $this->load->library('meows');
    }

    public function index()
    {
        $mode = $this->input->get('status');
        $mode = $mode === 'selesai' ? 'selesai' : 'aktif';
        $faskes_id = $this->akses->faskes_id();

        $rows = $this->kunjungan->listing_masuk($faskes_id, $mode);
        $observasi = $this->observasi->terakhir_per_kunjungan(array_column($rows, 'id_kunjungan'));

        foreach ($rows as &$row) {
            $id = (int) $row['id_kunjungan'];
            $row['observasi'] = isset($observasi[$id]) ? $observasi[$id] : [];
            $row['diagnosis'] = array_column($this->stabilisasi->diagnosis_kunjungan($id), 'nama');
            $row['kepatuhan'] = $this->kepatuhan($id);
        }
        unset($row);

        // Yang belum diterima paling atas, lalu zona paling gawat, lalu yang paling baru dikirim.
        if ($mode === 'aktif') {
            usort($rows, function ($a, $b) {
                $status = strcmp($a['status_rujukan'] === 'dikirim' ? '0' : '1', $b['status_rujukan'] === 'dikirim' ? '0' : '1');
                if ($status !== 0) {
                    return $status;
                }

                $zona = $this->rank_zona($a) - $this->rank_zona($b);

                return $zona !== 0 ? $zona : strcmp($b['waktu_dikirim'], $a['waktu_dikirim']);
            });
        }

        $this->render('web/rujukan/index', [
            'page_title' => 'Rujukan masuk',
            'active_menu' => 'rujukan',
            'rows' => $rows,
            'mode' => $mode,
            'status_rujukan' => $this->config->item('status_rujukan'),
            'target_tiba_menit' => (int) $this->config->item('target_tiba_menit'),
            'page_scripts' => [
                'assets/web/rujukan.js'
            ]
        ]);
    }

    public function detail($id = '')
    {
        $patient = $this->load_kunjungan($id);

        // Data ringkasan disusun library yang sama dengan dokumen PDF.
        $this->load->library('ringkasan_rujukan');
        $data = $this->ringkasan_rujukan->build($patient);

        // Bayi: isi utama diganti lembar SBAR neonatus; status, terima/tolak, dan umpan balik tetap sama.
        $is_bayi = $patient['jenis'] === 'neonatal';
        $data['is_bayi'] = $is_bayi;
        $data['lembar_bayi'] = null;
        $data['page_scripts'] = ['assets/web/rujukan.js'];

        if ($is_bayi) {
            $this->load->library('ringkasan_neonatal');
            $lembar = $this->ringkasan_neonatal->build($patient);
            $data['lembar_bayi'] = $lembar;
            $data['flags'] = $lembar['flags'];
            $data['umur'] = $lembar['umur'];
            $data['page_scripts'][] = 'assets/web/sbar-salin.js';
        }

        $this->audit('lihat_rujukan', (int) $patient['id_kunjungan']);

        // Pilihan faskes pengganti bila rujukan dialihkan: semua faskes selain perujuk dan diri sendiri.
        $faskes_saran = array_values(array_filter(
            $this->kunjungan->faskes_options(),
            function ($faskes) use ($patient) {
                return (int) $faskes['id_faskes'] !== (int) $patient['id_faskes_perujuk']
                    && (int) $faskes['id_faskes'] !== (int) $patient['id_faskes_tujuan'];
            }
        ));

        $boleh_terima = $this->akses->can_receive($patient);

        $this->render('web/rujukan/detail', array_merge($data, [
            'page_title' => 'Rujukan · ' . $patient['nama'],
            'active_menu' => 'rujukan',
            'patient' => $patient,
            'peran' => $this->akses->peran($patient),
            'boleh_terima' => $boleh_terima,
            // Dokter mengikuti faskes tujuan, bukan faskes user, agar benar saat dibuka administrator.
            'dokter_options' => $boleh_terima
                ? $this->dokter_m->aktif((int) $patient['id_faskes_tujuan'])
                : [],
            'boleh_tolak' => $this->akses->can_reject($patient),
            'boleh_tiba' => $this->akses->can_record_arrival($patient),
            'boleh_umpan_balik' => $this->akses->can_give_feedback($patient),
            'faskes_saran' => $faskes_saran,
            'maks_umpan_balik' => self::MAKS_UMPAN_BALIK
        ]));
    }

    public function terima($id = '')
    {
        $this->require_post();
        $patient = $this->load_kunjungan($id);
        $id = (int) $patient['id_kunjungan'];

        if (!$this->akses->can_receive($patient)) {
            $this->session->set_flashdata('error', 'Rujukan ini tidak dapat diterima (mungkin sudah diterima atau dibatalkan).');
            redirect('web/rujukan/' . $id);
        }

        $catatan = $this->teks_post('catatan_penerimaan');
        $dokter = $this->dokter_arahan((int) $patient['id_faskes_tujuan']);

        if (mb_strlen($catatan) > 500) {
            $this->session->set_flashdata('error', 'Catatan penerimaan maksimal 500 karakter.');
            redirect('web/rujukan/' . $id);
        }

        if ($dokter === null) {
            $this->session->set_flashdata('error', 'Dokter yang dipilih tidak tersedia lagi. Pilih kembali.');
            redirect('web/rujukan/' . $id);
        }

        // Dokter yang memberi arahan wajib dicatat agar perujuk tahu siapa penanggung jawab klinisnya.
        if ($dokter === '' || mb_strlen($dokter) > 150) {
            $this->session->set_flashdata('error', 'Dokter pemberi arahan wajib dipilih atau diketik (maksimal 150 karakter).');
            redirect('web/rujukan/' . $id);
        }

        // Kesiapan RS wajib dinyatakan agar perujuk tahu apa yang menunggu pasien
        // (contoh: darah belum tersedia berarti perlu membawa donor/sampel).
        $kesiapan = [];
        foreach ($this->config->item('kesiapan_rs') as $field => $label) {
            $nilai = $this->teks_post($field);

            if (!in_array($nilai, ['1', '0'], true)) {
                $this->session->set_flashdata('error', 'Nyatakan ketersediaan ' . mb_strtolower($label) . '.');
                redirect('web/rujukan/' . $id);
            }

            $kesiapan[$field] = (int) $nilai;
        }

        $berhasil = $this->kunjungan->ubah_status($id, 'dikirim', array_merge([
            'status_rujukan' => 'diterima',
            'waktu_diterima' => date('Y-m-d H:i:s'),
            'id_user_penerima' => (int) $this->web_user['id_user'],
            'catatan_penerimaan' => $catatan === '' ? null : $catatan,
            'dokter_arahan' => $dokter
        ], $kesiapan));

        if ($berhasil) {
            $this->audit('terima', $id, 'Arahan: ' . $dokter);

            // Puskesmas perujuk diberi alarm agar pasien segera diberangkatkan.
            $this->load->library('notifikasi_rujukan');
            $this->notifikasi_rujukan->kirim_jawaban($id, (int) $patient['id_faskes_perujuk']);
        }

        $this->session->set_flashdata(
            $berhasil ? 'success' : 'error',
            $berhasil
                ? 'Rujukan ' . $patient['nama'] . ' diterima. Faskes perujuk dapat melihat statusnya.'
                : 'Rujukan gagal diterima; status sudah berubah. Muat ulang halaman.'
        );
        redirect('web/rujukan/' . $id);
    }

    /**
     * Nama dokter dari daftar faskes tujuan, atau dari isian ketik untuk "Dokter lain"
     * (contoh dokter jaga pengganti) dan faskes yang belum punya daftar dokter.
     *
     * @return string|null null bila dokter yang dipilih tidak aktif atau bukan milik faskes tujuan
     */
    private function dokter_arahan($id_faskes_tujuan)
    {
        $pilihan = $this->teks_post('id_dokter');

        if ($pilihan === '' || $pilihan === 'lain') {
            return $this->teks_post('dokter_arahan');
        }

        foreach ($this->dokter_m->aktif($id_faskes_tujuan) as $dokter) {
            if ((string) $dokter['id_dokter'] === $pilihan) {
                return $dokter['nama'];
            }
        }

        return null;
    }

    public function tiba($id = '')
    {
        $this->require_post();
        $patient = $this->load_kunjungan($id);
        $id = (int) $patient['id_kunjungan'];

        if (!$this->akses->can_record_arrival($patient)) {
            $this->session->set_flashdata('error', 'Kedatangan hanya dapat dicatat untuk rujukan yang sudah diterima.');
            redirect('web/rujukan/' . $id);
        }

        $waktu = $this->input->post('waktu_tiba');
        $waktu = is_string($waktu) ? trim($waktu) : '';
        $waktu_obj = DateTime::createFromFormat('!Y-m-d\TH:i', $waktu);

        $error = null;
        if (!$waktu_obj || $waktu_obj->format('Y-m-d\TH:i') !== $waktu) {
            $error = 'Waktu kedatangan tidak valid.';
        } elseif ($waktu_obj->getTimestamp() > time() + self::TOLERANSI_WAKTU_DETIK) {
            $error = 'Waktu kedatangan tidak boleh melebihi waktu sekarang.';
        } elseif ($waktu_obj->getTimestamp() < strtotime(substr($patient['waktu_dikirim'], 0, 16))) {
            // Input hanya sampai menit, jadi pembanding juga dibulatkan ke menit pengiriman.
            $error = 'Waktu kedatangan tidak boleh sebelum rujukan dikirim.';
        }

        if ($error) {
            $this->session->set_flashdata('error', $error);
            redirect('web/rujukan/' . $id);
        }

        $berhasil = $this->kunjungan->ubah_status($id, 'diterima', [
            'status_rujukan' => 'tiba',
            'waktu_tiba' => $waktu_obj->format('Y-m-d H:i:00'),
            'id_user_kedatangan' => (int) $this->web_user['id_user']
        ]);

        if ($berhasil) {
            $this->audit('tiba', $id);
        }

        $this->session->set_flashdata(
            $berhasil ? 'success' : 'error',
            $berhasil ? 'Kedatangan ' . $patient['nama'] . ' tercatat.' : 'Kedatangan gagal dicatat; muat ulang halaman.'
        );
        redirect('web/rujukan/' . $id);
    }

    /**
     * Menolak rujukan (tidak dapat dilayani) atau mengalihkan ke faskes lain.
     * Rujukan kembali ke faskes perujuk sebagai draf beserta alasannya.
     */
    public function tolak($id = '')
    {
        $this->require_post();
        $patient = $this->load_kunjungan($id);
        $id = (int) $patient['id_kunjungan'];

        if (!$this->akses->can_reject($patient)) {
            $this->session->set_flashdata('error', 'Rujukan ini tidak dapat ditolak (mungkin sudah diterima atau dibatalkan).');
            redirect('web/rujukan/' . $id);
        }

        $jenis = $this->teks_post('jenis');
        $alasan = $this->teks_post('alasan');
        $saran = $this->teks_post('id_faskes_saran');

        $error = null;
        if (!in_array($jenis, ['ditolak', 'dialihkan'], true)) {
            $error = 'Pilih tolak atau alihkan.';
        } elseif ($alasan === '' || mb_strlen($alasan) > 500) {
            $error = 'Alasan wajib diisi (maksimal 500 karakter).';
        } elseif ($jenis === 'dialihkan' && !ctype_digit($saran)) {
            $error = 'Pilih faskes tujuan pengalihan.';
        } elseif (
            $jenis === 'dialihkan'
            && (
                !$this->kunjungan->faskes_is_active((int) $saran)
                || (int) $saran === (int) $patient['id_faskes_perujuk']
                || (int) $saran === (int) $patient['id_faskes_tujuan']
            )
        ) {
            $error = 'Faskes pengalihan tidak valid.';
        }

        if ($error) {
            $this->session->set_flashdata('error', $error);
            redirect('web/rujukan/' . $id);
        }

        $berhasil = $this->kunjungan->tolak($id, [
            'id_faskes' => (int) $patient['id_faskes_tujuan'],
            'jenis' => $jenis,
            'alasan' => $alasan,
            'id_faskes_saran' => $jenis === 'dialihkan' ? (int) $saran : null,
            'waktu' => date('Y-m-d H:i:s'),
            'id_user' => (int) $this->web_user['id_user']
        ]);

        if (!$berhasil) {
            $this->session->set_flashdata('error', 'Rujukan gagal ditolak; status sudah berubah. Muat ulang halaman.');
            redirect('web/rujukan/' . $id);
        }

        $this->audit($jenis === 'dialihkan' ? 'alihkan' : 'tolak', $id, $alasan);

        // Penolakan paling mendesak bagi perujuk karena harus segera mencari tujuan lain.
        $this->load->library('notifikasi_rujukan');
        $this->notifikasi_rujukan->kirim_jawaban($id, (int) $patient['id_faskes_perujuk']);

        // Setelah ditolak, rujukan kembali menjadi draf perujuk sehingga tidak lagi dapat dibuka di sini.
        $this->session->set_flashdata(
            'success',
            'Rujukan ' . $patient['nama'] . ($jenis === 'dialihkan' ? ' dialihkan' : ' ditolak')
                . ' dan dikembalikan ke ' . $patient['nama_faskes_perujuk'] . '.'
        );
        redirect('web/rujukan');
    }

    public function umpan_balik($id = '')
    {
        $this->require_post();
        $patient = $this->load_kunjungan($id);
        $id = (int) $patient['id_kunjungan'];

        if (!$this->akses->can_give_feedback($patient)) {
            $this->session->set_flashdata('error', 'Umpan balik hanya dapat diisi setelah pasien tiba.');
            redirect('web/rujukan/' . $id);
        }

        $teks = $this->teks_post('umpan_balik');

        if ($teks === '' || mb_strlen($teks) > self::MAKS_UMPAN_BALIK) {
            $this->session->set_flashdata('error', 'Umpan balik wajib diisi (maksimal ' . self::MAKS_UMPAN_BALIK . ' karakter).');
            redirect('web/rujukan/' . $id);
        }

        $berhasil = $this->kunjungan->simpan_umpan_balik($id, $teks, (int) $this->web_user['id_user']);

        if ($berhasil) {
            $this->audit('umpan_balik', $id);
        }

        $this->session->set_flashdata(
            $berhasil ? 'success' : 'error',
            $berhasil
                ? 'Umpan balik tersimpan dan dapat dibaca ' . $patient['nama_faskes_perujuk'] . '.'
                : 'Umpan balik gagal disimpan; muat ulang halaman.'
        );
        redirect('web/rujukan/' . $id);
    }

    private function teks_post($field)
    {
        $value = $this->input->post($field);

        return is_string($value) ? trim($value) : '';
    }

    private function kepatuhan($id_kunjungan)
    {
        $items = $this->stabilisasi->items(
            array_keys($this->stabilisasi->diagnosis_kunjungan($id_kunjungan)),
            $id_kunjungan
        );

        if (!$items) {
            return null;
        }

        $ringkasan = $this->stabilisasi->ringkasan(
            $items,
            $this->stabilisasi->pelaksanaan($id_kunjungan),
            $this->stabilisasi->trigger_merah($id_kunjungan),
            time()
        );

        return $ringkasan['persen'];
    }

    private function rank_zona(array $row)
    {
        $zona = $row['observasi'] ? $row['observasi'][0]['meows_zona'] : null;

        // Pasien tanpa observasi MEOWS diurutkan paling akhir; null tidak boleh dipakai sebagai key array (PHP 8.5).
        if ($zona === null || !isset($this->urutan_zona[$zona])) {
            return 3;
        }

        return $this->urutan_zona[$zona];
    }

    private function load_kunjungan($id)
    {
        if (!preg_match('/^[1-9][0-9]*$/D', (string) $id) || (float) $id > 2147483647) {
            show_404();
        }

        $patient = $this->kunjungan->find_detail((int) $id);

        // Ringkasan rujukan hanya untuk kunjungan yang sudah dikirim dan boleh dilihat user.
        if (!$patient || $patient['status_rujukan'] === 'draf' || !$this->akses->can_view($patient)) {
            show_404();
        }

        return $patient;
    }

    private function require_post()
    {
        if ($this->input->method() !== 'post') {
            $this->output->set_header('Allow: POST');
            show_error('Gunakan metode POST.', 405);
        }
    }
}
