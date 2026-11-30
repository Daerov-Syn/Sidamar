<?php

namespace Database\Seeders;

use App\Models\KategoriLayanan;
use App\Models\Layanan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LayananSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = json_decode(file_get_contents(__DIR__.'/layanan.json'), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($catalog): void {
            foreach ($catalog as $item) {
                if (Layanan::where('slug', $item['slug'])->exists()) {
                    continue;
                }

                $category = KategoriLayanan::firstOrCreate(
                    ['nama' => $item['kategori']['nama']],
                    ['warna' => $item['kategori']['warna']],
                );
                $service = $category->layanan()->create([
                    'slug' => $item['slug'],
                    'nama' => $item['nama'],
                    'deskripsi' => $item['deskripsi'],
                    'warna' => $item['warna'],
                    'terpublikasi' => true,
                ]);
                $service->berkas()->createMany($item['berkas']);
                $service->langkah()->createMany($item['langkah']);
            }
        }, attempts: 3);
    }
}
