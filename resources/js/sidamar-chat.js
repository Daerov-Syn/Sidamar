import { interpret, serviceLines } from './sidamar-knowledge.js';
import privatePatterns from '../chat-private-patterns.json' with { type: 'json' };

const privateData = privatePatterns.map(pattern => new RegExp(pattern, 'iu'));

const officer = { label: 'Telepon petugas · +62 812-4690-7164', url: 'tel:+6281246907164' };
const unavailable = 'Jawaban AI sedang tidak tersedia. Anda tetap bisa membuka panduan layanan, menggunakan kalkulator, atau menghubungi petugas.';
const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

async function publicData(url, options = {}) {
    const response = await fetch(url, {
        ...options, headers: { Accept: 'application/json', ...options.headers }, signal: AbortSignal.timeout(12000),
    });
    if (!response.ok) { throw new Error('Panduan tidak tersedia'); }
    return (await response.json()).data;
}

export default function sidamarChat() {
    return {
        catalog: [], messages: [], examples: [], choices: [],
        context: {}, draft: '', busy: false, showEstimate: false, vehicle: '', paymentDate: '',
        estimateUrl: '', calculateUrl: '', chatUrl: '', history: [], scrollArea: null,

        init() {
            this.catalog = JSON.parse(this.$el.dataset.catalog);
            this.chatUrl = this.$el.dataset.chat;
            this.estimateUrl = this.$el.dataset.estimate;
            this.calculateUrl = this.$el.dataset.calculate;
            this.scrollArea = this.$el.querySelector('[x-ref="scrollArea"]');
            const first = this.catalog.find(service => service.slug === 'lapor-jual') || this.catalog[0];
            this.examples = [
                ...(first ? ['Apa syarat ' + first.name + '?', 'Bagaimana alur ' + first.name + '?'] : []),
                'Jam berapa SAMSAT Manyar buka?', 'Bagaimana cara menghitung estimasi pajak?', 'Mengapa hutan mangrove penting?',
            ];
        },
        openChat() { this.$refs.dialog.showModal(); },
        closeChat() { this.$refs.dialog.close(); },
        returnFocus() { this.$refs.launcher.focus({ preventScroll: true }); },
        get canSend() { return this.draft.trim().length > 0 && !this.busy; },
        send() {
            if (!this.canSend) { return; }
            const question = this.draft;
            this.draft = '';
            return this.ask(question);
        },
        reply(text, link = null, remember = true, sources = []) {
            const last = this.messages.at(-1);
            if (remember && last?.user) {
                const excerpt = text.replace('+62 812-4690-7164', 'nomor kontak SAMSAT Manyar').slice(0, 700);
                this.history = [...this.history, { question: last.text, answer: excerpt }].slice(-2);
            }
            this.messages.push({ text, link, sources, user: false });
            this.$nextTick(() => {
                const area = this.scrollArea;
                const last = area.querySelector('[role="log"]').lastElementChild;
                if (last) { area.scrollTop += last.getBoundingClientRect().top - area.getBoundingClientRect().top - 12; }
            });
        },
        choose(services, topic) {
            this.context = { pending: topic };
            if (!services.length) {
                this.reply('Panduan layanan belum tersedia. Silakan konfirmasi ke petugas.', officer);
                return;
            }
            this.choices = services.map(service => service.name);
            this.reply('Layanan mana yang Anda maksud? Pilih dari daftar panduan di bawah. Jika layanan Anda belum tercantum, silakan konfirmasi ke petugas.', officer);
        },
        async ask(question) {
            if (this.busy || !question.trim()) { return; }
            this.choices = [];
            this.showEstimate = false;
            const normalized = question.normalize('NFKC').replace(/\p{Cf}/gu, '');
            if (privateData.some(pattern => pattern.test(normalized))) {
                this.reply('Silakan tulis ulang pertanyaan tanpa data pribadi seperti NIK, pelat, rangka, OTP, atau data pembayaran.', null, false);
                return;
            }
            this.messages.push({ text: question, user: true, link: null, sources: [] });
            const { topic, service, services, answer } = interpret(question, this.catalog, this.context);
            this.context = {};
            if (topic === 'choose') { this.choose(services, null); return; }
            if (['documents', 'steps', 'guide', 'faq'].includes(topic)) {
                if (!service) { this.choose(this.catalog, topic); return; }
                this.busy = true;
                try {
                    const data = await publicData(service.api);
                    const link = { label: 'Lihat panduan ' + data.nama, url: service.page };
                    this.context = { service };
                    if (topic === 'faq') {
                        this.reply(data.nama + '\n' + answer, link);
                    } else if (topic === 'guide') {
                        const missing = 'Belum tercantum. Silakan konfirmasi ke petugas.';
                        this.reply(data.nama + '\n\nDokumen yang perlu disiapkan\n' + (serviceLines(data, 'documents').join('\n') || missing)
                            + '\n\nUrutan layanan\n' + (serviceLines(data, 'steps').join('\n') || missing), link);
                    } else {
                        const lines = serviceLines(data, topic);
                        const heading = topic === 'steps' ? 'Urutan layanan' : 'Dokumen untuk';
                        if (!lines.length) {
                            this.reply(heading + ' ' + data.nama + ' belum tercantum di panduan. Silakan konfirmasi ke petugas.', officer);
                        } else {
                            this.reply(heading + ' ' + data.nama + '\n' + lines.join('\n'), link);
                            this.choices = [topic === 'steps' ? 'Apa saja dokumennya?' : 'Bagaimana alurnya?'];
                        }
                    }
                } catch {
                    this.reply('Panduan layanan ini belum dapat dimuat. Coba lagi atau konfirmasi ke petugas.', officer);
                } finally {
                    this.busy = false;
                }
                return;
            }
            switch (topic) {
                case 'hours':
                    this.reply('Kantor induk SAMSAT Manyar melayani Senin–Sabtu mulai pukul 08.00 WIB. Jam tutup yang tercantum di beranda dan panduan layanan berbeda. Untuk jam tutup, hari libur, atau jadwal gerai lain, silakan konfirmasi ke petugas sebelum berangkat.', officer);
                    break;
                case 'location':
                    this.reply('Kantor induk SAMSAT Manyar berada di Jl. Manyar Kertoarjo No. 1, Surabaya Timur. Untuk lokasi gerai atau titik layanan lainnya, silakan hubungi petugas.',
                        { label: 'Alamat dan kontak resmi SAMSAT Manyar', url: 'https://samsatsurabayatimur.dipendajatim.go.id/profil-upt-ppd-surabaya-timur/' });
                    break;
                case 'contact':
                    this.reply('Anda dapat menghubungi petugas SAMSAT Manyar di +62 812-4690-7164.', officer);
                    break;
                case 'tax':
                    this.showEstimate = true;
                    this.reply('Untuk memperkirakan PKB dan opsen tahunan di Kota Surabaya, pilih tipe dan tanggal bayar di bawah. Simulasi ini untuk kepemilikan pertama tanpa tunggakan. Untuk DPP resmi, kepemilikan berikutnya, atau tunggakan, gunakan kalkulator lengkap.',
                        { label: 'Buka kalkulator lengkap', url: this.estimateUrl });
                    break;
                default:
                    await this.askGemini(question, service);
            }
        },
        async askGemini(question, service) {
            this.busy = true;
            try {
                const response = await fetch(this.chatUrl, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ question, history: this.history, service: service?.slug }),
                    signal: AbortSignal.timeout(25000),
                });
                if (response.status === 422) {
                    const result = await response.json();
                    if (result.error?.code === 'PRIVATE_DATA') {
                        this.history = [];
                        this.messages.pop();
                        this.reply(result.error.message, null, false);
                        return;
                    }
                }
                if (!response.ok) { throw new Error('AI tidak tersedia'); }
                const { data } = await response.json();
                this.reply(data.text, data.link, true, data.sources);
            } catch {
                this.reply(unavailable, officer, false);
            } finally {
                this.busy = false;
            }
        },
        async estimate() {
            if (this.busy || !this.vehicle || !this.paymentDate) { return; }
            this.busy = true;
            try {
                const result = await publicData(this.calculateUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ mode: 'tahunan', kendaraan: this.vehicle, tanggal_bayar: this.paymentDate }),
                });
                this.showEstimate = false;
                this.reply('Estimasi ' + result.kendaraan + ' untuk ' + result.tanggal_bayar + '\nPKB ' + rupiah.format(result.pokok)
                    + '\nOpsen ' + rupiah.format(result.opsen) + '\nTotal estimasi ' + rupiah.format(result.total)
                    + '\n\n' + result.catatan + ' Konfirmasikan nominal akhir kepada petugas.',
                    { label: 'Lihat kalkulator dan sumber perhitungan', url: this.estimateUrl });
            } catch {
                this.reply('Estimasi belum tersedia untuk pilihan ini. Periksa tanggal dan tipe kendaraan atau buka kalkulator lengkap.',
                    { label: 'Buka kalkulator lengkap', url: this.estimateUrl });
            } finally {
                this.busy = false;
            }
        },
    };
}
