<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('masukan', function (Blueprint $table): void {
            $table->boolean('terpublikasi')->default(false);
            $table->index(['terpublikasi', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('masukan', function (Blueprint $table): void {
            $table->dropIndex(['terpublikasi', 'id']);
            $table->dropColumn('terpublikasi');
        });
    }
};
