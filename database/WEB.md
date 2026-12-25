# Modul web EMNIRA

Buka `/web/users` pada base URL aplikasi, misalnya `http://localhost/emnira-api/web/users`.
Login melalui `/web/login` memakai username dan password dari `m_user` dengan
`id_active = 1`. Semua akun aktif dapat mengelola pengguna; pembatasan berdasarkan
role belum diterapkan. Session web terpisah dari JWT API. Logout melalui tombol
Keluar menggunakan POST dengan CSRF dan menghapus session web.

Semua controller turunan `Web_Controller` otomatis memerlukan login. Status akun
diperiksa setiap request sehingga akun nonaktif atau terhapus kehilangan akses.
Password hash dan password teks akun lama didukung sesuai kompatibilitas API.

## Struktur

- `application/controllers/web/`: controller halaman web, terpisah dari API.
- `application/models/web/`: model web, terpisah dari model API.
- `application/core/Web_Controller.php`: controller dasar dengan fungsi `render()`.
- `application/views/template/`: layout, header, navbar, sidebar, dan footer bersama.
- `application/views/web/users/`: konten CRUD pengguna beserta modal.
- `assets/web/`: CSS template dan JavaScript halaman pengguna.

Bootstrap 5.3.8 dimuat melalui CDN jsDelivr dengan integrity hash. Koneksi internet
diperlukan untuk memuat CSS dan JavaScript Bootstrap.

## Smart MatNeo (publik)

`/matneo` terbuka tanpa login karena tidak membaca atau menyimpan data pasien.

- `application/controllers/Matneo.php` dan `application/views/web/matneo/`: halaman publik.
- `application/config/matneo.php`: kartu, isian, dan tabel ambang 18 kalkulator.
- `assets/web/matneo-rumus.js`: rumus; uji dengan `node tests/matneo_rumus.js`.
- MEOWS dan APGAR memakai config rekam medis; Smart Decision memakai protokol maternal
  aktif di `m_diagnosis_ponek` dan `m_stabilisasi_item`.

## NIK dan penjamin pasien ibu dan bayi

Jalankan `database/identitas_ibu.sql` sebelum kode dipasang. Penjamin wajib dipilih
(Umum, BPJS PBI, BPJS Non-PBI, Lainnya + nama penjamin); NIK opsional, tetapi bila diisi
harus 16 digit. Pada form bayi, menautkan ibu mengisi NIK ibu dan penjamin bayi dari data
ibu bila masih kosong. Pasien lama tetap NULL sampai identitasnya diubah. Pencarian daftar
pasien juga mencocokkan awalan NIK.

## Pemantauan ibu: DJJ, his, dan catatan

Jalankan `database/observasi_pemantauan.sql` sebelum kode dipasang. Form observasi di tab
Tanda vital & MEOWS kini mencatat frekuensi his (0–10 kali / 10 menit; 0 = tidak ada his),
lamanya his, dan catatan bebas maksimal 500 karakter untuk temuan atau kejadian di luar
isian terstruktur. Ketiganya tampil di riwayat observasi, detail rujukan masuk, dan PDF.
Setelah observasi disimpan, petugas tetap di tab yang sama (tidak pindah tahap otomatis)
karena observasi dicatat berulang. Isian his lengkap tetap ada di tab Pemeriksaan.

## Kondisi medis ibu: pilihan Tidak ada

Jalankan `database/kondisi_ibu_tidak_ada.sql` sebelum kode dipasang. Penyakit penyerta dan
alergi masing-masing berstatus Belum dikaji, Tidak ada, atau Ada; daftar kondisi hanya terbuka
untuk Ada. Langkah dianggap selesai bila keduanya sudah dikaji. Detail rujukan masuk dan PDF
menampilkan Tidak ada atau Belum dikaji; data lama yang kosong tampil Belum dikaji. Pilihan
alergi baru di master data harus memakai kode berawalan `ibu_alergi` agar masuk bagian Alergi.
Uji logikanya dengan `php tests/kondisi_ibu_status.php`.

## Status obstetri ibu pascasalin

Jalankan `database/obstetri_status_ibu.sql` sebelum kode dipasang. Status obstetri dimulai dari
kondisi ibu: hamil / bersalin, sudah melahirkan (nifas), atau pascakeguguran. Ibu yang sudah
tidak hamil ditulis tanpa G, contoh `P1A0` pada rujukan perdarahan postpartum. P atau A sudah
termasuk kehamilan yang baru berakhir, dan kehamilan itu mendapat baris di Riwayat kehamilan.
Ektopik dan mola dihitung dalam A. Usia kehamilan dan HPL pada tampilan diganti Pascasalin atau
Pascakeguguran. Kolom `t_kunjungan.status_obstetri` mengikuti kode yang sama, jadi pembacanya
tidak boleh menganggap nilainya selalu berawalan G. Uji dengan `php tests/gpa_status_ibu.php`.

HPHT / USG, HPL, dan usia kehamilan diisi di tab ini, bukan di form tambah pasien. Kolomnya tetap
di `t_kunjungan`, jadi tidak ada perubahan database. Bila tanggal registrasi diubah dari form
identitas, HPL dan usia kehamilan dihitung ulang. Uji dengan `php tests/kehamilan.php`.

## Saran dua arah Triase ESI dan tanda bahaya MEOWS

Temuan titik A/B pada triase terakhir diberi label "Ditemukan saat triase" di tanda bahaya MEOWS
sampai ada observasi sesudahnya. Sebaliknya, tanda bahaya pada observasi terakhir muncul sebagai
label di titik A/B. Keduanya tidak dicentang otomatis dan tidak mengubah skor atau level. Padanannya
ada di `padanan_tanda_bahaya` pada `application/config/triase.php` dan perlu validasi klinis.
Tidak ada perubahan database. Uji dengan `php tests/triase_tanda_bahaya.php`.

## Red flag stabilisasi sebagai peringatan

Red flag di tab Stabilisasi (ibu dan bayi) yang punya `kode_aturan` disorot otomatis bila data
observasi memenuhinya. Butir yang tidak terdeteksi memiliki centang "Ditemukan" tanpa waktu dan
catatan. Keduanya ikut ke detail rujukan dan PDF; centang tampil sebagai "dicatat petugas". Tindakan dan kriteria disposisi
ESI tetap diisi. Tidak ada perubahan database. Uji dengan `php tests/red_flag_stabilisasi.php`.

## Dokter pemberi arahan

Jalankan `database/dokter.sql` sebelum kode dipasang. Menu Dokter berisi daftar dokter per rumah
sakit: akun FKRTL mengelola dokter faskesnya sendiri, administrator mengelola semua. Saat
menerima rujukan, petugas memilih dokter aktif dari faskes tujuan atau "Dokter lain" untuk
mengetik nama, misalnya dokter jaga pengganti. Bila daftar faskes masih kosong, form kembali ke
isian ketik. Nama dokter disalin ke `t_kunjungan.dokter_arahan`, jadi perubahan daftar tidak
mengubah rujukan yang sudah diterima.

## Nonaktifkan pasien (khusus administrator)

Jalankan `database/kunjungan_nonaktif.sql` sebelum kode dipasang; tanpa kolom `id_active`
daftar pasien gagal dimuat. Hapus permanen pasien ditiadakan karena rekam medis wajib disimpan.
Administrator menonaktifkan pasien pada status rujukan apa pun lewat menu titik tiga di daftar
pasien dengan alasan wajib. Pasien nonaktif hilang dari daftar, rujukan masuk, notifikasi,
pilihan ibu pada form bayi, dan API Android, tetapi seluruh rekam medisnya tetap tersimpan.
Administrator melihatnya di tab Nonaktif (baca saja) dan dapat memulihkannya. Penonaktifan
dan pemulihan tercatat di audit log.

## Algoritma tatalaksana (publik)

`/algoritma` terbuka tanpa login. Untuk menambah bagan, simpan
`<kode>.webp` (lebar idealnya sekitar 2400 piksel) dan, bila ada, `<kode>.pdf` di
`assets/algoritma/`, lalu daftarkan kodenya di `application/config/algoritma.php`
(`'pdf' => false` bila penerbit hanya memberikan gambar).

## Menambah halaman

Buat controller di `application/controllers/web`, gunakan nama class yang tidak
bertabrakan dengan controller lain, lalu panggil `render()` dengan path view statis:

```php
<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Web_Controller.php';

class Laporan extends Web_Controller
{
    public function index()
    {
        $this->render('web/laporan/index', [
            'page_title' => 'Laporan',
            'active_menu' => 'laporan'
        ]);
    }
}
```

Buat `application/views/web/laporan/index.php` berisi konten saja. Header, navbar,
sidebar, footer, dan pesan flash otomatis dimuat oleh template. Tambahkan tautan
menu ke `template/sidebar.php`. Halaman dapat diakses melalui `/web/laporan` tanpa
mengubah routing API. Gunakan `page_scripts` untuk daftar path JavaScript halaman.

## Notifikasi SweetAlert2

Template memuat SweetAlert2 11.23.0 dari CDN dan `assets/web/alerts.js` secara otomatis.
Konfigurasi mengikuti [dokumentasi SweetAlert2](https://sweetalert2.github.io/).
Pesan flash `success` atau `error` otomatis tampil sebagai toast `Swal.mixin()`:

```php
$this->session->set_flashdata('success', 'Data berhasil disimpan.');
redirect('web/users');
```

Untuk JavaScript halaman:

```javascript
AppAlert.toast('Data berhasil disimpan.');
AppAlert.toast('Data gagal disimpan.', 'error');
const confirmed = await AppAlert.confirm({
    title: 'Hapus data?',
    text: 'Data akan dihapus permanen.',
    confirmText: 'Ya, hapus'
});
```

Untuk form hapus cukup gunakan `form_open()` dengan atribut `data-confirm` berisi
pesan yang sudah di-escape dengan `html_escape()`. Opsional: `data-confirm-title`
dan `data-confirm-button`. Helper otomatis
menahan submit sampai pengguna mengonfirmasi; CSRF tetap dikirim. Pesan ditampilkan
sebagai teks, bukan HTML. Jika CDN gagal dimuat, pesan flash tetap terlihat dan
konfirmasi memakai dialog browser. Validasi tambah/edit tetap tampil pada modal.

## Notifikasi rujukan baru

Petugas FKRTL yang membuka halaman web mana pun mendapat popup dan alarm saat ada
rujukan berstatus `dikirim` ke faskesnya. Popup menutup setelah petugas menekan tombol
atau setelah rujukan diterima, ditolak, atau dibatalkan.

- Tanpa Pusher, browser memeriksa `/web/notifikasi/rujukan` setiap 30 detik.
- Dengan Pusher, popup muncul seketika; pengecekan berkala tetap berjalan sebagai cadangan.
- Pusher hanya menerima ID kunjungan. Rincian rujukan diambil dari server EMNIRA.
- Pengecekan berkala memperpanjang sesi login selama halaman terbuka.

Untuk mengaktifkan Pusher, salin `application/config/pusher.php` ke
`application/config/development/` (atau `production/` sesuai `CI_ENV`), lalu isi
kredensialnya di salinan tersebut. Folder itu diabaikan Git. Gunakan app Pusher
terpisah untuk pengembangan dan produksi karena nama channel memakai ID faskes.

Browser memblokir suara sebelum ada interaksi. Bila tombol lonceng di navbar bertuliskan
"Aktifkan suara", klik sekali. Untuk layar IGD, izinkan suara situs di pengaturan browser.

## Aturan data pengguna

- Nama, username, status, dan password untuk akun baru wajib diisi.
- Username diperiksa agar tidak duplikat. DDL belum memiliki UNIQUE index, sehingga
  perlindungan duplikasi lintas request bersamaan membutuhkan indeks database
  setelah data username lama diperiksa; modul ini tidak mengubah skema.
- Faskes dan role berupa dropdown dari `m_faskes` dan `m_role`, diurutkan berdasarkan
  nama. Nama faskes disertai kategori FKTP/FKRTL. Keduanya opsional; kosong disimpan
  sebagai NULL. ID yang tidak ada pada tabel master ditolak oleh server.
- Nomor SIP (maks. 100) dan STR (maks. 50 karakter) opsional; jalankan
  `database/user_sip_str.sql` sebelum memasang kode. Form catat pasien berangkat menyalin
  nama, SIP, dan STR dari pengguna aktif faskes perujuk ke kunjungan. Kolom tanda tangan
  petugas RS pada lembar neonatus memakai SIP/STR pengguna yang mencatat kedatangan.
- Password disimpan melalui `password_hash()`. Edit dengan password kosong
  mempertahankan password lama. Hash tidak dimuat pada daftar atau modal.
- Login API menerima hash baru dan tetap mendukung password teks akun lama,
  tanpa mengubah URL, request, atau respons API.
- Form menggunakan CSRF CodeIgniter. Jangan mengecualikan `web/*` dari CSRF.
- Simpan dan hapus hanya menerima POST; hapus bersifat permanen, memakai konfirmasi,
  dan menampilkan pesan jika ditolak oleh relasi database.
- Model dan controller web terpisah, tetapi tetap memakai tabel `m_user` yang sama:
  perubahan password/status dan penghapusan memengaruhi akun yang digunakan API.

## Pemeriksaan HTTP lokal

```powershell
php tests/web_auth_smoke.php
```

Pengujian membuat akun login dan pengguna CRUD dengan username acak lalu menghapusnya
dalam blok `finally`. Jalankan dari root proyek pada database pengembangan dengan
URL `http://localhost/emnira-api`. Pengujian memeriksa login, logout, akun nonaktif,
password lama/hash, CRUD, validasi, escaping, CSRF, dan metode HTTP. Untuk menjalankan
`web_users_smoke.ps1` sendiri, isi environment variable `EMNIRA_WEB_TEST_USERNAME`
dan `EMNIRA_WEB_TEST_PASSWORD` dengan akun pengujian aktif.
