<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$nama_modul = $kalkulator['modul'] === 'maternal' ? 'Smart Maternal' : 'Smart Neonatal';

$grup = [];
foreach ($kalkulator['isian'] as $nama => $isian) {
    $judul_grup = isset($isian['grup']) ? $isian['grup'] : '';
    $grup[$judul_grup][$nama] = $isian;
}
?>
<a class="mn-kembali" href="<?= html_escape(site_url('matneo/' . $kalkulator['modul'])) ?>">← Kembali ke <?= $nama_modul ?></a>

<div class="mn-judul mn-tema-<?= html_escape($kalkulator['modul']) ?>">
    <div>
        <span><?= $nama_modul ?> / Kalkulator #<?= (int) $nomor ?></span>
        <h1><?= html_escape($kalkulator['judul']) ?></h1>
        <p><?= html_escape($kalkulator['deskripsi']) ?></p>
    </div>
</div>

<div class="mn-kalkulator">
    <form id="matneoForm" class="mn-kotak" autocomplete="off" novalidate
        data-kode="<?= html_escape($kalkulator['kode']) ?>"
        data-hitung-sebagian="<?= empty($kalkulator['hitung_sebagian']) ? '0' : '1' ?>">
        <?php foreach ($grup as $judul_grup => $daftar_isian): ?>
            <?php if ($judul_grup !== ''): ?>
                <h2 class="mn-grup"><?= html_escape($judul_grup) ?></h2>
            <?php endif; ?>

            <div class="mn-fields">
                <?php foreach ($daftar_isian as $nama => $isian): ?>
                    <?php
                    $id_isian = 'isian_' . $nama;
                    $bawaan = isset($isian['bawaan']) ? (string) $isian['bawaan'] : '';

                    if ($bawaan === 'hari_ini') {
                        $bawaan = date('Y-m-d');
                    }

                    $atribut = 'data-isian id="' . html_escape($id_isian) . '" name="' . html_escape($nama) . '"';

                    if ($isian['wajib']) {
                        $atribut .= ' required';
                    }

                    if (isset($isian['tampil_bila'])) {
                        $atribut .= ' data-bila-nama="' . html_escape($isian['tampil_bila'][0]) . '"'
                            . ' data-bila-nilai="' . html_escape($isian['tampil_bila'][1]) . '"';
                    }
                    ?>
                    <?php if ($isian['tipe'] === 'centang'): ?>
                        <label class="mn-field mn-butir">
                            <input type="checkbox" <?= $atribut ?>>
                            <span><?= html_escape($isian['label']) ?></span>
                        </label>
                        <?php continue; ?>
                    <?php endif; ?>

                    <div class="mn-field">
                        <label for="<?= html_escape($id_isian) ?>"><?= html_escape($isian['label']) ?>
                            <?php if ($isian['wajib']): ?>
                                <span class="mn-wajib" aria-hidden="true">*</span>
                            <?php else: ?>
                                <span class="mn-opsional">(opsional)</span>
                            <?php endif; ?>
                        </label>

                        <?php if ($isian['tipe'] === 'pilihan'): ?>
                            <select class="form-select" <?= $atribut ?>>
                                <?php if ($bawaan === ''): ?>
                                    <option value="">Pilih</option>
                                <?php endif; ?>
                                <?php foreach ($isian['pilihan'] as $nilai => $label): ?>
                                    <option value="<?= html_escape((string) $nilai) ?>" <?= $bawaan === (string) $nilai ? 'selected' : '' ?>><?= html_escape($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($isian['tipe'] === 'tanggal'): ?>
                            <input type="date" class="form-control" value="<?= html_escape($bawaan) ?>" <?= $atribut ?>>
                        <?php else: ?>
                            <div class="input-group">
                                <input type="number" class="form-control" inputmode="decimal"
                                    min="<?= html_escape((string) $isian['min']) ?>"
                                    max="<?= html_escape((string) $isian['max']) ?>"
                                    step="<?= html_escape((string) $isian['step']) ?>"
                                    value="<?= html_escape($bawaan) ?>" <?= $atribut ?>>
                                <?php if (isset($isian['satuan'])): ?>
                                    <span class="input-group-text"><?= html_escape($isian['satuan']) ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <button type="reset" class="mn-tombol">Kosongkan isian</button>
    </form>

    <aside class="mn-samping">
        <div id="matneoHasil" class="mn-hasil" data-zona="kosong" role="status">
            <p class="mn-hasil-pesan">Aktifkan JavaScript untuk menghitung.</p>
        </div>

        <div class="mn-kotak mn-rumus">
            <h2>Rumus</h2>
            <p><?= html_escape($kalkulator['rumus']) ?></p>
            <?php if (isset($kalkulator['catatan'])): ?>
                <h2>Catatan</h2>
                <p><?= html_escape($kalkulator['catatan']) ?></p>
            <?php endif; ?>
        </div>
    </aside>
</div>

<script type="application/json" id="matneoAturan"><?= json_encode($aturan, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
