@extends('layouts.public')

@section('title', 'Estimasi Pajak Kendaraan | SiDamar')

@section('content')
@php
    use App\Services\KalkulasiService;
    $nilai = static function (string $key, string $default = '') use ($input): string {
        $value = old($key, $input[$key] ?? $default);
        return is_scalar($value) ? (string) $value : '';
    };
    $rupiah = static fn (int $amount): string => 'Rp'.number_format($amount, 0, ',', '.');
    $tanggalHariIni = now('Asia/Jakarta')->toDateString();
    $tanggalAwal = $tanggalHariIni >= KalkulasiService::MULAI && $tanggalHariIni <= KalkulasiService::AKHIR ? $tanggalHariIni : '';
    $metodePilihan = ['referensi' => 'Tipe kendaraan', 'manual' => 'DPP resmi', 'tunggakan' => 'Tunggakan'];
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 sm:py-12">
    <a href="{{ route('beranda') }}" class="text-sm font-semibold text-[#0B4DA2]">&larr; Beranda</a>
    <h1 class="mt-4 text-3xl sm:text-4xl font-extrabold tracking-tight text-[#0F2851]">Estimasi pajak kendaraan</h1>
    <p class="mt-2 text-gray-600">Hitung PKB dan opsen untuk kendaraan terdaftar di Kota Surabaya, atau periksa keringanan atas satu tahun tunggakan.</p>
    <div class="grid gap-5 mt-7 lg:grid-cols-5 items-start">
        <section class="card lg:col-span-3">
            <h2 class="text-lg font-bold text-[#0F2851]">Dasar perhitungan</h2>
            <nav class="mt-4 flex flex-wrap gap-2" aria-label="Metode estimasi">
                @foreach($metodePilihan as $kode => $label)
                    <a href="{{ route('estimasi.index', ['metode' => $kode]) }}" @if($metode === $kode) aria-current="page" @endif
                       class="rounded-lg px-3 py-2 text-sm font-semibold {{ $metode === $kode ? 'bg-[#0B4DA2] text-white' : 'bg-slate-100 text-slate-700 hover:bg-blue-100' }}">{{ $label }}</a>
                @endforeach
            </nav>
            @if($errors->any())
                <div role="alert" class="mt-5 rounded-lg bg-red-50 text-red-800 p-3 text-sm">
                    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <form method="POST" action="{{ route('estimasi.hitung', ['metode' => $metode]) }}#hasil" class="mt-5 space-y-5">
                @csrf
                <input type="hidden" name="mode" value="{{ $metode === 'tunggakan' ? 'tunggakan' : 'tahunan' }}">
                @if($metode === 'referensi')
                    <div>
                        <label for="kendaraan" class="block text-sm font-bold mb-2">Tipe kendaraan produksi 2026</label>
                        <select class="input-field" id="kendaraan" name="kendaraan" required>
                            <option value="">Pilih tipe sesuai dokumen kendaraan</option>
                            @foreach(KalkulasiService::KENDARAAN as $kode => $tipe)
                                <option value="{{ $kode }}" @selected($nilai('kendaraan') === $kode)>{{ $tipe['nama'] }}</option>
                            @endforeach
                        </select>
                        <p class="mt-2 text-sm text-gray-600">Simulasi pribadi kepemilikan pertama dengan keringanan dasar pengenaan 24,7%. Untuk tipe lain, tahun lain, atau kepemilikan berikutnya, pilih <a href="{{ route('estimasi.index', ['metode'=>'manual']) }}" class="underline text-[#0B4DA2]">DPP resmi</a>.</p>
                    </div>
                @elseif($metode === 'manual')
                    <input type="hidden" name="kendaraan" value="manual">
                    <div>
                        <label for="dasar_pengenaan" class="block text-sm font-bold mb-2">Dasar pengenaan PKB efektif (Rp)</label>
                        <input class="input-field" id="dasar_pengenaan" type="number" name="dasar_pengenaan" min="1" max="1000000000000" step="1" value="{{ $nilai('dasar_pengenaan') }}" required>
                        <p class="mt-2 text-sm text-gray-600">Gunakan DPP resmi tahun pajak 2026 setelah bobot dan keringanan dasar yang berlaku. Harga beli, NJKB mentah, dan nominal PKB di STNK adalah angka yang berbeda.</p>
                    </div>
                    <div>
                        <label for="kategori_tarif" class="block text-sm font-bold mb-2">Kategori sesuai ketetapan</label>
                        <select class="input-field" id="kategori_tarif" name="kategori_tarif" required>
                            <option value="">Pilih kategori tarif</option>
                            @foreach(KalkulasiService::KATEGORI as $kode => $kategori)
                                <option value="{{ $kode }}" @selected($nilai('kategori_tarif') === $kode)>{{ $kategori['nama'] }}</option>
                            @endforeach
                        </select>
                        <p class="mt-2 text-sm text-gray-600">Progresif berlaku untuk kendaraan pribadi roda empat serta roda dua atau tiga mulai 250 cc. Kendaraan listrik dan objek yang dikecualikan memerlukan penetapan tersendiri.</p>
                    </div>
                @else
                    <div>
                        <label for="tahun_tunggakan" class="block text-sm font-bold mb-2">Tahun pajak yang tertunggak</label>
                        <input class="input-field" type="number" id="tahun_tunggakan" name="tahun_tunggakan" min="1900" max="2026" value="{{ $nilai('tahun_tunggakan') }}" required>
                    </div>
                    <div>
                        <label for="pokok_ketetapan" class="block text-sm font-bold mb-2">Pokok PKB pada ketetapan tahun tersebut (Rp)</label>
                        <input class="input-field" type="number" id="pokok_ketetapan" name="pokok_ketetapan" min="1" max="1000000000000" value="{{ $nilai('pokok_ketetapan') }}" required>
                        <p class="mt-2 text-sm text-gray-600">Gunakan pokok satu tahun setelah penyesuaian progresif yang berlaku. Pisahkan opsen, denda, dan SWDKLLJ.</p>
                    </div>
                    <div>
                        <label for="kelompok" class="block text-sm font-bold mb-2">Kelompok yang syaratnya Anda penuhi</label>
                        <select class="input-field" id="kelompok" name="kelompok" required>
                            @foreach(KalkulasiService::KELOMPOK as $kode => $label)
                                <option value="{{ $kode }}" @selected($nilai('kelompok') === $kode)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label for="tanggal_bayar" class="block text-sm font-bold mb-2">Tanggal pembayaran</label>
                    <input class="input-field" type="date" id="tanggal_bayar" name="tanggal_bayar" min="{{ KalkulasiService::MULAI }}" max="{{ KalkulasiService::AKHIR }}" value="{{ $nilai('tanggal_bayar', $tanggalAwal) }}" required>
                    <p class="text-sm text-gray-600 mt-2">Periode simulasi 1 Oktober–31 Desember 2026. Program pembebasan tahap II berlaku hingga 30 November 2026.</p>
                </div>
                <button type="submit" class="btn-primary w-full sm:w-auto">Hitung estimasi</button>
            </form>
        </section>

        <section id="hasil" aria-live="polite" class="card lg:col-span-2 border-t-4 border-[#0B4DA2] scroll-mt-5">
            <h2 class="text-lg font-bold text-[#0F2851]">Hasil estimasi</h2>
            @if($hasil)
                <p class="mt-4 text-sm text-gray-600">{{ $metode === 'tunggakan' ? 'Sisa pokok PKB satu tahun' : 'Jumlah PKB dan opsen' }}</p>
                <p class="text-3xl font-extrabold text-[#0B4DA2] mt-1">{{ $rupiah($hasil['total']) }}</p>
                <dl class="mt-5 divide-y divide-slate-100 text-sm">
                    @php
                        $rincian = [];
                        if ($hasil['mode'] === 'tahunan') {
                            if ($hasil['njkb'] !== null) {
                                $rincian['NJKB'] = $rupiah($hasil['njkb']);
                                $rincian['Bobot kendaraan'] = number_format($hasil['bobot'], 3, ',', '.');
                                $rincian['DPP sebelum keringanan'] = $rupiah($hasil['dasar_awal']);
                                $rincian['Pengurangan DPP (24,7%)'] = $rupiah($hasil['pengurangan_dasar']);
                            }
                            $rincian['DPP efektif'] = $rupiah($hasil['dasar_pengenaan']);
                            $rincian['PKB ('.number_format($hasil['tarif_persen'], 1, ',', '.').'%)'] = $rupiah($hasil['pokok']);
                            $rincian['Opsen Surabaya (66% dari PKB)'] = $rupiah($hasil['opsen']);
                        } else {
                            $rincian['Pokok pada ketetapan'] = $rupiah($hasil['pokok']);
                            $rincian['Pengurangan pokok ('.$hasil['persen_potongan'].'%)'] = $rupiah($hasil['potongan']);
                            $rincian['Sanksi keterlambatan PKB'] = $hasil['denda'] === null ? 'Di luar estimasi' : $rupiah($hasil['denda']);
                        }
                    @endphp
                    @foreach($rincian as $label => $jumlah)
                        <div class="py-2 flex justify-between gap-3"><dt>{{ $label }}</dt><dd class="text-right font-semibold">{{ $jumlah }}</dd></div>
                    @endforeach
                </dl>
                @if($hasil['promo'])<p class="mt-3 text-sm font-semibold text-[#0B4DA2]">{{ $hasil['promo'] }}</p>@endif
                <p class="mt-4 text-sm text-gray-600">{{ $hasil['catatan'] }}</p>
            @else
                <p class="mt-3 text-sm leading-relaxed text-gray-600">Isi formulir untuk melihat rincian {{ $metode === 'tunggakan' ? 'pokok, potongan, dan sisa tunggakan' : 'dasar pengenaan, PKB, dan opsen Surabaya' }}.</p>
            @endif
            <a href="https://new.dipendajatim.go.id/p/info-pkb" class="inline-block mt-4 text-sm text-[#0B4DA2] underline">Cek nominal resmi di Bapenda Jatim</a>
        </section>
    </div>
    <details class="mt-5 rounded-xl bg-white border border-slate-200 p-4 text-sm">
        <summary class="cursor-pointer font-bold text-[#0F2851]">Dasar perhitungan dan sumber resmi</summary>
        <div class="mt-3 space-y-2 text-slate-700">
            <p>PKB dihitung dari DPP efektif dikalikan tarif. Opsen Surabaya sebesar 66% dari pokok PKB. Kalkulator membulatkan masing-masing komponen ke atas ke kelipatan Rp500.</p>
            <ul class="list-disc pl-5 space-y-1 text-[#0B4DA2] underline">
                <li><a href="https://samsatwamena.id/download.php?id=7">Lampiran Permendagri 11/2026, halaman PDF 28 dan 56</a></li>
                <li><a href="https://www.lembagatembakaujember.disperindag.jatimprov.go.id/wp-content/uploads/2024/01/PERDA-JATIM-NO.-8-2023-PAJAK-DAERAH-DAN-RETRIBUSI-DAERAH.pdf">Perda Jawa Timur 8/2023, tarif PKB</a></li>
                <li><a href="https://jdih.surabaya.go.id/uploads/peraturan/2023perda3578007.pdf">Perda Surabaya 7/2023, opsen PKB</a></li>
                <li><a href="https://files.jdih.jatimprov.go.id/jdih-prod/uploads/topics/2025pg00350012.pdf">Pergub Jawa Timur 12/2025, pembulatan PKB dan opsen</a></li>
                <li><a href="https://bapenda.jombangkab.go.id/web/infografis-detail?post=NTg3OjI5OTZhMjJiMmVlZTFmMDA">Keringanan dasar PKB kepemilikan pertama tahun 2026</a></li>
                <li><a href="https://samsatsurabayatimur.dipendajatim.go.id/2026/10/01/pembebasan-pajak-daerah-2026-01-oktober-2026-30-november-2026/">Samsat Manyar, syarat pembebasan tahap II</a></li>
            </ul>
        </div>
    </details>
</div>
@endsection
