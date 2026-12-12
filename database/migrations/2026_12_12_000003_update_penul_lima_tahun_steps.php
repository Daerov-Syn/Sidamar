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
        $steps = array_column($catalog, 'langkah', 'slug')['perpanjangan-5-tahunan'];

        DB::transaction(function () use ($steps): void {
            $service = Layanan::where('slug', 'perpanjangan-5-tahunan')->lockForUpdate()->first();
            if ($service === null || $service->langkah()->get(['urutan', 'teks', 'kode_loket', 'keterangan'])->toArray() === $steps) {
                return;
            }

            $service->langkah()->delete();
            $service->langkah()->createMany($steps);
        }, attempts: 3);

        Cache::forget(Layanan::CACHE_RINGKASAN_BERANDA);
    }

    public function down(): void
    {
        // Pengelola dapat mengubah tahapan layanan setelah pembaruan ini.
    }
};
