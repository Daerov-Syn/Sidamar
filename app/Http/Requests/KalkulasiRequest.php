<?php

namespace App\Http\Requests;

use App\Services\KalkulasiService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KalkulasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'mode' => ['required', Rule::in(['tahunan', 'tunggakan'])],
            'tanggal_bayar' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.KalkulasiService::MULAI, 'before_or_equal:'.KalkulasiService::AKHIR],
            'kendaraan' => ['exclude_unless:mode,tahunan', 'required', Rule::in([...array_keys(KalkulasiService::KENDARAAN), 'manual'])],
            'dasar_pengenaan' => ['exclude_unless:kendaraan,manual', 'required', 'integer', 'between:1,1000000000000'],
            'kategori_tarif' => ['prohibited_unless:kendaraan,manual', 'required_if:kendaraan,manual', Rule::in(array_keys(KalkulasiService::KATEGORI))],
            'tahun' => ['sometimes', 'integer', 'in:2026'],
            'kelompok' => ['exclude_unless:mode,tunggakan', 'required', Rule::in(array_keys(KalkulasiService::KELOMPOK))],
            'pokok_ketetapan' => ['exclude_unless:mode,tunggakan', 'required', 'integer', 'between:1,1000000000000'],
            'tahun_tunggakan' => ['exclude_unless:mode,tunggakan', 'required', 'integer', 'between:1900,2026'],
            'bulan_telat' => ['sometimes', 'integer', 'in:0'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'mode.required' => 'Pilih estimasi tahunan atau tunggakan. Jenis kendaraan dan tahun saja belum menentukan PKB.',
            'tanggal_bayar.*' => 'Masukkan tanggal pembayaran antara 1 Oktober dan 31 Desember 2026.',
            'kendaraan.*' => 'Pilih tipe kendaraan referensi atau gunakan DPP resmi.',
            'kategori_tarif.*' => 'Pilih kategori tarif sesuai ketetapan kendaraan.',
            'tahun.*' => 'Referensi tipe tersedia untuk tahun pembuatan 2026. Untuk tahun lain gunakan DPP efektif tahun pajak 2026 pada mode manual.',
            'dasar_pengenaan.*' => 'Masukkan DPP resmi dalam rupiah bulat, antara 1 dan 1 triliun.',
            'kelompok.*' => 'Pilih kelompok wajib pajak yang sesuai.',
            'pokok_ketetapan.*' => 'Masukkan pokok PKB untuk satu tahun dalam rupiah bulat, antara 1 dan 1 triliun.',
            'tahun_tunggakan.*' => 'Masukkan tahun tunggakan antara 1900 dan 2026.',
            'bulan_telat.*' => 'Gunakan mode tunggakan dan isi pokok pada ketetapan tahun tersebut.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->is('api/*')) {
            throw new ValidationException($validator, response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Data tidak valid.',
                    'details' => $validator->errors(),
                ],
            ], 422));
        }

        parent::failedValidation($validator);
    }
}
