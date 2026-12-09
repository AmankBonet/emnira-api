'use strict';

/*
 * Rumus kalkulator Smart MatNeo. Kunci fungsi sama dengan 'kode' di application/config/matneo.php.
 *
 * Setiap fungsi menerima (isian, aturan). Isian angka sudah berupa Number, pilihan berupa teks,
 * tanggal berupa teks YYYY-MM-DD, dan isian kosong bernilai null.
 * Keluarannya { zona, judul, hasil, saran }, { galat } bila kombinasi isian tidak masuk akal,
 * atau null bila belum cukup data.
 *
 * Berkas ini tidak menyentuh DOM agar dapat diuji dengan: node tests/matneo_rumus.js
 */
(() => {
    const MS_HARI = 86400000;
    const DURASI_KEHAMILAN = 280;

    const angka = (nilai, desimal = 1) => new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: desimal
    }).format(nilai);

    // Dosis neonatus bisa sangat kecil; angka penting dijaga agar tidak tampil sebagai 0.
    const angkaTeliti = (nilai) => new Intl.NumberFormat('id-ID', {
        maximumSignificantDigits: Math.max(4, Math.ceil(Math.log10(Math.abs(nilai) || 1)))
    }).format(nilai);

    const rentang = (min, max, desimal = 0) => (
        min === max ? angka(min, desimal) : `${angka(min, desimal)}–${angka(max, desimal)}`
    );

    const keHari = (tanggal) => Date.parse(`${tanggal}T00:00:00Z`) / MS_HARI;

    const formatTanggal = (hari) => new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC'
    }).format(new Date(hari * MS_HARI));

    const baris = (label, nilai) => ({ label, nilai });

    const rumus = {
        usia_kehamilan(v) {
            const periksa = keHari(v.tanggal_periksa);
            const hpht = v.dasar === 'usg'
                ? keHari(v.tanggal_usg) - (v.usg_minggu * 7 + v.usg_hari)
                : keHari(v.hpht);
            const usia = periksa - hpht;

            if (usia < 0) {
                return { galat: 'Tanggal pemeriksaan lebih awal dari awal kehamilan. Periksa kembali tanggalnya.' };
            }

            if (usia > 45 * 7) {
                return { galat: 'Usia kehamilan melebihi 45 minggu. Periksa kembali tanggalnya.' };
            }

            const minggu = Math.floor(usia / 7);
            const hpl = hpht + DURASI_KEHAMILAN;
            const sisa = hpl - periksa;
            let trimester = 'Trimester III';
            let kategori = 'Belum cukup bulan';
            let zona = 'normal';

            if (minggu < 14) {
                trimester = 'Trimester I';
            } else if (minggu < 28) {
                trimester = 'Trimester II';
            }

            if (minggu >= 42) {
                kategori = 'Lewat bulan (postterm)';
                zona = 'merah';
            } else if (minggu >= 41) {
                kategori = 'Cukup bulan, mendekati lewat bulan';
                zona = 'kuning';
            } else if (minggu >= 37) {
                kategori = 'Cukup bulan (aterm)';
            }

            return {
                zona,
                judul: `${minggu} minggu ${usia % 7} hari`,
                hasil: [
                    baris('Taksiran persalinan (HPL)', formatTanggal(hpl)),
                    baris('Trimester', trimester),
                    baris('Kategori', kategori),
                    baris(sisa >= 0 ? 'Menuju HPL' : 'Lewat HPL', `${Math.abs(sisa)} hari`)
                ],
                saran: []
            };
        },

        tbj(v) {
            const berat = (v.tfu - Number(v.n)) * 155;
            let kategori = 'Dalam rentang normal (2.500–3.999 g)';
            let zona = 'normal';

            if (berat < 2500) {
                kategori = 'Di bawah 2.500 g; cocokkan dengan usia kehamilan';
                zona = 'kuning';
            } else if (berat >= 4000) {
                kategori = 'Taksiran ≥ 4.000 g; curiga makrosomia';
                zona = 'kuning';
            }

            return {
                zona,
                judul: `${angka(berat, 0)} gram`,
                hasil: [baris('Interpretasi', kategori)],
                saran: []
            };
        },

        imt_hamil(v, aturan) {
            const imt = v.bb_awal / (v.tb / 100) ** 2;
            const kategori = aturan.kategori.find((item) => item.kurang_dari === null || imt < item.kurang_dari);
            const [min, max] = kategori.target;
            const hasil = [
                baris('Kategori IMT pra-hamil', kategori.label),
                baris('Target kenaikan total', `${rentang(min, max, 1)} kg`),
                baris('Target berat saat aterm', `${rentang(v.bb_awal + min, v.bb_awal + max, 1)} kg`)
            ];
            const saran = [];

            if (v.bb_sekarang !== null) {
                const naik = v.bb_sekarang - v.bb_awal;
                hasil.push(baris('Kenaikan saat ini', `${angka(naik)} kg`));

                if (naik > max) {
                    saran.push('Kenaikan berat badan sudah melebihi target total kehamilan.');
                }
            }

            return {
                zona: saran.length && kategori.zona === 'normal' ? 'kuning' : kategori.zona,
                judul: `IMT ${angka(imt)} kg/m²`,
                hasil,
                saran
            };
        },

        // Logika penilaian sama dengan application/libraries/Meows.php.
        meows(v, aturan) {
            const pemicu = [];
            const penyumbang = [];
            const belum = [];
            let skor = 0;

            Object.entries(aturan.parameter).forEach(([nama, parameter]) => {
                const nilai = v[nama];

                if (nilai === null) {
                    if (parameter.wajib) {
                        belum.push(parameter.label);
                    }

                    return;
                }

                const naik = parameter.naik_bila_td;
                let penilaian;

                if (parameter.tipe === 'pilihan') {
                    penilaian = parameter.pilihan[nilai];
                } else {
                    penilaian = parameter.rentang.find((item) => (
                        (item.min === null || nilai >= item.min)
                        && (item.max === null || nilai <= item.max)
                    ));
                }

                // null >= angka selalu false untuk ambang positif, jadi TD kosong tidak menaikkan zona.
                if (
                    naik
                    && naik.pilihan.includes(nilai)
                    && (v.td_sistolik_mmhg >= naik.min_sistolik || v.td_diastolik_mmhg >= naik.min_diastolik)
                ) {
                    penilaian = naik;
                }

                skor += penilaian.skor;

                if (penilaian.zona === 'merah') {
                    pemicu.push(`${parameter.label} (skor ${penilaian.skor})`);
                } else if (penilaian.skor > 0) {
                    penyumbang.push(`${parameter.label} (skor ${penilaian.skor})`);
                }
            });

            Object.entries(aturan.tanda_bahaya).forEach(([kode, label]) => {
                if (v[`bahaya_${kode}`]) {
                    pemicu.push(label);
                }
            });

            const merah = pemicu.length > 0 || skor >= aturan.kategori.merah.min;

            // Red trigger ditampilkan segera; kategori lain menunggu parameter wajib lengkap
            // agar data yang belum diperiksa tidak terbaca sebagai normal.
            if (!merah && belum.length) {
                return null;
            }

            const kategori = merah
                ? aturan.kategori.merah
                : Object.values(aturan.kategori).find((item) => (
                    skor >= item.min && (item.max === null || skor <= item.max)
                ));
            const hasil = [
                baris('Total skor', belum.length ? `${skor} (sementara)` : String(skor)),
                baris('Tingkat risiko', kategori.keterangan)
            ];

            if (pemicu.length) {
                hasil.push(baris('Pemicu merah', pemicu.join('; ')));
            }

            if (penyumbang.length) {
                hasil.push(baris('Penyumbang skor', penyumbang.join('; ')));
            }

            if (belum.length) {
                hasil.push(baris('Belum diisi', belum.join('; ')));
            }

            return {
                zona: kategori.zona,
                judul: kategori.judul,
                hasil,
                saran: kategori.instruksi
            };
        },

        map(v) {
            if (v.tdd >= v.tds) {
                return { galat: 'TDD harus lebih rendah dari TDS.' };
            }

            const saran = [];
            let klasifikasi = 'Tidak hipertensi';
            let zona = 'normal';

            if (v.tds >= 160 || v.tdd >= 110) {
                klasifikasi = 'Hipertensi berat';
                zona = 'merah';
                saran.push('Ulangi pengukuran dalam interval singkat, periksa proteinuria dan gejala impending eklampsia.');
                saran.push('Lapor dokter segera dan buka protokol PEB / hipertensi di Smart Decision.');
            } else if (v.tds < 90) {
                klasifikasi = 'Hipotensi (TDS < 90 mmHg)';
                zona = 'merah';
                saran.push('Nilai tanda syok serta sumber perdarahan atau infeksi.');
            } else if (v.tds >= 140 || v.tdd >= 90) {
                klasifikasi = 'Hipertensi';
                zona = 'kuning';
                saran.push('Konfirmasi dengan pengukuran ulang, periksa proteinuria dan gejala bahaya.');
            }

            return {
                zona,
                judul: `MAP ${angka((v.tds + 2 * v.tdd) / 3)} mmHg`,
                hasil: [
                    baris('Klasifikasi tekanan darah', klasifikasi),
                    baris('Rentang MAP normal', '70–100 mmHg')
                ],
                saran
            };
        },

        mgso4(v) {
            const gramPerMl = Number(v.kadar) / 100;
            const masalah = [];

            if (v.rr < 12) {
                masalah.push('RR < 12 x/menit: hentikan MgSO4, berikan kalsium glukonas 10% 1 g IV pelan, dan rujuk cito ke RS PONEK.');
            } else if (v.rr < 16) {
                masalah.push('RR < 16 x/menit: tunda dosis dan lapor dokter.');
            }

            if (v.patella !== 'ada') {
                masalah.push('Refleks patella negatif: tunda/hentikan MgSO4, nilai toksisitas, dan lapor dokter.');
            }

            if (v.urin < 30) {
                masalah.push('Urin < 30 mL/jam: tunda dosis dan lapor dokter.');
            }

            // Volume sengaja tidak ditampilkan bila syarat tidak terpenuhi agar dosis tidak disiapkan.
            if (masalah.length) {
                return {
                    zona: 'merah',
                    judul: 'Syarat MgSO4 tidak terpenuhi',
                    hasil: [],
                    saran: masalah
                };
            }

            return {
                zona: 'normal',
                judul: 'Syarat MgSO4 terpenuhi',
                hasil: [
                    baris(
                        'Loading 4 g IV',
                        `${angka(4 / gramPerMl)} mL MgSO4 ${v.kadar}% dalam 100 mL NaCl 0,9%, habis dalam 20 menit`
                    ),
                    baris(
                        'Maintenance 1 g/jam',
                        `${angka(6 / gramPerMl)} mL MgSO4 ${v.kadar}% (6 g) dalam 500 mL NaCl 0,9%, 28 tpm selama 6 jam`
                    )
                ],
                saran: ['Periksa ulang RR, refleks patella, dan urin sebelum dan selama pemberian.']
            };
        },

        tetesan(v) {
            const menit = v.jam * 60 + v.menit;

            if (menit <= 0) {
                return { galat: 'Lama pemberian harus lebih dari 0 menit.' };
            }

            const tetes = v.volume * Number(v.faktor) / menit;

            return {
                zona: 'info',
                // Tetesan lambat diberi desimal agar tidak tampil sebagai 0.
                judul: `${angka(tetes, tetes < 5 ? 1 : 0)} tetes/menit`,
                hasil: [
                    baris('Kecepatan infus', `${angka(v.volume / menit * 60)} mL/jam`),
                    baris('Lama pemberian', `${angka(menit, 0)} menit`)
                ],
                saran: []
            };
        },

        perdarahan(v) {
            if (v.basah < v.kering) {
                return { galat: 'Berat basah tidak boleh lebih kecil dari berat kering.' };
            }

            const total = v.basah - v.kering + v.terukur;
            const volumeDarah = v.bb * 100;
            const saran = [];
            let kategori = 'Di bawah ambang perdarahan postpartum';
            let zona = 'normal';

            if (total >= 1000) {
                kategori = 'Perdarahan berat (≥ 1.000 mL)';
                zona = 'merah';
                saran.push('Aktifkan kegawatdaruratan maternal dan buka protokol HPP / syok hemoragik di Smart Decision.');
            } else if (total >= 500) {
                kategori = 'Perdarahan postpartum pada persalinan pervaginam (≥ 500 mL)';
                zona = 'kuning';
                saran.push('Cari penyebab (tonus, trauma, tissue, thrombin), pantau ketat, dan lapor dokter.');
            }

            return {
                zona,
                judul: `${angka(total, 0)} mL`,
                hasil: [
                    baris('Interpretasi', kategori),
                    baris('Perkiraan volume darah ibu', `${angka(volumeDarah, 0)} mL`),
                    baris('Proporsi kehilangan', `${angka(total / volumeDarah * 100)}%`)
                ],
                saran
            };
        },

        bishop(v) {
            const skor = ['pembukaan', 'penipisan', 'station', 'konsistensi', 'posisi']
                .reduce((jumlah, nama) => jumlah + Number(v[nama]), 0);
            let kategori = 'Serviks matang; peluang induksi berhasil tinggi';
            let zona = 'normal';

            if (skor <= 6) {
                kategori = 'Serviks belum matang; pertimbangkan pematangan serviks di RS bila ada indikasi induksi';
                zona = 'kuning';
            } else if (skor <= 8) {
                kategori = 'Serviks cukup matang';
                zona = 'info';
            }

            return {
                zona,
                judul: `Skor ${skor} dari 13`,
                hasil: [baris('Interpretasi', kategori)],
                saran: []
            };
        },

        cairan(v, aturan) {
            if (v.metode === 'anak') {
                const perJam = Math.min(v.bb_kg, 10) * 4
                    + Math.min(Math.max(v.bb_kg - 10, 0), 10) * 2
                    + Math.max(v.bb_kg - 20, 0);

                return {
                    zona: 'info',
                    judul: `${angka(perJam)} mL/jam`,
                    hasil: [baris('Kebutuhan per hari', `${angka(perJam * 24, 0)} mL/hari`)],
                    saran: []
                };
            }

            const bb = v.bb_gram / 1000;
            const tabel = aturan.ml_kg_hari[bb < aturan.batas_bb_kg ? 'bb_kurang' : 'bb_cukup'];
            const mlKg = tabel[Number(v.hari) - 1];
            const perHari = bb * mlKg;

            return {
                zona: 'info',
                judul: `${angka(perHari)} mL/hari`,
                hasil: [
                    baris('Kecepatan', `${angka(perHari / 24)} mL/jam`),
                    baris('Dasar kebutuhan', `${mlKg} mL/kg/hari × ${angka(bb, 3)} kg`)
                ],
                saran: []
            };
        },

        dosis(v) {
            const dosisMg = v.bb * v.dosis / (v.satuan_dosis === 'mcg' ? 1000 : 1);
            const volume = dosisMg / v.konsentrasi;
            const dosisTotal = baris('Dosis total', `${angkaTeliti(dosisMg)} mg (${angkaTeliti(dosisMg * 1000)} mcg)`);

            // Volume untuk dosis berlebih tidak ditampilkan; hanya volume pada dosis maksimal.
            if (v.maksimal !== null && dosisMg > v.maksimal) {
                return {
                    zona: 'merah',
                    judul: 'Melebihi dosis maksimal',
                    hasil: [
                        dosisTotal,
                        baris(
                            'Dosis maksimal',
                            `${angkaTeliti(v.maksimal)} mg = ${angkaTeliti(v.maksimal / v.konsentrasi)} mL dari sediaan`
                        )
                    ],
                    saran: ['Periksa kembali berat badan, satuan, dan dosis. Jangan melebihi dosis maksimal.']
                };
            }

            const hasil = [
                dosisTotal,
                baris('Volume obat dari sediaan', `${angkaTeliti(volume)} mL`)
            ];
            const saran = [];

            if (v.pelarut) {
                const volumeAkhir = volume + v.pelarut;
                hasil.push(baris('Volume setelah pengenceran', `${angkaTeliti(volumeAkhir)} mL`));
                hasil.push(baris('Konsentrasi akhir', `${angkaTeliti(dosisMg / volumeAkhir)} mg/mL`));
                saran.push('Berikan seluruh volume setelah pengenceran untuk mencapai dosis total.');
            }

            if (volume < 0.1) {
                saran.push('Volume obat < 0,1 mL sulit diukur akurat. Encerkan sediaan terlebih dahulu.');
            }

            return {
                zona: volume < 0.1 ? 'kuning' : 'info',
                judul: `Ambil ${angkaTeliti(volume)} mL`,
                hasil,
                saran
            };
        },

        kalori(v, aturan) {
            const { kkal, susu } = aturan[v.kelompok];
            const [min, max] = kkal.map((nilai) => nilai * v.bb);
            const hasil = [baris('Dasar kebutuhan', `${rentang(kkal[0], kkal[1])} kkal/kg/hari`)];
            const saran = [];

            if (susu) {
                const volume = [min, max].map((nilai) => nilai * 100 / Number(v.kkal_susu));
                hasil.push(baris('Volume susu/ASI', `${rentang(volume[0], volume[1])} mL/hari`));
                hasil.push(baris('Per minum (8 kali/hari)', `${rentang(volume[0] / 8, volume[1] / 8)} mL`));
            } else {
                saran.push('Kebutuhan dipenuhi dari makanan/MPASI dan susu, sehingga volume susu saja tidak dihitung.');
            }

            return {
                zona: 'info',
                judul: `${rentang(min, max)} kkal/hari`,
                hasil,
                saran
            };
        },

        transfusi(v) {
            if (v.hb_target <= v.hb) {
                return { galat: 'Hb target harus lebih tinggi dari Hb saat ini.' };
            }

            const perKg = (v.hb_target - v.hb) * 3;
            // Toleransi kecil: selisih desimal seperti 12,1 − 7,1 tidak tepat 5 pada komputer.
            const berlebih = perKg > 15 + 1e-9;

            return {
                zona: berlebih ? 'kuning' : 'info',
                judul: `${angka(perKg * v.bb)} mL PRC`,
                hasil: [
                    baris('Setara', `${angka(perKg)} mL/kgBB`),
                    baris('Pembanding 10–15 mL/kgBB', `${rentang(v.bb * 10, v.bb * 15, 1)} mL`),
                    baris('Kenaikan Hb', `${angka(v.hb_target - v.hb)} g/dL`)
                ],
                saran: berlebih
                    ? ['Volume melebihi 15 mL/kgBB. Bagi menjadi beberapa pemberian dan periksa Hb ulang.']
                    : []
            };
        },

        shock_index(v, aturan) {
            if (v.tdd >= v.tds) {
                return { galat: 'TDD harus lebih rendah dari TDS.' };
            }

            const indeks = v.nadi / v.tds;
            const batas = aturan[v.kelompok];
            const tekananNadi = v.tds - v.tdd;
            const saran = [];
            let zona = 'normal';
            let kategori = `Tidak melewati ambang (≤ ${angka(batas, 2)})`;
            let kategoriNadi = 'Normal';

            if (v.kelompok === 'dewasa' && indeks > 0.7) {
                zona = 'kuning';
                kategori = 'Di atas rentang normal dewasa (0,5–0,7)';
            }

            if (tekananNadi <= 20 || tekananNadi < v.tds * 0.25) {
                zona = 'kuning';
                kategoriNadi = 'Sempit; waspada curah jantung rendah / hipovolemia';
            } else if (tekananNadi > 60) {
                zona = 'kuning';
                kategoriNadi = 'Lebar (> 60 mmHg)';
            }

            if (indeks > batas) {
                zona = 'merah';
                kategori = `Melewati ambang (> ${angka(batas, 2)}); waspada syok`;
                saran.push('Nilai perfusi dan sumber perdarahan/infeksi, mulai stabilisasi, dan lapor dokter segera.');
            }

            // Batas hipotensi anak bergantung usia tepat, jadi hanya dinilai pada ibu dan dewasa.
            if (['maternal', 'dewasa'].includes(v.kelompok) && v.tds < 90) {
                zona = 'merah';
                saran.push('TDS < 90 mmHg: hipotensi, perlakukan sebagai kegawatan walau Shock Index rendah.');
            }

            return {
                zona,
                judul: `Shock Index ${angka(indeks, 2)}`,
                hasil: [
                    baris('Interpretasi', kategori),
                    baris('Pulse Pressure', `${angka(tekananNadi, 0)} mmHg`),
                    baris('Interpretasi Pulse Pressure', kategoriNadi)
                ],
                saran
            };
        },

        bsa(v) {
            const bulan = v.satuan_usia === 'bulan' ? v.usia : v.usia * 12;
            const tahun = Math.floor(bulan / 12);
            let ideal;
            let metode;

            if (bulan < 12) {
                ideal = (bulan + 9) / 2;
                metode = 'Usia < 1 tahun';
            } else if (tahun <= 6) {
                ideal = tahun * 2 + 8;
                metode = 'Usia 1–6 tahun';
            } else if (tahun <= 12) {
                ideal = (tahun * 7 - 5) / 2;
                metode = 'Usia 7–12 tahun';
            } else {
                if (v.tb <= 100) {
                    return { galat: 'Rumus Broca hanya berlaku untuk tinggi badan di atas 100 cm.' };
                }

                const tanpaPotongan = v.tb < (v.kelamin === 'L' ? 160 : 150);
                ideal = (v.tb - 100) * (tanpaPotongan ? 1 : 0.9);
                metode = tanpaPotongan ? 'Broca tanpa pengurangan' : 'Broca dikurangi 10%';
            }

            return {
                zona: 'info',
                judul: `BSA ${angka(Math.sqrt(v.tb * v.bb / 3600), 2)} m²`,
                hasil: [
                    baris('Berat badan ideal (BBI)', `${angka(ideal)} kg`),
                    baris('Rumus BBI', metode),
                    baris('BB aktual terhadap BBI', `${angka(v.bb / ideal * 100, 0)}%`)
                ],
                saran: []
            };
        },

        apgar(v, aturan) {
            const komponen = ['appearance', 'pulse', 'grimace', 'activity', 'respiration'];
            const nilaiMenit = (menit) => {
                const nilai = komponen.map((nama) => v[`menit${menit}_${nama}`]);

                if (nilai.includes(null)) {
                    return null;
                }

                const skor = nilai.reduce((jumlah, item) => jumlah + Number(item), 0);

                return {
                    skor,
                    kategori: aturan.kategori.find((item) => skor <= item.maks)
                };
            };
            const menit1 = nilaiMenit(1);
            const menit5 = nilaiMenit(5);
            const terakhir = menit5 || menit1;
            const saran = [];

            if (menit5 && menit5.skor < 7) {
                saran.push('APGAR menit ke-5 < 7: lanjutkan resusitasi dan ulangi penilaian tiap 5 menit sampai menit ke-20.');
            } else if (!menit5 && menit1.skor < 7) {
                saran.push('Lanjutkan langkah resusitasi dan nilai kembali pada menit ke-5.');
            }

            return {
                zona: terakhir.kategori.zona === 'hijau' ? 'normal' : terakhir.kategori.zona,
                judul: menit5 ? `APGAR ${menit1.skor}/${menit5.skor}` : `APGAR ${menit1.skor}`,
                hasil: [
                    baris('Menit ke-1', `${menit1.skor} — ${menit1.kategori.label}`),
                    baris('Menit ke-5', menit5 ? `${menit5.skor} — ${menit5.kategori.label}` : 'Belum lengkap')
                ],
                saran
            };
        },

        persalinan(v) {
            const perlimaan = Number(v.perlimaan);
            const masukPanggul = perlimaan <= 2;
            const hasil = [
                baris('Penurunan kepala', `${perlimaan}/5 — ${masukPanggul ? 'sudah masuk panggul' : 'belum masuk panggul'}`)
            ];
            const saran = [];
            let fase = 'Kala I fase aktif';
            let zona = 'normal';

            if (v.pembukaan < 4) {
                fase = 'Kala I fase laten';
            } else if (v.pembukaan === 10) {
                fase = 'Kala II';
            }

            if (v.pembukaan_awal !== null && v.selang !== null) {
                const selisih = v.pembukaan - v.pembukaan_awal;

                if (selisih < 0) {
                    return { galat: 'Pembukaan sekarang lebih kecil dari pemeriksaan sebelumnya.' };
                }

                const laju = selisih / v.selang;
                hasil.push(baris('Kemajuan pembukaan', `${angka(laju, 2)} cm/jam`));

                // Patokan 1 cm/jam hanya berlaku bila kedua pemeriksaan berada di fase aktif.
                if (v.pembukaan_awal >= 4 && v.pembukaan < 10 && laju < 1) {
                    zona = 'kuning';
                    saran.push('Kemajuan fase aktif < 1 cm/jam: cek garis waspada partograf, nilai his, janin, dan panggul.');
                }
            }

            if (v.pembukaan === 10) {
                const batas = v.paritas === 'primi' ? 120 : 60;
                hasil.push(baris('Lama kala II', `${angka(v.lama_kala2, 0)} menit (batas ${batas} menit)`));

                if (!masukPanggul) {
                    zona = 'kuning';
                    saran.push('Pembukaan lengkap tetapi kepala belum masuk panggul: curiga disproporsi atau malposisi, lapor dokter.');
                }

                if (v.lama_kala2 > batas) {
                    zona = 'merah';
                    saran.push('Kala II lama: lapor dokter dan buka protokol Kala II Lama di Smart Decision.');
                }
            }

            return {
                zona,
                judul: fase,
                hasil,
                saran
            };
        },

        konversi(v) {
            const kelompok = [
                { kg: 1000000000, g: 1000000, mg: 1000, mcg: 1 },
                { L: 1000, mL: 1 },
                { jam: 3600, menit: 60, detik: 1 }
            ].find((item) => v.satuan in item);
            const dasar = v.nilai * kelompok[v.satuan];

            return {
                zona: 'info',
                judul: `${angka(v.nilai, 10)} ${v.satuan}`,
                hasil: Object.keys(kelompok)
                    .filter((satuan) => satuan !== v.satuan)
                    .map((satuan) => baris(`Dalam ${satuan}`, `${angka(dasar / kelompok[satuan], 12)} ${satuan}`)),
                saran: []
            };
        }
    };

    if (typeof module !== 'undefined') {
        module.exports = rumus;
    } else {
        window.MatneoRumus = rumus;
    }
})();
