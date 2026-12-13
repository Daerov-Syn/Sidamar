@props(['layanan'])
@php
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
     class="md:col-span-5 flex justify-end pr-4 sm:pr-8 lg:pr-12">
    <button type="button" class="sidamar-launcher" x-ref="launcher" x-on:click="openChat"
            aria-haspopup="dialog" aria-controls="sidamar-dialog" aria-label="Tanya SiDamar, buka percakapan">
        <span class="sidamar-mascot" aria-hidden="true">
            <img src="{{ asset('images/hero-mascot-transparent.png') }}" width="400" height="290" alt="" class="block h-auto w-full">
            <svg class="sidamar-mascot-details" viewBox="0 0 400 290" fill="none">
                <g class="sidamar-eyelids">
                    <g fill="#ffcfb4">
                        <path d="M169.5 82.5Q168 77 172 72L179 72Q184 74 188.7 73Q192 79 190.5 87Q188 93 181 92Q173 91 169.5 82.5Z"/>
                        <path d="M212.4 76Q220 65.8 230 70.5Q234 71.5 236 74L237 81Q235 90 227 92Q215 94 213 84Z"/>
                    </g>
                    <path d="M171 81Q180 88 188.5 80.7M214 80.5Q224.5 88 234.5 79" stroke="#30221f" stroke-width="1.9" stroke-linecap="round"/>
                </g>
            </svg>
            <span class="sidamar-lantern-glow"></span>
        </span>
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
        <header class="grid shrink-0 grid-cols-[auto_1fr_auto] items-center gap-3 bg-[#0b4da2] px-4 py-4 text-white sm:px-6 sm:py-5">
            <span class="grid size-12 place-items-center rounded-xl border border-amber-200/50 bg-white/10 text-amber-200">
                <svg aria-hidden="true" class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
                    <path d="m10 2 2.1 5.9L18 10l-5.9 2.1L10 18l-2.1-5.9L2 10l5.9-2.1L10 2Zm8.5 12 1.2 3.3 3.3 1.2-3.3 1.2-1.2 3.3-1.2-3.3-3.3-1.2 3.3-1.2Z"/>
                </svg>
            </span>
            <div class="flex-1">
                <h2 id="sidamar-chat-title" class="text-xl font-extrabold">SiDamar AI</h2>
                <p class="text-sm text-blue-100">Asisten umum &amp; pemandu SAMSAT Manyar</p>
            </div>
            <button type="button" x-on:click="closeChat" autofocus aria-label="Tutup percakapan"
                    class="grid size-11 place-items-center rounded-full hover:bg-white/15">
                <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/>
                </svg>
            </button>
            <p class="col-span-full rounded-lg border border-white/25 bg-white/10 px-3 py-2 text-sm leading-relaxed">
                Tanpa login · Tanpa NIK. Jangan masukkan nomor KTP, nomor polisi, nomor rangka atau mesin, maupun data pribadi lainnya.
            </p>
        </header>
        <div x-ref="scrollArea" class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-4 sm:p-5">
            <p class="sidamar-bubble">Halo! Ada yang bisa saya bantu?</p>
            <div x-show="!messages.length" class="mt-5">
                <h3 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-500">Pertanyaan cepat</h3>
                <div class="flex flex-wrap gap-2">
                    <template x-for="question in examples" :key="question">
                        <button type="button" class="sidamar-choice" x-text="question" x-on:click="ask(question)"></button>
                    </template>
                </div>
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
            <p role="status" class="mt-2 text-sm text-slate-600" x-text="busy ? 'Menyiapkan jawaban…' : ''"></p>
        </div>
        <form x-on:submit.prevent="send" class="shrink-0 border-t border-slate-200 p-4 sm:p-5">
            <div class="flex items-center gap-2">
                <label for="sidamar-question" class="sr-only">Pertanyaan Anda</label>
                <input id="sidamar-question" type="text" x-model="draft" maxlength="400" autocomplete="off" required
                       class="input-field min-w-0 flex-1 rounded-xl py-3 text-base!" placeholder="Tulis pertanyaan Anda…">
                <button type="submit" aria-label="Kirim pertanyaan" :disabled="!canSend"
                        class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-[#0b4da2] px-4 py-3 font-bold text-white disabled:opacity-50">
                    <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linejoin="round" d="m21 3-7 18-3.5-7.5L3 10z"/><path d="M10.5 13.5 21 3"/>
                    </svg>
                    Kirim
                </button>
            </div>
            <p class="mt-2 px-1 text-center text-xs leading-relaxed text-slate-600">Jawaban AI dapat keliru. Gemini memproses pertanyaan dan konteks singkat. Kata kunci topik umum dicari di Wikipedia dan Google Berita.</p>
        </form>
    </dialog>
</div>
