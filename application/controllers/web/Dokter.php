<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Web_Controller.php';

/**
 * Daftar dokter pemberi arahan. Rumah sakit mengelola dokter faskesnya sendiri;
 * administrator mengelola semua faskes.
 */
class Dokter extends Web_Controller
{
    const PER_PAGE = 20;

    // Sama dengan panjang kolom t_kunjungan.dokter_arahan.
    const MAKS_NAMA = 150;

    const MAKS_SPESIALISASI = 100;

    public function __construct()
    {
        parent::__construct();

        // Dokter dipilih saat menerima rujukan, jadi menunya milik rumah sakit (FKRTL).
        $this->require_menu('fkrtl');

        $this->load->model('web/Dokter_model', 'dokter_m');
        $this->load->model('web/Kunjungan_model', 'kunjungan');
    }

    public function index()
    {
        $is_admin = $this->akses->is_admin();
        $faskes_options = $is_admin ? $this->faskes_options() : [];

        $search = $this->input->get('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 255) : '';

        // Filter faskes hanya berlaku untuk administrator; rumah sakit selalu terbatas pada faskesnya.
        $filter = $this->input->get('f');
        $filter = $is_admin && is_string($filter) && isset($faskes_options[$filter]) ? (int) $filter : null;
        $faskes_id = $is_admin ? $filter : $this->akses->faskes_id();

        $page = $this->input->get('page');
        $page = is_string($page) && ctype_digit($page) ? max(1, (int) $page) : 1;
        $total = $this->dokter_m->count($search, $faskes_id);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);

        $this->render('web/dokter/index', [
            'page_title' => 'Dokter pemberi arahan',
            'active_menu' => 'dokter',
            'rows' => $this->dokter_m->listing($search, $faskes_id, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'is_admin' => $is_admin,
            'faskes_options' => $faskes_options,
            'search' => $search,
            'filter' => $filter,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => self::PER_PAGE,
            'maks_nama' => self::MAKS_NAMA,
            'maks_spesialisasi' => self::MAKS_SPESIALISASI,
            'form_state' => $this->session->flashdata('dokter_form'),
            'page_scripts' => [
                'assets/web/master.js'
            ]
        ]);
    }

    public function save()
    {
        $this->require_post();

        // pk_lama kosong = dokter baru; selain itu dokter yang sedang diubah.
        $pk_lama = $this->teks_post('pk_lama');
        $id = $pk_lama === '' ? 0 : (int) $this->load_dokter($pk_lama)['id_dokter'];

        $data = [
            'id_faskes' => $this->akses->is_admin()
                ? $this->teks_post('id_faskes')
                : (string) $this->akses->faskes_id(),
            'nama' => $this->teks_post('nama'),
            'spesialisasi' => $this->teks_post('spesialisasi'),
            'id_active' => $this->teks_post('id_active') === '1' ? 1 : 0
        ];
        $errors = $this->validasi($id, $data);

        if ($errors) {
            $this->form_error($pk_lama, $data, $errors);

            return;
        }

        $berhasil = $this->dokter_m->save($id, [
            'id_faskes' => (int) $data['id_faskes'],
            'nama' => $data['nama'],
            'spesialisasi' => $data['spesialisasi'] === '' ? null : $data['spesialisasi'],
            'id_active' => $data['id_active']
        ]);

        if (!$berhasil) {
            $this->form_error($pk_lama, $data, ['Data dokter gagal disimpan. Coba lagi.']);

            return;
        }

        $this->audit($id > 0 ? 'ubah_dokter' : 'tambah_dokter', null, $data['nama']);
        $this->session->set_flashdata(
            'success',
            'Dokter ' . $data['nama'] . ($id > 0 ? ' berhasil diperbarui.' : ' berhasil ditambahkan.')
        );
        redirect('web/dokter');
    }

    public function delete($id = '')
    {
        $this->require_post();
        $dokter = $this->load_dokter($id);

        // Aman dihapus: rujukan menyimpan salinan nama dokter, bukan referensi ke daftar ini.
        $berhasil = $this->dokter_m->delete((int) $dokter['id_dokter']);

        if ($berhasil) {
            $this->audit('hapus_dokter', null, $dokter['nama']);
        }

        $this->session->set_flashdata(
            $berhasil ? 'success' : 'error',
            $berhasil ? 'Dokter ' . $dokter['nama'] . ' dihapus dari daftar.' : 'Dokter gagal dihapus. Coba lagi.'
        );
        redirect('web/dokter');
    }

    private function validasi($id, array $data)
    {
        $errors = [];

        if ($this->akses->is_admin()) {
            if (!isset($this->faskes_options()[$data['id_faskes']])) {
                $errors[] = 'Pilih rumah sakit tempat dokter bertugas.';
            }
        } elseif ((int) $data['id_faskes'] <= 0) {
            $errors[] = 'Akun Anda belum terhubung ke faskes. Hubungi administrator.';
        }

        if ($data['nama'] === '' || mb_strlen($data['nama']) > self::MAKS_NAMA) {
            $errors[] = 'Nama dokter wajib diisi (maksimal ' . self::MAKS_NAMA . ' karakter).';
        }

        if (mb_strlen($data['spesialisasi']) > self::MAKS_SPESIALISASI) {
            $errors[] = 'Spesialisasi maksimal ' . self::MAKS_SPESIALISASI . ' karakter.';
        }

        if (!$errors && $this->dokter_m->nama_dipakai($data['nama'], (int) $data['id_faskes'], $id)) {
            $errors[] = 'Dokter "' . $data['nama'] . '" sudah terdaftar di faskes ini.';
        }

        return $errors;
    }

    /**
     * Rumah sakit tujuan rujukan, [id_faskes => nama]. Faskes nonaktif tetap ada agar
     * dokternya masih dapat diubah.
     */
    private function faskes_options()
    {
        $options = [];

        foreach ($this->kunjungan->faskes_options() as $faskes) {
            if ($faskes['kategori'] === 'FKRTL') {
                $options[(string) $faskes['id_faskes']] = $faskes['nama_faskes'];
            }
        }

        return $options;
    }

    /**
     * Dokter faskes lain diperlakukan seperti tidak ada.
     */
    private function load_dokter($id)
    {
        if (!preg_match('/^[1-9][0-9]*$/D', (string) $id) || (float) $id > 2147483647) {
            show_404();
        }

        $dokter = $this->dokter_m->find((int) $id, $this->akses->faskes_id());
        if (!$dokter) {
            show_404();
        }

        return $dokter;
    }

    private function teks_post($field)
    {
        $nilai = $this->input->post($field);

        return is_string($nilai) ? trim($nilai) : '';
    }

    private function form_error($pk_lama, array $data, array $errors)
    {
        $this->session->set_flashdata('dokter_form', [
            'pk_lama' => $pk_lama,
            'data' => $data,
            'errors' => $errors
        ]);
        redirect('web/dokter');
    }

    private function require_post()
    {
        if ($this->input->method() !== 'post') {
            $this->output->set_header('Allow: POST');
            show_error('Gunakan metode POST.', 405);
        }
    }
}
