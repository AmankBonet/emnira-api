<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$nama_user = $web_user['nama'] ?: $web_user['username'];
$inisial = mb_strtoupper(mb_substr((string) $nama_user, 0, 1));
$role_user = $web_user['nama_role'] ?: 'Tanpa role';
?>
<header class="app-topbar">
    <div class="d-flex align-items-center gap-3 min-w-0">
        <button class="topbar-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu">
            <?php $this->load->view('template/icon', ['icon' => 'menu']); ?>
        </button>
        <span class="topbar-title text-truncate"><?= html_escape($page_title) ?></span>
    </div>

    <div class="d-flex align-items-center gap-2">
        <?php // Waktu server dipakai sebagai acuan agar jam sama dengan waktu yang divalidasi sistem. ?>
        <div class="topbar-clock d-none d-md-flex" id="topbarClock" data-server-time="<?= (int) round(microtime(true) * 1000) ?>" aria-label="Waktu sekarang">
            <span class="topbar-clock-time" data-clock-time>--:--:--</span>
            <span class="topbar-clock-date" data-clock-date>&nbsp;</span>
        </div>

        <?php if ($notifikasi): ?>
            <button class="topbar-icon-btn notif-suara" type="button" id="notifSuara" aria-label="Notifikasi rujukan">
                <?php $this->load->view('template/icon', ['icon' => 'bell']); ?>
                <span data-notif-status role="status"></span>
            </button>
        <?php endif; ?>

        <button class="topbar-icon-btn" type="button" id="themeToggle" aria-label="Aktifkan mode gelap" title="Mode gelap">
            <span class="theme-icon-dark"><?php $this->load->view('template/icon', ['icon' => 'moon']); ?></span>
            <span class="theme-icon-light"><?php $this->load->view('template/icon', ['icon' => 'sun']); ?></span>
        </button>

        <?php if (!empty($web_user['nama_faskes'])): ?>
            <span class="topbar-faskes d-none d-md-inline-flex" title="Faskes aktif">
                <?php $this->load->view('template/icon', ['icon' => 'building']); ?>
                <span class="text-truncate"><?= html_escape($web_user['nama_faskes']) ?></span>
            </span>
        <?php endif; ?>

        <div class="dropdown">
            <button class="topbar-user" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun <?= html_escape($nama_user) ?>">
                <span class="topbar-avatar" aria-hidden="true"><?= html_escape($inisial) ?></span>
                <span class="topbar-user-text d-none d-sm-flex">
                    <span class="topbar-user-name"><?= html_escape($nama_user) ?></span>
                    <span class="topbar-user-role"><?= html_escape($role_user) ?></span>
                </span>
                <span class="topbar-caret" aria-hidden="true">
                    <?php $this->load->view('template/icon', ['icon' => 'chevron']); ?>
                </span>
            </button>
            <div class="dropdown-menu dropdown-menu-end topbar-menu">
                <div class="topbar-menu-head">
                    <strong><?= html_escape($nama_user) ?></strong>
                    <span>@<?= html_escape($web_user['username']) ?> · <?= html_escape($role_user) ?></span>
                </div>
                <div class="dropdown-divider"></div>
                <?= form_open('web/login/logout') ?>
                    <button class="dropdown-item topbar-logout" type="submit">
                        <?php $this->load->view('template/icon', ['icon' => 'logout']); ?>
                        Keluar
                    </button>
                <?= form_close() ?>
            </div>
        </div>
    </div>
</header>
