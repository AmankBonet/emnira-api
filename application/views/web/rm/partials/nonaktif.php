<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
// Hanya administrator yang dapat membuka kunjungan nonaktif; semua form di halaman ini terkunci.
$waktu_nonaktif = $patient['waktu_nonaktif']
    ? DateTime::createFromFormat('Y-m-d H:i:s', $patient['waktu_nonaktif'])
    : false;
?>
<?php if (!(int) $patient['id_active']): ?>
    <div class="alert alert-danger d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3" role="alert">
        <div>
            <div class="fw-semibold">
                Data pasien ini nonaktif
                <?php if ($waktu_nonaktif): ?>sejak <?= html_escape($waktu_nonaktif->format('d/m/Y H:i')) ?><?php endif; ?>
                <?php if (!empty($patient['nama_penonaktif'])): ?>oleh <?= html_escape($patient['nama_penonaktif']) ?><?php endif; ?>
            </div>
            <div>Alasan: <?= html_escape($patient['nonaktif_alasan'] ?: '—') ?></div>
            <div class="small">Data hanya dapat dibaca. Pulihkan untuk menampilkannya kembali dan mengubahnya sesuai status rujukan.</div>
        </div>
        <?= form_open('web/rm/pulihkan/' . (int) $patient['id_kunjungan'], [
            'data-confirm-title' => 'Pulihkan data pasien?',
            'data-confirm' => html_escape('Data pasien ' . ($patient['nama'] ?? '') . ' akan tampil kembali di daftar dan rujukan masuk.')
        ]) ?>
            <button class="btn btn-light border" type="submit">Pulihkan</button>
        <?= form_close() ?>
    </div>
<?php endif; ?>
