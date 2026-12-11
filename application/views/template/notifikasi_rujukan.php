<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php // Elemen dialog bawaan browser dipakai agar tampil di atas modal dan tidak tertutup toast SweetAlert2. ?>
<?php
$jawaban = $notifikasi['mode'] === 'jawaban';
$judul_satu = $jawaban ? 'Jawaban rujukan dari rumah sakit' : 'Rujukan baru masuk';
?>
<dialog
    class="notif-rujukan<?= $jawaban ? ' notif-rujukan-jawaban' : '' ?>"
    id="notifRujukan"
    aria-labelledby="notifRujukanJudul"
    data-url="<?= html_escape(site_url('web/notifikasi/rujukan')) ?>"
    data-auth-url="<?= html_escape(site_url('web/notifikasi/otorisasi')) ?>"
    data-user="<?= (int) $web_user['id_user'] ?>"
    data-event="<?= html_escape($notifikasi['event']) ?>"
    data-judul-satu="<?= html_escape($judul_satu) ?>"
    data-judul-banyak="<?= $jawaban ? '{n} jawaban rujukan dari rumah sakit' : '{n} rujukan baru masuk' ?>"
    data-judul-tab="<?= $jawaban ? 'Jawaban rujukan' : 'Rujukan baru' ?>"
    data-key="<?= html_escape($notifikasi['key']) ?>"
    data-cluster="<?= html_escape($notifikasi['cluster']) ?>"
    data-channel="<?= html_escape($notifikasi['channel']) ?>"
    data-csrf-name="<?= html_escape($this->security->get_csrf_token_name()) ?>"
    data-csrf-hash="<?= html_escape($this->security->get_csrf_hash()) ?>"
>
    <div class="notif-rujukan-head">
        <?php $this->load->view('template/icon', ['icon' => 'bell']); ?>
        <?php // Fokus awal di judul, bukan tombol, agar ketikan petugas tidak menutup notifikasi. ?>
        <h2 id="notifRujukanJudul" tabindex="-1" autofocus><?= html_escape($judul_satu) ?></h2>
    </div>
    <div class="notif-rujukan-list" data-notif-list></div>
    <div class="notif-rujukan-foot">
        <button class="btn btn-outline-secondary" type="button" data-notif-tutup><?= $jawaban ? 'Tutup' : 'Tutup, tangani nanti' ?></button>
    </div>
</dialog>
