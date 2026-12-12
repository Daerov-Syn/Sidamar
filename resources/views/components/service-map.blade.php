@props(['layanan'])

@php
    $mapData = [
        'nama' => $layanan->nama,
        'langkah' => $layanan->langkah->values(),
        'berkas' => $layanan->berkas->values(),
    ];
@endphp

<div x-data="serviceMap" data-service="{{ json_encode($mapData) }}" data-plan-url="{{ asset('denah-samsat.html') }}"
     x-on:open-service-map.window="openFromEvent($event)">
    <dialog x-ref="dialog" class="service-map-dialog" aria-labelledby="service-map-title"
            x-on:close="cleanup()" x-on:click="closeFromBackdrop($event)">
        <header class="service-map-header">
            <div>
                <p class="service-map-eyebrow">PANDUAN KUNJUNGAN</p>
                <h2 id="service-map-title">Alur Layanan di Denah</h2>
                <p>Pilih nomor pada denah atau daftar tahap untuk melihat petunjuk layanan.</p>
            </div>
            <button type="button" class="service-map-close" x-on:click="closeMap()" aria-label="Tutup denah" autofocus>×</button>
        </header>

        <div class="service-map-layout">
            <nav class="service-map-step-list" aria-label="Daftar lengkap langkah layanan">
                <h3>Urutan layanan</h3>
                <p>Mulai dari langkah 1. Pilih tahap untuk melihat rinciannya.</p>
                <ol x-ref="steps">
                    <template x-for="(step, index) in steps" :key="index">
                        <li>
                            <button type="button" :data-step="index" x-on:click="selectStep(index)"
                                    :aria-current="activeIndex === index ? 'step' : null"
                                    :class="{ 'is-active': activeIndex === index }">
                                <span class="service-map-number" x-text="index + 1"></span>
                                <span>
                                    <strong x-text="step.teks"></strong>
                                    <small x-show="step.keterangan" x-text="step.keterangan"></small>
                                    <small x-show="step.kode_loket" x-text="step.kode_loket"></small>
                                    <small x-show="locationPending(index)">Lokasi belum tercatat</small>
                                </span>
                            </button>
                        </li>
                    </template>
                </ol>
            </nav>

            <div class="service-map-main">
                <div class="service-map-heading">
                    <h3 aria-live="polite" aria-atomic="true">
                        <span x-text="service.nama"></span> · Langkah <span x-text="activeIndex + 1"></span> dari <span x-text="steps.length"></span>
                    </h3>
                    <span class="service-map-mode" x-text="mode"></span>
                </div>

                <figure class="service-map-guide">
                    <figcaption class="service-map-current" aria-live="polite" aria-atomic="true">
                        <div class="service-map-current-title">
                            <span class="service-map-number" x-text="activeIndex + 1"></span>
                            <h4 x-text="currentStep.teks"></h4>
                            <span class="service-map-code" x-show="currentStep.kode_loket" x-text="currentStep.kode_loket"></span>
                        </div>
                        <p class="service-map-activity" x-show="currentStep.keterangan" x-text="currentStep.keterangan"></p>
                        <p class="service-map-location" x-show="route.length"
                           x-text="currentLocation.mapped ? 'Lokasi pada denah · ' + currentLocation.name : 'Lokasi belum tercatat'"></p>
                        <p class="service-map-next" x-text="nextStep ? 'Tahap berikutnya · ' + nextStep.teks : 'Tahap terakhir layanan ini.'"></p>
                    </figcaption>
                    <div class="service-map-stage" :aria-busy="loading">
                        <div class="service-map-canvas" x-ref="canvas"></div>
                        <div class="service-map-pins" x-ref="pins">
                            <template x-for="location in locations" :key="location.key">
                                <div class="service-map-pin" data-map-pin :class="{ 'is-active': currentLocation.key === location.key }">
                                    <span class="service-map-pin-name" x-text="location.pinLabel"></span>
                                    <div class="service-map-pin-buttons">
                                        <template x-for="index in location.steps" :key="index">
                                            <button type="button" x-on:click="selectStep(index)"
                                                    :aria-label="'Langkah ' + (index + 1) + ', ' + steps[index].teks"
                                                    :aria-pressed="activeIndex === index"
                                                    :class="{ 'is-active': activeIndex === index }" x-text="index + 1"></button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <div class="service-map-tools" role="group" aria-label="Kontrol tampilan denah">
                            <button type="button" x-on:click="zoom(1.3)" aria-label="Perbesar denah">+</button>
                            <button type="button" x-on:click="zoom(1 / 1.3)" aria-label="Perkecil denah">−</button>
                            <button type="button" x-on:click="overview()">Lihat Seluruh Rute</button>
                        </div>
                        <p class="service-map-loading" x-show="loading">Memuat denah…</p>
                    </div>
                </figure>

                <div class="service-map-caption">
                    <p><strong>Ilustrasi alur layanan</strong> · Nomor pada penanda mengikuti urutan langkah layanan.</p>
                    <p x-show="mode === '3D'">Geser untuk rotasi terbatas. Cubit atau gunakan tombol + dan − untuk zoom.</p>
                    <p x-show="status" x-text="status" role="status"></p>
                    <details x-show="places.length" class="service-map-area-key">
                        <summary>Nama area pada denah</summary>
                        <ul>
                            <template x-for="place in places" :key="place.id">
                                <li x-text="place.name"></li>
                            </template>
                        </ul>
                    </details>
                </div>

                <details class="service-map-documents">
                    <summary>Berkas yang perlu disiapkan untuk <span x-text="service.nama"></span> (<span x-text="service.berkas.length"></span>)</summary>
                    <p>Persyaratan umum layanan. Rincian berkas per tahap belum tersedia.</p>
                    <ul>
                        <template x-for="(document, index) in service.berkas" :key="index">
                            <li>
                                <strong x-text="document.teks"></strong>
                                <span x-show="document.wajib_asli" class="service-map-document-badge">Asli</span>
                                <span x-show="document.fotokopi" x-text="document.fotokopi" class="service-map-document-badge"></span>
                                <small x-show="document.keterangan" x-text="document.keterangan"></small>
                            </li>
                        </template>
                    </ul>
                    <p x-show="!service.berkas.length">Belum ada persyaratan berkas yang tercatat.</p>
                </details>

                <div class="service-map-navigation">
                    <button type="button" x-on:click="selectStep(activeIndex - 1)" :disabled="activeIndex === 0">Sebelumnya</button>
                    <span x-text="(activeIndex + 1) + ' / ' + steps.length"></span>
                    <button type="button" x-on:click="selectStep(activeIndex + 1)" :disabled="activeIndex === steps.length - 1">Berikutnya</button>
                </div>
            </div>
        </div>
    </dialog>
</div>
