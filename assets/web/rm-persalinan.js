'use strict';

(() => {
    // Checklist dengan pilihan tunggal ("belum diberikan", "tidak dilakukan", dst.) di semua form bayi:
    // pilihan tunggal meniadakan pilihan lain di kelompoknya, dan sebaliknya.
    document.querySelectorAll('[data-kelompok]').forEach((kelompok) => {
        kelompok.addEventListener('change', (event) => {
            const checkbox = event.target;
            if (!checkbox.matches('input[type="checkbox"]') || !checkbox.checked) {
                return;
            }

            kelompok.querySelectorAll('input[type="checkbox"]').forEach((lain) => {
                if (lain !== checkbox && (checkbox.hasAttribute('data-tunggal') || lain.hasAttribute('data-tunggal'))) {
                    lain.checked = false;
                }
            });
        });
    });

    // Mengisi isian pelengkap ("lainnya", jumlah lilitan, dst.) otomatis mencentang pilihan pemicunya,
    // termasuk melepas pilihan tunggal di kelompok yang sama.
    document.querySelectorAll('[data-centang]').forEach((isian) => {
        const pemicu = document.getElementById(isian.dataset.centang);
        if (!pemicu) {
            return;
        }

        isian.addEventListener('input', () => {
            if (isian.value.trim() !== '' && !pemicu.checked) {
                pemicu.checked = true;
                pemicu.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });
})();

(() => {
    // Tab persalinan & antropometri.
    const form = document.getElementById('persalinanForm');
    if (!form) {
        return;
    }

    // Lama ketuban pecah dihitung dari waktu lahir; nilai yang sama dipakai server untuk peringatan.
    const waktuLahir = form.dataset.waktuLahir ? new Date(form.dataset.waktuLahir) : null;
    const batasJam = Number(form.dataset.ketubanLama);
    const ketuban = form.elements.waktu_ketuban_pecah;
    const lamaBox = document.getElementById('lamaKetuban');

    const renderKetuban = () => {
        const pecah = ketuban.value ? new Date(ketuban.value) : null;
        const output = lamaBox.querySelector('[data-lama-ketuban]');

        if (!waktuLahir || !pecah || Number.isNaN(pecah.getTime()) || pecah > waktuLahir) {
            lamaBox.dataset.zona = '';
            output.textContent = '–';

            return;
        }

        const menit = Math.floor((waktuLahir - pecah) / 60000);
        output.textContent = `${Math.floor(menit / 60)} jam ${menit % 60} menit`;
        lamaBox.dataset.zona = menit >= batasJam * 60 ? 'kuning' : 'hijau';
    };

    ketuban.addEventListener('input', renderKetuban);
    renderKetuban();
})();

(() => {
    // Tab APGAR: total dan interpretasi per menit. Pratinjau saja; skor yang disimpan
    // dihitung ulang oleh server (Neonatus_persalinan_model::hitung_apgar).
    const form = document.getElementById('apgarForm');
    if (!form) {
        return;
    }

    const apgar = JSON.parse(form.dataset.apgar);
    const menitList = [...new Set([...form.querySelectorAll('[data-apgar-menit]')].map((select) => select.dataset.apgarMenit))];

    const render = () => {
        menitList.forEach((menit) => {
            const isian = [...form.querySelectorAll(`[data-apgar-menit="${menit}"]`)].map((select) => select.value);
            const totalCell = form.querySelector(`[data-apgar-total="${menit}"]`);
            const labelCell = form.querySelector(`[data-apgar-label="${menit}"]`);
            const terisi = isian.filter((nilai) => nilai !== '').length;

            totalCell.className = 'text-center fw-bold';
            labelCell.className = 'text-center small';

            if (terisi === 0) {
                totalCell.textContent = '–';
                labelCell.textContent = '–';

                return;
            }

            if (terisi < apgar.kriteria.length) {
                totalCell.textContent = '…';
                labelCell.textContent = `Lengkapi ${apgar.kriteria.length - terisi} kriteria`;

                return;
            }

            const skor = isian.reduce((total, nilai) => total + Number(nilai), 0);
            const kategori = apgar.kategori.find((calon) => skor <= calon.maks) ?? apgar.kategori[apgar.kategori.length - 1];

            totalCell.textContent = skor;
            totalCell.classList.add(`neo-text-${kategori.zona}`);
            labelCell.textContent = kategori.label;
            labelCell.classList.add(`neo-text-${kategori.zona}`);
        });
    };

    form.addEventListener('change', render);
    render();
})();
