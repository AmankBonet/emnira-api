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

    // Kehamilan ganda maksimal yang dapat dicatat (bayi ke-x dari y).
    const MAKS_BAYI = 5;

    // Toleransi jam perangkat yang sedikit berbeda dengan server.
    const TOLERANSI_WAKTU_DETIK = 300;

    // Batas panjang alasan penonaktifan, sama dengan kolom t_kunjungan.nonaktif_alasan.
    const MAKS_ALASAN_NONAKTIF = 255;

    const JENIS_KELAMIN = [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
        'ambigu' => 'Belum dapat ditentukan'
    ];

    private $bayi_fields = [
        'no_rm',
        'nama',
        'nik',
        'penjamin',
        'penjamin_keterangan',
        'jenis_kelamin',
        'waktu_lahir',
        'alamat',
        'tgl_reg',
        'lokasi',
        'id_faskes_perujuk',
        'id_faskes_tujuan',
        'id_kunjungan_ibu',
        'nama_ibu',
        'nik_ibu',
        'nama_ayah',
        'bayi_ke',
        'jumlah_bayi'
    ];

    private $fields = [
        'no_rm',
        'nama',
        'nik',
        'penjamin',
        'penjamin_keterangan',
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
        $this->load->model('web/Neonatus_monitoring_model', 'monitoring_bayi');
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

        // Tab "nonaktif" hanya untuk administrator: daftar kunjungan yang dinonaktifkan dan dapat dipulihkan.
        $nonaktif = $status === 'nonaktif' && $this->akses->is_admin();
        $status = is_string($status) && isset($status_rujukan[$status]) ? $status : null;

        // Filter jenis pasien: ibu (maternal) atau bayi baru lahir (neonatal); kosong = semua.
        $jenis = $this->input->get('jenis');
        $jenis = in_array($jenis, ['maternal', 'neonatal'], true) ? $jenis : null;

        $tanggal = $this->tanggal_get();

        // Daftar ini berisi pasien yang dirujuk OLEH faskes user; rujukan yang diterima ada di menu Rujukan masuk.
        $faskes_id = $this->akses->faskes_id();
        $jumlah_jenis = $this->kunjungan->count_per_jenis($search, $faskes_id, $nonaktif, $tanggal);
        $jumlah_status = $this->kunjungan->count_per_status($search, $faskes_id, $jenis, $tanggal);
        $jumlah_nonaktif = $this->akses->is_admin()
            ? $this->kunjungan->count_nonaktif($search, $faskes_id, $jenis, $tanggal)
            : 0;

        if ($nonaktif) {
            $total = $jumlah_nonaktif;
        } elseif ($status === null) {
            $total = array_sum($jumlah_status);
        } else {
            $total = isset($jumlah_status[$status]) ? $jumlah_status[$status] : 0;
        }

        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);

        $patients = $this->kunjungan->listing(
            $search,
            self::PER_PAGE,
            ($page - 1) * self::PER_PAGE,
            $faskes_id,
            $status,
            $jenis,
            $nonaktif,
            $tanggal
        );
        $ids = array_column($patients, 'id_kunjungan');
        $ditolak = $this->kunjungan->ids_ditolak($ids);

        // Skor MEOWS terakhir membantu petugas melihat pasien yang memburuk langsung dari daftar.
        $observasi = $this->observasi->terakhir_per_kunjungan($ids, 1);

        // Bayi memakai skor Downes sebagai pengganti MEOWS.
        $ids_bayi = array_column(array_filter($patients, function ($patient) {
            return $patient['jenis'] === 'neonatal';
        }), 'id_kunjungan');
        $monitoring = $this->monitoring_bayi->terakhir_per_kunjungan($ids_bayi);

        foreach ($patients as &$patient) {
            $id = (int) $patient['id_kunjungan'];
            $patient['can_edit'] = $this->akses->can_edit($patient);
            $patient['can_deactivate'] = $this->akses->can_deactivate($patient);
            $patient['can_restore'] = $this->akses->can_restore($patient);
            $patient['penolakan'] = isset($ditolak[$id]) ? $ditolak[$id] : null;
            $patient['meows'] = isset($observasi[$id]) ? $observasi[$id][0] : null;
            $patient['downes'] = isset($monitoring[$id]) ? $monitoring[$id] : null;
        }
        unset($patient);

        $this->render('web/rm/index', [
            'page_title' => 'Identitas pasien',
            'active_menu' => 'rm',
            'patients' => $patients,
            'faskes_options' => $this->kunjungan->faskes_options(),
            'faskes_user' => $faskes_id,
            'status_rujukan' => $status_rujukan,
            'status_aktif' => $nonaktif ? 'nonaktif' : $status,
            'jumlah_status' => $jumlah_status,
            'is_admin' => $this->akses->is_admin(),
            'jumlah_nonaktif' => $jumlah_nonaktif,
            'maks_alasan_nonaktif' => self::MAKS_ALASAN_NONAKTIF,
            'jenis_aktif' => $jenis,
            'jumlah_jenis' => $jumlah_jenis,
            'ibu_options' => $this->kunjungan->ibu_options($faskes_id),
            'jenis_kelamin_options' => self::JENIS_KELAMIN,
            'penjamin_options' => Kunjungan_model::PENJAMIN,
            'maks_bayi' => self::MAKS_BAYI,
            'search' => $search,
            'tanggal' => $tanggal,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => self::PER_PAGE,
            'durasi_kehamilan' => self::DURASI_KEHAMILAN_HARI,
            'form_state' => $this->session->flashdata('patient_form'),
            'bayi_state' => $this->session->flashdata('bayi_form'),
            'page_scripts' => [
                'assets/web/rm.js',
                'assets/web/rm-bayi.js'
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

            // Identitas bayi memakai form tersendiri (save_bayi).
            if ($existing['jenis'] !== 'maternal') {
                show_error('Gunakan form bayi baru lahir untuk mengubah data ini.', 400);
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
        $this->form_validation->set_rules('penjamin', 'Penjamin', 'required');
        $this->form_validation->set_rules('penjamin_keterangan', 'Nama penjamin', 'max_length[100]');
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
        $errors = array_merge($errors, $this->validate_penjamin($data));

        if ($valid) {
            $errors = array_merge($errors, $this->validate_faskes($data));
        }

        if (!$valid || $errors) {
            $this->form_error($id, $data, $errors);

            return;
        }

        // Nama penjamin hanya bermakna untuk penjamin "lainnya".
        if ($data['penjamin'] !== 'lainnya') {
            $data['penjamin_keterangan'] = '';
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
            $this->session->set_flashdata('success', 'Identitas pasien berhasil diperbarui.');
            redirect('web/rm');
        }

        $id_baru = (int) $this->db->insert_id();
        $this->audit('tambah_pasien', $id_baru, 'RM ' . $data['no_rm']);

        // Pasien baru langsung dibuka di tahap berikutnya agar petugas tidak perlu mencarinya lagi di daftar.
        $this->session->set_flashdata('success', 'Identitas pasien berhasil ditambahkan. Lanjut ke tahap Triase ESI.');
        redirect('web/rm/' . $id_baru . '?tab=triase');
    }

    /**
     * Tambah / ubah identitas bayi baru lahir. Tahap 1: identitas dan tautan ke ibu;
     * data klinis neonatal menyusul di tab rekam medis.
     */
    public function save_bayi()
    {
        $this->require_post();

        $raw_id = $this->input->post('id_kunjungan');
        if (!is_string($raw_id) || !$this->is_valid_id($raw_id, true)) {
            show_error('ID kunjungan tidak valid.', 400);
        }

        $id = (int) $raw_id;
        if ($id > 0) {
            $existing = $this->kunjungan->find($id);

            if (!$existing || !$this->akses->can_view($existing) || $existing['jenis'] !== 'neonatal') {
                show_404();
            }

            if (!$this->akses->can_edit($existing)) {
                $this->session->set_flashdata('error', 'Rujukan sudah dikirim; identitas bayi tidak dapat diubah.');
                redirect('web/rm?jenis=neonatal');

                return;
            }
        }

        $data = [];
        foreach ($this->bayi_fields as $field) {
            $value = $this->input->post($field);
            if ($value !== null && !is_string($value)) {
                show_error('Format data tidak valid.', 400);
            }

            $data[$field] = trim((string) $value);
        }

        if (!$this->akses->is_admin()) {
            $data['id_faskes_perujuk'] = (string) $this->akses->faskes_id();
        }

        if ($data['bayi_ke'] === '') {
            $data['bayi_ke'] = '1';
        }

        if ($data['jumlah_bayi'] === '') {
            $data['jumlah_bayi'] = '1';
        }

        $this->form_validation->set_data($data);
        $this->form_validation->set_rules('no_rm', 'No. RM bayi', 'required|max_length[255]');
        $this->form_validation->set_rules('nama', 'Nama bayi', 'required|max_length[255]');
        $this->form_validation->set_rules('penjamin', 'Penjamin', 'required');
        $this->form_validation->set_rules('penjamin_keterangan', 'Nama penjamin', 'max_length[100]');
        $this->form_validation->set_rules('waktu_lahir', 'Tanggal & jam lahir', 'required');
        $this->form_validation->set_rules('tgl_reg', 'Tanggal registrasi', 'required');
        $this->form_validation->set_rules('alamat', 'Alamat', 'max_length[65535]');
        $this->form_validation->set_rules('lokasi', 'Lokasi', 'max_length[255]');
        $this->form_validation->set_rules('nama_ayah', 'Nama ayah', 'max_length[255]');
        $this->form_validation->set_rules('nama_ibu', 'Nama ibu', 'max_length[255]');

        foreach ($this->faskes_fields as $field => $label) {
            $this->form_validation->set_rules(
                $field,
                $label,
                'integer|greater_than[0]|less_than_equal_to[2147483647]'
            );
        }

        $valid = $this->form_validation->run();
        $errors = array_values($this->form_validation->error_array());

        $errors = array_merge($errors, $this->validate_penjamin($data));

        if ($data['jenis_kelamin'] !== '' && !isset(self::JENIS_KELAMIN[$data['jenis_kelamin']])) {
            $errors[] = 'Jenis kelamin tidak valid.';
        }

        // Tanggal & jam lahir: tidak boleh di masa depan dan tidak setelah tanggal registrasi.
        $lahir = false;
        if ($data['waktu_lahir'] !== '') {
            $lahir = DateTime::createFromFormat('!Y-m-d\TH:i', $data['waktu_lahir']);

            if (!$lahir || $lahir->format('Y-m-d\TH:i') !== $data['waktu_lahir']) {
                $errors[] = 'Tanggal & jam lahir tidak valid.';
                $lahir = false;
            } elseif ($lahir->getTimestamp() > time() + self::TOLERANSI_WAKTU_DETIK) {
                $errors[] = 'Tanggal & jam lahir tidak boleh melebihi waktu sekarang.';
            }
        }

        if ($data['tgl_reg'] !== '' && !$this->is_valid_date($data['tgl_reg'])) {
            $errors[] = 'Tanggal registrasi tidak valid.';
        } elseif ($lahir && $data['tgl_reg'] !== '' && $data['tgl_reg'] < $lahir->format('Y-m-d')) {
            $errors[] = 'Tanggal registrasi tidak boleh sebelum tanggal lahir bayi.';
        }

        // Ibu tertaut: harus pasien ibu yang boleh dilihat user; nama ibu diambil dari RM ibu.
        $ibu = null;
        if ($data['id_kunjungan_ibu'] !== '') {
            $ibu = $this->is_valid_id($data['id_kunjungan_ibu'], false)
                ? $this->kunjungan->find((int) $data['id_kunjungan_ibu'])
                : null;

            // Ibu yang dinonaktifkan tidak boleh ditautkan, termasuk oleh administrator.
            if (
                !$ibu
                || $ibu['jenis'] !== 'maternal'
                || !$this->akses->can_view($ibu)
                || !$this->akses->is_aktif($ibu)
            ) {
                $errors[] = 'Pasien ibu yang dipilih tidak tersedia. Silakan pilih kembali.';
                $ibu = null;
            } else {
                $data['nama_ibu'] = $ibu['nama'];
            }
        }

        if ($data['nama_ibu'] === '') {
            $errors[] = 'Nama ibu wajib diisi bila ibu tidak ditautkan ke pasien EMNIRA.';
        }

        if ($data['nik_ibu'] !== '' && !preg_match('/^[0-9]{16}$/D', $data['nik_ibu'])) {
            $errors[] = 'NIK ibu harus 16 digit angka.';
        }

        $angka_bayi = ctype_digit($data['bayi_ke']) && ctype_digit($data['jumlah_bayi']);
        if (
            !$angka_bayi
            || (int) $data['jumlah_bayi'] < 1
            || (int) $data['jumlah_bayi'] > self::MAKS_BAYI
            || (int) $data['bayi_ke'] < 1
            || (int) $data['bayi_ke'] > (int) $data['jumlah_bayi']
        ) {
            $errors[] = 'Urutan bayi tidak valid: bayi ke-x harus 1 sampai jumlah bayi (maksimal ' . self::MAKS_BAYI . ').';
        }

        if ($valid) {
            $errors = array_merge($errors, $this->validate_faskes($data));
        }

        if (!$valid || $errors) {
            $this->bayi_error($id, $data, $errors);

            return;
        }

        $kosong = function ($value) {
            return $value === '' ? null : $value;
        };

        $kunjungan = [
            'no_rm' => $data['no_rm'],
            'nama' => $data['nama'],
            'nik' => $kosong($data['nik']),
            'penjamin' => $data['penjamin'],
            // Nama penjamin hanya bermakna untuk penjamin "lainnya".
            'penjamin_keterangan' => $data['penjamin'] === 'lainnya' ? $data['penjamin_keterangan'] : null,
            'alamat' => $kosong($data['alamat']),
            'tgl_lahir' => $lahir->format('Y-m-d'),
            'tgl_reg' => $data['tgl_reg'],
            'lokasi' => $kosong($data['lokasi']),
            'id_faskes_perujuk' => $data['id_faskes_perujuk'] === '' ? null : (int) $data['id_faskes_perujuk'],
            'id_faskes_tujuan' => $data['id_faskes_tujuan'] === '' ? null : (int) $data['id_faskes_tujuan']
        ];

        $neonatus = [
            'id_kunjungan_ibu' => $ibu ? (int) $ibu['id_kunjungan'] : null,
            'waktu_lahir' => $lahir->format('Y-m-d H:i:00'),
            'jenis_kelamin' => $kosong($data['jenis_kelamin']),
            'nama_ibu' => $data['nama_ibu'],
            'nik_ibu' => $kosong($data['nik_ibu']),
            'nama_ayah' => $kosong($data['nama_ayah']),
            'bayi_ke' => (int) $data['bayi_ke'],
            'jumlah_bayi' => (int) $data['jumlah_bayi']
        ];

        $id_bayi = $this->kunjungan->save_neonatus($id, $kunjungan, $neonatus);

        if (!$id_bayi) {
            $this->bayi_error($id, $data, ['Data bayi gagal disimpan. Periksa kembali isian dan coba lagi.']);

            return;
        }

        if ($id > 0) {
            $this->audit('ubah_pasien', $id, 'Bayi');
            $this->session->set_flashdata('success', 'Identitas bayi berhasil diperbarui.');
            redirect('web/rm?jenis=neonatal');
        }

        $this->audit('tambah_pasien', $id_bayi, 'Bayi · RM ' . $data['no_rm']);

        // Bayi baru langsung dibuka di tahap berikutnya agar petugas tidak perlu mencarinya lagi di daftar.
        $this->session->set_flashdata('success', 'Bayi baru lahir berhasil ditambahkan. Lanjut ke tahap Persalinan & antropometri.');
        redirect('web/rm/' . (int) $id_bayi . '?tab=persalinan');
    }

    /**
     * Menonaktifkan kunjungan (khusus administrator). Data rekam medis tidak dihapus karena wajib
     * disimpan; kunjungan hanya disembunyikan dari daftar, rujukan masuk, notifikasi, dan API.
     */
    public function nonaktif($id = '')
    {
        $this->require_post();
        $existing = $this->kunjungan_admin($id);

        if (!$this->akses->can_deactivate($existing)) {
            $this->session->set_flashdata('error', 'Data pasien sudah nonaktif.');
            redirect('web/rm');

            return;
        }

        $alasan = $this->input->post('alasan');
        $alasan = is_string($alasan) ? trim($alasan) : '';

        if ($alasan === '' || mb_strlen($alasan) > self::MAKS_ALASAN_NONAKTIF) {
            $this->session->set_flashdata(
                'error',
                'Alasan penonaktifan wajib diisi, maksimal ' . self::MAKS_ALASAN_NONAKTIF . ' karakter.'
            );
            redirect('web/rm');

            return;
        }

        if (!$this->kunjungan->nonaktifkan((int) $existing['id_kunjungan'], $alasan, (int) $this->web_user['id_user'])) {
            $this->session->set_flashdata('error', 'Data pasien gagal dinonaktifkan. Coba lagi.');
            redirect('web/rm');

            return;
        }

        $this->audit(
            'nonaktif_pasien',
            (int) $existing['id_kunjungan'],
            'RM ' . $existing['no_rm'] . ' · status ' . $existing['status_rujukan'] . ' · ' . $alasan
        );
        $this->session->set_flashdata('success', 'Data pasien ' . $existing['nama'] . ' dinonaktifkan. Data dapat dipulihkan dari tab Nonaktif.');
        redirect('web/rm');
    }

    public function pulihkan($id = '')
    {
        $this->require_post();
        $existing = $this->kunjungan_admin($id);

        if (!$this->akses->can_restore($existing)) {
            $this->session->set_flashdata('error', 'Data pasien masih aktif.');
            redirect('web/rm?status=nonaktif&tanggal=');

            return;
        }

        if (!$this->kunjungan->pulihkan((int) $existing['id_kunjungan'])) {
            $this->session->set_flashdata('error', 'Data pasien gagal dipulihkan. Coba lagi.');
            redirect('web/rm?status=nonaktif&tanggal=');

            return;
        }

        $this->audit('pulihkan_pasien', (int) $existing['id_kunjungan'], 'RM ' . $existing['no_rm']);
        $this->session->set_flashdata('success', 'Data pasien ' . $existing['nama'] . ' berhasil dipulihkan.');
        redirect('web/rm?status=nonaktif&tanggal=');
    }

    /**
     * Kunjungan untuk aksi administrator; selain administrator diperlakukan seperti tidak ada.
     */
    private function kunjungan_admin($id)
    {
        $existing = $this->is_valid_id((string) $id, false) ? $this->kunjungan->find((int) $id) : null;

        if (!$existing || !$this->akses->is_admin()) {
            show_404();
        }

        return $existing;
    }

    /**
     * Faskes perujuk/tujuan tidak memiliki foreign key, jadi keberadaannya dicek di sini.
     */
    private function validate_faskes(array $data)
    {
        $errors = [];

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

        // Pasien didaftarkan oleh puskesmas/klinik (FKTP); rumah sakit hanya menerima rujukan.
        if ($data['id_faskes_perujuk'] !== '') {
            $kategori_perujuk = $this->kunjungan->faskes_kategori((int) $data['id_faskes_perujuk']);

            if ($kategori_perujuk !== null && $kategori_perujuk !== 'FKTP') {
                $errors[] = 'Faskes perujuk harus FKTP (puskesmas/klinik).';
            }
        }

        if ($data['id_faskes_tujuan'] !== '') {
            $kategori_tujuan = $this->kunjungan->faskes_kategori((int) $data['id_faskes_tujuan']);

            // Rujukan ibu maupun bayi hanya boleh ditujukan ke rumah sakit (FKRTL).
            if ($kategori_tujuan !== null && $kategori_tujuan !== 'FKRTL') {
                $errors[] = 'Faskes tujuan rujukan harus rumah sakit.';
            }

            if (
                $kategori_tujuan !== null
                && !$this->kunjungan->faskes_is_active((int) $data['id_faskes_tujuan'])
            ) {
                $errors[] = 'Faskes tujuan sedang tidak aktif. Silakan pilih faskes lain.';
            }
        }

        return $errors;
    }

    /**
     * Dipakai form ibu dan bayi. NIK boleh kosong (ibu gawat darurat sering datang tanpa KTP,
     * bayi baru lahir umumnya belum memiliki NIK), tetapi bila diisi harus 16 digit.
     */
    private function validate_penjamin(array $data)
    {
        $errors = [];

        if ($data['nik'] !== '' && !preg_match('/^[0-9]{16}$/D', $data['nik'])) {
            $errors[] = 'NIK harus 16 digit angka.';
        }

        if ($data['penjamin'] !== '' && !isset(Kunjungan_model::PENJAMIN[$data['penjamin']])) {
            $errors[] = 'Pilihan penjamin tidak valid.';
        }

        if ($data['penjamin'] === 'lainnya' && $data['penjamin_keterangan'] === '') {
            $errors[] = 'Nama penjamin wajib diisi bila penjamin Lainnya, misalnya Jampersal atau asuransi swasta.';
        }

        return $errors;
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

    private function bayi_error($id, array $data, array $errors)
    {
        $data['id_kunjungan'] = $id;
        $this->session->set_flashdata('bayi_form', [
            'data' => $data,
            'errors' => $errors
        ]);
        redirect('web/rm?jenis=neonatal');
    }

    private function require_post()
    {
        if ($this->input->method() !== 'post') {
            $this->output->set_header('Allow: POST');
            show_error('Gunakan metode POST.', 405);
        }
    }
}
