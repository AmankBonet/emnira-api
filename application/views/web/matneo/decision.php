<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<a class="mn-kembali" href="<?= html_escape(site_url('matneo')) ?>">← Kembali ke Menu SMART MATNEO</a>

<div class="mn-judul mn-tema-decision">
    <div>
        <span>Modul 1 / Smart Decision</span>
        <h1>Smart Decision — Diagnosa Maternal &amp; Stabilisasi Pra-Rujukan</h1>
        <p>Pilih diagnosa kerja untuk membuka red flag, checklist stabilisasi &amp; disposisi triase ESI</p>
    </div>
    <span class="mn-jumlah"><?= count($daftar_protokol) ?> Diagnosa</span>
</div>

<?php if (!$daftar_protokol): ?>
    <p class="mn-kotak">Protokol stabilisasi belum tersedia.</p>
<?php endif; ?>

<div class="mn-kartu-grid mn-tema-decision">
    <?php $urutan = 0; ?>
    <?php foreach ($daftar_protokol as $id => $item): ?>
        <?php $urutan++; ?>
        <a class="mn-kartu" href="<?= html_escape(site_url('matneo/decision/' . $id)) ?>">
            <span class="mn-kartu-atas">
                <span class="mn-ikon"><?php $this->load->view('web/matneo/ikon', ['ikon' => 'decision']); ?></span>
                <span class="mn-nomor"><?= $urutan ?></span>
            </span>
            <strong><?= html_escape($item['judul']) ?></strong>
            <span><?= $item['icd'] !== '' ? 'ICD-10: ' . html_escape($item['icd']) . ' • ' : '' ?><?= (int) $item['jumlah_item'] ?> butir</span>
        </a>
    <?php endforeach; ?>
</div>
