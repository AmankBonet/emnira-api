'use strict';

(() => {
    // Jam realtime di navbar, mengikuti waktu server (WIB) dan bukan jam perangkat.
    const initClock = () => {
        const clock = document.getElementById('topbarClock');
        if (!clock) {
            return;
        }

        const timeElement = clock.querySelector('[data-clock-time]');
        const dateElement = clock.querySelector('[data-clock-date]');
        const serverTime = Number(clock.dataset.serverTime || 0);

        // Selisih jam perangkat dengan server dihitung sekali saat halaman dimuat.
        const offset = serverTime ? serverTime - Date.now() : 0;

        const timeFormat = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false
        });
        const dateFormat = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            weekday: 'long',
            day: 'numeric',
            month: 'short',
            year: 'numeric'
        });

        const tick = () => {
            const now = new Date(Date.now() + offset);

            // id-ID memakai titik sebagai pemisah jam; titik dua lebih lazim untuk jam digital.
            timeElement.textContent = timeFormat.format(now).replace(/\./g, ':') + ' WIB';
            dateElement.textContent = dateFormat.format(now);

            // Dijadwalkan tepat di awal detik berikutnya agar detik tidak terlihat melompat.
            setTimeout(tick, 1000 - (now.getMilliseconds() % 1000));
        };

        tick();
    };

    const initTheme = () => {
        const toggle = document.getElementById('themeToggle');
        if (!toggle) {
            return;
        }

        const root = document.documentElement;

        const label = () => {
            const dark = root.getAttribute('data-bs-theme') === 'dark';
            const text = dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap';

            toggle.setAttribute('aria-label', text);
            toggle.setAttribute('title', dark ? 'Mode terang' : 'Mode gelap');
        };

        toggle.addEventListener('click', () => {
            const tema = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-bs-theme', tema);

            try {
                localStorage.setItem('emnira-tema', tema);
            } catch (error) {
                // Pilihan tetap berlaku sampai halaman ditutup walau tidak bisa disimpan.
            }

            label();
        });

        label();
    };

    const initFilterTanggal = () => {
        document.querySelectorAll('[data-filter-tanggal]').forEach((input) => {
            let tunda = null;

            // Ditunda karena browser memicu change di setiap angka saat tanggal diketik;
            // tahun yang belum lengkap tertahan oleh batas min pada isian.
            input.addEventListener('change', () => {
                window.clearTimeout(tunda);
                tunda = window.setTimeout(() => {
                    if (input.value !== input.defaultValue && input.validity.valid) {
                        input.form.submit();
                    }
                }, 700);
            });
        });
    };

    initClock();
    initTheme();
    initFilterTanggal();
})();
