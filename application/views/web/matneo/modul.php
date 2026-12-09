<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$maternal = $menu_aktif === 'maternal';
$nomor = array_keys($daftar);
?>
<a class="mn-kembali" href="<?= html_escape(site_url('matneo')) ?>">← Kembali ke Menu SMART MATNEO</a>

<div class="mn-judul mn-tema-<?= html_escape($menu_aktif) ?>">
    <div>
        <span><?= $maternal ? 'Modul 2 / Smart Maternal' : 'Modul 3 / Smart Neonatal' ?></span>
        <h1><?= $maternal ? 'Smart Maternal — Kalkulator Maternal &amp; Obstetri' : 'Smart Neonatal — Kalkulator Neonatal &amp; Kegawatdaruratan' ?></h1>
        <p>
            <?php if ($maternal): ?>
                Pilih kartu kalkulator untuk usia kehamilan, taksiran berat janin, MEOWS, tekanan darah, MgSO4, infus &amp; perdarahan
            <?php else: ?>
                Pilih kartu kalkulator untuk cairan neonatal, dosis obat, kalori, transfusi PRC, APGAR, PAP 5/5 &amp; konversi
            <?php endif; ?>
        </p>
    </div>
    <span class="mn-jumlah"><?= count($daftar) ?> Kalkulator (#<?= min($nomor) ?>–#<?= max($nomor) ?>)</span>
</div>

<div class="mn-kartu-grid mn-tema-<?= html_escape($menu_aktif) ?>">
    <?php foreach ($daftar as $no => $item): ?>
        <a class="mn-kartu" href="<?= html_escape(site_url('matneo/kalkulator/' . $no)) ?>">
            <span class="mn-kartu-atas">
                <span class="mn-ikon"><?php $this->load->view('web/matneo/ikon', ['ikon' => $menu_aktif]); ?></span>
                <span class="mn-nomor">#<?= (int) $no ?></span>
            </span>
            <strong><?= html_escape($item['judul']) ?></strong>
            <span><?= html_escape($item['deskripsi']) ?></span>
        </a>
    <?php endforeach; ?>
</div>
