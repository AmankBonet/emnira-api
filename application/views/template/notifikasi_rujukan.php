<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php // Elemen dialog bawaan browser dipakai agar tampil di atas modal dan tidak tertutup toast SweetAlert2. ?>
<dialog
    class="notif-rujukan"
    id="notifRujukan"
    aria-labelledby="notifRujukanJudul"
    data-url="<?= html_escape(site_url('web/notifikasi/rujukan')) ?>"
    data-auth-url="<?= html_escape(site_url('web/notifikasi/otorisasi')) ?>"
    data-user="<?= (int) $web_user['id_user'] ?>"
    data-event="<?= html_escape(Notifikasi_rujukan::EVENT_BARU) ?>"
    data-key="<?= html_escape($notifikasi['key']) ?>"
    data-cluster="<?= html_escape($notifikasi['cluster']) ?>"
    data-channel="<?= html_escape($notifikasi['channel']) ?>"
    data-csrf-name="<?= html_escape($this->security->get_csrf_token_name()) ?>"
    data-csrf-hash="<?= html_escape($this->security->get_csrf_hash()) ?>"
>
    <div class="notif-rujukan-head">
        <?php $this->load->view('template/icon', ['icon' => 'bell']); ?>
        <?php // Fokus awal di judul, bukan tombol, agar ketikan petugas tidak menutup notifikasi. ?>
        <h2 id="notifRujukanJudul" tabindex="-1" autofocus>Rujukan baru masuk</h2>
    </div>
    <div class="notif-rujukan-list" data-notif-list></div>
    <div class="notif-rujukan-foot">
        <button class="btn btn-outline-secondary" type="button" data-notif-tutup>Tutup, tangani nanti</button>
    </div>
</dialog>
