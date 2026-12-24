<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Validasi dan perhitungan HPL serta usia kehamilan dari HPHT atau USG.
 * Dipakai tab Status obstetri dan form identitas (saat tanggal registrasi berubah).
 */
class Kehamilan
{
    // Rumus Naegele: HPL = HPHT + 280 hari (40 minggu).
    const DURASI_HARI = 280;

    // Batas usia kehamilan yang masuk akal untuk hasil USG (minggu).
    const USG_MINGGU_MIN = 4;
    const USG_MINGGU_MAKS = 42;

    // Isian petugas; HPL dan usia kehamilan selalu dihitung server.
    const FIELDS = [
        'hpht',
        'dasar_usia_kehamilan',
        'tgl_usg',
        'usg_minggu',
        'usg_hari'
    ];

    /**
     * Mengambil isian kehamilan sebagai string, baik dari form maupun dari baris database.
     */
    public function ambil(array $sumber)
    {
        $data = [];

        foreach (self::FIELDS as $field) {
            $data[$field] = isset($sumber[$field]) ? trim((string) $sumber[$field]) : '';
        }

        // Dasar usia kehamilan bawaan HPHT; USG dipakai bila HPHT tidak pasti.
        if ($data['dasar_usia_kehamilan'] === '') {
            $data['dasar_usia_kehamilan'] = 'hpht';
        }

        return $data;
    }

    /**
     * @param array $data hasil ambil()
     */
    public function validasi(array $data, $tgl_reg)
    {
        if (!in_array($data['dasar_usia_kehamilan'], ['hpht', 'usg'], true)) {
            return ['Dasar usia kehamilan tidak valid.'];
        }

        return array_merge(
            $this->validasi_tanggal($data['hpht'], 'HPHT', $tgl_reg),
            $this->validasi_usg($data, $tgl_reg)
        );
    }

    /**
     * Kolom t_kunjungan yang siap disimpan; $data harus sudah lolos validasi().
     */
    public function kolom_simpan(array $data, $tgl_reg)
    {
        $kolom = [];

        foreach ($data as $field => $value) {
            $kolom[$field] = $value === '' ? null : $value;
        }

        foreach (['usg_minggu', 'usg_hari'] as $field) {
            if ($kolom[$field] !== null) {
                $kolom[$field] = (int) $kolom[$field];
            }
        }

        return array_merge($kolom, $this->hitung($data, $tgl_reg));
    }

    /**
     * HPL dan usia kehamilan per tanggal registrasi, dari HPHT (Naegele) atau dari USG.
     * Dari USG: usia saat registrasi = usia saat USG + selisih hari USG ke registrasi,
     * dan HPL = tanggal USG + sisa hari menuju 40 minggu.
     */
    public function hitung(array $data, $tgl_reg)
    {
        $dari_usg = $data['dasar_usia_kehamilan'] === 'usg';
        $tgl_acuan = $dari_usg ? $data['tgl_usg'] : $data['hpht'];

        if (!$this->is_valid_date($tgl_acuan) || !$this->is_valid_date($tgl_reg)) {
            return [
                'hpl' => null,
                'usia_kehamilan' => null
            ];
        }

        // Hari kehamilan pada tanggal acuan: HPHT = hari ke-0, USG = usia menurut USG.
        $hari_acuan = $dari_usg
            ? (int) $data['usg_minggu'] * 7 + (int) $data['usg_hari']
            : 0;

        // Usia kehamilan dicatat per tanggal registrasi kunjungan, bukan per hari ini.
        $acuan = DateTime::createFromFormat('!Y-m-d', $tgl_acuan);
        $registrasi = DateTime::createFromFormat('!Y-m-d', $tgl_reg);
        $hari = $hari_acuan + (int) $acuan->diff($registrasi)->days;
        $hpl = (clone $acuan)->modify('+' . (self::DURASI_HARI - $hari_acuan) . ' days');

        return [
            'hpl' => $hpl->format('Y-m-d'),
            'usia_kehamilan' => intdiv($hari, 7) . ' minggu ' . ($hari % 7) . ' hari'
        ];
    }

    /**
     * Data USG wajib lengkap bila dipakai sebagai dasar; bila diisi sebagai catatan, tetap harus sah.
     */
    private function validasi_usg(array $data, $tgl_reg)
    {
        $errors = [];
        $minggu = $data['usg_minggu'];
        $hari = $data['usg_hari'];

        if (
            $data['dasar_usia_kehamilan'] === 'usg'
            && ($data['tgl_usg'] === '' || $minggu === '')
        ) {
            $errors[] = 'Tanggal USG dan usia kehamilan menurut USG wajib diisi bila USG dipakai sebagai dasar.';
        }

        $errors = array_merge($errors, $this->validasi_tanggal($data['tgl_usg'], 'Tanggal USG', $tgl_reg));

        if (
            $minggu !== ''
            && (
                !ctype_digit($minggu)
                || (int) $minggu < self::USG_MINGGU_MIN
                || (int) $minggu > self::USG_MINGGU_MAKS
            )
        ) {
            $errors[] = 'Usia kehamilan USG harus ' . self::USG_MINGGU_MIN . '–' . self::USG_MINGGU_MAKS . ' minggu.';
        }

        if ($hari !== '' && (!ctype_digit($hari) || (int) $hari > 6)) {
            $errors[] = 'Hari pada usia kehamilan USG harus 0–6.';
        }

        return $errors;
    }

    private function validasi_tanggal($tanggal, $label, $tgl_reg)
    {
        if ($tanggal === '') {
            return [];
        }

        if (!$this->is_valid_date($tanggal)) {
            return [$label . ' tidak valid.'];
        }

        if ($tanggal > date('Y-m-d')) {
            return [$label . ' tidak boleh melebihi hari ini.'];
        }

        if ($this->is_valid_date($tgl_reg) && $tanggal > $tgl_reg) {
            return [$label . ' tidak boleh melebihi tanggal registrasi.'];
        }

        return [];
    }

    private function is_valid_date($value)
    {
        $date = DateTime::createFromFormat('!Y-m-d', (string) $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
