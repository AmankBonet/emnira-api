<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Kunjungan_model extends CI_Model
{
    // Penjamin biaya pasien ibu dan bayi; kunci sama dengan enum kolom t_kunjungan.penjamin.
    // BPJS dibedakan PBI (iuran dibayar pemerintah) dan Non-PBI.
    const PENJAMIN = [
        'umum' => 'Umum',
        'bpjs_pbi' => 'BPJS PBI',
        'bpjs_non_pbi' => 'BPJS Non-PBI',
        'lainnya' => 'Lainnya'
    ];

    // Nilai t_kunjungan_obstetri.status_ibu selain hamil.
    const STATUS_PASCA = [
        'pascasalin' => 'Pascasalin',
        'pascakeguguran' => 'Pascakeguguran'
    ];

    private $columns = [
        'k.id_kunjungan',
        'k.jenis',
        'k.no_rm',
        'k.nama',
        'k.nik',
        'k.penjamin',
        'k.penjamin_keterangan',
        'k.alamat',
        'k.tgl_lahir',
        'k.tgl_reg',
        'k.lokasi',
        'k.id_faskes_perujuk',
        'k.id_faskes_tujuan',
        'k.status_obstetri',
        'k.tanpa_penyakit_penyerta',
        'k.tanpa_alergi',
        'k.hpht',
        'k.hpl',
        'k.usia_kehamilan',
        'k.dasar_usia_kehamilan',
        'k.tgl_usg',
        'k.usg_minggu',
        'k.usg_hari',
        'k.status_rujukan',
        'k.waktu_dikirim',
        'k.waktu_diterima',
        'k.catatan_penerimaan',
        'k.dokter_arahan',
        'k.siap_bed',
        'k.siap_ok',
        'k.siap_darah',
        'k.siap_spesialis',
        'k.waktu_berangkat',
        'k.pendamping_petugas',
        'k.pendamping_petugas_nip',
        'k.pendamping_petugas_sip',
        'k.pendamping_keluarga',
        'k.pendamping_keluarga_hubungan',
        'k.waktu_tiba',
        'k.umpan_balik',
        'k.waktu_umpan_balik',
        'k.id_active',
        'k.nonaktif_alasan',
        'k.waktu_nonaktif'
    ];

    // Zona penilaian terakhir: MEOWS untuk ibu, pemantauan Downes untuk bayi.
    // Zona hijau bayi disamakan dengan normal agar satu filter berlaku untuk keduanya.
    private $zona_terakhir = "(
        CASE WHEN k.jenis = 'neonatal' THEN (
            SELECT IF(m.zona = 'hijau', 'normal', m.zona)
            FROM t_neonatus_monitoring m
            WHERE m.id_kunjungan = k.id_kunjungan
            ORDER BY m.waktu_monitoring DESC, m.id_monitoring DESC
            LIMIT 1
        ) ELSE (
            SELECT obs.meows_zona
            FROM t_kunjungan_observasi obs
            WHERE obs.id_kunjungan = k.id_kunjungan
            ORDER BY obs.waktu_observasi DESC, obs.id_observasi DESC
            LIMIT 1
        ) END
    )";

    /**
     * Label penjamin untuk tampilan; nama penjamin "lainnya" ikut ditampilkan bila diisi.
     */
    public static function label_penjamin(array $patient)
    {
        $kode = isset($patient['penjamin']) ? $patient['penjamin'] : null;

        if ($kode === null || !isset(self::PENJAMIN[$kode])) {
            return null;
        }

        if ($kode === 'lainnya' && !empty($patient['penjamin_keterangan'])) {
            return self::PENJAMIN[$kode] . ' – ' . $patient['penjamin_keterangan'];
        }

        return self::PENJAMIN[$kode];
    }

    /**
     * Pasien yang GPA-nya belum diisi dianggap hamil, sama seperti data lama.
     */
    public static function masih_hamil(array $patient)
    {
        return empty($patient['status_ibu']) || !isset(self::STATUS_PASCA[$patient['status_ibu']]);
    }

    /**
     * Usia kehamilan untuk tampilan. Setelah kehamilan berakhir, usia kehamilan tersimpan
     * tidak berlaku lagi sehingga diganti status ibu.
     */
    public static function label_usia_kehamilan(array $patient)
    {
        return self::masih_hamil($patient)
            ? $patient['usia_kehamilan']
            : self::STATUS_PASCA[$patient['status_ibu']];
    }

    public function faskes_options()
    {
        return $this->db
            ->select('id_faskes, nama_faskes, kategori, id_active')
            ->order_by('nama_faskes', 'ASC')
            ->get('m_faskes')
            ->result_array();
    }

    public function faskes_exists($id)
    {
        return $this->db
            ->where('id_faskes', $id)
            ->count_all_results('m_faskes') > 0;
    }

    /**
     * Kategori faskes (FKTP/FKRTL); null bila faskes tidak ditemukan.
     */
    public function faskes_kategori($id)
    {
        $row = $this->db
            ->select('kategori')
            ->where('id_faskes', $id)
            ->get('m_faskes')
            ->row_array();

        return $row ? $row['kategori'] : null;
    }

    public function faskes_is_active($id)
    {
        return $this->db
            ->where('id_faskes', $id)
            ->where('id_active', 1)
            ->count_all_results('m_faskes') > 0;
    }

    /**
     * Daftar pasien milik faskes perujuk; $faskes_id null = semua (administrator).
     */
    /**
     * @param bool $nonaktif true = hanya kunjungan yang dinonaktifkan (tampilan administrator)
     */
    public function listing($search, $limit, $offset, $faskes_id = null, $status = null, $jenis = null, $nonaktif = false, $tanggal = null)
    {
        $this->filter_aktif($nonaktif);
        $this->search($search);
        $this->filter_perujuk($faskes_id);
        $this->filter_status($status);
        $this->filter_jenis($jenis);
        $this->filter_tanggal_reg($tanggal);

        return $this->with_faskes()
            ->order_by('k.id_kunjungan', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->result_array();
    }

    public function count_filtered($search, $faskes_id = null, $status = null, $jenis = null, $nonaktif = false, $tanggal = null)
    {
        $this->filter_aktif($nonaktif);
        $this->search($search);
        $this->filter_perujuk($faskes_id);
        $this->filter_status($status);
        $this->filter_jenis($jenis);
        $this->filter_tanggal_reg($tanggal);

        return $this->db
            ->from('t_kunjungan k')
            ->count_all_results();
    }

    /**
     * Jumlah pasien per jenis (ibu / bayi) untuk filter daftar pasien.
     *
     * @return array [maternal => jumlah, neonatal => jumlah]
     */
    public function count_per_jenis($search, $faskes_id = null, $nonaktif = false, $tanggal = null)
    {
        $this->filter_aktif($nonaktif);
        $this->search($search);
        $this->filter_perujuk($faskes_id);
        $this->filter_tanggal_reg($tanggal);

        $rows = $this->db
            ->select('k.jenis, COUNT(*) AS jumlah')
            ->from('t_kunjungan k')
            ->group_by('k.jenis')
            ->get()
            ->result_array();

        return array_merge(
            [
                'maternal' => 0,
                'neonatal' => 0
            ],
            array_map('intval', array_column($rows, 'jumlah', 'jenis'))
        );
    }

    /**
     * Pasien ibu yang dapat ditautkan ke bayi: milik faskes yang sama, terbaru lebih dulu.
     */
    public function ibu_options($faskes_id = null, $limit = 300)
    {
        $this->filter_aktif();
        $this->filter_perujuk($faskes_id);

        return $this->db
            ->select('k.id_kunjungan, k.no_rm, k.nama, k.alamat, k.tgl_reg')
            ->select('k.nik, k.penjamin, k.penjamin_keterangan')
            ->from('t_kunjungan k')
            ->where('k.jenis', 'maternal')
            ->order_by('k.id_kunjungan', 'DESC')
            ->limit($limit)
            ->get()
            ->result_array();
    }

    /**
     * Simpan identitas bayi: baris t_kunjungan dan t_neonatus dalam satu transaksi.
     *
     * @return int|false ID kunjungan bayi
     */
    public function save_neonatus($id, array $kunjungan, array $neonatus)
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        $this->db->trans_begin();

        try {
            if ($id > 0) {
                $this->db
                    ->where('id_kunjungan', $id)
                    ->where('jenis', 'neonatal')
                    ->update('t_kunjungan', $kunjungan);
            } else {
                $this->db->insert('t_kunjungan', $kunjungan + ['jenis' => 'neonatal']);
                $id = (int) $this->db->insert_id();
            }

            $ada = $this->db
                ->where('id_kunjungan', $id)
                ->count_all_results('t_neonatus') > 0;

            if ($ada) {
                $this->db
                    ->where('id_kunjungan', $id)
                    ->update('t_neonatus', $neonatus);
            } else {
                $this->db->insert('t_neonatus', $neonatus + ['id_kunjungan' => $id]);
            }

            if ($this->db->trans_status() === false) {
                $error = $this->db->error();
                $this->db->trans_rollback();
                log_message('error', 'Simpan bayi gagal: [' . $error['code'] . '] ' . $error['message']);

                return false;
            }

            $this->db->trans_commit();

            return $id;
        } catch (Throwable $exception) {
            $this->db->trans_rollback();
            log_message('error', 'Simpan bayi gagal: ' . $exception->getMessage());

            return false;
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    /**
     * Jumlah pasien per status rujukan untuk tab filter daftar pasien.
     *
     * @return array [status_rujukan => jumlah]
     */
    public function count_per_status($search, $faskes_id = null, $jenis = null, $tanggal = null)
    {
        $this->filter_aktif();
        $this->search($search);
        $this->filter_perujuk($faskes_id);
        $this->filter_jenis($jenis);
        $this->filter_tanggal_reg($tanggal);

        $rows = $this->db
            ->select('k.status_rujukan, COUNT(*) AS jumlah')
            ->from('t_kunjungan k')
            ->group_by('k.status_rujukan')
            ->get()
            ->result_array();

        return array_map('intval', array_column($rows, 'jumlah', 'status_rujukan'));
    }

    /**
     * Jumlah kunjungan nonaktif untuk tab administrator.
     */
    public function count_nonaktif($search, $faskes_id = null, $jenis = null, $tanggal = null)
    {
        $this->filter_aktif(true);
        $this->search($search);
        $this->filter_perujuk($faskes_id);
        $this->filter_jenis($jenis);
        $this->filter_tanggal_reg($tanggal);

        return $this->db
            ->from('t_kunjungan k')
            ->count_all_results();
    }

    /**
     * Rujukan yang sudah dikirim ke faskes tujuan.
     *
     * @param array $filter status (daftar status), search, jenis, zona, id_perujuk, dan tanggal;
     *                      nilai kosong berarti tidak difilter
     */
    public function listing_masuk($faskes_id, array $filter, $limit, $offset)
    {
        $this->filter_masuk($faskes_id, $filter);

        if ($filter['status'] === ['tiba']) {
            $this->db->order_by('k.waktu_tiba', 'DESC');
        } else {
            // Yang belum diterima paling atas, lalu zona paling gawat, lalu yang paling baru dikirim.
            // Pasien tanpa penilaian (zona NULL) diurutkan paling akhir.
            $urutan_zona = "FIELD(COALESCE({$this->zona_terakhir}, 'belum'), 'merah', 'kuning', 'normal', 'belum')";

            $this->db
                ->order_by("FIELD(k.status_rujukan, 'dikirim', 'diterima', 'tiba')", '', false)
                ->order_by($urutan_zona, '', false)
                ->order_by('k.waktu_dikirim', 'DESC');
        }

        return $this->with_faskes()
            ->order_by('k.id_kunjungan', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->result_array();
    }

    /**
     * Jumlah rujukan masuk per status dan jenis pasien untuk angka pada tab.
     *
     * @return array daftar baris status_rujukan, jenis, jumlah
     */
    public function count_masuk($faskes_id, array $filter)
    {
        $this->filter_masuk($faskes_id, $filter);

        return $this->db
            ->select('k.status_rujukan, k.jenis, COUNT(*) AS jumlah')
            ->from('t_kunjungan k')
            ->group_by('k.status_rujukan, k.jenis')
            ->get()
            ->result_array();
    }

    /**
     * Faskes yang pernah mengirim rujukan, untuk pilihan filter.
     */
    public function perujuk_masuk($faskes_id)
    {
        $this->filter_masuk($faskes_id, [
            'status' => ['dikirim', 'diterima', 'tiba']
        ]);

        return $this->db
            ->select('f.id_faskes, f.nama_faskes')
            ->distinct()
            ->from('t_kunjungan k')
            ->join('m_faskes f', 'f.id_faskes = k.id_faskes_perujuk')
            ->order_by('f.nama_faskes', 'ASC')
            ->get()
            ->result_array();
    }

    private function filter_masuk($faskes_id, array $filter)
    {
        $this->filter_aktif();
        $this->db->where_in('k.status_rujukan', $filter['status']);

        if ($faskes_id !== null) {
            $this->db->where('k.id_faskes_tujuan', $faskes_id);
        }

        if (!empty($filter['search'])) {
            $this->search($filter['search']);
        }

        if (!empty($filter['jenis'])) {
            $this->filter_jenis($filter['jenis']);
        }

        if (!empty($filter['id_perujuk'])) {
            $this->filter_perujuk($filter['id_perujuk']);
        }

        if (!empty($filter['tanggal'])) {
            // Mengikuti kolom waktu di daftar: waktu tiba untuk riwayat, waktu dikirim untuk lainnya.
            $tanggal = $this->db->escape($filter['tanggal']);
            $waktu = "IF(k.status_rujukan = 'tiba', k.waktu_tiba, k.waktu_dikirim)";
            $kondisi = "DATE({$waktu}) = {$tanggal}";

            // Rujukan kemarin yang belum dijawab tetap tampil di daftar hari ini agar tidak terlewat.
            if ($filter['tanggal'] === date('Y-m-d')) {
                $kondisi = "({$kondisi} OR k.status_rujukan = 'dikirim')";
            }

            $this->db->where($kondisi, null, false);
        }

        if (!empty($filter['zona'])) {
            $zona = $this->db->escape($filter['zona']);
            $this->db->where("COALESCE({$this->zona_terakhir}, 'belum') = {$zona}", null, false);
        }
    }

    /**
     * Data minimum rujukan yang belum diterima, untuk notifikasi di layar faskes tujuan.
     */
    public function menunggu_diterima($faskes_id)
    {
        return $this->db
            ->select('k.id_kunjungan, k.jenis, k.waktu_dikirim')
            ->select('f.nama_faskes AS nama_faskes_perujuk')
            ->from('t_kunjungan k')
            ->join('m_faskes f', 'f.id_faskes = k.id_faskes_perujuk', 'left')
            ->where('k.id_faskes_tujuan', $faskes_id)
            ->where('k.status_rujukan', 'dikirim')
            ->where('k.id_active', 1)
            ->order_by('k.waktu_dikirim', 'DESC')
            ->get()
            ->result_array();
    }

    /**
     * Jawaban faskes tujuan atas rujukan yang dikirim faskes perujuk, untuk notifikasi puskesmas:
     * diterima (pasien belum berangkat) dan ditolak/dialihkan yang belum dikirim ulang.
     * Dibatasi 24 jam terakhir agar jawaban lama yang tidak ditindaklanjuti tidak terus berbunyi.
     */
    public function jawaban_rujukan($faskes_id)
    {
        $batas = date('Y-m-d H:i:s', strtotime('-24 hours'));

        $diterima = $this->db
            ->select('k.id_kunjungan, k.jenis, k.nama, k.waktu_diterima AS waktu')
            ->select('f.nama_faskes AS nama_faskes_tujuan')
            ->from('t_kunjungan k')
            ->join('m_faskes f', 'f.id_faskes = k.id_faskes_tujuan', 'left')
            ->where('k.id_faskes_perujuk', $faskes_id)
            ->where('k.status_rujukan', 'diterima')
            ->where('k.id_active', 1)
            ->where('k.waktu_berangkat IS NULL', null, false)
            ->where('k.waktu_diterima >=', $batas)
            ->get()
            ->result_array();

        foreach ($diterima as &$row) {
            $row['status'] = 'diterima';
            $row['kunci'] = 'terima|' . $row['id_kunjungan'] . '|' . $row['waktu'];
        }
        unset($row);

        // Tabel penolakan berasal dari migrasi rujukan_lanjutan; bila belum dijalankan,
        // notifikasi diterima tetap berjalan.
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        try {
            $query = $this->db
                ->select('k.id_kunjungan, k.jenis, k.nama, p.waktu, p.jenis AS status, p.id_penolakan')
                ->select('f.nama_faskes AS nama_faskes_tujuan')
                ->from('t_kunjungan_penolakan p')
                ->join('t_kunjungan k', 'k.id_kunjungan = p.id_kunjungan')
                ->join('m_faskes f', 'f.id_faskes = p.id_faskes', 'left')
                ->where('k.id_faskes_perujuk', $faskes_id)
                ->where('k.status_rujukan', 'draf')
                ->where('k.id_active', 1)
                ->where('p.ditindaklanjuti', 0)
                ->where('p.waktu >=', $batas)
                ->get();
            $ditolak = $query ? $query->result_array() : [];
        } finally {
            $this->db->db_debug = $debug;
        }

        foreach ($ditolak as &$row) {
            $row['kunci'] = 'tolak|' . $row['id_penolakan'];
        }
        unset($row);

        $semua = array_merge($ditolak, $diterima);
        usort($semua, function ($a, $b) {
            return strcmp($b['waktu'], $a['waktu']);
        });

        return $semua;
    }

    public function count_masuk_belum_diterima($faskes_id)
    {
        if ($faskes_id !== null) {
            $this->db->where('id_faskes_tujuan', $faskes_id);
        }

        return $this->db
            ->where('status_rujukan', 'dikirim')
            ->where('id_active', 1)
            ->count_all_results('t_kunjungan');
    }

    private function search($search)
    {
        if ($search !== '') {
            $this->db
                ->group_start()
                ->like('k.no_rm', $search)
                ->or_like('k.nama', $search)
                ->or_like('k.nik', $search, 'after')
                ->group_end();
        }
    }

    /**
     * Kunjungan nonaktif disembunyikan dari semua daftar kecuali tab nonaktif administrator.
     */
    private function filter_aktif($nonaktif = false)
    {
        $this->db->where('k.id_active', $nonaktif ? 0 : 1);
    }

    private function filter_perujuk($faskes_id)
    {
        if ($faskes_id !== null) {
            $this->db->where('k.id_faskes_perujuk', $faskes_id);
        }
    }

    private function filter_status($status)
    {
        if ($status !== null) {
            $this->db->where('k.status_rujukan', $status);
        }
    }

    private function filter_jenis($jenis)
    {
        if ($jenis !== null) {
            $this->db->where('k.jenis', $jenis);
        }
    }

    /**
     * Tanggal registrasi dipakai karena pasien draf belum punya waktu pengiriman.
     */
    private function filter_tanggal_reg($tanggal)
    {
        if ($tanggal !== null) {
            $this->db->where('k.tgl_reg', $tanggal);
        }
    }

    private function with_faskes()
    {
        // Data bayi ikut dimuat (NULL untuk pasien ibu) agar daftar dan rekam medis cukup satu query.
        return $this->db
            ->select($this->columns)
            ->select('fp.nama_faskes AS nama_faskes_perujuk')
            ->select('ft.nama_faskes AS nama_faskes_tujuan')
            ->select('n.id_kunjungan_ibu, n.waktu_lahir, n.jenis_kelamin, n.nama_ibu, n.nik_ibu, n.nama_ayah')
            ->select('n.bayi_ke, n.jumlah_bayi')
            ->select('o.status_ibu')
            ->select('ibu.no_rm AS no_rm_ibu, ibu.nama AS nama_ibu_tertaut')
            ->from('t_kunjungan k')
            ->join('m_faskes fp', 'fp.id_faskes = k.id_faskes_perujuk', 'left')
            ->join('m_faskes ft', 'ft.id_faskes = k.id_faskes_tujuan', 'left')
            ->join('t_neonatus n', 'n.id_kunjungan = k.id_kunjungan', 'left')
            ->join('t_kunjungan ibu', 'ibu.id_kunjungan = n.id_kunjungan_ibu', 'left')
            ->join('t_kunjungan_obstetri o', 'o.id_kunjungan = k.id_kunjungan', 'left');
    }

    public function find($id)
    {
        return $this->db
            ->select($this->columns)
            ->from('t_kunjungan k')
            ->where('k.id_kunjungan', $id)
            ->get()
            ->row_array();
    }

    public function find_detail($id)
    {
        return $this->with_faskes()
            ->select('up.nama AS nama_pengirim')
            ->select('ut.nama AS nama_penerima')
            ->select('uk.nama AS nama_pencatat_tiba, uk.no_sip AS sip_pencatat_tiba, uk.no_str AS str_pencatat_tiba')
            ->select('ub.nama AS nama_pencatat_berangkat')
            ->select('uu.nama AS nama_pengisi_umpan_balik')
            ->select('un.nama AS nama_penonaktif')
            ->join('m_user up', 'up.id_user = k.id_user_pengirim', 'left')
            ->join('m_user ut', 'ut.id_user = k.id_user_penerima', 'left')
            ->join('m_user uk', 'uk.id_user = k.id_user_kedatangan', 'left')
            ->join('m_user ub', 'ub.id_user = k.id_user_berangkat', 'left')
            ->join('m_user un', 'un.id_user = k.id_user_nonaktif', 'left')
            ->join('m_user uu', 'uu.id_user = k.id_user_umpan_balik', 'left')
            ->where('k.id_kunjungan', $id)
            ->get()
            ->row_array();
    }

    /**
     * Mengubah status hanya bila status saat ini masih $dari, sehingga dua petugas yang
     * menekan tombol bersamaan tidak saling menimpa.
     */
    public function ubah_status($id, $dari, array $data)
    {
        return $this->write(function () use ($id, $dari, $data) {
            $this->db
                ->where('id_kunjungan', $id)
                ->where('status_rujukan', $dari)
                ->update('t_kunjungan', $data);

            return $this->db->affected_rows() === 1;
        });
    }

    /**
     * Faskes tujuan menolak atau mengalihkan rujukan yang belum diterima.
     * Rujukan kembali ke draf agar perujuk dapat memilih tujuan lain; alasannya disimpan
     * di t_kunjungan_penolakan. Keduanya dalam satu transaksi supaya tidak setengah jadi.
     */
    public function tolak($id, array $penolakan)
    {
        return $this->write(function () use ($id, $penolakan) {
            $this->db->trans_begin();

            $this->db
                ->where('id_kunjungan', $id)
                ->where('status_rujukan', 'dikirim')
                ->update('t_kunjungan', [
                    'status_rujukan' => 'draf',
                    'waktu_dikirim' => null,
                    'id_user_pengirim' => null
                ]);

            if ($this->db->affected_rows() !== 1) {
                $this->db->trans_rollback();

                return false;
            }

            $penolakan['id_kunjungan'] = $id;
            $this->db->insert('t_kunjungan_penolakan', $penolakan);

            if ($this->db->trans_status() === false) {
                $this->db->trans_rollback();

                return false;
            }

            return $this->db->trans_commit();
        });
    }

    /**
     * Penolakan terakhir yang belum ditindaklanjuti (rujukan belum dikirim ulang).
     */
    public function penolakan_aktif($id)
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        try {
            $query = $this->db
                ->select('p.*, f.nama_faskes, fs.nama_faskes AS nama_faskes_saran, u.nama AS nama_user')
                ->from('t_kunjungan_penolakan p')
                ->join('m_faskes f', 'f.id_faskes = p.id_faskes', 'left')
                ->join('m_faskes fs', 'fs.id_faskes = p.id_faskes_saran', 'left')
                ->join('m_user u', 'u.id_user = p.id_user', 'left')
                ->where('p.id_kunjungan', $id)
                ->where('p.ditindaklanjuti', 0)
                ->order_by('p.id_penolakan', 'DESC')
                ->limit(1)
                ->get();

            return $query ? $query->row_array() : null;
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    /**
     * ID kunjungan yang punya penolakan belum ditindaklanjuti, untuk penanda di daftar pasien.
     */
    public function ids_ditolak(array $ids)
    {
        if (!$ids) {
            return [];
        }

        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        try {
            $query = $this->db
                ->select('id_kunjungan, jenis')
                ->where_in('id_kunjungan', $ids)
                ->where('ditindaklanjuti', 0)
                ->get('t_kunjungan_penolakan');

            return $query ? array_column($query->result_array(), 'jenis', 'id_kunjungan') : [];
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    public function tutup_penolakan($id)
    {
        return $this->write(function () use ($id) {
            return $this->db
                ->where('id_kunjungan', $id)
                ->where('ditindaklanjuti', 0)
                ->update('t_kunjungan_penolakan', ['ditindaklanjuti' => 1]);
        });
    }

    /**
     * Waktu berangkat hanya diisi sekali dan hanya selama pasien belum tiba.
     */
    public function catat_berangkat($id, $waktu, $id_user, array $pendamping = [])
    {
        return $this->write(function () use ($id, $waktu, $id_user, $pendamping) {
            $this->db
                ->where('id_kunjungan', $id)
                ->where('status_rujukan', 'diterima')
                ->where('waktu_berangkat IS NULL', null, false)
                ->update('t_kunjungan', $pendamping + [
                    'waktu_berangkat' => $waktu,
                    'id_user_berangkat' => $id_user
                ]);

            return $this->db->affected_rows() === 1;
        });
    }

    /**
     * Umpan balik rumah sakit; boleh diperbarui selama status tiba (contoh: kondisi pulang).
     */
    public function simpan_umpan_balik($id, $teks, $id_user)
    {
        return $this->write(function () use ($id, $teks, $id_user) {
            $this->db
                ->where('id_kunjungan', $id)
                ->where('status_rujukan', 'tiba')
                ->update('t_kunjungan', [
                    'umpan_balik' => $teks,
                    'waktu_umpan_balik' => date('Y-m-d H:i:s'),
                    'id_user_umpan_balik' => $id_user
                ]);

            return $this->db->affected_rows() === 1;
        });
    }

    public function save($id, array $data)
    {
        return $this->write(function () use ($id, $data) {
            if ($id > 0) {
                return $this->db
                    ->where('id_kunjungan', $id)
                    ->update('t_kunjungan', $data);
            }

            return $this->db->insert('t_kunjungan', $data);
        });
    }

    /**
     * Menonaktifkan kunjungan tanpa menghapus data turunannya (rekam medis wajib disimpan).
     */
    public function nonaktifkan($id, $alasan, $id_user)
    {
        return $this->write(function () use ($id, $alasan, $id_user) {
            $this->db
                ->where('id_kunjungan', $id)
                ->where('id_active', 1)
                ->update('t_kunjungan', [
                    'id_active' => 0,
                    'nonaktif_alasan' => $alasan,
                    'id_user_nonaktif' => $id_user,
                    'waktu_nonaktif' => date('Y-m-d H:i:s')
                ]);

            return $this->db->affected_rows() === 1;
        });
    }

    /**
     * Memulihkan kunjungan nonaktif. Keterangan penonaktifan dikosongkan; jejaknya tetap ada di audit log.
     */
    public function pulihkan($id)
    {
        return $this->write(function () use ($id) {
            $this->db
                ->where('id_kunjungan', $id)
                ->where('id_active', 0)
                ->update('t_kunjungan', [
                    'id_active' => 1,
                    'nonaktif_alasan' => null,
                    'id_user_nonaktif' => null,
                    'waktu_nonaktif' => null
                ]);

            return $this->db->affected_rows() === 1;
        });
    }

    private function write($operation)
    {
        // Kesalahan database ditampilkan sebagai pesan form, bukan detail SQL.
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;

        try {
            return $operation();
        } catch (Throwable $exception) {
            log_message('error', 'Operasi data kunjungan gagal.');

            return false;
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
