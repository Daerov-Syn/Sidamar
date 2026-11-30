<?php

use Database\Seeders\JenisKendaraanSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(fn () => (new JenisKendaraanSeeder)->run());
    }

    public function down(): void
    {
        // Tarif yang sudah dikelola dapat merujuk ke jenis kendaraan ini.
    }
};
