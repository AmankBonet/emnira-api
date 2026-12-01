'use strict';

(() => {
    // Pratinjau skor Downes dan zona; nilai yang disimpan dihitung ulang oleh server
    // (application/libraries/Downes.php) dengan aturan yang sama.
    const form = document.getElementById('monitoringForm');
    if (!form) {
        return;
    }

    const rules = JSON.parse(form.dataset.rules);
    const peringkat = { hijau: 0, kuning: 1, merah: 2 };
    const labelZona = { hijau: 'Hijau', kuning: 'Kuning', merah: 'Merah' };
    const downesBox = document.getElementById('downesHasil');
    const zonaBox = document.getElementById('zonaAkhir');

    const angka = (nilai) => (Number.isInteger(nilai) ? String(nilai) : String(Math.round(nilai * 10) / 10).replace('.', ','));

    const rentang = (parameter) => {
        const [bawah, atas] = parameter.normal;

        if (atas >= parameter.max) {
            return `≥ ${angka(bawah)}`;
        }

        if (bawah <= parameter.min) {
            return `≤ ${angka(atas)}`;
        }

        return `${angka(bawah)}–${angka(atas)}`;
    };

    const kategoriDownes = (skor) => rules.downes_zona.find((kategori) => skor <= kategori.maks)
        ?? rules.downes_zona[rules.downes_zona.length - 1];

    const nilai = (field) => {
        const element = form.elements[field];

        return element ? element.value.trim().replace(',', '.') : '';
    };

    const hitung = () => {
        const hasil = { skor: null, kategori: null, zona: 'hijau', parameter: {}, pemicu: [] };

        const naikkan = (zona, teks) => {
            if (zona === 'hijau') {
                return;
            }

            hasil.pemicu.push({ zona, teks });

            if (peringkat[zona] > peringkat[hasil.zona]) {
                hasil.zona = zona;
            }
        };

        const kriteria = Object.keys(rules.downes).map(nilai);
        if (kriteria.every((isi) => isi !== '')) {
            hasil.skor = kriteria.reduce((total, isi) => total + Number(isi), 0);
            hasil.kategori = kategoriDownes(hasil.skor);
            naikkan(hasil.kategori.zona, `Skor Downes ${hasil.skor} (${hasil.kategori.label.toLowerCase()})`);
        }

        Object.entries(rules.vital).forEach(([field, parameter]) => {
            const isi = nilai(field);
            if (isi === '' || Number.isNaN(Number(isi))) {
                return;
            }

            const angkaIsi = Number(isi);
            const normal = angkaIsi >= parameter.normal[0] && angkaIsi <= parameter.normal[1];
            const zona = normal ? 'hijau' : parameter.zona_abnormal;
            hasil.parameter[field] = zona;

            if (!normal) {
                naikkan(zona, `${parameter.label} ${angka(angkaIsi)} ${parameter.satuan} (normal ${rentang(parameter)})`);
            }
        });

        const spo2 = nilai('spo2_persen');
        if (nilai('o2_tambahan') === 'ya' && spo2 !== '' && Number(spo2) > rules.spo2_atas_dengan_o2) {
            hasil.parameter.spo2_persen = 'kuning';
            naikkan('kuning', `SpO₂ > ${rules.spo2_atas_dengan_o2}% dengan O₂ tambahan, pertimbangkan turunkan O₂`);
        }

        Object.entries(rules.pilihan).forEach(([field, pilihan]) => {
            const isi = nilai(field);
            if (!pilihan[isi]) {
                return;
            }

            hasil.parameter[field] = pilihan[isi].zona;
            naikkan(pilihan[isi].zona, `${rules.pilihan_label[field]}: ${pilihan[isi].label}`);
        });

        form.querySelectorAll('[data-tanda-bahaya]:checked').forEach((checkbox) => {
            naikkan('merah', `Tanda bahaya: ${rules.tanda_bahaya[checkbox.value]}`);
        });

        return hasil;
    };

    const render = () => {
        const hasil = hitung();

        // Kotak skor Downes.
        downesBox.dataset.zona = hasil.kategori ? hasil.kategori.zona : '';
        downesBox.querySelector('[data-downes-skor]').textContent = hasil.skor ?? '–';
        downesBox.querySelector('[data-downes-label]').textContent = hasil.kategori
            ? hasil.kategori.label
            : 'Lengkapi kelima kriteria';
        downesBox.querySelector('[data-downes-tindakan]').textContent = hasil.kategori ? hasil.kategori.tindakan : '';

        // Warna tiap isian tanda vital.
        form.querySelectorAll('[data-vital]').forEach((element) => {
            element.dataset.zona = hasil.parameter[element.dataset.vital] ?? '';
        });

        // Zona akhir dan alasannya; kosong bila belum ada isian sama sekali.
        const adaIsi = hasil.skor !== null || Object.keys(hasil.parameter).length > 0 || hasil.pemicu.length > 0;
        zonaBox.dataset.zona = adaIsi ? hasil.zona : '';
        zonaBox.querySelector('[data-zona-label]').textContent = adaIsi ? labelZona[hasil.zona] : '–';
        zonaBox.querySelector('[data-zona-interval]').textContent = adaIsi
            ? `Pantau ulang tiap ${rules.interval_menit[hasil.zona]} menit`
            : 'Isi skor Downes atau tanda vital';

        const list = zonaBox.querySelector('[data-zona-pemicu]');
        list.replaceChildren();
        hasil.pemicu.forEach((pemicu) => {
            const item = document.createElement('li');
            item.className = `neo-text-${pemicu.zona}`;
            item.textContent = pemicu.teks;
            list.append(item);
        });
    };

    form.addEventListener('input', render);
    form.addEventListener('change', render);
    render();
})();
