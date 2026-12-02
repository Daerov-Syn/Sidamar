const examples = {
    documents: ['syarat persyaratan dokumen', 'berkas yang diperlukan', 'apa saja yang harus dibawa',
        'dokumen apa yang perlu disiapkan', 'butuh fotokopi atau asli', 'membawa berkas apa', 'daftar persyaratan', 'apa yang perlu saya bawa'],
    steps: ['alur layanan', 'bagaimana urutan loket', 'tahap langkah prosedur', 'prosesnya bagaimana',
        'bagaimana cara mengurus', 'bagaimana prosedurnya', 'saya mau urus', 'ke loket mana dulu', 'mulai dari mana', 'setelah itu ke mana'],
    hours: ['jam buka tutup', 'jam operasional', 'jadwal pelayanan', 'buka hari apa',
        'sampai pukul berapa', 'buka hari sabtu minggu', 'hari jumat buka', 'jam berapa loket dibuka'],
    location: ['di mana alamat kantor', 'lokasi samsat', 'di jalan apa', 'kantornya sebelah mana',
        'alamatnya di mana', 'di manakah letak gedung', 'manyar dimana'],
    tax: ['berapa pajak motor saya', 'hitung estimasi pajak kendaraan', 'kalkulator simulasi pajak',
        'berapa nominal pkb', 'cara cek tagihan pajak', 'estimasi tunggakan', 'dasar pengenaan pajak', 'opsen pkb',
        'berapa nilai pajak mobil', 'berapa biaya pajak tahunan', 'menghitung estimasi pajak', 'hitungkan pajak saya'],
    contact: ['hubungi petugas', 'nomor telepon kontak', 'bagaimana menghubungi samsat'],
};

const aliases = {
    'lapor-jual': ['blokir kendaraan', 'kendaraan sudah dijual', 'motor sudah dijual', 'blokir stnk'],
    'mutasi-keluar': ['cabut berkas', 'fiskal antardaerah'],
    'mutasi-masuk': ['kendaraan masuk dari luar daerah'],
    'stnk-duplikat': ['duplikat stnk', 'stnk hilang', 'kehilangan stnk', 'stnk rusak', 'stnk robek', 'stnk motor saya hilang', 'stnk saya hilang'],
    'perpanjangan-5-tahunan': ['5 tahunan', '5 tahun', 'lima tahunan', 'lima tahun', 'ganti plat', 'ganti pelat'],
    'bbn-intern': ['balik nama', 'bbn'],
};

function normalize(text) {
    return text.toLowerCase().replace(/[^\p{L}\p{N}]+/gu, ' ').trim().replace(/\s+/g, ' ');
}

const stopWords = new Set('apa apakah berapa yang dan di ke saya untuk ini itu ada bagaimana bisa sih tolong mau dong ya kalau jika samsat manyar layanan kendaraan'.split(' '));

function terms(text) {
    return new Set(normalize(text).split(' ').map(word => word.replace(/nya$/, '')).filter(word => word && !stopWords.has(word)));
}

// Nearest-neighbour retrieval with inverse document frequency and cosine similarity.
// Unknown words count towards the query length so a single common word cannot dominate.
function searchIndex(records) {
    const rows = records.map(record => ({ ...record, terms: terms(record.text) }));
    const frequency = new Map();
    for (const row of rows) {
        for (const term of row.terms) {
            frequency.set(term, (frequency.get(term) || 0) + 1);
        }
    }
    const weight = term => (1 + Math.log((rows.length + 1) / ((frequency.get(term) || 0) + 1))) ** 2;
    const norm = words => Math.sqrt([...words].reduce((sum, term) => sum + weight(term), 0));
    for (const row of rows) {
        row.norm = norm(row.terms);
    }

    return query => {
        const words = terms(query);
        const length = norm(words);
        let best = { score: 0, value: null };
        for (const row of rows) {
            let overlap = 0;
            for (const term of row.terms) {
                if (words.has(term)) { overlap += weight(term); }
            }
            const score = overlap / (length * row.norm);
            if (score > best.score) { best = { score, value: row.value }; }
        }
        return best;
    };
}

const classify = searchIndex(Object.entries(examples).flatMap(([value, phrases]) => phrases.map(text => ({ value, text }))));

function serviceNames(service) {
    return [service.name, service.slug, ...(aliases[service.slug] || [])].map(normalize).sort((a, b) => b.length - a.length);
}

export function interpret(question, catalog, context = {}) {
    let query = ' ' + normalize(question) + ' ';
    const matched = [];
    for (const service of catalog) {
        const name = serviceNames(service).find(name => query.includes(' ' + name + ' '));
        if (name) {
            matched.push(service);
            query = query.replace(' ' + name + ' ', ' ');
        }
    }
    const fullQuestion = normalize(question);
    const explanation = /\b(apa itu|apa arti|maksudnya|jelaskan|beda|bedanya|perbedaan|bandingkan|perbandingan|mengapa|kenapa)\b/.test(fullQuestion);
    if (/\b(libur|lebaran|tanggal merah|jadwal khusus|besok|hari ini|tanggal \d+)\b/.test(fullQuestion)
        && /\b(buka|tutup|jam|jadwal|layanan|pelayanan)\b/.test(fullQuestion)) {
        return { topic: 'unknown', service: matched[0] };
    }
    if (matched.length > 1 && !explanation) { return { topic: 'choose', services: matched }; }

    const selected = matched[0];
    const followup = /^(?:(?:dan|kalau|lalu|terus|apa|saja|bagaimana|untuk) )*(?:alur|langkah|loket|proses|syarat|persyaratan|berkas|dokumen)(?:nya)?(?: (?:apa|saja|bagaimana|gimana|itu))*$/.test(query.trim());
    const service = selected || (followup ? context.service : null);
    if (selected && !explanation && !terms(query).size) {
        return { topic: context.pending || 'documents', service };
    }

    const faqService = service || (!selected && context.service);
    if (faqService?.faqs.length) {
        const names = serviceNames(faqService);
        const faq = searchIndex(faqService.faqs.map(item => {
            let text = ' ' + normalize(item.q) + ' ';
            for (const name of names) { text = text.replace(' ' + name + ' ', ' '); }
            return { text, value: item.a };
        }))(query);
        if (faq.score >= .75) { return { topic: 'faq', answer: faq.value, service: faqService }; }
    } else {
        for (const candidate of catalog) {
            const faq = candidate.faqs?.find(entry => normalize(entry.q) === fullQuestion);
            if (faq) { return { topic: 'faq', answer: faq.a, service: candidate }; }
        }
    }

    if (explanation || /\b(pemutihan|libur|lebaran|tanggal merah|jadwal khusus|luar provinsi)\b/.test(fullQuestion)) {
        return { topic: 'unknown', service };
    }
    const estimate = /\b((meng)?hitung(kan)?|estimasi|simulasi|kalkulator)\b/.test(fullQuestion)
        || /\bberapa\b.*\b(pajak|pkb)\b.*\b(saya|sya|motor|mobil)\b/.test(fullQuestion);
    if (estimate && (/\b(pkb|opsen|pajak (?:kendaraan|motor|mobil|saya))\b/.test(fullQuestion)
        || fullQuestion === 'buka kalkulator' || fullQuestion === 'bagaimana cara menghitung estimasi pajak')) {
        return { topic: 'tax', service };
    }
    const officeQuestion = /^(?:di mana alamat kantornya|sampai pukul berapa|jam berapa buka|jam buka|jam operasional|nomor telepon petugas|alamat kantornya)$/.test(fullQuestion);
    if (!service && !officeQuestion && !/\b(samsat|manyar|stnk|bpkb|loket|pkb|swdkllj)\b/.test(fullQuestion)) {
        return { topic: 'unknown', service };
    }
    const intent = classify(query);
    const topic = intent.score >= .3 ? intent.value : 'unknown';
    if (topic === 'tax') {
        return { topic: 'unknown', service };
    }
    if (/\b(berapa lama|durasi|lama proses|biaya|tarif)\b/.test(query) && topic !== 'tax') {
        return { topic: 'unknown', service };
    }
    if (/\b(syarat|persyaratan|dokumen|berkas)\b/.test(query) && /\b(alur|langkah|prosedur)\b/.test(query)) {
        return { topic: 'guide', service };
    }
    return { topic, service };
}

export function serviceLines(data, topic) {
    if (topic === 'steps') {
        return data.langkah.filter(item => item.teks).map((item, index) =>
            (index + 1) + '. ' + [item.teks, item.kode_loket, item.keterangan].filter(Boolean).join(' · '));
    }
    return data.berkas.filter(item => item.teks).map(item => {
        const original = item.wajib_asli && !/\basli\b/i.test(item.teks) ? 'Bawa yang asli' : null;
        return '• ' + [item.teks, original, item.fotokopi, item.keterangan].filter(Boolean).join(' · ');
    });
}
