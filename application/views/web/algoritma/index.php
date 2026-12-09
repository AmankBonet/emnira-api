<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="mn-judul mt-0">
    <div>
        <h1>Algoritma Tatalaksana</h1>
        <p>Pilih bagan alur penanganan kegawatdaruratan maternal dan neonatal</p>
    </div>
</div>

<?php foreach ($label_kelompok as $kunci => $label): ?>
    <section class="mb-4 mn-tema-<?= html_escape($kunci) ?>" aria-labelledby="kelompok-<?= html_escape($kunci) ?>">
        <h2 class="mn-grup" id="kelompok-<?= html_escape($kunci) ?>"><?= html_escape($label) ?></h2>

        <?php if (empty($kelompok[$kunci])): ?>
            <p class="bagan-kosong">Belum ada algoritma <?= html_escape(strtolower($label)) ?>.</p>
        <?php else: ?>
            <div class="mn-kartu-grid">
                <?php foreach ($kelompok[$kunci] as $kode => $item): ?>
                    <a class="mn-kartu" href="<?= html_escape(site_url('algoritma/lihat/' . $kode)) ?>">
                        <span class="mn-kartu-atas">
                            <span class="mn-ikon"><?php $this->load->view('template/icon', ['icon' => 'algoritma']); ?></span>
                            <?php if (!empty($item['tahun'])): ?>
                                <span class="mn-nomor"><?= (int) $item['tahun'] ?></span>
                            <?php endif; ?>
                        </span>
                        <strong><?= html_escape($item['judul']) ?></strong>
                        <span><?= html_escape($item['keterangan']) ?></span>
                        <span>Sumber: <?= html_escape($item['sumber']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
