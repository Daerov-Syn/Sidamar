<?php

namespace App\Services;

class KalkulasiService
{
    /** Lampiran Permendagri 11/2026, halaman PDF 28 dan 56. */
    public const KENDARAAN = [
        'avanza-13-e-mt' => ['nama' => 'Toyota Avanza 1.3 E M/T', 'njkb' => 185_000_000, 'bobot_permil' => 1050],
        'avanza-13-e-at' => ['nama' => 'Toyota Avanza 1.3 E A/T', 'njkb' => 196_000_000, 'bobot_permil' => 1050],
        'avanza-13-e-std-mt' => ['nama' => 'Toyota Avanza 1.3 E STD M/T', 'njkb' => 174_000_000, 'bobot_permil' => 1050],
        'avanza-13-e-std-at' => ['nama' => 'Toyota Avanza 1.3 E STD A/T', 'njkb' => 182_000_000, 'bobot_permil' => 1050],
        'honda-cb500xact' => ['nama' => 'Honda CB500XACT 2IN M/T', 'njkb' => 111_800_000, 'bobot_permil' => 1000],
    ];

    public const KATEGORI = [
        'pertama' => ['nama' => 'Pribadi pertama / kendaraan bertarif dasar', 'permil' => 12],
        'kedua' => ['nama' => 'Pribadi progresif kedua', 'permil' => 17],
        'ketiga' => ['nama' => 'Pribadi progresif ketiga', 'permil' => 22],
        'keempat' => ['nama' => 'Pribadi progresif keempat', 'permil' => 27],
        'kelima' => ['nama' => 'Pribadi progresif kelima atau lebih', 'permil' => 32],
        'khusus' => ['nama' => 'Penggunaan khusus yang memenuhi tarif 0,5%', 'permil' => 5],
    ];

    public const KELOMPOK = [
        'umum' => 'Umum',
        'buruh' => 'Buruh pemilik sepeda motor roda dua',
        'p3ke_dtsen' => 'Pemilik roda dua yang terdaftar di P3KE atau DTSEN',
        'ojol' => 'Sepeda motor roda dua untuk ojek online',
        'roda_tiga' => 'Sepeda motor roda tiga',
    ];

    public const MULAI = '2026-10-01';
    public const AKHIR_PROGRAM = '2026-11-30';
    public const AKHIR = '2026-12-31';

    /**
     * @param array{mode: string, tanggal_bayar: string, kendaraan?: string, kategori_tarif?: string,
     *     dasar_pengenaan?: int|string, kelompok?: string, tahun_tunggakan?: int|string, pokok_ketetapan?: int|string} $input
     * @return array<string, int|float|string|bool|null>
     */
    public function hitung(array $input): array
    {
        $programAktif = $input['tanggal_bayar'] >= self::MULAI && $input['tanggal_bayar'] <= self::AKHIR_PROGRAM;

        if ($input['mode'] === 'tunggakan') {
            $pokok = (int) $input['pokok_ketetapan'];
            $persen = 0;
            if ($programAktif && (int) $input['tahun_tunggakan'] <= 2025) {
                $persen = match ($input['kelompok']) {
                    'ojol' => 100,
                    'p3ke_dtsen', 'roda_tiga' => $pokok <= 500_000 ? 100 : 0,
                    'buruh' => $pokok <= 500_000 ? 20 : 0,
                    default => 0,
                };
            }
            $potongan = (int) round($pokok * $persen / 100);

            return [
                'mode' => 'tunggakan', 'tanggal_bayar' => $input['tanggal_bayar'],
                'pokok' => $pokok, 'potongan' => $potongan, 'persen_potongan' => $persen,
                'total' => $pokok - $potongan, 'opsen' => null, 'denda' => $programAktif ? 0 : null,
                'promo' => $programAktif ? 'Pembebasan pajak daerah tahap II' : null,
                'ditemukan' => true,
                'catatan' => 'Sisa pokok PKB untuk satu tahun ketetapan. Opsen, SWDKLLJ, biaya administrasi dan sanksi di luar program dihitung terpisah.',
            ];
        }

        $referensi = self::KENDARAAN[$input['kendaraan']] ?? null;
        $kategori = $referensi ? 'pertama' : $input['kategori_tarif'];
        $dasarAwal = $referensi ? intdiv($referensi['njkb'] * $referensi['bobot_permil'], 1000) : null;
        $dasarEfektif = $referensi ? (int) round($dasarAwal * 753 / 1000) : (int) $input['dasar_pengenaan'];
        $tarif = self::KATEGORI[$kategori]['permil'];
        $bebasProgresif = $programAktif && $tarif > 12;
        if ($bebasProgresif) {
            $tarif = 12;
        }

        // Pembulatan ke kelipatan Rp500 dilakukan per komponen.
        $pokok = intdiv($dasarEfektif * $tarif + 499_999, 500_000) * 500;
        $opsen = intdiv($pokok * 66 + 49_999, 50_000) * 500;

        return [
            'mode' => 'tahunan', 'tanggal_bayar' => $input['tanggal_bayar'],
            'kendaraan' => $referensi['nama'] ?? 'DPP resmi dari pengguna',
            'njkb' => $referensi['njkb'] ?? null, 'bobot' => $referensi ? $referensi['bobot_permil'] / 1000 : null,
            'dasar_awal' => $dasarAwal, 'pengurangan_dasar' => $referensi ? $dasarAwal - $dasarEfektif : 0,
            'dasar_pengenaan' => $dasarEfektif, 'tarif_persen' => $tarif / 10,
            'pokok' => $pokok, 'opsen' => $opsen, 'denda' => 0, 'potongan' => 0,
            'total' => $pokok + $opsen, 'promo' => $bebasProgresif ? 'Pembebasan PKB progresif tahap II' : null,
            'ditemukan' => true,
            'catatan' => 'Estimasi PKB dan opsen tahunan Surabaya untuk pembayaran tanpa tunggakan. SWDKLLJ dan biaya administrasi dihitung terpisah.',
        ];
    }
}
