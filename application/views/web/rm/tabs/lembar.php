<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
// Kelengkapan sebelum kirim: hanya yang 'wajib' memblokir pengiriman, sisanya pengingat.
$kelengkapan = [
    [
        'label' => 'Faskes tujuan',
        'ada' => (bool) $patient['id_faskes_tujuan'],
        'wajib' => true,
        'tab' => 'identitas'
    ],
    [
        'label' => 'Diagnosis utama (ICD-10)',
        'ada' => isset($diagnosis_bayi[0]),
        'wajib' => true,
        'tab' => 'penyulit'
    ],
    [
        'label' => 'Berat lahir & usia gestasi',
        'ada' => $persalinan_bayi && $persalinan_bayi['bb_gram'] !== null && $persalinan_bayi['usia_gestasi_minggu'] !== null,
        'wajib' => false,
        'tab' => 'persalinan'
    ],
    [
        'label' => 'APGAR menit ke-1 & ke-5',
        'ada' => isset($apgar_bayi[1], $apgar_bayi[5]),
        'wajib' => false,
        'tab' => 'apgar'
    ],
    [
        // Tindakan dapat dicatat di checklist protokol atau di tabel tindakan umum tab Perawatan.
        'label' => 'Tindakan stabilisasi prarujukan',
        'ada' => $tindakan_bayi || $pelaksanaan,
        'wajib' => false,
        'tab' => $diagnosis_kunjungan ? 'stabilisasi' : 'perawatan'
    ],
    [
        'label' => 'Disposisi triase ESI',
        'ada' => (bool) $disposisi_esi,
        'wajib' => false,
        'tab' => 'stabilisasi'
    ],
    [
        'label' => 'Pemantauan Downes & tanda vital',
        'ada' => (bool) $monitoring_terakhir,
        'wajib' => false,
        'tab' => 'monitoring'
    ]
];
?>
<div class="card-body p-4">
    <h2 class="h5 mb-1">Lembar rujukan neonatus (SBAR)</h2>
    <p class="text-secondary small mb-3">
        Disusun otomatis dari seluruh tab rekam medis bayi. Ubah datanya di tab terkait;
        lembar ini, PDF, dan ringkasan di RS tujuan selalu memakai data yang sama.
    </p>

    <h3 class="h6 mb-2">Kelengkapan sebelum kirim</h3>
    <ul class="list-unstyled row g-2 mb-0">
        <?php foreach ($kelengkapan as $item): ?>
            <li class="col-sm-6 col-lg-4">
                <a class="neo-lengkap <?= $item['ada'] ? 'is-ok' : ($item['wajib'] ? 'is-wajib' : 'is-kurang') ?>" href="<?= html_escape(site_url('web/rm/' . $id) . '?tab=' . $item['tab']) ?>">
                    <span aria-hidden="true"><?= $item['ada'] ? '✓' : ($item['wajib'] ? '✗' : '!') ?></span>
                    <span>
                        <?= html_escape($item['label']) ?>
                        <small class="d-block">
                            <?= $item['ada'] ? 'Terisi' : ($item['wajib'] ? 'Wajib sebelum kirim' : 'Belum diisi (dianjurkan)') ?>
                        </small>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>

<div class="px-4">
    <?php $this->load->view('web/rm/partials/sbar_neonatal', [
        'sbar_data' => $lembar_bayi,
        'id' => $id
    ]); ?>
</div>

<div class="card-body border-top p-4">
    <h3 class="h6 mb-2">Pratinjau dokumen</h3>
    <iframe class="neo-pratinjau" src="<?= html_escape(site_url('web/rm/' . $id . '/pdf') . '?html=1') ?>" title="Pratinjau lembar rujukan neonatus" loading="lazy"></iframe>
</div>
