<?php

use App\Models\Layanan;
use Database\Seeders\LayananSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (Layanan::doesntExist()) {
            (new LayananSeeder)->run();
        }
    }

    public function down(): void
    {
        // Pengelola bisa mengubah layanan ini setelah rilis.
    }
};
