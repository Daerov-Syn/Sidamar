<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('masukan', function (Blueprint $table): void {
            $table->boolean('tampilkan_nama')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('masukan', function (Blueprint $table): void {
            $table->dropColumn('tampilkan_nama');
        });
    }
};
