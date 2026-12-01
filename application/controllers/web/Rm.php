<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Web_Controller.php';

class Rm extends Web_Controller
{
    const PER_PAGE = 15;

    // Rumus Naegele: HPL = HPHT + 280 hari (40 minggu).
    const DURASI_KEHAMILAN_HARI = 280;

    // Batas usia kehamilan yang masuk akal untuk hasil USG (minggu).
    const USG_MINGGU_MIN = 4;
    const USG_MINGGU_MAKS = 42;

    private $fields = [
        'no_rm',
        'nama',
        'alamat',
        'tgl_lahir',
        'tgl_reg',
        'lokasi',
        'id_faskes_perujuk',
        'id_faskes_tujuan',
        'hpht',
        'dasar_usia_kehamilan',
        'tgl_usg',
        'usg_minggu',
        'usg_hari'
    ];

    private $faskes_fields = [
        'id_faskes_perujuk' => 'Faskes perujuk',
        'id_faskes_tujuan' => 'Faskes tujuan'
    ];

    public function __construct()
    {
        parent::__construct();

        // Pendaftaran pasien dan rujukan keluar adalah menu FKTP.
        $this->require_menu('fktp');

        $this->load->model('web/Kunjungan_model', 'kunjungan');
        $this->load->model('web/Observasi_model', 'observasi');
        $this->load->library('form_validation');
        $this->config->load('rujukan_status');
    }

    public function index()
    {
        $search = $this->input->get('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 255) : '';

        $page = $this->input->get('page');
        $page = is_string($page) && ctype_digit($page) ? max(1, (int) $page) : 1;

        $status_rujukan = $this->config->item('status_rujukan');
        $status = $this->input->get('status');
        $status = is_string($status) && isset($status_rujukan[$status]) ? $status : null;

        // Daftar ini berisi pasien yang dirujuk OLEH faskes user; rujukan yang diterima ada di menu Rujukan masuk.
        $faskes_id = $this->akses->faskes_id();
        $jumlah_status = $this->kunjungan->count_per_status($search, $faskes_id);
        $total = $status === null
            ? array_sum($jumlah_status)
            : (isset($jumlah_status[$status]) ? $jumlah_status[$status] : 0);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);

        $patients = $this->kunjungan->listing($search, self::PER_PAGE, ($page - 1) * self::PER_PAGE, $faskes_id, $status);
        $ids = array_column($patients, 'id_kunjungan');
        $ditolak = $this->kunjungan->ids_ditolak($ids);

        // Skor MEOWS terakhir membantu petugas melihat pasien yang memburuk langsung dari daftar.
        $observasi = $this->observasi->terakhir_per_kunjungan($ids, 1);

        foreach ($patients as &$patient) {
            $id = (int) $patient['id_kunjungan'];
            $patient['can_edit'] = $this->akses->can_edit($patient);
            $patient['penolakan'] = isset($ditolak[$id]) ? $ditolak[$id] : null;
            $patient['meows'] = isset($observasi[$id]) ? $observasi[$id][0] : null;
        }
        unset($patient);

        $this->render('web/rm/index', [
            'page_title' => 'Identitas pasien',
            'active_menu' => 'rm',
            'patients' => $patients,
            'faskes_options' => $this->kunjungan->faskes_options(),
            'faskes_user' => $faskes_id,
            'status_rujukan' => $status_rujukan,
            'status_aktif' => $status,
            'jumlah_status' => $jumlah_status,
            'search' => $search,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => self::PER_PAGE,
            'durasi_kehamilan' => self::DURASI_KEHAMILAN_HARI,
            'form_state' => $this->session->flashdata('patient_form'),
            'page_scripts' => [
                'assets/web/rm.js'
            ]
        ]);
    }

    public function save()
    {
        $this->require_post();

        $raw_id = $this->input->post('id_kunjungan');
        if (!is_string($raw_id) || !$this->is_valid_id($raw_id, true)) {
            show_error('ID kunjungan tidak valid.', 400);
        }

        $id = (int) $raw_id;
        if ($id > 0) {
            $existing = $this->kunjungan->find($id);

            if (!$existing || !$this->akses->can_view($existing)) {
                show_404();
            }

            if (!$this->akses->can_edit($existing)) {
                $this->session->set_flashdata('error', 'Rujukan sudah dikirim; identitas pasien tidak dapat diubah.');
                redirect('web/rm');

                return;
            }
        }

        $data = [];
        foreach ($this->fields as $field) {
            $value = $this->input->post($field);
            if ($value !== null && !is_string($value)) {
                show_error('Format data tidak valid.', 400);
            }

            $data[$field] = trim((string) $value);
        }

        // Dasar usia kehamilan bawaan HPHT; USG dipakai bila HPHT tidak pasti.
        if ($data['dasar_usia_kehamilan'] === '') {
            $data['dasar_usia_kehamilan'] = 'hpht';
        }

        // Faskes perujuk selalu faskes user yang login; hanya administrator yang boleh memilih.
        if (!$this->akses->is_admin()) {
            $data['id_faskes_perujuk'] = (string) $this->akses->faskes_id();
        }

        $this->form_validation->set_data($data);
        $this->form_validation->set_rules('no_rm', 'No. RM', 'required|max_length[255]');
        $this->form_validation->set_rules('nama', 'Nama pasien', 'required|max_length[255]');
        $this->form_validation->set_rules('alamat', 'Alamat', 'max_length[65535]');
        $this->form_validation->set_rules('tgl_reg', 'Tanggal registrasi', 'required');
        $this->form_validation->set_rules('lokasi', 'Lokasi', 'max_length[255]');

        foreach ($this->faskes_fields as $field => $label) {
            $this->form_validation->set_rules(
                $field,
                $label,
                'integer|greater_than[0]|less_than_equal_to[2147483647]'
            );
        }

        $valid = $this->form_validation->run();
        $errors = array_values($this->form_validation->error_array());
        $errors = array_merge($errors, $this->validate_dates($data));
        $errors = array_merge($errors, $this->validate_usg($data));

        // Faskes perujuk tidak memiliki foreign key, jadi keberadaannya dicek di sini.
        if ($valid) {
            foreach ($this->faskes_fields as $field => $label) {
                if (
                    $data[$field] !== ''
                    && !$this->kunjungan->faskes_exists((int) $data[$field])
                ) {
                    $errors[] = $label . ' yang dipilih tidak tersedia. Silakan pilih kembali.';
                }
            }

            if (
                $data['id_faskes_perujuk'] !== ''
                && $data['id_faskes_perujuk'] === $data['id_faskes_tujuan']
            ) {
                $errors[] = 'Faskes tujuan harus berbeda dengan faskes perujuk.';
            }
        }

        if (!$valid || $errors) {
            $this->form_error($id, $data, $errors);

            return;
        }

        // Kolom opsional disimpan sebagai NULL agar konsisten dengan data dari API.
        foreach ($data as $field => $value) {
            if ($value === '' && $field !== 'no_rm' && $field !== 'nama') {
                $data[$field] = null;
            }
        }

        foreach (['usg_minggu', 'usg_hari'] as $field) {
            if ($data[$field] !== null) {
                $data[$field] = (int) $data[$field];
            }
        }

        foreach (array_keys($this->faskes_fields) as $field) {
            if ($data[$field] !== null) {
                $data[$field] = (int) $data[$field];
            }
        }

        // HPL dan usia kehamilan selalu dihitung ulang di server agar tidak bergantung pada browser.
        $data = array_merge($data, $this->calculate_pregnancy($data));

        if (!$this->kunjungan->save($id, $data)) {
            $this->form_error($id, $data, ['Data gagal disimpan. Periksa kembali isian dan coba lagi.']);

            return;
        }

        if ($id > 0) {
            $this->audit('ubah_pasien', $id);
        } else {
            $this->audit('tambah_pasien', (int) $this->db->insert_id(), 'RM ' . $data['no_rm']);
        }

        $this->session->set_flashdata(
            'success',
            $id > 0 ? 'Identitas pasien berhasil diperbarui.' : 'Identitas pasien berhasil ditambahkan.'
        );
        redirect('web/rm');
    }

    public function delete($id = '')
    {
        $this->require_post();

        $existing = $this->is_valid_id((string) $id, false) ? $this->kunjungan->find((int) $id) : null;
        if (!$existing || !$this->akses->can_view($existing)) {
            show_404();
        }

        if (!$this->akses->can_edit($existing)) {
            $this->session->set_flashdata('error', 'Rujukan sudah dikirim; data pasien tidak dapat dihapus.');
            redirect('web/rm');

            return;
        }

        // t_rm tidak memiliki foreign key ke t_kunjungan, jadi relasinya dijaga di sini.
        if ($this->kunjungan->used_by_rm((int) $id)) {
            $this->session->set_flashdata(
                'error',
                'Identitas pasien tidak dapat dihapus karena sudah memiliki data rujukan.'
            );
            redirect('web/rm');

            return;
        }

        if ($this->kunjungan->delete((int) $id)) {
            // Kunjungan sudah terhapus, jadi identitas pasien disimpan di keterangan log.
            $this->audit('hapus_pasien', null, 'ID ' . (int) $id . ' · RM ' . $existing['no_rm'] . ' · ' . $existing['nama']);
            $this->session->set_flashdata('success', 'Identitas pasien berhasil dihapus.');
        } else {
            $this->session->set_flashdata(
                'error',
                'Identitas pasien tidak dapat dihapus. Data mungkin masih digunakan oleh data lain.'
            );
        }

        redirect('web/rm');
    }

    private function validate_dates(array $data)
    {
        $errors = [];
        $today = date('Y-m-d');

        if ($data['tgl_reg'] !== '' && !$this->is_valid_date($data['tgl_reg'])) {
            $errors[] = 'Tanggal registrasi tidak valid.';
        }

        if ($data['tgl_lahir'] !== '') {
            if (!$this->is_valid_date($data['tgl_lahir'])) {
                $errors[] = 'Tanggal lahir tidak valid.';
            } elseif ($data['tgl_lahir'] > $today) {
                $errors[] = 'Tanggal lahir tidak boleh melebihi hari ini.';
            }
        }

        if ($data['hpht'] !== '') {
            if (!$this->is_valid_date($data['hpht'])) {
                $errors[] = 'HPHT tidak valid.';
            } elseif ($data['hpht'] > $today) {
                $errors[] = 'HPHT tidak boleh melebihi hari ini.';
            } elseif (
                $this->is_valid_date($data['tgl_reg'])
                && $data['hpht'] > $data['tgl_reg']
            ) {
                $errors[] = 'HPHT tidak boleh melebihi tanggal registrasi.';
            }
        }

        return $errors;
    }

    /**
     * Data USG wajib lengkap bila dipakai sebagai dasar; bila diisi sebagai catatan, tetap harus sah.
     */
    private function validate_usg(array $data)
    {
        $errors = [];
        $dasar = $data['dasar_usia_kehamilan'];
        $terisi = $data['tgl_usg'] !== '' || $data['usg_minggu'] !== '' || $data['usg_hari'] !== '';

        if (!in_array($dasar, ['hpht', 'usg'], true)) {
            return ['Dasar usia kehamilan tidak valid.'];
        }

        if ($dasar === 'usg' && ($data['tgl_usg'] === '' || $data['usg_minggu'] === '')) {
            $errors[] = 'Tanggal USG dan usia kehamilan menurut USG wajib diisi bila USG dipakai sebagai dasar.';
        }

        if (!$terisi) {
            return $errors;
        }

        if ($data['tgl_usg'] !== '') {
            if (!$this->is_valid_date($data['tgl_usg'])) {
                $errors[] = 'Tanggal USG tidak valid.';
            } elseif ($data['tgl_usg'] > date('Y-m-d')) {
                $errors[] = 'Tanggal USG tidak boleh melebihi hari ini.';
            } elseif ($this->is_valid_date($data['tgl_reg']) && $data['tgl_usg'] > $data['tgl_reg']) {
                $errors[] = 'Tanggal USG tidak boleh melebihi tanggal registrasi.';
            }
        }

        if (
            $data['usg_minggu'] !== ''
            && (
                !ctype_digit($data['usg_minggu'])
                || (int) $data['usg_minggu'] < self::USG_MINGGU_MIN
                || (int) $data['usg_minggu'] > self::USG_MINGGU_MAKS
            )
        ) {
            $errors[] = 'Usia kehamilan USG harus ' . self::USG_MINGGU_MIN . '–' . self::USG_MINGGU_MAKS . ' minggu.';
        }

        if ($data['usg_hari'] !== '' && (!ctype_digit($data['usg_hari']) || (int) $data['usg_hari'] > 6)) {
            $errors[] = 'Hari pada usia kehamilan USG harus 0–6.';
        }

        return $errors;
    }

    /**
     * HPL dan usia kehamilan per tanggal registrasi, dari HPHT (Naegele) atau dari USG.
     * Dari USG: usia saat registrasi = usia saat USG + selisih hari USG ke registrasi,
     * dan HPL = tanggal USG + sisa hari menuju 40 minggu.
     */
    private function calculate_pregnancy(array $data)
    {
        $kosong = [
            'hpl' => null,
            'usia_kehamilan' => null
        ];

        // Usia kehamilan dicatat per tanggal registrasi kunjungan, bukan per hari ini.
        $reference = DateTime::createFromFormat('!Y-m-d', $data['tgl_reg']);

        if ($data['dasar_usia_kehamilan'] === 'usg') {
            $tgl_usg = DateTime::createFromFormat('!Y-m-d', $data['tgl_usg']);
            $hari_saat_usg = $data['usg_minggu'] * 7 + (int) $data['usg_hari'];
            $days = $hari_saat_usg + (int) $tgl_usg->diff($reference)->days;
            $hpl = (clone $tgl_usg)->modify('+' . (self::DURASI_KEHAMILAN_HARI - $hari_saat_usg) . ' days');
        } elseif ($data['hpht'] !== null) {
            $start = DateTime::createFromFormat('!Y-m-d', $data['hpht']);
            $days = (int) $start->diff($reference)->days;
            $hpl = (clone $start)->modify('+' . self::DURASI_KEHAMILAN_HARI . ' days');
        } else {
            return $kosong;
        }

        return [
            'hpl' => $hpl->format('Y-m-d'),
            'usia_kehamilan' => intdiv($days, 7) . ' minggu ' . ($days % 7) . ' hari'
        ];
    }

    private function is_valid_id($value, $allow_zero)
    {
        $pattern = $allow_zero ? '/^(0|[1-9][0-9]*)$/D' : '/^[1-9][0-9]*$/D';

        return preg_match($pattern, $value) === 1 && (float) $value <= 2147483647;
    }

    private function is_valid_date($value)
    {
        $date = DateTime::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function form_error($id, array $data, array $errors)
    {
        $data['id_kunjungan'] = $id;
        $this->session->set_flashdata('patient_form', [
            'data' => $data,
            'errors' => $errors
        ]);
        redirect('web/rm');
    }

    private function require_post()
    {
        if ($this->input->method() !== 'post') {
            $this->output->set_header('Allow: POST');
            show_error('Gunakan metode POST.', 405);
        }
    }
}
