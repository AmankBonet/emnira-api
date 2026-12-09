<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $this->load->view('template/header'); ?>
<body class="mn-body">
    <header class="mn-topbar">
        <div class="mn-container mn-topbar-inner">
            <a class="mn-brand" href="<?= html_escape(site_url('algoritma')) ?>">
                <span class="mn-brand-icon" aria-hidden="true"><?php $this->load->view('template/icon', ['icon' => 'algoritma']); ?></span>
                <span>
                    <strong>ALGORITMA TATALAKSANA</strong>
                    <small>EMNIRA • Panduan klinis maternal &amp; neonatal</small>
                </span>
            </a>
            <nav class="mn-nav" aria-label="Menu">
                <a href="<?= html_escape(site_url()) ?>">Halaman depan EMNIRA</a>
            </nav>
        </div>
    </header>

    <main class="mn-container mn-main">
        <?php $this->load->view($konten); ?>
    </main>

    <footer class="mn-footer">
        <p>Panduan untuk tenaga kesehatan; tidak menggantikan penilaian klinis. Hak cipta setiap bagan milik penerbitnya.</p>
    </footer>

    <?php foreach (isset($page_scripts) ? $page_scripts : [] as $script): ?>
        <script src="<?= html_escape(asset_url($script)) ?>" defer></script>
    <?php endforeach; ?>
</body>
</html>
