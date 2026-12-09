<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<a class="mn-kembali" href="<?= html_escape(site_url('algoritma')) ?>">← Kembali ke daftar algoritma</a>

<div class="mn-judul mn-tema-<?= html_escape($item['kelompok']) ?>">
    <div>
        <h1><?= html_escape($item['judul']) ?></h1>
        <p>
            Sumber: <?= html_escape($item['sumber']) ?><?php if (!empty($item['tahun'])): ?>, <?= (int) $item['tahun'] ?><?php endif; ?>
        </p>
    </div>
    <?php if (!empty($item['pdf'])): ?>
        <a class="mn-tombol" href="<?= html_escape(asset_url('assets/algoritma/' . $kode . '.pdf')) ?>" target="_blank" rel="noopener">Buka PDF asli</a>
    <?php else: ?>
        <?php // Tanpa PDF dari penerbit, gambar asli dibuka di tab baru untuk diunduh atau dicetak. ?>
        <a class="mn-tombol" href="<?= html_escape(asset_url('assets/algoritma/' . $kode . '.webp')) ?>" target="_blank" rel="noopener">Buka gambar</a>
    <?php endif; ?>
</div>

<div class="bagan">
    <div class="bagan-alat" role="group" aria-label="Ukuran bagan">
        <button type="button" class="mn-tombol" data-zoom="kecil" aria-label="Perkecil">−</button>
        <output id="baganUkuran">100%</output>
        <button type="button" class="mn-tombol" data-zoom="besar" aria-label="Perbesar">+</button>
        <button type="button" class="mn-tombol" data-zoom="lebar">Selebar layar</button>
        <button type="button" class="mn-tombol" data-zoom="utuh">Satu halaman</button>
    </div>

    <div class="bagan-area" id="baganArea" tabindex="0" role="region" aria-label="Bagan, geser untuk melihat bagian lain">
        <img id="baganGambar"
            src="<?= html_escape(asset_url('assets/algoritma/' . $kode . '.webp')) ?>"
            width="<?= (int) $item['lebar'] ?>"
            height="<?= (int) $item['tinggi'] ?>"
            alt="Bagan <?= html_escape($item['judul']) ?>.<?= !empty($item['pdf']) ? ' Teks lengkap tersedia pada PDF asli.' : '' ?>"
            draggable="false">
    </div>
</div>
