'use strict';

(() => {
    const dialog = document.getElementById('notifRujukan');
    if (!dialog) {
        return;
    }

    const JEDA_CEK = 30000;
    const JEDA_ALARM = 3000;

    // Volume di atas 0.85 membuat gelombang kotak pecah di sebagian speaker.
    const VOLUME_ALARM = 0.85;
    const NADA_SIRENE = [1250, 950, 1250, 950, 1250, 950, 1250, 950];
    const DURASI_NADA = 0.3;

    const config = dialog.dataset;
    const judul = document.getElementById('notifRujukanJudul');
    const list = dialog.querySelector('[data-notif-list]');
    const tombolSuara = document.getElementById('notifSuara');
    const teksSuara = tombolSuara.querySelector('[data-notif-status]');
    const judulHalaman = document.title;
    const storageKey = `emnira-notif-${config.user}`;

    let rujukan = [];
    let ditutupLokal = [];
    let tampil = '';
    let gangguan = '';
    let alarm = null;
    let sirene = null;
    let memeriksa = false;
    let periksaLagi = false;

    // Rujukan yang sudah ditutup disimpan di browser agar tidak muncul lagi di setiap halaman.
    const bacaDitutup = () => {
        try {
            const data = JSON.parse(localStorage.getItem(storageKey) || '[]');
            return Array.isArray(data) ? data.concat(ditutupLokal) : ditutupLokal;
        } catch (error) {
            return ditutupLokal;
        }
    };

    const tandaiDitutup = (kunci) => {
        const menunggu = rujukan.map((item) => item.kunci);

        // Kunci yang tidak lagi menunggu dibuang supaya penyimpanan tidak terus bertambah.
        ditutupLokal = [...new Set(bacaDitutup().concat(kunci))].filter((item) => menunggu.includes(item));

        try {
            localStorage.setItem(storageKey, JSON.stringify(ditutupLokal));
        } catch (error) {
            // Tetap berlaku sampai halaman ditutup walau tidak bisa disimpan.
        }
    };

    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    const audio = AudioContextClass ? new AudioContextClass() : null;

    const hentikanBunyi = () => {
        if (sirene) {
            sirene.stop();
            sirene.disconnect();
            sirene = null;
        }
    };

    const bunyikan = () => {
        if (!audio || audio.state !== 'running') {
            return;
        }

        // Uji suara saat alarm aktif tidak boleh menumpuk dua sirene.
        hentikanBunyi();

        const awal = audio.currentTime + 0.02;
        const volume = audio.createGain();

        sirene = audio.createOscillator();

        // Gelombang kotak terdengar jauh lebih keras dan tegas daripada nada sinus.
        sirene.type = 'square';
        volume.gain.setValueAtTime(0, awal);

        NADA_SIRENE.forEach((frekuensi, index) => {
            const mulai = awal + index * DURASI_NADA;
            const selesai = mulai + DURASI_NADA - 0.03;

            // Jeda singkat antarnada memberi hentakan; tanjakan volume mencegah bunyi klik.
            sirene.frequency.setValueAtTime(frekuensi, mulai);
            volume.gain.setValueAtTime(0, mulai);
            volume.gain.linearRampToValueAtTime(VOLUME_ALARM, mulai + 0.01);
            volume.gain.setValueAtTime(VOLUME_ALARM, selesai - 0.01);
            volume.gain.linearRampToValueAtTime(0, selesai);
        });

        sirene.connect(volume).connect(audio.destination);
        sirene.start(awal);
        sirene.stop(awal + NADA_SIRENE.length * DURASI_NADA);
    };

    const tampilkanStatus = () => {
        const suaraMati = !audio || audio.state !== 'running';
        const pesan = gangguan || (suaraMati ? 'Aktifkan suara' : '');

        teksSuara.textContent = pesan;
        tombolSuara.classList.toggle('notif-suara-peringatan', pesan !== '');
        tombolSuara.title = pesan || 'Notifikasi aktif. Klik untuk uji suara.';
        tombolSuara.setAttribute('aria-label', tombolSuara.title);
    };

    // Browser memblokir audio sampai ada interaksi; klik atau ketikan pertama membukanya.
    const bukaAudio = async () => {
        if (audio && audio.state !== 'running') {
            await audio.resume().catch(() => {});
        }
    };

    const aturAlarm = (nyala) => {
        if (nyala && !alarm) {
            bunyikan();
            alarm = window.setInterval(bunyikan, JEDA_ALARM);
        } else if (!nyala && alarm) {
            window.clearInterval(alarm);
            alarm = null;
            hentikanBunyi();
        }
    };

    // textContent dipakai di semua isian agar nama faskes tidak pernah dibaca sebagai HTML.
    const buatItem = (item) => {
        const baris = document.createElement('div');
        const info = document.createElement('div');
        const asal = document.createElement('strong');
        const rincian = document.createElement('span');
        const tautan = document.createElement('a');

        baris.className = `notif-rujukan-item notif-rujukan-${item.warna}`;
        asal.textContent = item.judul;
        rincian.textContent = item.rincian;
        tautan.className = `btn btn-${item.warna}`;
        tautan.href = item.url;
        tautan.textContent = item.tombol;
        tautan.addEventListener('click', () => tandaiDitutup([item.kunci]));

        info.append(asal, rincian);
        baris.append(info, tautan);

        return baris;
    };

    const perbaruiBadge = () => {
        const badge = document.querySelector('[data-rujukan-badge]');

        if (badge) {
            badge.textContent = rujukan.length;
            badge.hidden = rujukan.length === 0;
        }
    };

    const render = () => {
        const ditutup = bacaDitutup();
        const baru = rujukan.filter((item) => !ditutup.includes(item.kunci));
        const tanda = baru.map((item) => item.kunci).join(',');

        perbaruiBadge();
        document.title = baru.length ? `(${baru.length}) ${config.judulTab} · EMNIRA` : judulHalaman;

        // Isi hanya dibangun ulang saat berubah agar fokus tombol tidak hilang tiap pengecekan.
        if (tanda !== tampil) {
            tampil = tanda;
            judul.textContent = baru.length > 1
                ? config.judulBanyak.replace('{n}', baru.length)
                : config.judulSatu;
            list.replaceChildren(...baru.map(buatItem));
        }

        if (baru.length && !dialog.open) {
            dialog.showModal();
        } else if (!baru.length && dialog.open) {
            dialog.close();
        }

        aturAlarm(baru.length > 0);
    };

    const periksa = async () => {
        // Sinyal yang datang saat pengecekan berjalan tidak boleh hilang.
        if (memeriksa) {
            periksaLagi = true;
            return;
        }

        memeriksa = true;

        try {
            const response = await fetch(config.url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
                redirect: 'manual',
                signal: AbortSignal.timeout(15000)
            });

            // Server mengalihkan ke halaman login bila sesi habis; 403 bila akun telah berganti.
            if (response.type === 'opaqueredirect' || response.status === 403) {
                gangguan = 'Sesi berakhir, masuk kembali';
            } else if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            } else {
                rujukan = (await response.json()).rujukan;
                gangguan = '';
                render();
            }
        } catch (error) {
            gangguan = 'Notifikasi terputus';
        } finally {
            memeriksa = false;
            tampilkanStatus();
        }

        if (periksaLagi) {
            periksaLagi = false;
            periksa();
        }
    };

    const sambungkanPusher = () => {
        // Tanpa kredensial atau bila CDN gagal, pengecekan berkala tetap bekerja.
        if (!config.key || !window.Pusher) {
            return;
        }

        const pusher = new Pusher(config.key, {
            cluster: config.cluster,
            channelAuthorization: {
                endpoint: config.authUrl,
                transport: 'ajax',
                params: { [config.csrfName]: config.csrfHash },
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }
        });
        const channel = pusher.subscribe(config.channel);

        channel.bind(config.event, periksa);

        // Pusher tidak mengirim ulang event yang terlewat selama koneksi putus.
        channel.bind('pusher:subscription_succeeded', periksa);
    };

    dialog.querySelector('[data-notif-tutup]').addEventListener('click', () => {
        tandaiDitutup(rujukan.map((item) => item.kunci));
        render();

        // Daftar rujukan dimuat ulang agar rujukan yang baru ditutup langsung terlihat.
        if (Number(document.querySelector('[data-auto-refresh]')?.dataset.autoRefresh || 0)) {
            window.location.reload();
        }
    });

    // Esc tidak menutup notifikasi supaya rujukan gawat tidak terlewat tanpa sengaja.
    dialog.addEventListener('cancel', (event) => event.preventDefault());

    tombolSuara.addEventListener('click', async () => {
        if (gangguan) {
            // Muat ulang mengarahkan ke login bila sesi habis, atau mencoba koneksi lagi.
            window.location.reload();
            return;
        }

        await bukaAudio();
        bunyikan();
    });

    document.addEventListener('pointerdown', bukaAudio);
    document.addEventListener('keydown', bukaAudio);
    audio?.addEventListener('statechange', tampilkanStatus);

    // Menutup notifikasi di satu tab ikut menutupnya di tab lain.
    window.addEventListener('storage', (event) => {
        if (event.key === storageKey) {
            render();
        }
    });
    window.addEventListener('online', periksa);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            periksa();
        }
    });

    tampilkanStatus();
    periksa();
    window.setInterval(periksa, JEDA_CEK);
    sambungkanPusher();
})();
