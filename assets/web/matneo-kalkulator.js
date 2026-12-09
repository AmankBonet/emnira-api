'use strict';

(() => {
    const form = document.getElementById('matneoForm');
    if (!form) {
        return;
    }

    const panel = document.getElementById('matneoHasil');
    const aturan = JSON.parse(document.getElementById('matneoAturan').textContent);
    const hitung = window.MatneoRumus[form.dataset.kode];
    const hitungSebagian = form.dataset.hitungSebagian === '1';
    const kolom = Array.from(form.querySelectorAll('[data-isian]'));

    const elemen = (tag, kelas, teks) => {
        const node = document.createElement(tag);
        node.className = kelas;

        if (teks !== undefined) {
            node.textContent = teks;
        }

        return node;
    };

    // Isian yang tidak relevan dinonaktifkan agar tidak ikut divalidasi maupun dihitung.
    const aturTampilan = () => {
        kolom.forEach((input) => {
            if (!input.dataset.bilaNama) {
                return;
            }

            const tampil = form.elements[input.dataset.bilaNama].value === input.dataset.bilaNilai;
            input.disabled = !tampil;
            input.closest('.mn-field').hidden = !tampil;
        });
    };

    const bacaIsian = () => {
        const isian = {};

        kolom.forEach((input) => {
            if (input.type === 'checkbox') {
                isian[input.name] = input.checked;
            } else if (input.disabled || input.value === '') {
                isian[input.name] = null;
            } else {
                isian[input.name] = input.type === 'number' ? Number(input.value) : input.value;
            }
        });

        return isian;
    };

    const tampilkanPesan = (pesan, zona = 'kosong') => {
        panel.dataset.zona = zona;
        panel.replaceChildren(elemen('p', 'mn-hasil-pesan', pesan));
    };

    const tampilkanHasil = (data) => {
        panel.dataset.zona = data.zona;
        panel.replaceChildren(
            elemen('span', 'mn-hasil-label', 'Hasil'),
            elemen('strong', 'mn-hasil-judul', data.judul)
        );

        if (data.hasil.length) {
            const daftar = elemen('dl', 'mn-hasil-daftar');
            data.hasil.forEach((item) => {
                daftar.append(elemen('dt', '', item.label), elemen('dd', '', item.nilai));
            });
            panel.append(daftar);
        }

        if (data.saran.length) {
            const daftar = elemen('ul', 'mn-hasil-saran');
            data.saran.forEach((saran) => {
                daftar.append(elemen('li', '', saran));
            });
            panel.append(daftar);
        }
    };

    const perbarui = () => {
        aturTampilan();

        // Salah ketik (di luar batas atau bukan angka) dibedakan dari isian yang memang masih kosong.
        const aktif = kolom.filter((input) => !input.disabled);
        const keliru = aktif.filter((input) => !input.validity.valid && !input.validity.valueMissing);
        const kosong = aktif.filter((input) => input.validity.valueMissing);

        aktif.forEach((input) => {
            input.classList.toggle('is-invalid', keliru.includes(input));
        });

        if (keliru.length) {
            const input = keliru[0];
            const label = input.closest('.mn-field').querySelector('label').firstChild.textContent.trim();
            tampilkanPesan(`${label}: ${input.validationMessage}`, 'galat');
            return;
        }

        if (kosong.length && !hitungSebagian) {
            tampilkanPesan('Lengkapi isian bertanda * untuk melihat hasil.');
            return;
        }

        const data = hitung(bacaIsian(), aturan);

        if (!data) {
            tampilkanPesan('Lengkapi isian bertanda * untuk melihat hasil.');
        } else if (data.galat) {
            tampilkanPesan(data.galat, 'galat');
        } else {
            tampilkanHasil(data);
        }
    };

    form.addEventListener('input', perbarui);
    form.addEventListener('submit', (event) => event.preventDefault());
    form.addEventListener('reset', () => {
        // Nilai bawaan baru terpasang setelah event reset selesai.
        setTimeout(perbarui, 0);
    });

    perbarui();
})();
