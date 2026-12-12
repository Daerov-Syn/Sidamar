<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Layanan extends Model
{
    public const CACHE_RINGKASAN_BERANDA = 'layanan:ringkasan-beranda:v1';

    protected $table = 'layanan';

    protected $fillable = ['slug', 'nama', 'deskripsi', 'kategori_id', 'warna', 'terpublikasi'];

    protected function casts(): array
    {
        return [
            'terpublikasi' => 'boolean',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriLayanan::class, 'kategori_id');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(LayananBerkas::class, 'layanan_id')->orderBy('urutan');
    }

    public function langkah(): HasMany
    {
        return $this->hasMany(LayananLangkah::class, 'layanan_id')->orderBy('urutan');
    }

    public function scopeTerpublikasi($query)
    {
        return $query->where('terpublikasi', true);
    }

    /**
     * Ambil daftar ringkasan layanan terpublikasi yang di-cache untuk beranda dan navigasi.
     *
     * @return list<array{slug: string, nama: string, deskripsi: ?string, berkas_count: int, langkah_count: int}>
     */
    public static function ringkasanTerpublikasi(): array
    {
        return Cache::remember(self::CACHE_RINGKASAN_BERANDA, now()->addMinutes(5), fn (): array => self::terpublikasi()
            ->select(['slug', 'nama', 'deskripsi'])
            ->withCount(['berkas', 'langkah'])
            ->orderBy('id')
            ->get()
            ->toArray());
    }
}
