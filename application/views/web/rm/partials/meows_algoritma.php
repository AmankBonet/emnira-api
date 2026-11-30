<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
/*
 * Hasil akhir MEOWS dalam bentuk tabel "Algoritma Instruksi & Frekuensi Monitoring" formulir FKTP.
 *
 * Variabel:
 *   $meows_rules  aturan MEOWS (config)
 *   $aktif        kode kategori yang ditampilkan; null = semua disembunyikan (diatur JavaScript)
 *   $pemicu       daftar penyebab red trigger tanpa menunggu skor >= 5
 *   $algo_id      id elemen pembungkus (opsional, untuk JavaScript)
 */
$peringatan = $meows_rules['peringatan_pemicu_tunggal'];
?>
<div class="meows-algo" <?= !empty($algo_id) ? 'id="' . $algo_id . '"' : '' ?> <?= $aktif === null ? 'hidden' : '' ?>>
    <div class="meows-algo-head">
        <span>Total kriteria / trigger</span>
        <span>Algoritma instruksi &amp; frekuensi monitoring</span>
    </div>
    <?php foreach ($meows_rules['kategori'] as $kode => $kategori): ?>
        <div class="meows-algo-row meows-algo-<?= $kode ?>" data-kategori="<?= $kode ?>" <?= $kode === $aktif ? '' : 'hidden' ?>>
            <div class="meows-algo-trigger">
                <strong><?= html_escape($kategori['judul']) ?></strong>
                <span><?= html_escape($kategori['rentang']) ?></span>
                <small>(<?= html_escape($kategori['keterangan']) ?>)</small>
            </div>
            <ul class="meows-algo-instruksi">
                <?php foreach ($kategori['instruksi'] as $instruksi): ?>
                    <li><?= html_escape($instruksi) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endforeach; ?>

    <div class="meows-algo-peringatan">
        <div class="fw-bold">⚠ <?= html_escape($peringatan['judul']) ?></div>
        <p class="mb-1"><?= html_escape($peringatan['pembuka']) ?></p>
        <ul class="mb-1">
            <?php foreach ($meows_rules['tanda_bahaya'] as $label): ?>
                <li><?= html_escape($label) ?></li>
            <?php endforeach; ?>
        </ul>
        <div class="meows-algo-pemicu" data-meows-pemicu <?= $pemicu ? '' : 'hidden' ?>>
            Dipicu oleh: <strong data-meows-pemicu-teks><?= html_escape(implode('; ', $pemicu)) ?></strong>
        </div>
        <div class="fw-bold">➔ <?= html_escape($peringatan['penutup']) ?></div>
    </div>
</div>
