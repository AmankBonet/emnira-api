<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<a class="mn-kembali" href="<?= html_escape(site_url('matneo/decision')) ?>">← Kembali ke Smart Decision</a>

<div class="mn-judul mn-tema-decision">
    <div>
        <span>Smart Decision / Checklist stabilisasi</span>
        <h1><?= html_escape($protokol['judul']) ?></h1>
        <?php if ($protokol['icd'] !== ''): ?>
            <p>ICD-10: <?= html_escape($protokol['icd']) ?></p>
        <?php endif; ?>
    </div>
</div>

<form id="matneoChecklist" class="mn-checklist" autocomplete="off">
    <div class="mn-progres">
        <span id="matneoJumlah" role="status"></span>
        <progress id="matneoBatang" value="0" max="1" aria-labelledby="matneoJumlah"></progress>
        <button type="reset" class="mn-tombol">Kosongkan</button>
    </div>

    <?php foreach ($komponen as $kode => $daftar_item): ?>
        <fieldset class="mn-kotak mn-komponen-<?= html_escape($kode) ?>">
            <legend><?= html_escape(isset($label_komponen[$kode]) ? $label_komponen[$kode] : $kode) ?></legend>

            <?php foreach ($daftar_item as $item): ?>
                <label class="mn-butir">
                    <input type="checkbox" <?= $item['jenis'] === 'tindakan' ? 'data-tindakan' : '' ?>>
                    <span>
                        <?= html_escape($item['teks_standar']) ?>
                        <?php if ($item['sifat'] === 'kondisional'): ?>
                            <small>Kondisional<?= $item['syarat'] ? ' — ' . html_escape($item['syarat']) : '' ?></small>
                        <?php elseif ($item['sifat'] === 'alternatif'): ?>
                            <small>Pilih salah satu alternatif<?= $item['syarat'] ? ' — ' . html_escape($item['syarat']) : '' ?></small>
                        <?php endif; ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </fieldset>
    <?php endforeach; ?>
</form>
