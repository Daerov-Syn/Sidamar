<?php

namespace Database\Seeders;

use App\Models\JenisKendaraan;
use Illuminate\Database\Seeder;

class JenisKendaraanSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'MOTOR' => 'Sepeda Motor',
            'MOBIL_PENUMPANG' => 'Mobil Penumpang',
            'PICKUP' => 'Mobil Beban (Pick Up)',
            'BUS' => 'Bus',
            'TRUK' => 'Truk',
        ];

        foreach ($data as $kode => $nama) {
            JenisKendaraan::firstOrCreate(['kode' => $kode], ['nama' => $nama]);
        }
    }
}
