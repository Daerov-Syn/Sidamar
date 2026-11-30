<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KalkulasiTest extends TestCase
{
    public function test_portal_and_api_use_the_same_rounded_pkb_and_opsen(): void
    {
        $this->get('/estimasi-pajak')->assertOk()->assertSeeText('Hitung estimasi');
        $input = ['mode' => 'tahunan', 'kendaraan' => 'avanza-13-e-mt', 'tanggal_bayar' => '2026-11-25'];

        $this->postJson('/api/v1/kalkulasi', $input)->assertOk()->assertJsonPath('data.dasar_pengenaan', 146270250)
            ->assertJsonPath('data.pokok', 1755500)->assertJsonPath('data.opsen', 1159000)->assertJsonPath('data.total', 2914500);
        $this->post('/estimasi-pajak', $input)->assertOk()->assertSeeText('Rp2.914.500');
    }

    public function test_manual_basis_and_progressive_exemption_expiry(): void
    {
        $input = ['mode' => 'tahunan', 'kendaraan' => 'manual', 'kategori_tarif' => 'kelima', 'dasar_pengenaan' => 100000000];

        $this->postJson('/api/v1/kalkulasi', $input + ['tanggal_bayar' => '2026-11-30'])
            ->assertOk()->assertJsonPath('data.pokok', 1200000)->assertJsonPath('data.total', 1992000);
        $this->postJson('/api/v1/kalkulasi', $input + ['tanggal_bayar' => '2026-12-01'])
            ->assertOk()->assertJsonPath('data.pokok', 3200000)->assertJsonPath('data.total', 5312000);
    }

    public static function tunggakanCases(): array
    {
        return [
            ['2026-10-01', 2025, 'buruh', 500000, 400000],
            ['2026-11-30', 2025, 'buruh', 500001, 500001],
            ['2026-11-30', 2025, 'p3ke_dtsen', 500000, 0],
            ['2026-11-30', 2025, 'ojol', 750000, 0],
            ['2026-11-30', 2024, 'roda_tiga', 250000, 0],
            ['2026-11-30', 2026, 'buruh', 500000, 500000],
            ['2026-12-01', 2025, 'ojol', 500000, 500000],
        ];
    }

    #[DataProvider('tunggakanCases')]
    public function test_arrears_program_uses_the_payment_date_assessment_year_and_eligibility(
        string $date, int $year, string $group, int $principal, int $remaining,
    ): void {
        $this->postJson('/api/v1/kalkulasi', [
            'mode' => 'tunggakan', 'tanggal_bayar' => $date, 'tahun_tunggakan' => $year,
            'kelompok' => $group, 'pokok_ketetapan' => $principal,
        ])->assertOk()->assertJsonPath('data.total', $remaining)->assertJsonPath('data.opsen', null);
    }

    public function test_incomplete_or_unsupported_inputs_do_not_produce_an_amount(): void
    {
        $this->postJson('/api/v1/kalkulasi', ['jenis_id' => 1, 'tahun' => 2020])->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
        $this->postJson('/api/v1/kalkulasi', [
            'mode' => 'tahunan', 'tanggal_bayar' => '2027-01-01', 'kendaraan' => 'avanza-13-e-mt',
        ])->assertUnprocessable();
        $this->from('/estimasi-pajak?metode=manual')->post('/estimasi-pajak', [
            'mode' => 'tahunan', 'tanggal_bayar' => '2026-11-25', 'kendaraan' => 'manual',
        ])->assertRedirect('/estimasi-pajak?metode=manual')->assertSessionHasErrors(['dasar_pengenaan', 'kategori_tarif']);
    }
}
