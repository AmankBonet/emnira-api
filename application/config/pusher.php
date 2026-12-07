<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Nilai kosong = realtime nonaktif; notifikasi tetap berjalan lewat pengecekan berkala.
// Jangan mengisi kredensial di sini karena file ini masuk Git. Salin file ini ke
// application/config/development/ atau application/config/production/ (diabaikan Git).
$config['pusher_app_id'] = '2218084';
$config['pusher_key'] = '3fcab7dc45d301858980';
$config['pusher_secret'] = '0e3988bf7a839cd24830';
$config['pusher_cluster'] = 'ap1';
