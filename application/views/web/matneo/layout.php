<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$menu = [
    'beranda' => [
        'label' => 'Beranda',
        'url' => 'matneo'
    ],
    'decision' => [
        'label' => 'Smart Decision',
        'url' => 'matneo/decision'
    ],
    'maternal' => [
        'label' => 'Smart Maternal (#1–#9)',
        'url' => 'matneo/maternal'
    ],
    'neonatal' => [
        'label' => 'Smart Neonatal (#10–#18)',
        'url' => 'matneo/neonatal'
    ]
];
?>
<?php $this->load->view('template/header'); ?>
<body class="mn-body">
    <header class="mn-topbar">
        <div class="mn-container mn-topbar-inner">
            <a class="mn-brand" href="<?= html_escape(site_url()) ?>" title="Kembali ke halaman depan EMNIRA">
                <span class="mn-brand-icon" aria-hidden="true"><?php $this->load->view('web/matneo/ikon', ['ikon' => 'hati']); ?></span>
                <span>
                    <strong>SMART MATNEO</strong>
                    <small>EMNIRA • Poltekkes Kemenkes Semarang</small>
                </span>
            </a>
            <nav class="mn-nav" aria-label="Menu Smart MatNeo">
                <?php foreach ($menu as $kunci => $item): ?>
                    <a href="<?= html_escape(site_url($item['url'])) ?>" <?= $kunci === $menu_aktif ? 'class="active" aria-current="page"' : '' ?>><?= html_escape($item['label']) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </header>

    <main class="mn-container mn-main">
        <?php $this->load->view($konten); ?>
    </main>

    <footer class="mn-footer">
        <p>
            <strong>SMART MATNEO — EMNIRA</strong> • Poltekkes Kemenkes Semarang • Referensi Klinis:
            ACOG Practice Bulletin No. 222, PNPK HDK/Obstetri, PPK RSUD Ajibarang, IDAI &amp; POGI Banyumas.
        </p>
        <p>Alat bantu hitung untuk tenaga kesehatan; tidak menggantikan penilaian klinis. Data yang diisi tidak dikirim atau disimpan.</p>
    </footer>

    <?php foreach (isset($page_scripts) ? $page_scripts : [] as $script): ?>
        <script src="<?= html_escape(asset_url($script)) ?>" defer></script>
    <?php endforeach; ?>
</body>
</html>
