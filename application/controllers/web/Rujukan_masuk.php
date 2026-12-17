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

    const PER_PAGE = 25;

    // Tab daftar dan status rujukan yang ditampilkan; kunci = nilai ?status= pada URL.
    private $tab_status = [
        'aktif' => ['dikirim', 'diterima'],
        'dikirim' => ['dikirim'],
        'diterima' => ['diterima'],
        'selesai' => ['tiba']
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
        $this->load->model('web/Neonatus_monitoring_model', 'monitoring_bayi');
        $this->load->model('web/Stabilisasi_model', 'stabilisasi');
        $this->load->library('meows');
    }

    public function index()
    {
        $faskes_id = $this->akses->faskes_id();
        $daftar_perujuk = $this->kunjungan->perujuk_masuk($faskes_id);
        $filter = $this->filter_get(array_column($daftar_perujuk, 'id_faskes'));

        list($jumlah_tab, $jumlah_jenis) = $this->jumlah_masuk($faskes_id, $filter);
        $total = $jumlah_tab[$filter['tab']];

        $page = $this->input->get('page');
        $page = is_string($page) && ctype_digit($page) ? max(1, (int) $page) : 1;
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);

        $rows = $this->kunjungan->listing_masuk(
            $faskes_id,
            $filter,
            self::PER_PAGE,
            ($page - 1) * self::PER_PAGE
        );

        $this->render('web/rujukan/index', [
            'page_title' => 'Rujukan masuk',
            'active_menu' => 'rujukan',
            'rows' => $this->lengkapi_penilaian($rows),
            'filter' => $filter,
            'jumlah_tab' => $jumlah_tab,
            'jumlah_jenis' => $jumlah_jenis,
            'daftar_perujuk' => $daftar_perujuk,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => self::PER_PAGE,
            'semua_faskes' => $faskes_id === null,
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

    /**
     * Filter daftar dari URL; nilai yang tidak dikenal diabaikan.
     */
    private function filter_get(array $ids_perujuk)
    {
        $tab = $this->input->get('status');
        $tab = is_string($tab) && isset($this->tab_status[$tab]) ? $tab : 'aktif';

        $search = $this->input->get('q');
        $jenis = $this->input->get('jenis');
        $zona = $this->input->get('zona');
        $id_perujuk = $this->input->get('perujuk');

        $perujuk_dikenal = is_string($id_perujuk)
            && ctype_digit($id_perujuk)
            && in_array((int) $id_perujuk, array_map('intval', $ids_perujuk), true);

        return [
            'tab' => $tab,
            'status' => $this->tab_status[$tab],
            'search' => is_string($search) ? mb_substr(trim($search), 0, 255) : '',
            'jenis' => in_array($jenis, ['maternal', 'neonatal'], true) ? $jenis : null,
            'zona' => in_array($zona, ['merah', 'kuning', 'normal', 'belum'], true) ? $zona : null,
            'id_perujuk' => $perujuk_dikenal ? (int) $id_perujuk : null,
            'tanggal' => $this->tanggal_get()
        ];
    }

    /**
     * Angka tab status mengikuti filter jenis, dan angka jenis mengikuti tab status yang dibuka.
     *
     * @return array [jumlah per tab, jumlah per jenis]
     */
    private function jumlah_masuk($faskes_id, array $filter)
    {
        $baris = $this->kunjungan->count_masuk($faskes_id, array_merge($filter, [
            'status' => ['dikirim', 'diterima', 'tiba'],
            'jenis' => null
        ]));

        $per_tab = array_fill_keys(array_keys($this->tab_status), 0);
        $per_jenis = [
            'maternal' => 0,
            'neonatal' => 0
        ];

        foreach ($baris as $row) {
            if (in_array($row['status_rujukan'], $filter['status'], true)) {
                $per_jenis[$row['jenis']] += (int) $row['jumlah'];
            }

            if ($filter['jenis'] !== null && $row['jenis'] !== $filter['jenis']) {
                continue;
            }

            foreach ($this->tab_status as $tab => $status) {
                if (in_array($row['status_rujukan'], $status, true)) {
                    $per_tab[$tab] += (int) $row['jumlah'];
                }
            }
        }

        return [$per_tab, $per_jenis];
    }

    /**
     * Tambahkan skor terakhir, diagnosa kerja, dan capaian stabilisasi pada tiap baris.
     */
    private function lengkapi_penilaian(array $rows)
    {
        $ids = array_column($rows, 'id_kunjungan');
        $observasi = $this->observasi->terakhir_per_kunjungan($ids);
        $monitoring = $this->monitoring_bayi->terakhir_per_kunjungan($ids);

        foreach ($rows as &$row) {
            $id = (int) $row['id_kunjungan'];
            $row['observasi'] = isset($observasi[$id]) ? $observasi[$id] : [];
            $row['downes'] = isset($monitoring[$id]) ? $monitoring[$id] : null;
            $row['diagnosis'] = array_column($this->stabilisasi->diagnosis_kunjungan($id), 'nama');
            $row['kepatuhan'] = $this->kepatuhan($id);
        }
        unset($row);

        return $rows;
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
