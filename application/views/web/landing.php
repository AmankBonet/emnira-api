<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
// Modul dengan url null belum tersedia dan tampil sebagai "Segera hadir".
// Smart MatNeo dan Algoritma Tatalaksana terbuka tanpa login karena tidak memakai data pasien.
$layanan = [
    [
        'judul' => 'Cek Ketersediaan Pelayanan',
        'deskripsi' => 'Pantau kesiapan bed, OK cito, NICU, darah & spesialis',
        'url' => null,
        'ikon' => '<rect x="2" y="13" width="20" height="5" rx="1"/><path d="M4 18v3M20 18v3M4 13V9a2 2 0 0 1 2-2h4v6"/><path d="M14 4h3M15.5 2.5v3"/><circle cx="19" cy="8" r="3"/><path d="M17.8 8l.8.8 1.6-1.6"/>'
    ],
    [
        'judul' => 'E-Referral',
        'deskripsi' => 'Kirim dan pantau rujukan maternal neonatal terintegrasi',
        'url' => site_url('web/login'),
        'ikon' => '<path d="M1 7h8M6 4l3 3-3 3"/><path d="M14 3h5l3 3v7h-8z"/><path d="M17 3v3h3"/><path d="M2 12h10v6H2z"/><path d="M12 14h4l2 2v2h-6"/><circle cx="6" cy="19" r="2"/><circle cx="15" cy="19" r="2"/><path d="M7 14v2M6 15h2"/>'
    ],
    [
        'judul' => 'Smart MatNeo',
        'deskripsi' => 'Rumus klinis maternal neonatal cepat & akurat',
        'url' => site_url('matneo'),
        'ikon' => '<rect x="4" y="2" width="14" height="20" rx="2"/><path d="M7 6h8"/><path d="M7 10h.01M11 10h.01M15 10h.01M7 14h.01M11 14h.01"/><path d="M19 13.5a2.5 2.5 0 0 0-4-2 2.5 2.5 0 0 0-4 2c0 2.5 4 5 4 5s4-2.5 4-5z"/>'
    ],
    [
        'judul' => 'Algoritma Tatalaksana',
        'deskripsi' => 'Panduan stabilisasi pra-rujukan & protokol klinis',
        'url' => site_url('algoritma'),
        'ikon' => '<path d="M9 3h6v3H9z"/><path d="M15 4h2a2 2 0 0 1 2 2v5"/><path d="M9 4H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h4"/><path d="M8 10l1.5 1.5L12 9M8 15l1.5 1.5L12 14"/><rect x="14" y="14" width="8" height="7" rx="1"/><path d="M18 15.5v4M16 17.5h4"/>'
    ]
];

$alur = [
    'Cek kesiapan faskes',
    'Skoring & stabilisasi',
    'E-Referral terkirim'
];
?>
<?php $this->load->view('template/header'); ?>
<body class="login-body">
    <main class="login-shell">
        <section class="login-brand" aria-label="Tentang EMNIRA">
            <div class="login-brand-inner landing-brand-inner">
                <div class="login-logo">
                    <img src="<?= html_escape(asset_url('assets/image/emniralogo.png')) ?>" class="login-logo-img" width="56" height="56" alt="">
                    <span>EMNIRA</span>
                </div>

                <span class="landing-eyebrow">Sistem rujukan maternal &amp; neonatal</span>
                <h1 class="landing-headline">Selamat Datang di Aplikasi Rujukan Terintegrasi EMNIRA</h1>
                <p class="landing-sub">
                    Electronic Maternal Neonatal Integrated Referral and Analysis System (EMNIRA)
                    — sinergi layanan primer dan rujukan demi keselamatan ibu dan bayi secara cepat, akurat, dan terukur.
                </p>

                <ol class="landing-flow" aria-label="Alur rujukan">
                    <?php foreach ($alur as $nomor => $langkah): ?>
                        <?php if ($nomor > 0): ?>
                            <li class="landing-flow-arrow" aria-hidden="true">→</li>
                        <?php endif; ?>
                        <li class="landing-flow-step"><?= $nomor + 1 ?>. <?= html_escape($langkah) ?></li>
                    <?php endforeach; ?>
                </ol>

                <div class="landing-status">
                    <div class="landing-status-top">
                        <div class="landing-status-badge">
                            <span class="login-feature-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12h10v6H2z"/><path d="M12 14h4l3 3v1h-7"/><circle cx="6" cy="19" r="2"/><circle cx="16" cy="19" r="2"/><path d="M7 14v2M6 15h2"/></svg>
                            </span>
                            <div>
                                <div class="landing-status-label">Patient &amp; Ambulance</div>
                                <span class="landing-pill">Siap dirujuk</span>
                            </div>
                        </div>
                        <p class="landing-tagline">Respons cepat, kolaborasi tepat, stabilisasi adekuat, rujukan akurat, ibu dan bayi selamat</p>
                    </div>
                    <div class="landing-status-foot">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        <strong>SBAR terkunci</strong>
                        <span>Data rujukan otomatis tersinkronisasi.</span>
                    </div>
                </div>
            </div>
            <p class="login-copy">© <?= date('Y') ?> EMNIRA</p>
        </section>

        <section class="login-panel" aria-labelledby="landing-title">
            <div class="landing-panel">
                <h2 class="landing-title" id="landing-title">Pilih Layanan Utama</h2>
                <p class="landing-desc">Silakan pilih modul layanan rujukan maternal neonatal yang ingin diakses.</p>

                <div class="landing-grid">
                    <?php foreach ($layanan as $item): ?>
                        <?php $tag = $item['url'] ? 'a' : 'div'; ?>
                        <<?= $tag ?> class="landing-card <?= $item['url'] ? '' : 'is-soon' ?>"
                            <?= $item['url'] ? 'href="' . html_escape($item['url']) . '"' : 'aria-disabled="true"' ?>>
                            <?php if (!$item['url']): ?>
                                <span class="landing-soon">Segera hadir</span>
                            <?php endif; ?>
                            <svg class="landing-card-icon" viewBox="0 0 24 24" width="56" height="56" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $item['ikon'] ?></svg>
                            <span class="landing-card-title"><?= html_escape($item['judul']) ?></span>
                            <span class="landing-card-desc"><?= html_escape($item['deskripsi']) ?></span>
                        </<?= $tag ?>>
                    <?php endforeach; ?>
                </div>

                <p class="landing-login">
                    Sudah punya akun petugas?
                    <a href="<?= html_escape(site_url('web/login')) ?>">Masuk ke akun</a>
                </p>
            </div>
        </section>
    </main>
</body>
</html>
