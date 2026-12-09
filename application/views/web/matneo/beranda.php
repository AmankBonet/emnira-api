<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$modul = [
    'decision' => [
        'judul' => 'Smart Decision',
        'deskripsi' => 'Diagnosa Maternal & Checklist Stabilisasi Berurutan ke Bawah'
    ],
    'maternal' => [
        'judul' => 'Smart Maternal',
        'deskripsi' => '9 Kalkulator Klinis Maternal & Obstetri (#1–#9)'
    ],
    'neonatal' => [
        'judul' => 'Smart Neonatal',
        'deskripsi' => '9 Kalkulator Klinis Neonatal & Kegawatdaruratan (#10–#18)'
    ]
];

$langkah = [
    'Pilih Modul',
    'Skrining & Hitung',
    'Stabilisasi & Rujuk'
];

$label_klinis = [
    'MEOWS 4-Level',
    'Single Red Trigger',
    'APGAR',
    'Shock Index',
    'ESI v4'
];
?>
<div class="mn-hero">
    <section class="mn-hero-brand" aria-labelledby="matneo-judul">
        <span class="mn-eyebrow">EMNIRA • Poltekkes Kemenkes Semarang</span>
        <h1 id="matneo-judul">SMART MATNEO</h1>
        <p>
            Sistem Pendukung Keputusan Klinis, Stabilisasi Pra-Rujukan &amp; Kalkulator Maternal-Neonatal Terintegrasi
            (Electronic Maternal Neonatal Integrated Referral and Analysis System).
        </p>

        <ol class="mn-langkah">
            <?php foreach ($langkah as $urutan => $teks): ?>
                <li><?= $urutan + 1 ?>. <?= html_escape($teks) ?></li>
            <?php endforeach; ?>
        </ol>

        <div class="mn-kesiapan">
            <span class="mn-brand-icon" aria-hidden="true"><?php $this->load->view('web/matneo/ikon', ['ikon' => 'nadi']); ?></span>
            <div>
                <span class="mn-pill-emas">Kesiapan Klinis Aktif</span>
                <p>Deteksi dini kegawatan, stabilisasi terstandar berbasis kewenangan FKTP &amp; rujukan aman ke RS PONEK.</p>
            </div>
            <ul>
                <?php foreach ($label_klinis as $label): ?>
                    <li><?= html_escape($label) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <section class="mn-hero-modul" aria-labelledby="matneo-modul">
        <h2 id="matneo-modul">Pilih Modul</h2>
        <p>Pilih modul layanan klinis maternal &amp; neonatal yang ingin digunakan</p>

        <div class="mn-modul-grid">
            <?php foreach ($modul as $kunci => $item): ?>
                <a class="mn-modul" href="<?= html_escape(site_url('matneo/' . $kunci)) ?>">
                    <span class="mn-ikon"><?php $this->load->view('web/matneo/ikon', ['ikon' => $kunci]); ?></span>
                    <strong><?= html_escape($item['judul']) ?></strong>
                    <span><?= html_escape($item['deskripsi']) ?></span>
                    <em>Buka <?= html_escape($item['judul']) ?> →</em>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</div>
