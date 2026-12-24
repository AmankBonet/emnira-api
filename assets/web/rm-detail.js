'use strict';

(() => {
    // Peringatan bila meninggalkan tab dengan isian yang belum disimpan.
    const guardDirtyForms = () => {
        const forms = document.querySelectorAll('form[data-dirty-guard]');
        let dirty = false;
        let submitting = false;

        forms.forEach((form) => {
            form.addEventListener('input', () => { dirty = true; });
            form.addEventListener('change', () => { dirty = true; });
            form.addEventListener('submit', () => { submitting = true; });
        });

        window.addEventListener('beforeunload', (event) => {
            if (dirty && !submitting) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    };

    // Pratinjau HPL dan usia kehamilan di tab Status obstetri.
    const initKehamilan = () => {
        const form = document.getElementById('gpaForm');
        if (!form) {
            return;
        }

        const DAY_MS = 24 * 60 * 60 * 1000;
        const durasiKehamilan = Number(form.dataset.durasiKehamilan);
        const usiaHelp = document.getElementById('usiaHelp');
        const teksBawaan = usiaHelp.textContent;

        // Tanggal diolah dalam UTC agar selisih hari tidak bergeser karena zona waktu.
        const parseDate = (value) => {
            if (!/^\d{4}-\d{2}-\d{2}$/.test(value || '')) {
                return null;
            }

            const [year, month, day] = value.split('-').map(Number);
            const time = Date.UTC(year, month - 1, day);

            return Number.isNaN(time) ? null : time;
        };

        const formatDate = (time) => new Date(time).toISOString().slice(0, 10);

        const dasarUsg = () => form.elements.dasar_usia_kehamilan.value === 'usg';

        // Perhitungan ini hanya pratinjau; nilai yang disimpan dihitung ulang oleh server
        // (Kehamilan::hitung) dengan rumus yang sama.
        const updatePregnancy = () => {
            const reference = parseDate(form.dataset.tglReg);

            form.elements.hpl.value = '';
            form.elements.usia_kehamilan.value = '';
            usiaHelp.textContent = teksBawaan;
            usiaHelp.classList.remove('text-danger');

            // Hari kehamilan pada titik acuan: HPHT = hari ke-0, USG = usia menurut USG.
            let acuan = parseDate(form.elements.hpht.value);
            let hariAcuan = 0;

            if (dasarUsg()) {
                const minggu = parseInt(form.elements.usg_minggu.value, 10);
                acuan = parseDate(form.elements.tgl_usg.value);
                hariAcuan = Number.isNaN(minggu) ? NaN : minggu * 7 + (parseInt(form.elements.usg_hari.value, 10) || 0);

                if (acuan === null || Number.isNaN(hariAcuan)) {
                    return;
                }
            }

            if (acuan === null || reference === null) {
                return;
            }

            form.elements.hpl.value = formatDate(acuan + (durasiKehamilan - hariAcuan) * DAY_MS);

            const days = hariAcuan + Math.round((reference - acuan) / DAY_MS);
            if (reference < acuan) {
                usiaHelp.textContent = dasarUsg()
                    ? 'Tanggal USG tidak boleh melebihi tanggal registrasi.'
                    : 'HPHT tidak boleh melebihi tanggal registrasi.';
                usiaHelp.classList.add('text-danger');

                return;
            }

            form.elements.usia_kehamilan.value = `${Math.floor(days / 7)} minggu ${days % 7} hari`;

            const sisa = durasiKehamilan - days;
            usiaHelp.textContent = sisa >= 0
                ? `${sisa} hari menuju HPL.`
                : `Melewati HPL ${-sisa} hari.`;
        };

        // Isian USG hanya tampil bila USG dipilih sebagai dasar, agar form HPHT tetap ringkas.
        const toggleUsg = () => {
            form.querySelectorAll('[data-usg-field]').forEach((element) => {
                element.hidden = !dasarUsg();
            });
        };

        ['hpht', 'tgl_usg', 'usg_minggu', 'usg_hari'].forEach((name) => {
            form.elements[name].addEventListener('input', updatePregnancy);
        });

        form.querySelectorAll('[name="dasar_usia_kehamilan"]').forEach((radio) => {
            radio.addEventListener('change', () => {
                toggleUsg();
                updatePregnancy();
            });
        });

        toggleUsg();
        updatePregnancy();
    };

    const initGpa = () => {
        const form = document.getElementById('gpaForm');
        if (!form) {
            return;
        }

        const fields = ['gravida', 'partus', 'abortus', 'anak_hidup'];
        const input = (name) => form.elements[name];
        const value = (name) => Math.max(0, parseInt(input(name).value, 10) || 0);
        const riwayatTersimpan = Number(form.dataset.riwayatTersimpan || 0);
        const statusIbu = () => form.elements.status_ibu.value;

        // Kolom yang bertambah karena kehamilan yang baru berakhir.
        const kolomPasca = {
            pascasalin: 'partus',
            pascakeguguran: 'abortus'
        };

        // Aturannya sama dengan Obstetri_model::validasi_gpa().
        const cekPartus = (status, g, p, a) => {
            const maksimal = Number(input('partus').max);

            if (status === 'hamil') {
                return p + a < g ? '' : 'P + A harus lebih kecil dari G.';
            }

            if (status === 'pascasalin' && p < 1) {
                return 'P minimal 1, termasuk persalinan yang baru terjadi.';
            }

            return p + a > maksimal ? `P + A maksimal ${maksimal}.` : '';
        };

        const cekAbortus = (status, a) => (
            status === 'pascakeguguran' && a < 1
                ? 'A minimal 1, termasuk keguguran yang baru terjadi.'
                : ''
        );

        const note = (name, text, tone = 'secondary') => {
            const element = form.querySelector(`[data-gpa-note="${name}"]`);
            element.textContent = text;
            element.className = `small text-${tone}`;
        };

        const update = () => {
            const g = value('gravida');
            const p = value('partus');
            const a = value('abortus');
            const ah = value('anak_hidup');
            const meninggal = Math.max(p - ah, 0);
            const status = statusIbu();
            const hamil = status === 'hamil';
            const galatPartus = cekPartus(status, g, p, a);
            const galatAbortus = cekAbortus(status, a);

            // Ibu yang sudah tidak hamil ditulis tanpa G, sehingga isiannya tidak dikirim.
            form.querySelector('[data-gpa-row="gravida"]').hidden = !hamil;
            input('gravida').disabled = !hamil;

            input('gravida').setCustomValidity(g >= 1 ? '' : 'Gravida minimal 1.');
            input('partus').setCustomValidity(galatPartus);
            input('abortus').setCustomValidity(galatAbortus);

            if (g <= 1) {
                note('gravida', 'Primigravida (hamil ke-1).');
            } else if (g >= 5) {
                note('gravida', `Grande multigravida (hamil ke-${g}).`, 'warning');
            } else {
                note('gravida', `Multigravida (hamil ke-${g}).`);
            }

            if (galatPartus) {
                note('partus', `Tidak valid: ${galatPartus}`, 'danger');
            } else if (p > 0) {
                const termasuk = status === 'pascasalin' ? ', termasuk persalinan yang baru terjadi' : '';
                note('partus', `Pernah melahirkan ${p} kali${termasuk}.`);
            } else {
                note('partus', 'Belum pernah melahirkan.');
            }

            if (galatAbortus) {
                note('abortus', `Tidak valid: ${galatAbortus}`, 'danger');
            } else if (a > 0) {
                const termasuk = status === 'pascakeguguran' ? ', termasuk keguguran yang baru terjadi' : '';
                note('abortus', `Riwayat abortus ${a}× terdata${termasuk}.`, 'warning');
            } else {
                note('abortus', 'Tidak ada riwayat abortus.');
            }

            // AH > P sah pada kehamilan kembar, jadi hanya diberi peringatan.
            note(
                'anak_hidup',
                ah > p ? 'AH melebihi P. Pastikan ada riwayat kehamilan kembar.' : 'Konsisten (AH ≤ P).',
                ah > p ? 'warning' : 'secondary'
            );

            document.getElementById('anakMeninggal').textContent = String(meninggal);
            note(
                'anak_meninggal',
                meninggal > 0 ? 'Riwayat obstetri buruk: ada anak meninggal.' : 'Tidak ada riwayat kematian anak.',
                meninggal > 0 ? 'danger' : 'secondary'
            );

            document.getElementById('kodeGpa').textContent = `${hamil ? `G${g}` : ''}P${p}A${a}`;

            // Harus sama dengan Obstetri_model::jumlah_riwayat().
            const jumlahRiwayat = hamil ? Math.max(g - 1, 0) : p + a;
            const routing = document.getElementById('gpaRouting');
            routing.className = 'alert mt-4 mb-0';
            if (jumlahRiwayat < riwayatTersimpan) {
                routing.classList.add('alert-warning');
                routing.textContent = `Riwayat kehamilan ke-${jumlahRiwayat + 1} s.d. ke-${riwayatTersimpan} yang sudah tersimpan akan dihapus saat disimpan.`;
            } else if (!hamil) {
                routing.classList.add('alert-info');
                routing.textContent = `Tersedia ${jumlahRiwayat} kolom riwayat setelah disimpan, termasuk kehamilan yang baru berakhir.`;
            } else if (g > 1) {
                routing.classList.add('alert-info');
                routing.textContent = `Tersedia ${jumlahRiwayat} kolom riwayat kehamilan terdahulu setelah disimpan.`;
            } else {
                routing.classList.add('alert-info');
                routing.textContent = 'Primigravida: tidak ada riwayat kehamilan terdahulu.';
            }

            // Konfirmasi lewat alerts.js hanya bila ada riwayat yang akan terhapus.
            if (jumlahRiwayat < riwayatTersimpan) {
                form.dataset.confirmTitle = 'Hapus sebagian riwayat kehamilan?';
                form.dataset.confirm = routing.textContent;
                form.dataset.confirmButton = 'Ya, simpan';
            } else {
                delete form.dataset.confirm;
            }
        };

        form.querySelectorAll('[data-step]').forEach((button) => {
            button.addEventListener('click', () => {
                const target = input(button.dataset.target);
                const min = Number(target.min || 0);
                const max = Number(target.max || 20);
                const next = (parseInt(target.value, 10) || 0) + Number(button.dataset.step);

                target.value = String(Math.min(max, Math.max(min, next)));
                target.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });

        // Kehamilan yang baru berakhir langsung ditambahkan ke P atau A agar tidak lupa dihitung,
        // dan dikurangi lagi bila statusnya diganti.
        let statusSebelum = statusIbu();
        form.querySelectorAll('[name="status_ibu"]').forEach((radio) => {
            radio.addEventListener('change', () => {
                const lama = kolomPasca[statusSebelum];
                const baru = kolomPasca[radio.value];

                if (lama) {
                    input(lama).value = String(Math.max(0, value(lama) - 1));
                }

                if (baru) {
                    input(baru).value = String(value(baru) + 1);
                } else {
                    const gMinimal = value('partus') + value('abortus') + 1;
                    input('gravida').value = String(Math.max(value('gravida'), gMinimal));
                }

                statusSebelum = radio.value;
                update();
            });
        });

        fields.forEach((name) => input(name).addEventListener('input', update));
        update();
    };

    const initRiwayat = () => {
        const form = document.getElementById('riwayatForm');
        if (!form) {
            return;
        }

        const tanpaBayi = JSON.parse(form.dataset.tanpaBayi || '[]');

        form.querySelectorAll('[data-riwayat]').forEach((card) => {
            const field = (name) => card.querySelector(`[data-field="${name}"]`);
            const summary = card.querySelector('[data-riwayat-summary]');
            const selectedText = (name) => {
                const select = field(name);

                return select.value ? select.options[select.selectedIndex].text : '';
            };

            const update = () => {
                const noBaby = tanpaBayi.includes(field('luaran').value);

                // Kolom bayi tidak berlaku untuk abortus/ektopik/mola; server juga mengosongkannya.
                card.querySelectorAll('[data-bayi] select').forEach((select) => {
                    select.disabled = noBaby;
                    if (noBaby) {
                        select.value = '';
                    }
                });

                const parts = [
                    field('tahun_persalinan').value,
                    selectedText('luaran'),
                    selectedText('metode_persalinan')
                ].filter(Boolean);

                summary.textContent = parts.length ? `· ${parts.join(' · ')}` : '· belum diisi';
            };

            card.addEventListener('input', update);
            card.addEventListener('change', update);
            update();
        });
    };

    const initKondisi = () => {
        document.querySelectorAll('[data-kondisi-bagian]').forEach(initKondisiBagian);
    };

    const initKondisiBagian = (bagian) => {
        const rows = bagian.querySelectorAll('[data-kondisi-row]');
        const count = bagian.querySelector('[data-kondisi-count]');
        const list = bagian.querySelector('[data-kondisi-list]');
        const daftar = bagian.querySelector('[data-kondisi-daftar]');

        // Daftar hanya terbuka dan terkirim saat statusnya "Ada".
        bagian.querySelectorAll('[data-kondisi-status]').forEach((radio) => {
            radio.addEventListener('change', () => {
                const ada = radio.value === 'ada';
                daftar.hidden = !ada;
                daftar.disabled = !ada;
            });
        });

        const updateSummary = () => {
            const selected = [...rows]
                .map((row) => row.querySelector('input[type="checkbox"]'))
                .filter((checkbox) => checkbox.checked)
                .map((checkbox) => checkbox.dataset.label);

            count.textContent = `${selected.length} kondisi terpilih`;
            list.textContent = selected.length ? `: ${selected.join(' | ')}` : '';
        };

        rows.forEach((row) => {
            const checkbox = row.querySelector('input[type="checkbox"]');
            const catatan = row.querySelector('input[name^="catatan"]');

            checkbox.addEventListener('change', () => {
                row.classList.toggle('is-checked', checkbox.checked);
                catatan.disabled = !checkbox.checked;

                // Catatan wajib (contoh: nama obat alergi) hanya berlaku saat kondisi dipilih.
                catatan.required = checkbox.checked && catatan.dataset.wajib === '1';

                if (checkbox.checked && catatan.required) {
                    catatan.focus();
                }

                updateSummary();
            });
        });

        updateSummary();
    };

    const initVital = () => {
        const form = document.getElementById('vitalForm');
        if (!form) {
            return;
        }

        const rules = JSON.parse(form.dataset.meows);
        const turunan = rules.turunan;
        const zonaClass = { normal: 'success', kuning: 'warning', merah: 'danger' };
        const zonaLabel = { normal: 'Normal', kuning: 'Kuning', merah: 'Merah' };
        const numberFormat = (value, digits = 1) => value.toLocaleString('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: digits
        });

        const read = (name) => {
            const raw = (form.elements[name]?.value ?? '').trim().replace(',', '.');

            return raw === '' ? null : raw;
        };

        const readNumber = (name) => {
            const raw = read(name);
            const number = raw === null ? NaN : Number(raw);

            return Number.isFinite(number) ? number : null;
        };

        // Logika sama dengan libraries/Meows.php::nilai_parameter.
        const evaluate = (field, parameter) => {
            const raw = read(field);
            if (raw === null) {
                return null;
            }

            if (parameter.tipe === 'pilihan') {
                const pilihan = parameter.pilihan[raw];
                if (!pilihan) {
                    return null;
                }

                // Contoh: proteinuria >= +2 naik menjadi merah bila TD >= 140/90.
                const naik = parameter.naik_bila_td;
                if (naik && naik.pilihan.includes(raw)) {
                    const sis = readNumber('td_sistolik_mmhg');
                    const dia = readNumber('td_diastolik_mmhg');

                    if ((sis !== null && sis >= naik.min_sistolik) || (dia !== null && dia >= naik.min_diastolik)) {
                        return { zona: naik.zona, skor: naik.skor };
                    }
                }

                return { zona: pilihan.zona, skor: pilihan.skor };
            }

            const digits = parameter.step < 1 ? 1 : 0;
            const value = Number(Number(raw).toFixed(digits));
            if (!Number.isFinite(value)) {
                return null;
            }

            const rentang = parameter.rentang.find((item) => (item.min === null || value >= item.min)
                && (item.max === null || value <= item.max));

            return rentang ? { zona: rentang.zona, skor: rentang.skor } : null;
        };

        const setDerived = (name, text, tone = '') => {
            const element = form.querySelector(`[data-derived="${name}"]`);
            element.textContent = text;
            element.className = tone ? `text-${tone}` : '';
        };

        const updateDerived = () => {
            const sis = readNumber('td_sistolik_mmhg');
            const dia = readNumber('td_diastolik_mmhg');
            const nadi = readNumber('nadi_per_menit');
            const spo2 = readNumber('spo2_persen');
            const urin = readNumber('urin_ml_jam');
            const bb = readNumber('berat_badan_kg');
            const tfu = readNumber('tfu_cm');
            const djj = readNumber('djj_per_menit');
            const kepala = read('kepala_masuk_panggul');

            if (sis !== null && dia !== null) {
                const map = (sis + 2 * dia) / 3;
                const [low, high] = turunan.map_normal;
                const status = map < low ? 'rendah' : (map > high ? 'tinggi' : 'normal');
                setDerived('map', `${numberFormat(map)} mmHg (${status})`, status === 'normal' ? 'success' : 'danger');
            } else {
                setDerived('map', 'Isi TDS & TDD');
            }

            if (tfu !== null && kepala !== null) {
                const tbj = Math.max(Math.round((tfu - (kepala === '1' ? 11 : 12)) * 155), 0);
                setDerived('tbj', `${numberFormat(tbj, 0)} gram`);
            } else {
                setDerived('tbj', 'Isi TFU & posisi kepala');
            }

            const parts = [];
            let tone = 'success';
            if (djj !== null) {
                const [low, high] = turunan.djj_normal;
                const status = djj < low ? 'Bradikardia' : (djj > high ? 'Takikardia' : 'Normal');
                parts.push(`DJJ ${status}`);
                if (status !== 'Normal') {
                    tone = 'danger';
                }
            }
            if (nadi !== null && sis) {
                const si = nadi / sis;
                parts.push(`SI: ${numberFormat(si, 2)}`);
                if (si >= turunan.shock_index_waspada) {
                    tone = 'danger';
                }
            }
            setDerived('djj_si', parts.length ? parts.join(' | ') : 'Isi DJJ / nadi & TDS', parts.length ? tone : '');

            if (urin !== null && bb) {
                const rate = urin / bb;
                const oliguria = rate < turunan.urin_oliguria_ml_kg_jam;
                setDerived(
                    'uo',
                    `${numberFormat(rate, 2)} mL/kgBB/jam${oliguria ? ' (OLIGURIA)' : ''}`,
                    oliguria ? 'danger' : 'success'
                );
            } else {
                setDerived('uo', 'Isi urin & BB');
            }

            const o2Parts = [];
            if (spo2 !== null) {
                if (spo2 < turunan.o2_mulai_bila_spo2_kurang_dari) {
                    const flow = Math.max(
                        turunan.o2_min_lpm,
                        Math.ceil((turunan.o2_spo2_target - spo2) / turunan.o2_pembagi)
                    );
                    o2Parts.push(`${flow} L/m`);
                } else {
                    o2Parts.push('O2 tidak perlu');
                }
            }
            if (bb) {
                const [min, max] = turunan.cairan_ml_kg;
                o2Parts.push(`Resusitasi: ${numberFormat(min * bb, 0)}–${numberFormat(max * bb, 0)} mL`);
            }
            setDerived('o2', o2Parts.length ? o2Parts.join(' | ') : 'Isi SpO2 / BB');
        };

        const update = () => {
            let skor = 0;
            let merah = 0;
            let kuning = 0;
            let terisi = 0;
            const total = Object.keys(rules.parameter).length;

            Object.entries(rules.parameter).forEach(([field, parameter]) => {
                const row = form.querySelector(`[data-meows-param="${field}"]`);
                const hasil = evaluate(field, parameter);
                const skorElement = row.querySelector('[data-skor]');
                const zonaElement = row.querySelector('[data-zona]');

                row.dataset.zona = hasil ? hasil.zona : '';

                if (!hasil) {
                    skorElement.textContent = '—';
                    zonaElement.className = 'badge text-bg-light border';
                    zonaElement.textContent = '—';

                    return;
                }

                terisi++;
                skor += hasil.skor;
                merah += hasil.zona === 'merah' ? 1 : 0;
                kuning += hasil.zona === 'kuning' ? 1 : 0;

                skorElement.textContent = String(hasil.skor);
                zonaElement.className = `badge text-bg-${zonaClass[hasil.zona]}`;
                zonaElement.textContent = `${zonaLabel[hasil.zona]} (Skor ${hasil.skor})`;
            });

            // Logika kategori sama dengan libraries/Meows.php::kode_kategori: satu parameter merah
            // atau satu tanda bahaya klinis langsung red trigger; selain itu menurut total skor.
            const tanda = form.querySelectorAll('[data-tanda-bahaya]:checked').length;
            const kodeKategori = merah > 0 || tanda > 0
                ? 'merah'
                : (Object.keys(rules.kategori).find((kode) => {
                    const item = rules.kategori[kode];

                    return skor >= item.min && (item.max === null || skor <= item.max);
                }) || 'merah');
            const kategori = rules.kategori[kodeKategori];
            const zona = kategori.zona;
            const dinilai = terisi > 0 || tanda > 0;

            const zonaElement = document.getElementById('meowsZona');
            document.getElementById('meowsSkor').textContent = terisi ? String(skor) : '—';
            zonaElement.className = dinilai ? `badge text-bg-${zonaClass[zona]}` : 'badge text-bg-light border';
            zonaElement.textContent = dinilai ? kategori.label : 'Belum dinilai';
            document.getElementById('meowsTotal').dataset.zona = dinilai ? zona : '';
            document.getElementById('meowsRincian').textContent = dinilai
                ? `${merah} merah · ${kuning} kuning · ${tanda} tanda bahaya · ${terisi}/${total} parameter`
                : '';

            // Tabel algoritma dirender server (partials/meows_algoritma.php); di sini hanya dipilih barisnya.
            const algoritma = document.getElementById('meowsInstruksi');
            algoritma.hidden = !dinilai;
            algoritma.querySelectorAll('[data-kategori]').forEach((baris) => {
                baris.hidden = baris.dataset.kategori !== kodeKategori;
            });

            // Penyebab red trigger sebelum skor mencapai 5: parameter merah dan tanda bahaya klinis.
            const pemicu = [];
            if (skor < 5) {
                Object.entries(rules.parameter).forEach(([field, parameter]) => {
                    const hasil = evaluate(field, parameter);
                    if (hasil && hasil.zona === 'merah') {
                        pemicu.push(`${parameter.label} (skor ${hasil.skor})`);
                    }
                });
                form.querySelectorAll('[data-tanda-bahaya]:checked').forEach((input) => {
                    pemicu.push(rules.tanda_bahaya[input.value]);
                });
            }

            algoritma.querySelector('[data-meows-pemicu]').hidden = pemicu.length === 0;
            algoritma.querySelector('[data-meows-pemicu-teks]').textContent = pemicu.join('; ');

            updateDerived();
        };

        form.addEventListener('input', update);
        form.addEventListener('change', update);
        update();
    };

    const initStabilisasi = () => {
        const form = document.getElementById('stabilisasiForm');
        const beralasan = ['tidak_dilakukan', 'tidak_diperlukan'];

        const nowInput = () => {
            const now = new Date();
            now.setMinutes(now.getMinutes() - now.getTimezoneOffset());

            return now.toISOString().slice(0, 16);
        };

        if (form) {
            form.querySelectorAll('[data-stab-row]').forEach((row) => {
                const status = row.querySelector('[data-stab-status]');
                const waktu = row.querySelector('[data-stab-waktu]');
                const alasan = row.querySelector('[data-stab-alasan]');
                const centang = row.querySelector('[data-stab-centang]');
                const tombolLain = row.querySelector('[data-stab-lain]');
                let waktuTerakhir = '';

                const update = () => {
                    row.dataset.status = status.value;
                    centang.checked = status.value === centang.value;

                    // Alasan hanya relevan dan wajib untuk status yang tidak dilaksanakan.
                    const perluAlasan = beralasan.includes(status.value);
                    alasan.hidden = !perluAlasan && alasan.value === '';
                    alasan.required = perluAlasan;
                    waktu.required = status.value === 'dilakukan';
                };

                status.addEventListener('change', () => {
                    if (status.value === 'dilakukan' && waktu.value === '') {
                        waktu.value = nowInput();
                    }

                    update();
                });

                // Yang dikirim ke server tetap nilai pilihan status; checkbox hanya mengubahnya.
                centang.addEventListener('change', () => {
                    if (centang.checked) {
                        waktu.value = waktu.value || waktuTerakhir;
                    } else {
                        // Waktu dikosongkan agar tidak tercatat, tetapi diingat bila centang terlepas tidak sengaja.
                        waktuTerakhir = waktu.value;
                        waktu.value = '';
                    }

                    status.value = centang.checked ? centang.value : 'belum';
                    status.dispatchEvent(new Event('change', { bubbles: true }));
                });

                tombolLain.addEventListener('click', () => {
                    tombolLain.hidden = true;
                    status.hidden = false;
                    status.focus();
                });

                update();
            });
        }

        // Hitung mundur target waktu; status final tetap ditentukan server saat halaman dimuat ulang.
        const countdowns = document.querySelectorAll('[data-deadline]');
        const tick = () => {
            countdowns.forEach((badge) => {
                const sisa = Math.round((Number(badge.dataset.deadline) - Date.now()) / 60000);

                badge.className = `badge text-bg-${sisa < 0 ? 'danger' : 'warning'}`;
                badge.textContent = sisa < 0 ? `Terlewat ${-sisa} mnt` : `Sisa ${sisa} mnt`;
            });
        };

        if (countdowns.length) {
            tick();
            window.setInterval(tick, 15000);
        }

        document.querySelectorAll('[data-copy-target]').forEach((button) => {
            button.addEventListener('click', async () => {
                const text = document.getElementById(button.dataset.copyTarget).value;

                try {
                    await navigator.clipboard.writeText(text);
                    window.AppAlert?.toast('Teks SBAR disalin.');
                } catch (error) {
                    window.AppAlert?.toast('Gagal menyalin; salin manual dari kotak teks.', 'error');
                }
            });
        });
    };

    // Triase ESI realtime; logika sama dengan libraries/Triase.php::hitung.
    const initTriase = () => {
        const form = document.getElementById('triaseForm');
        if (!form) {
            return;
        }

        const rules = JSON.parse(form.dataset.triase);
        const zonaBahaya = JSON.parse(form.dataset.zonaBahaya);
        const titikD = document.getElementById('triaseTitikD');
        const naikD = document.getElementById('naik_d');
        const levelAkhir = document.getElementById('level_akhir');
        const alasan = document.getElementById('triaseAlasan');

        const terpilih = (titik) => [...form.querySelectorAll(`[name="kriteria_${titik}[]"]:checked`)]
            .map((input) => rules.titik[titik].kriteria[input.value]);

        const hitung = () => {
            const a = terpilih('a');
            const b = terpilih('b');
            const c = terpilih('c');

            form.querySelector('[data-jumlah-sumber-daya]').textContent = `${c.length} sumber daya`;

            if (a.length) {
                return { level: 1, d: false, rasional: `Kriteria penyelamatan nyawa: ${a.join('; ')}.` };
            }

            if (b.length) {
                return { level: 2, d: false, rasional: `Situasi risiko tinggi: ${b.join('; ')}.` };
            }

            const ambang = rules.sumber_daya.find((item) => c.length >= item.min);
            const level = ambang ? ambang.level : 5;
            const rasional = `A & B negatif; butuh ${c.length} sumber daya${c.length ? ` (${c.join('; ')})` : ''}.`;

            // Titik D hanya untuk kandidat ESI 3 dan kenaikannya keputusan petugas.
            const d = level === 3 && zonaBahaya.length > 0;
            if (d && naikD.checked) {
                return {
                    level: rules.titik.b.level,
                    d,
                    rasional: `${rasional} Dinaikkan ke ESI 2 karena tanda vital zona bahaya: ${zonaBahaya.join(', ')}.`
                };
            }

            return { level, d, rasional };
        };

        const update = () => {
            const hasil = hitung();
            const definisi = rules.level[hasil.level];

            titikD.hidden = !hasil.d;
            document.getElementById('triaseHasil').className = `rounded-3 text-center p-3 my-2 text-bg-${definisi.warna}`;
            document.getElementById('triaseLevel').textContent = `ESI ${hasil.level}`;
            document.getElementById('triaseLabel').textContent = definisi.label;
            document.getElementById('triaseTarget').textContent = definisi.target;
            document.getElementById('triaseTindak').textContent = definisi.tindak_lanjut;
            document.getElementById('triaseRasional').textContent = hasil.rasional;

            // Alasan wajib bila petugas menetapkan level yang berbeda dari usulan.
            alasan.hidden = levelAkhir.value === '' || Number(levelAkhir.value) === hasil.level;
            alasan.querySelector('textarea').required = !alasan.hidden;
        };

        form.addEventListener('change', update);
        update();
    };

    // Isian bersyarat Leopold & VT; aturan sama dengan tampil_bila di config/pemeriksaan_obstetri.php.
    const initPemeriksaan = () => {
        const form = document.getElementById('pemeriksaanForm');
        if (!form) {
            return;
        }

        const targets = form.querySelectorAll('[data-tampil-bila]');

        const refresh = () => {
            targets.forEach((wrapper) => {
                const syarat = JSON.parse(wrapper.dataset.tampilBila);
                const berlaku = Object.entries(syarat).every(
                    ([acuan, nilai]) => nilai.includes(form.elements[acuan].value)
                );

                // Field yang tidak berlaku dinonaktifkan agar tidak ikut terkirim.
                wrapper.hidden = !berlaku;
                wrapper.querySelectorAll('input, select').forEach((input) => {
                    input.disabled = !berlaku;
                });
            });
        };

        form.addEventListener('change', refresh);
        refresh();
    };

    // Identitas pendamping disalin dari master pengguna; petugas di luar daftar tetap diisi manual.
    const initPendamping = () => {
        const pilihan = document.getElementById('pilih_pendamping');
        if (!pilihan) {
            return;
        }

        pilihan.addEventListener('change', () => {
            const { nama = '', str = '', sip = '' } = pilihan.selectedOptions[0].dataset;
            const { elements } = pilihan.form;

            // Semua kolom ditimpa agar nomor petugas sebelumnya tidak tertinggal.
            elements.pendamping_petugas.value = nama;
            elements.pendamping_petugas_nip.value = str;
            elements.pendamping_petugas_sip.value = sip;
        });
    };

    // Di layar sempit navigasi langkah digulir menyamping; pastikan langkah aktif terlihat.
    const revealActiveStep = () => {
        const steps = document.querySelector('.rm-steps');
        const active = steps?.querySelector('.rm-step.active');

        if (steps && active && steps.scrollWidth > steps.clientWidth) {
            steps.scrollLeft = active.offsetLeft - (steps.clientWidth - active.offsetWidth) / 2;
        }
    };

    guardDirtyForms();
    revealActiveStep();
    initVital();
    initTriase();
    initPemeriksaan();
    initStabilisasi();
    initGpa();
    initKehamilan();
    initRiwayat();
    initKondisi();
    initPendamping();
})();
