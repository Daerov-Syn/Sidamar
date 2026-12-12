<?php

use App\Models\Layanan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $catalog = json_decode(file_get_contents(database_path('seeders/layanan.json')), true, flags: JSON_THROW_ON_ERROR);
        $slugs = ['kendaraan-baru', 'stnk-duplikat', 'mutasi-keluar', 'mutasi-masuk', 'bbn-intern'];

        DB::transaction(function () use ($catalog, $slugs): void {
            $services = Layanan::whereIn('slug', $slugs)->lockForUpdate()->get()->keyBy('slug');

            foreach ($catalog as $item) {
                $service = $services->get($item['slug']);
                if ($service === null) {
                    continue;
                }

                $current = $service->langkah()->get(['urutan', 'teks', 'kode_loket', 'keterangan'])->toArray();
                if ($current === $item['langkah']) {
                    continue;
                }

                $service->langkah()->delete();
                $service->langkah()->createMany($item['langkah']);
            }
        }, attempts: 3);

        Cache::forget(Layanan::CACHE_RINGKASAN_BERANDA);
    }

    public function down(): void
    {
        // Pengelola dapat mengubah tahapan layanan setelah pembaruan ini.
    }
};
