@props(['layanan'])
@php
    use App\Services\KalkulasiService;

    $panduan = config('panduan_layanan');
    $catalog = $layanan->map(fn ($service) => [
        'name' => $service['nama'],
        'slug' => $service['slug'],
        'page' => route('layanan.show', $service['slug'], false),
        'api' => route('api.v1.layanan.show', $service['slug'], false),
        'faqs' => $panduan[$service['slug']]['faqs'] ?? [],
    ])->values();
@endphp

<div x-data="sidamarChat" data-catalog="{{ $catalog->toJson() }}"
     data-chat="{{ route('api.v1.chat', [], false) }}"
     data-estimate="{{ route('estimasi.index', [], false) }}" data-calculate="{{ route('api.v1.kalkulasi', [], false) }}"
     class="md:col-span-5 flex justify-end">
    <button type="button" class="sidamar-launcher" x-ref="launcher" x-on:click="openChat"
            aria-haspopup="dialog" aria-controls="sidamar-dialog" aria-label="Tanya SiDamar, buka percakapan">
        <img src="{{ asset('images/hero-mascot-transparent.png') }}" width="400" height="290" alt="" class="sidamar-mascot">
        <span class="sidamar-chat-label">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5">
                <path stroke-linejoin="round" d="M20 11.5a8 8 0 0 1-8 8H8l-5 2 1.5-5A8 8 0 1 1 20 11.5Z"/>
                <path stroke-linecap="round" d="M8 10h8m-8 4h5"/>
            </svg>
            Tanya SiDamar
        </span>
    </button>

    <dialog id="sidamar-dialog" class="sidamar-dialog" x-ref="dialog" aria-labelledby="sidamar-chat-title"
            x-on:close="returnFocus">
        <div class="flex shrink-0 items-center gap-3 bg-[#0b4da2] text-white px-4 py-3">
            <img src="{{ asset('images/hero-mascot-transparent.png') }}" width="48" height="48" alt=""
                 class="size-12 rounded-full bg-blue-100 object-cover object-top">
            <div class="flex-1">
                <h2 id="sidamar-chat-title" class="font-extrabold text-base">Tanya SiDamar</h2>
                <p class="text-xs text-blue-100">Panduan SAMSAT dan pencarian informasi umum</p>
            </div>
            <button type="button" x-on:click="closeChat" autofocus aria-label="Tutup percakapan"
                    class="grid size-11 place-items-center rounded-full hover:bg-white/15">
                <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/>
                </svg>
            </button>
        </div>
        <div x-ref="scrollArea" class="min-h-0 flex-1 overflow-y-auto overscroll-contain bg-[#f1f6fb] px-4 py-5">
            <p class="sidamar-bubble">Halo! Anda bisa bertanya tentang layanan SAMSAT atau mencari informasi tentang topik lain.</p>
            <div x-show="!messages.length" class="mt-3 grid gap-2" aria-label="Contoh pertanyaan">
                <template x-for="question in examples" :key="question">
                    <button type="button" class="sidamar-choice" x-text="question" x-on:click="ask(question)"></button>
                </template>
            </div>
            <div role="log" aria-label="Percakapan" aria-live="polite" aria-relevant="additions" class="space-y-3">
                <template x-for="(message, index) in messages" :key="index">
                    <div class="mt-3" :class="message.user ? 'text-right' : ''">
                        <span class="sr-only" x-text="message.user ? 'Anda' : 'SiDamar'"></span>
                        <div class="sidamar-bubble" :class="message.user ? 'sidamar-bubble-user' : ''">
                            <p class="whitespace-pre-line" x-text="message.text"></p>
                            <template x-if="message.link">
                                <a class="mt-2 inline-block font-bold text-[#0b4da2] underline underline-offset-2"
                                   :href="message.link.url" x-text="message.link.label"></a>
                            </template>
                            <template x-if="message.sources.length">
                                <div class="mt-3 text-xs">
                                    <strong>Hasil penelusuran</strong>
                                    <ol class="mt-1 list-decimal space-y-1 pl-5">
                                        <template x-for="source in message.sources" :key="source.url">
                                            <li><a :href="source.url" x-text="source.label" target="_blank" rel="noopener noreferrer"
                                                   class="font-semibold text-[#0b4da2] underline underline-offset-2"></a></li>
                                        </template>
                                    </ol>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
            <div x-show="choices.length" class="mt-3 flex flex-wrap gap-2" aria-label="Pilihan layanan">
                <template x-for="choice in choices" :key="choice">
                    <button type="button" class="sidamar-choice" x-text="choice" x-on:click="ask(choice)"></button>
                </template>
            </div>
            <form x-show="showEstimate" x-on:submit.prevent="estimate" class="sidamar-bubble mt-3 space-y-3">
                <label class="block font-semibold">Tipe produksi 2026, kepemilikan pertama
                    <select x-model="vehicle" required class="input-field mt-1">
                        <option value="">Pilih tipe kendaraan</option>
                        @foreach(KalkulasiService::KENDARAAN as $code => $type)
                            <option value="{{ $code }}">{{ $type['nama'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block font-semibold">Tanggal pembayaran
                    <input x-model="paymentDate" type="date" min="{{ KalkulasiService::MULAI }}" max="{{ KalkulasiService::AKHIR }}"
                           required class="input-field mt-1">
                </label>
                <p class="text-xs text-slate-600">Periode simulasi {{ date('d/m/Y', strtotime(KalkulasiService::MULAI)) }} – {{ date('d/m/Y', strtotime(KalkulasiService::AKHIR)) }}.</p>
                <button type="submit" class="btn-primary" :disabled="busy">Hitung estimasi</button>
            </form>
            <p role="status" class="mt-2 text-sm text-slate-600" x-text="busy ? 'Menyiapkan jawaban…' : ''"></p>
        </div>
        <form x-on:submit.prevent="send" class="shrink-0 bg-white border-t border-slate-200 p-3">
            <div class="flex items-center gap-2">
                <label for="sidamar-question" class="sr-only">Pertanyaan Anda</label>
                <input id="sidamar-question" type="text" x-model="draft" maxlength="400" autocomplete="off" required
                       class="input-field min-w-0 flex-1 text-base!" placeholder="Tulis pertanyaan Anda…">
                <button type="submit" aria-label="Kirim pertanyaan" :disabled="!canSend"
                        class="grid size-11 shrink-0 place-items-center rounded-xl bg-[#0b4da2] text-white disabled:bg-slate-400">
                    <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linejoin="round" d="m21 3-7 18-3.5-7.5L3 10z"/><path d="M10.5 13.5 21 3"/>
                    </svg>
                </button>
            </div>
            <p class="mt-2 px-1 text-[11px] text-slate-600">Gemini memproses pertanyaan dan konteks singkat. Kata kunci topik umum dicari di Wikipedia dan Google Berita. Simpan data pribadi Anda.</p>
        </form>
    </dialog>
</div>
