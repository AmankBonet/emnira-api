'use strict';

// Uji rumus Smart MatNeo memakai config asli. Jalankan: node tests/matneo_rumus.js (butuh php di PATH).
const assert = require('assert');
const path = require('path');
const { execFileSync } = require('child_process');
const rumus = require('../assets/web/matneo-rumus.js');

const config = JSON.parse(execFileSync('php', ['-r', `
    define('BASEPATH', 1);
    foreach (['matneo', 'meows', 'neonatal_persalinan'] as $nama) {
        require 'application/config/' . $nama . '.php';
    }
    echo json_encode($config);
`], { cwd: path.join(__dirname, '..'), encoding: 'utf8' }));

const daftar = Object.values(config.matneo_kalkulator);
const aturan = (kode) => daftar.find((item) => item.kode === kode).aturan;
const nilai = (hasil, label) => hasil.hasil.find((item) => item.label === label).nilai;

// Setiap kartu harus punya rumus, dan sebaliknya.
assert.deepStrictEqual(daftar.map((item) => item.kode).sort(), Object.keys(rumus).sort());
assert.strictEqual(daftar.length, 18);

let h = rumus.usia_kehamilan({ dasar: 'hpht', hpht: '2026-01-01', tanggal_periksa: '2026-09-17' });
assert.strictEqual(h.judul, '37 minggu 0 hari');
assert.match(nilai(h, 'Taksiran persalinan (HPL)'), /8 Oktober 2026/);
h = rumus.usia_kehamilan({ dasar: 'usg', tanggal_usg: '2026-03-12', usg_minggu: 10, usg_hari: 0, tanggal_periksa: '2026-09-17' });
assert.strictEqual(h.judul, '37 minggu 0 hari');
assert.ok(rumus.usia_kehamilan({ dasar: 'hpht', hpht: '2026-02-01', tanggal_periksa: '2026-01-01' }).galat);

assert.strictEqual(rumus.tbj({ tfu: 32, n: '12' }).judul, '3.100 gram');

h = rumus.imt_hamil({ bb_awal: 50, tb: 160, bb_sekarang: 70 }, aturan('imt_hamil'));
assert.strictEqual(h.judul, 'IMT 19,5 kg/m²');
assert.strictEqual(h.zona, 'kuning');

// MEOWS
const ibu = { tanda: null };
Object.keys(config.meows.parameter).forEach((nama) => { ibu[nama] = null; });
const ibuNormal = {
    ...ibu,
    rr_per_menit: 18,
    spo2_persen: 98,
    suplemen_o2: 'tidak',
    suhu_celsius: 36.8,
    td_sistolik_mmhg: 120,
    td_diastolik_mmhg: 80,
    nadi_per_menit: 80,
    avpu: 'A'
};
assert.strictEqual(rumus.meows(ibuNormal, config.meows).judul, 'NORMAL');
assert.strictEqual(rumus.meows({ ...ibuNormal, avpu: null }, config.meows), null);
assert.strictEqual(rumus.meows({ ...ibu, td_sistolik_mmhg: 170 }, config.meows).zona, 'merah');
assert.strictEqual(rumus.meows({ ...ibuNormal, bahaya_syok: true }, config.meows).judul, 'RED TRIGGER');
assert.strictEqual(rumus.meows({ ...ibuNormal, proteinuria: 'plus_2' }, config.meows).judul, 'LOW-YELLOW TRIGGER');
assert.strictEqual(
    rumus.meows({ ...ibuNormal, proteinuria: 'plus_2', td_sistolik_mmhg: 140 }, config.meows).judul,
    'RED TRIGGER'
);
assert.strictEqual(rumus.meows({ ...ibuNormal, nadi_per_menit: 110, rr_per_menit: 22 }, config.meows).judul, 'HIGH-YELLOW TRIGGER');

assert.strictEqual(rumus.map({ tds: 120, tdd: 80 }).judul, 'MAP 93,3 mmHg');
assert.strictEqual(rumus.map({ tds: 150, tdd: 110 }).zona, 'merah');
assert.ok(rumus.map({ tds: 80, tdd: 90 }).galat);

h = rumus.mgso4({ kadar: '40', rr: 18, patella: 'ada', urin: 40 });
assert.match(nilai(h, 'Loading 4 g IV'), /^10 mL/);
assert.match(nilai(h, 'Maintenance 1 g/jam'), /^15 mL/);
assert.strictEqual(rumus.mgso4({ kadar: '20', rr: 15, patella: 'ada', urin: 40 }).hasil.length, 0);
assert.strictEqual(rumus.mgso4({ kadar: '20', rr: 18, patella: 'ada', urin: 29 }).zona, 'merah');

assert.strictEqual(rumus.tetesan({ volume: 500, jam: 6, menit: 0, faktor: '20' }).judul, '28 tetes/menit');
assert.ok(rumus.tetesan({ volume: 500, jam: 0, menit: 0, faktor: '20' }).galat);

h = rumus.perdarahan({ bb: 60, basah: 900, kering: 200, terukur: 300 });
assert.strictEqual(h.judul, '1.000 mL');
assert.strictEqual(h.zona, 'merah');

assert.strictEqual(
    rumus.bishop({ pembukaan: '2', penipisan: '2', station: '1', konsistensi: '1', posisi: '0' }).zona,
    'kuning'
);

assert.strictEqual(rumus.cairan({ metode: 'neonatus', bb_gram: 3000, hari: '1' }, aturan('cairan')).judul, '180 mL/hari');
assert.strictEqual(rumus.cairan({ metode: 'neonatus', bb_gram: 1400, hari: '1' }, aturan('cairan')).judul, '112 mL/hari');
assert.strictEqual(rumus.cairan({ metode: 'anak', bb_kg: 25 }, aturan('cairan')).judul, '65 mL/jam');

h = rumus.dosis({ bb: 3, dosis: 50, satuan_dosis: 'mg', konsentrasi: 100, pelarut: 8.5, maksimal: null });
assert.strictEqual(h.judul, 'Ambil 1,5 mL');
assert.strictEqual(nilai(h, 'Konsentrasi akhir'), '15 mg/mL');
h = rumus.dosis({ bb: 3, dosis: 10, satuan_dosis: 'mcg', konsentrasi: 1, pelarut: null, maksimal: null });
assert.strictEqual(h.judul, 'Ambil 0,03 mL');
assert.strictEqual(h.zona, 'kuning');
h = rumus.dosis({ bb: 50, dosis: 15, satuan_dosis: 'mg', konsentrasi: 10, pelarut: null, maksimal: 500 });
assert.strictEqual(h.zona, 'merah');

h = rumus.kalori({ bb: 3, kelompok: 'neonatus', kkal_susu: '67' }, aturan('kalori'));
assert.strictEqual(h.judul, '300–360 kkal/hari');
assert.strictEqual(nilai(h, 'Volume susu/ASI'), '448–537 mL/hari');

assert.strictEqual(rumus.transfusi({ bb: 10, hb: 7.1, hb_target: 12.1 }).zona, 'info');
assert.strictEqual(rumus.transfusi({ bb: 10, hb: 6, hb_target: 12 }).judul, '180 mL PRC');
assert.ok(rumus.transfusi({ bb: 10, hb: 12, hb_target: 10 }).galat);

const si = (data) => rumus.shock_index(data, aturan('shock_index'));
assert.strictEqual(si({ kelompok: 'maternal', nadi: 80, tds: 120, tdd: 80 }).zona, 'normal');
assert.strictEqual(si({ kelompok: 'maternal', nadi: 120, tds: 100, tdd: 60 }).zona, 'merah');
assert.strictEqual(si({ kelompok: 'maternal', nadi: 60, tds: 85, tdd: 50 }).zona, 'merah');
assert.strictEqual(si({ kelompok: 'anak_4_6', nadi: 110, tds: 100, tdd: 65 }).zona, 'normal');

h = rumus.bsa({ tb: 170, bb: 65, usia: 30, satuan_usia: 'tahun', kelamin: 'L' });
assert.strictEqual(h.judul, 'BSA 1,75 m²');
assert.strictEqual(nilai(h, 'Berat badan ideal (BBI)'), '63 kg');
h = rumus.bsa({ tb: 65, bb: 7, usia: 6, satuan_usia: 'bulan', kelamin: 'P' });
assert.strictEqual(nilai(h, 'Berat badan ideal (BBI)'), '7,5 kg');

const apgar = {};
Object.keys(config.neonatal_persalinan.apgar).forEach((nama) => {
    apgar[`menit1_${nama}`] = '1';
    apgar[`menit5_${nama}`] = null;
});
const aturanApgar = { kategori: config.neonatal_persalinan.apgar_kategori };
assert.strictEqual(rumus.apgar(apgar, aturanApgar).judul, 'APGAR 5');
Object.keys(config.neonatal_persalinan.apgar).forEach((nama) => { apgar[`menit5_${nama}`] = '2'; });
h = rumus.apgar(apgar, aturanApgar);
assert.strictEqual(h.judul, 'APGAR 5/10');
assert.strictEqual(h.zona, 'normal');

const partus = { perlimaan: '2', pembukaan: 6, pembukaan_awal: 4, selang: 4, paritas: null, lama_kala2: null };
assert.strictEqual(rumus.persalinan(partus).zona, 'kuning');
assert.strictEqual(rumus.persalinan({ ...partus, selang: 2 }).zona, 'normal');
assert.strictEqual(rumus.persalinan({ ...partus, pembukaan: 10, paritas: 'multi', lama_kala2: 61 }).zona, 'merah');

assert.strictEqual(nilai(rumus.konversi({ nilai: 0.5, satuan: 'mg' }), 'Dalam mcg'), '500 mcg');
assert.strictEqual(nilai(rumus.konversi({ nilai: 1.5, satuan: 'jam' }), 'Dalam menit'), '90 menit');

console.log('Semua uji rumus Smart MatNeo lulus.');
