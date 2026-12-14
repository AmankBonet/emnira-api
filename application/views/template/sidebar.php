<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
// Subjudul menandai ruang kerja user: FKTP (puskesmas) atau rumah sakit (FKRTL).
if ($menu_admin) {
    $ruang = 'Administrator';
} elseif ($menu_fkrtl) {
    $ruang = 'Rumah sakit · FKRTL';
} elseif ($menu_fktp) {
    $ruang = 'Puskesmas · FKTP';
} else {
    $ruang = 'Ruang administrasi';
}

// Tag pembuka link menu; ikon dan label ditulis langsung di markup.
$menu_buka = function ($key, $url) use ($active_menu) {
    $aktif = $active_menu === $key;

    return '<a class="sidebar-link ' . ($aktif ? 'active' : '') . '" '
        . ($aktif ? 'aria-current="page" ' : '')
        . 'href="' . html_escape(site_url($url)) . '">';
};
?>
<aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="sidebar" aria-labelledby="sidebar-title">
    <div class="offcanvas-header sidebar-head">
        <a href="<?= html_escape(site_url($beranda)) ?>" class="brand" id="sidebar-title">
            <img src="<?= html_escape(asset_url('assets/image/emniralogo.png')) ?>" class="brand-logo" width="36" height="36" alt="">
            <span>
                <span class="brand-name">EMNIRA</span>
                <span class="brand-sub">E-Referral Maternal Neonatal</span>
            </span>
        </a>
        <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup menu"></button>
    </div>

    <div class="offcanvas-body sidebar-body">
        <nav class="sidebar-nav" aria-label="Menu utama">
            <?php if ($menu_fktp): ?>
                <div class="sidebar-section">Rujukan keluar</div>
                <?= $menu_buka('rm', 'web/rm') ?>
                    <?php $this->load->view('template/icon', ['icon' => 'patient']); ?>
                    <span>Identitas pasien</span>
                </a>
            <?php endif; ?>

            <?php if ($menu_fkrtl): ?>
                <div class="sidebar-section">Rujukan masuk</div>
                <?= $menu_buka('rujukan', 'web/rujukan') ?>
                    <?php $this->load->view('template/icon', ['icon' => 'inbox']); ?>
                    <span>Rujukan masuk</span>
                    <?php // Elemen selalu ada agar angkanya dapat diperbarui notifikasi tanpa muat ulang. ?>
                    <span class="sidebar-badge" title="Rujukan menunggu diterima" data-rujukan-badge <?= empty($rujukan_baru) ? 'hidden' : '' ?>><?= (int) $rujukan_baru ?></span>
                </a>
                <?= $menu_buka('dokter', 'web/dokter') ?>
                    <?php $this->load->view('template/icon', ['icon' => 'dokter']); ?>
                    <span>Dokter</span>
                </a>
            <?php endif; ?>

            <div class="sidebar-section">Panduan klinis</div>
            <?php // Halaman publik dibuka di tab baru agar isian rekam medis tidak tertinggal. ?>
            <a class="sidebar-link" href="<?= html_escape(site_url('algoritma')) ?>" target="_blank" rel="noopener">
                <?php $this->load->view('template/icon', ['icon' => 'algoritma']); ?>
                <span>Algoritma tatalaksana</span>
            </a>

            <?php if ($menu_admin): ?>
                <div class="sidebar-section">Administrasi</div>
                <?= $menu_buka('master', 'web/master') ?>
                    <?php $this->load->view('template/icon', ['icon' => 'database']); ?>
                    <span>Master data</span>
                </a>
                <?= $menu_buka('users', 'web/users') ?>
                    <?php $this->load->view('template/icon', ['icon' => 'users']); ?>
                    <span>Pengguna</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-foot">
            <div class="sidebar-workspace">
                <span class="sidebar-workspace-icon" aria-hidden="true">
                    <?php $this->load->view('template/icon', ['icon' => 'building']); ?>
                </span>
                <span class="sidebar-workspace-text">
                    <span class="sidebar-workspace-label"><?= html_escape($ruang) ?></span>
                    <strong><?= html_escape(!empty($web_user['nama_faskes']) ? $web_user['nama_faskes'] : 'Semua faskes') ?></strong>
                </span>
            </div>
        </div>
    </div>
</aside>
