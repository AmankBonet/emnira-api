<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$rows = [
    'No. RM' => $patient['no_rm'],
    'Nama pasien' => $patient['nama'],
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
?>
<div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="h5 mb-1">Identitas pasien</h2>
            <p class="text-secondary small mb-0">Data kunjungan dari menu Identitas pasien.</p>
        </div>
        <?php if ($boleh_edit): ?>
            <a class="btn btn-outline-secondary" href="<?= html_escape(site_url('web/rm') . '?' . http_build_query(['q' => $patient['no_rm']])) ?>">Ubah identitas</a>
        <?php endif; ?>
    </div>
    <dl class="row mb-0">
        <?php foreach ($rows as $label => $value): ?>
            <dt class="col-sm-4 col-lg-3 text-secondary fw-normal mb-2"><?= html_escape($label) ?></dt>
            <dd class="col-sm-8 col-lg-9 mb-2"><?= html_escape($value !== null && $value !== '' ? $value : '—') ?></dd>
        <?php endforeach; ?>
    </dl>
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
            <?php if ($akses['pages'] > 1): ?>
                <nav class="d-flex align-items-center gap-2" aria-label="Halaman riwayat akses">
                    <?php if ($akses['page'] > 1): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= html_escape($akses_url($akses['page'] - 1)) ?>">Sebelumnya</a>
                    <?php endif; ?>
                    <span class="small text-secondary">Halaman <?= (int) $akses['page'] ?> / <?= (int) $akses['pages'] ?></span>
                    <?php if ($akses['page'] < $akses['pages']): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= html_escape($akses_url($akses['page'] + 1)) ?>">Berikutnya</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
