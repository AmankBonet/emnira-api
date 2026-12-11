<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="page-head">
    <div>
        <div class="page-head-path">Administrasi / Master data</div>
        <h1 class="page-head-title">Master data</h1>
        <p class="page-head-desc">Kelola data acuan yang dipakai di rekam medis dan rujukan.</p>
    </div>
</div>

<div class="master-grid">
    <a class="master-card" href="<?= html_escape(site_url('web/users')) ?>">
        <span class="master-card-count"><?php $this->load->view('template/icon', ['icon' => 'users']); ?></span>
        <span class="fw-semibold">Pengguna</span>
        <small>Akun login, role, dan faskes petugas.</small>
    </a>
    <?php foreach ($ringkasan as $key => $item): ?>
        <a class="master-card" href="<?= html_escape(site_url('web/master/' . $key)) ?>">
            <span class="master-card-count"><?= (int) $item['jumlah'] ?></span>
            <span class="fw-semibold"><?= html_escape($item['judul']) ?></span>
            <small><?= html_escape($item['keterangan']) ?></small>
        </a>
    <?php endforeach; ?>
</div>
