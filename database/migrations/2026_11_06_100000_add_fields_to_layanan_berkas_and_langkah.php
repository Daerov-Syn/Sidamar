<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::whenTableDoesntHaveColumn('layanan_berkas', 'fotokopi', function (Blueprint $table): void {
            $table->string('fotokopi', 100)->nullable();
        });
        Schema::whenTableDoesntHaveColumn('layanan_berkas', 'wajib_asli', function (Blueprint $table): void {
            $table->boolean('wajib_asli')->default(true);
        });
        Schema::whenTableDoesntHaveColumn('layanan_berkas', 'keterangan', function (Blueprint $table): void {
            $table->string('keterangan', 255)->nullable();
        });

        Schema::whenTableDoesntHaveColumn('layanan_langkah', 'kode_loket', function (Blueprint $table): void {
            $table->string('kode_loket', 50)->nullable();
        });
        Schema::whenTableDoesntHaveColumn('layanan_langkah', 'keterangan', function (Blueprint $table): void {
            $table->text('keterangan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('layanan_berkas', function (Blueprint $table) {
            $table->dropColumn(['fotokopi', 'wajib_asli', 'keterangan']);
        });

        Schema::table('layanan_langkah', function (Blueprint $table) {
            $table->dropColumn(['kode_loket', 'keterangan']);
        });
    }
};

