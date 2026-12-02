import assert from 'node:assert/strict';
import { test } from 'node:test';
import { interpret, serviceLines } from '../../resources/js/sidamar-knowledge.js';
import sidamarChat from '../../resources/js/sidamar-chat.js';

const sale = { name: 'Lapor Jual', slug: 'lapor-jual', api: '/layanan/lapor-jual', faqs: [] };
const duplicate = { name: 'STNK Duplikat', slug: 'stnk-duplikat', faqs: [
    { q: 'Bagaimana jika STNK hanya rusak atau robek?', a: 'Jawaban dari FAQ layanan ini.' },
] };
const catalog = [sale, duplicate];

test('questions, service aliases and follow-ups use published services', () => {
    assert.equal(interpret('Di mana alamat kantornya?', catalog).topic, 'location');
    assert.equal(interpret('Sampai pukul berapa?', catalog).topic, 'hours');
    assert.equal(interpret('Hitungkan pajak saya', catalog).topic, 'tax');
    assert.deepEqual(interpret('Apa syarat dan alur STNK hilang?', catalog), { topic: 'guide', service: duplicate });
    assert.deepEqual(interpret('Lapor Jual', catalog, { pending: 'steps' }), { topic: 'steps', service: sale });
    assert.deepEqual(interpret('Apa saja dokumennya?', catalog, { service: sale }), { topic: 'documents', service: sale });
    assert.equal(interpret('Syarat STNK hilang?', [sale], { service: sale }).service, null);
    assert.equal(interpret('Apakah ada beasiswa?', catalog).topic, 'unknown');
    assert.equal(interpret('Jam berapa Museum Nasional buka?', catalog).topic, 'unknown');
    assert.equal(interpret('Apa syarat membuat paspor?', catalog).topic, 'unknown');
    assert.equal(interpret('Hitung estimasi biaya renovasi', catalog).topic, 'unknown');
    assert.equal(interpret('Berapa biaya Lapor Jual?', catalog).topic, 'unknown');
    assert.equal(interpret('Bagaimana jika STNK hanya rusak atau robek?', catalog, { service: duplicate }).answer, duplicate.faqs[0].a);
    assert.equal(interpret(duplicate.faqs[0].q, catalog).answer, duplicate.faqs[0].a);
    assert.equal(interpret('Besok SAMSAT Manyar buka?', catalog).topic, 'unknown');
});

test('document qualifiers and step order come from the service record, including older records', () => {
    const records = {
        berkas: [{ teks: 'Berkas A', wajib_asli: true, fotokopi: '2 salinan', keterangan: 'Jika diwakilkan' }, { teks: 'Berkas lama' }],
        langkah: [{ teks: 'Tahap kedua', kode_loket: 'B' }, { teks: 'Tahap berikutnya', keterangan: 'Arahan pengelola' }],
    };
    assert.deepEqual(serviceLines(records, 'documents'), ['• Berkas A · Bawa yang asli · 2 salinan · Jika diwakilkan', '• Berkas lama']);
    assert.deepEqual(serviceLines(records, 'steps'), ['1. Tahap kedua · B', '2. Tahap berikutnya · Arahan pengelola']);
});

test('the chat answers from the guide, asks Gemini with context, and opens the calculator only for estimates', async (t) => {
    const chat = sidamarChat();
    chat.catalog = catalog;
    chat.chatUrl = '/api/v1/chat';
    chat.$nextTick = () => {};
    const requests = [];
    const fetch = t.mock.method(globalThis, 'fetch', async (url, options) => {
        if (url === sale.api) {
            return Response.json({ data: { nama: sale.name, berkas: [{ teks: 'Dokumen dari database' }] } });
        }
        assert.equal(url, chat.chatUrl);
        requests.push(JSON.parse(options.body));
        return Response.json({ data: { text: 'Penjelasan dari Gemini.', link: null } });
    });

    await chat.ask('Apa syarat lapor jual?');
    assert.match(chat.messages.at(-1).text, /Dokumen dari database/);
    assert.equal(requests.length, 0);
    await chat.ask('Apa itu opsen PKB?');
    assert.equal(chat.showEstimate, false);
    assert.equal(chat.messages.at(-1).text, 'Penjelasan dari Gemini.');
    await chat.ask('Kalau kendaraan saya dari luar provinsi?');
    assert.deepEqual(requests[1].history.at(-1), { question: 'Apa itu opsen PKB?', answer: 'Penjelasan dari Gemini.' });
    await chat.ask('Apa bedanya lapor jual dan STNK duplikat?');
    assert.equal(requests[2].history.length, 2);
    await chat.ask('Hitungkan estimasi pajak motor saya');
    assert.equal(chat.showEstimate, true);
    assert.equal(fetch.mock.callCount(), 4);

    fetch.mock.mockImplementation(async () => new Response(null, { status: 503 }));
    await chat.ask('Apa itu PKB?');
    assert.match(chat.messages.at(-1).text, /AI sedang tidak tersedia/);
    assert.equal(chat.messages.at(-1).link.url.startsWith('tel:'), true);
    await chat.ask('Jam berapa SAMSAT Manyar buka?');
    assert.match(chat.messages.at(-1).text, /08\.00 WIB/);
    assert.equal(chat.busy, false);
    assert.equal(fetch.mock.callCount(), 5);
});

test('absent records, request failures and identities get no invented answers', async (t) => {
    const chat = sidamarChat();
    chat.catalog = catalog;
    chat.$nextTick = () => {};
    const fetch = t.mock.method(globalThis, 'fetch', async () => Response.json({ data: { nama: sale.name, berkas: [] } }));
    await chat.ask('Syarat lapor jual?');
    assert.match(chat.messages.at(-1).text, /belum tercantum/);
    fetch.mock.mockImplementation(async () => new Response(null, { status: 404 }));
    await chat.ask('Alur lapor jual?');
    assert.match(chat.messages.at(-1).text, /konfirmasi ke petugas/);
    await chat.ask('NIK 1234567812345678');
    assert.doesNotMatch(JSON.stringify(chat.messages), /1234567812345678/);
    await chat.ask('Hitungkan pajak motor L 1234 XY');
    assert.match(chat.messages.at(-1).text, /tanpa data pribadi/);
    assert.equal(chat.showEstimate, false);
    assert.doesNotMatch(JSON.stringify(chat.messages), /1234 XY/);
    assert.equal(fetch.mock.callCount(), 2);
});

test('a tax answer quotes only the calculator response and sends only simulation inputs', async (t) => {
    const chat = sidamarChat();
    chat.$nextTick = () => {};
    chat.calculateUrl = '/api/v1/kalkulasi';
    chat.vehicle = 'avanza-13-e-mt';
    chat.paymentDate = '2026-11-30';
    const fetch = t.mock.method(globalThis, 'fetch', async (url, options) => {
        assert.equal(url, chat.calculateUrl);
        assert.deepEqual(JSON.parse(options.body), { mode: 'tahunan', kendaraan: chat.vehicle, tanggal_bayar: chat.paymentDate });
        return Response.json({ data: { kendaraan: 'Tipe referensi', tanggal_bayar: chat.paymentDate, pokok: 1000, opsen: 500, total: 1500, catatan: 'Catatan kalkulator.' } });
    });
    await chat.estimate();
    assert.match(chat.messages.at(-1).text, /Total estimasi Rp\s*1\.500/);
    fetch.mock.mockImplementation(async () => new Response(null, { status: 422 }));
    await chat.estimate();
    assert.match(chat.messages.at(-1).text, /belum tersedia/);
    assert.doesNotMatch(chat.messages.at(-1).text, /Rp/);
});
