<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
// Ringkasan SBAR bayi dari libraries/Ringkasan_neonatal.php; dipakai tab Lembar rujukan dan Rujukan masuk.
// Parameter: $sbar_data (hasil build), $id (id kunjungan).
$sbar_judul = [
    'S' => 'Situation — situasi & diagnosis',
    'B' => 'Background — latar belakang klinis',
    'A' => 'Assessment — penilaian terkini',
    'R' => 'Recommendation — tindakan & permintaan'
];
?>
<section class="card shadow-sm mb-3 sbar-section">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 fw-bold mb-0">Ringkasan SBAR neonatus</h2>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-success" data-salin-sbar="#sbarSalin">Salin teks SBAR</button>
                <a class="btn btn-sm btn-primary" href="<?= html_escape(site_url('web/rm/' . $id . '/pdf')) ?>" target="_blank" rel="noopener">Buka PDF</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= html_escape(site_url('web/rm/' . $id . '/pdf?unduh=1')) ?>">Unduh PDF</a>
            </div>
        </div>

        <dl class="sbar-neo mb-0">
            <?php foreach ($sbar_judul as $huruf => $judul): ?>
                <dt><span class="sbar-neo-huruf"><?= $huruf ?></span> <?= html_escape($judul) ?></dt>
                <dd><?= html_escape($sbar_data['sbar'][$huruf]) ?></dd>
            <?php endforeach; ?>
        </dl>

        <!-- Teks polos yang disalin ke WhatsApp / SISRUTE. -->
        <textarea id="sbarSalin" class="visually-hidden" readonly tabindex="-1" aria-hidden="true"><?= html_escape($sbar_data['sbar_salin']) ?></textarea>
        <div class="small text-success mt-2 d-none" data-salin-status role="status">Teks SBAR tersalin. Tempel di WhatsApp atau SISRUTE.</div>
    </div>
</section>
