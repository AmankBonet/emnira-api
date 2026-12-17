<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$rows = $is_bayi ? [
    'No. RM' => $patient['no_rm'],
    'Nama bayi' => $patient['nama'],
    'NIK bayi' => $patient['nik'],
    'Penjamin' => Kunjungan_model::label_penjamin($patient),
    'Tanggal & jam lahir' => $patient['waktu_lahir'] ? date('d/m/Y H:i', strtotime($patient['waktu_lahir'])) . ' (' . $umur . ')' : null,
    'Jenis kelamin' => $patient['jenis_kelamin'] ? $jenis_kelamin_label[$patient['jenis_kelamin']] : null,
    'Kelahiran ganda' => (int) $patient['jumlah_bayi'] > 1
        ? 'Bayi ke-' . (int) $patient['bayi_ke'] . ' dari ' . (int) $patient['jumlah_bayi']
        : 'Tunggal',
    'Nama ibu' => $patient['nama_ibu'],
    'NIK ibu' => $patient['nik_ibu'],
    'Nama ayah' => $patient['nama_ayah'],
    'Alamat' => $patient['alamat'],
    'Tanggal registrasi' => $format_date($patient['tgl_reg']),
    'Lokasi' => $patient['lokasi'],
    'Faskes perujuk' => $patient['nama_faskes_perujuk'],
    'Faskes tujuan' => $patient['nama_faskes_tujuan']
] : [
    'No. RM' => $patient['no_rm'],
    'Nama pasien' => $patient['nama'],
    'NIK' => $patient['nik'],
    'Penjamin' => Kunjungan_model::label_penjamin($patient),
    'Alamat' => $patient['alamat'],
    'Tanggal lahir' => $format_date($patient['tgl_lahir']) . ($patient['tgl_lahir'] ? ' (' . $umur . ')' : ''),
    'Tanggal registrasi' => $format_date($patient['tgl_reg']),
    'Lokasi' => $patient['lokasi'],
    'Faskes perujuk' => $patient['nama_faskes_perujuk'],
    'Faskes tujuan' => $patient['nama_faskes_tujuan'],
    'HPHT' => $format_date($patient['hpht']),
    'USG' => $patient['tgl_usg']
        ? $format_date($patient['tgl_usg']) . ' · ' . (int) $patient['usg_minggu'] . ' minggu ' . (int) $patient['usg_hari'] . ' hari'
        : null,
    'HPL' => $format_date($patient['hpl']),
    'Usia kehamilan' => $patient['usia_kehamilan']
        ? $patient['usia_kehamilan'] . ' (dasar ' . ($patient['dasar_usia_kehamilan'] === 'usg' ? 'USG' : 'HPHT') . ')'
        : null
];

// Setelah kehamilan berakhir, HPL dan usia kehamilan tidak berlaku lagi.
if (!$is_bayi && !Kunjungan_model::masih_hamil($patient)) {
    $rows['HPL'] = null;
    $rows['Usia kehamilan'] = Kunjungan_model::label_usia_kehamilan($patient);
}
?>
<div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="h5 mb-1"><?= $is_bayi ? 'Identitas bayi' : 'Identitas pasien' ?></h2>
            <p class="text-secondary small mb-0">Data kunjungan dari menu Identitas pasien.</p>
        </div>
        <?php if ($boleh_edit): ?>
            <a class="btn btn-outline-secondary" href="<?= html_escape(site_url('web/rm') . '?' . http_build_query(array_filter(['q' => $patient['no_rm'], 'jenis' => $is_bayi ? 'neonatal' : null]) + ['tanggal' => ''])) ?>">Ubah identitas</a>
        <?php endif; ?>
    </div>
    <dl class="row mb-0">
        <?php foreach ($rows as $label => $value): ?>
            <dt class="col-sm-4 col-lg-3 text-secondary fw-normal mb-2"><?= html_escape($label) ?></dt>
            <dd class="col-sm-8 col-lg-9 mb-2"><?= html_escape($value !== null && $value !== '' ? $value : '—') ?></dd>
        <?php endforeach; ?>
    </dl>

    <?php if ($is_bayi): ?>
        <?php if ($patient['id_kunjungan_ibu']): ?>
            <p class="small mt-3 mb-0">
                Rekam medis ibu:
                <a href="<?= html_escape(site_url('web/rm/' . (int) $patient['id_kunjungan_ibu'])) ?>">
                    <?= html_escape(($patient['nama_ibu_tertaut'] ?: $patient['nama_ibu']) . ' · RM ' . $patient['no_rm_ibu']) ?>
                </a>
            </p>
        <?php endif; ?>
        <div class="alert alert-info small mt-3 mb-0">
            Data klinis bayi diisi di tab <strong>Persalinan &amp; antropometri</strong>, <strong>APGAR &amp; resusitasi</strong>,
            <strong>Penyulit &amp; diagnosis</strong>, <strong>Imunisasi, stabilisasi &amp; NIPS</strong>,
            dan <strong>Downes &amp; tanda vital</strong>. Periksa <strong>Lembar rujukan (SBAR)</strong> sebelum mengirim.
        </div>
    <?php endif; ?>
</div>

<?php
// Anchor membuat halaman langsung kembali ke tabel riwayat akses setelah pindah halaman.
$akses_url = function ($page) use ($id) {
    return site_url('web/rm/' . $id) . '?' . http_build_query([
        'tab' => 'identitas',
        'akses_page' => $page
    ]) . '#riwayat-akses';
};
?>
<div class="card-body border-top p-4" id="riwayat-akses">
    <h2 class="h6 mb-1">Riwayat akses data pasien</h2>
    <p class="text-secondary small mb-3">Siapa membuka, mengubah, mengirim, atau mengunduh data ini, terbaru lebih dulu.</p>
    <?php if (!$riwayat_akses): ?>
        <p class="text-secondary small mb-0">Belum ada catatan akses.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle small mb-0">
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Petugas</th>
                        <th scope="col">Aksi</th>
                        <th scope="col">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($riwayat_akses as $log): ?>
                        <tr>
                            <td class="text-nowrap"><?= html_escape($format_waktu($log['waktu'])) ?></td>
                            <td>
                                <?= html_escape($log['nama_user'] ?: '—') ?>
                                <?php if ($log['nama_faskes']): ?><div class="text-secondary"><?= html_escape($log['nama_faskes']) ?></div><?php endif; ?>
                            </td>
                            <td><?= html_escape($this->audit_log->label($log['aksi'])) ?></td>
                            <td class="text-secondary"><?= html_escape($log['keterangan'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">
            <small class="text-secondary">
                <?= ($akses['page'] - 1) * $akses['per_page'] + 1 ?>–<?= min($akses['page'] * $akses['per_page'], $akses['total']) ?>
                dari <?= (int) $akses['total'] ?> catatan
            </small>
            <?php $this->load->view('template/pagination', [
                'pg_page' => $akses['page'],
                'pg_pages' => $akses['pages'],
                'pg_url' => $akses_url,
                'pg_label' => 'Halaman riwayat akses'
            ]); ?>
        </div>
    <?php endif; ?>
</div>
