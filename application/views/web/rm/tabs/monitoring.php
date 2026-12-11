<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
// Setiap pemantauan adalah hasil periksa saat itu, jadi form tidak diisi ulang dari baris sebelumnya.
$values = $state_data ?: [
    'waktu_monitoring' => date('Y-m-d\TH:i')
];

$value = function ($field) use ($values) {
    return isset($values[$field]) && $values[$field] !== null ? (string) $values[$field] : '';
};

$tanda_terpilih = $value('tanda_bahaya') === '' ? [] : explode(',', $value('tanda_bahaya'));

$format_angka = function ($nilai) {
    $angka = (float) $nilai;

    return $angka == floor($angka) ? (string) (int) $angka : str_replace('.', ',', (string) round($angka, 1));
};

$zona_label = [
    'hijau' => 'Hijau',
    'kuning' => 'Kuning',
    'merah' => 'Merah'
];

// Jadwal pemantauan berikutnya dari zona pemantauan terakhir.
$sisa_menit = $monitoring_jatuh_tempo !== null ? (int) floor(($monitoring_jatuh_tempo - time()) / 60) : null;
?>
<div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h2 class="h5 mb-1">Pemantauan berkala bayi</h2>
            <p class="text-secondary small mb-0">
                Skor Downes dan tanda vital, dicatat berulang sebelum dan selama transport.
                Skor dan zona dihitung otomatis.
            </p>
        </div>
        <?php if ($monitoring_terakhir): ?>
            <div class="neo-jadwal <?= $sisa_menit < 0 ? 'is-late' : '' ?>" role="status">
                <span>Pemantauan berikutnya</span>
                <strong><?= date('H:i', $monitoring_jatuh_tempo) ?></strong>
                <small>
                    <?= $sisa_menit < 0
                        ? 'Terlambat ' . abs($sisa_menit) . ' menit'
                        : 'Dalam ' . $sisa_menit . ' menit' ?>
                    · tiap <?= (int) $monitoring_terakhir_hasil['interval_menit'] ?> menit (zona <?= html_escape(mb_strtolower($zona_label[$monitoring_terakhir['zona']])) ?>)
                </small>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= form_open('web/rm/' . $id . '/save_monitoring', [
    'id' => 'monitoringForm',
    'data-dirty-guard' => '1',
    // form_open tidak meng-escape atribut, sehingga JSON harus di-escape manual.
    'data-rules' => html_escape(json_encode($downes_rules, JSON_UNESCAPED_UNICODE))
]) ?>
    <div class="card-body px-4 pt-0 pb-4">
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-4">
                <label class="form-label" for="waktu_monitoring">Tanggal / jam pemantauan <span class="text-danger">*</span></label>
                <input class="form-control" type="datetime-local" id="waktu_monitoring" name="waktu_monitoring" value="<?= html_escape($value('waktu_monitoring')) ?>" max="<?= date('Y-m-d\TH:i', time() + 300) ?>" required>
            </div>
        </div>

        <section class="mb-4" aria-labelledby="judul-downes">
            <h3 class="h6 border-bottom pb-2 mb-3" id="judul-downes">Skor Downes</h3>
            <div class="row g-3 align-items-stretch">
                <div class="col-lg-8">
                    <div class="row g-3">
                        <?php foreach ($downes_rules['downes'] as $field => $kriteria): ?>
                            <div class="col-sm-6">
                                <label class="form-label" for="<?= $field ?>"><?= html_escape($kriteria['label']) ?></label>
                                <select class="form-select" id="<?= $field ?>" name="<?= $field ?>" data-downes>
                                    <option value="">— Pilih —</option>
                                    <?php foreach ($kriteria['skor'] as $skor => $label): ?>
                                        <option value="<?= $skor ?>" <?= $value($field) === (string) $skor ? 'selected' : '' ?>><?= $skor ?> = <?= html_escape($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="neo-downes" id="downesHasil" data-zona="">
                        <span>Skor Downes</span>
                        <strong data-downes-skor>–</strong>
                        <em data-downes-label>Lengkapi kelima kriteria</em>
                        <small data-downes-tindakan></small>
                    </div>
                </div>
            </div>
        </section>

        <section class="mb-4" aria-labelledby="judul-vital-bayi">
            <h3 class="h6 border-bottom pb-2 mb-3" id="judul-vital-bayi">Tanda vital</h3>
            <div class="row g-3">
                <?php foreach ($downes_rules['vital'] as $field => $parameter): ?>
                    <div class="col-sm-6 col-lg-4">
                        <label class="form-label" for="<?= $field ?>">
                            <?= html_escape($parameter['label']) ?>
                            <span class="text-secondary fw-normal small">normal <?= html_escape($this->downes->rentang($parameter)) ?></span>
                        </label>
                        <div class="input-group neo-vital" data-vital="<?= $field ?>">
                            <input class="form-control" type="number" id="<?= $field ?>" name="<?= $field ?>" value="<?= html_escape($value($field)) ?>" min="<?= $parameter['min'] ?>" max="<?= $parameter['max'] ?>" step="<?= $parameter['step'] ?>" inputmode="decimal">
                            <span class="input-group-text"><?= html_escape($parameter['satuan']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php foreach ($downes_rules['pilihan'] as $field => $pilihan): ?>
                    <div class="col-sm-6 col-lg-4">
                        <label class="form-label" for="<?= $field ?>"><?= html_escape($downes_rules['pilihan_label'][$field]) ?></label>
                        <select class="form-select neo-vital" id="<?= $field ?>" name="<?= $field ?>" data-vital="<?= $field ?>">
                            <option value="">— Pilih —</option>
                            <?php foreach ($pilihan as $key => $definisi): ?>
                                <option value="<?= html_escape($key) ?>" <?= $value($field) === (string) $key ? 'selected' : '' ?>><?= html_escape($definisi['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>

                <div class="col-12">
                    <span class="form-label d-block">Tanda bahaya <span class="text-secondary fw-normal small">(satu saja = zona merah)</span></span>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($downes_rules['tanda_bahaya'] as $kode => $label): ?>
                            <input type="checkbox" class="btn-check" id="tanda_bayi_<?= $kode ?>" name="tanda_bahaya[]" value="<?= $kode ?>" <?= in_array($kode, $tanda_terpilih, true) ? 'checked' : '' ?> autocomplete="off" data-tanda-bahaya>
                            <label class="btn btn-sm btn-outline-danger" for="tanda_bayi_<?= $kode ?>"><?= html_escape($label) ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label" for="keterangan_monitoring">Keterangan / tindakan</label>
                    <textarea class="form-control" id="keterangan_monitoring" name="keterangan" rows="2" maxlength="500" placeholder="Contoh: Pasang NK O₂ 2 L/menit, bungkus plastik, bolus D10% 2 mL/kg"><?= html_escape($value('keterangan')) ?></textarea>
                </div>
            </div>
        </section>

        <div class="neo-zona" id="zonaAkhir" data-zona="" aria-live="polite">
            <div class="neo-zona-head">
                <span>Zona akhir</span>
                <strong data-zona-label>–</strong>
                <small data-zona-interval></small>
            </div>
            <ul class="neo-zona-pemicu mb-0" data-zona-pemicu></ul>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end p-4">
        <button type="submit" class="btn btn-primary px-4">Simpan pemantauan</button>
    </div>
<?= form_close() ?>

<div class="card-body border-top p-4">
    <h2 class="h5 mb-3">Riwayat pemantauan <span class="badge text-bg-light border ms-1"><?= count($monitoring_bayi) ?></span></h2>
    <?php if (!$monitoring_bayi): ?>
        <p class="text-secondary mb-0">Belum ada pemantauan untuk bayi ini.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 neo-table">
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <?php foreach ($downes_rules['vital'] as $parameter): ?>
                            <th scope="col" class="text-center">
                                <?= html_escape($parameter['label']) ?>
                                <span class="d-block fw-normal text-lowercase"><?= html_escape($this->downes->rentang($parameter)) ?></span>
                            </th>
                        <?php endforeach; ?>
                        <th scope="col">Kulit &amp; tonus</th>
                        <th scope="col" class="text-center">Downes</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Keterangan / tindakan</th>
                        <?php if ($boleh_edit): ?>
                            <th scope="col"><span class="visually-hidden">Hapus</span></th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($monitoring_bayi as $row): ?>
                        <?php $hasil = $this->downes->hitung($row); ?>
                        <tr>
                            <td class="text-nowrap">
                                <?= html_escape($format_waktu($row['waktu_monitoring'])) ?>
                                <div class="small text-secondary"><?= html_escape($row['nama_pencatat'] ?: '—') ?></div>
                            </td>
                            <?php foreach ($downes_rules['vital'] as $field => $parameter): ?>
                                <td class="text-center">
                                    <?php if ($row[$field] === null): ?>
                                        <span class="text-secondary">—</span>
                                    <?php else: ?>
                                        <span class="neo-cell neo-<?= html_escape($hasil['parameter'][$field] ?? 'hijau') ?>"><?= html_escape($format_angka($row[$field])) ?></span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td class="small">
                                <?php foreach (['warna_kulit', 'tonus', 'o2_tambahan'] as $field): ?>
                                    <?php if ($row[$field] !== null && isset($downes_rules['pilihan'][$field][$row[$field]])): ?>
                                        <div class="<?= ($hasil['parameter'][$field] ?? 'hijau') !== 'hijau' ? 'neo-text-' . $hasil['parameter'][$field] : '' ?>">
                                            <?= html_escape($downes_rules['pilihan'][$field][$row[$field]]['label']) ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <?php if ($row['tanda_bahaya']): ?>
                                    <?php foreach (explode(',', $row['tanda_bahaya']) as $kode): ?>
                                        <span class="badge text-bg-danger"><?= html_escape($downes_rules['tanda_bahaya'][$kode] ?? $kode) ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($row['downes_skor'] !== null): ?>
                                    <span class="neo-cell neo-<?= html_escape($row['downes_zona']) ?> fw-bold"><?= (int) $row['downes_skor'] ?></span>
                                <?php else: ?>
                                    <span class="text-secondary">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="neo-badge neo-badge-<?= html_escape($row['zona']) ?>"><?= html_escape($zona_label[$row['zona']]) ?></span>
                            </td>
                            <td class="small neo-keterangan"><?= html_escape($row['keterangan'] ?: '—') ?></td>
                            <?php if ($boleh_edit): ?>
                                <td class="text-end">
                                    <?= form_open('web/rm/' . $id . '/delete_monitoring/' . (int) $row['id_monitoring'], [
                                        'class' => 'd-inline',
                                        'data-confirm-title' => 'Hapus pemantauan?',
                                        'data-confirm' => html_escape('Pemantauan ' . $format_waktu($row['waktu_monitoring']) . ' akan dihapus permanen.')
                                    ]) ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus pemantauan <?= html_escape($format_waktu($row['waktu_monitoring'])) ?>">×</button>
                                    <?= form_close() ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="small text-secondary mt-2 mb-0">
            Aturan <?= html_escape($downes_rules['versi']) ?>. Sel merah/kuning = di luar batas normal.
        </p>
    <?php endif; ?>
</div>
