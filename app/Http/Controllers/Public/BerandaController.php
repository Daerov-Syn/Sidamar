<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Layanan;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(): View
    {
        $layanan = Cache::remember(Layanan::CACHE_RINGKASAN_BERANDA, now()->addMinutes(5), fn (): array => Layanan::terpublikasi()
            ->select(['slug', 'nama', 'deskripsi'])
            ->withCount(['berkas', 'langkah'])
            ->orderBy('id')
            ->get()
            ->toArray());

        return view('public.beranda', ['layanan' => collect($layanan)]);
    }
}
