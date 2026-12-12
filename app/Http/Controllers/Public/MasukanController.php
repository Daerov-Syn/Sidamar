<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMasukanRequest;
use App\Models\Masukan;
use Illuminate\View\View;

class MasukanController extends Controller
{
    public function create(): View
    {
        $komentar = Masukan::query()
            ->where('terpublikasi', true)
            ->orderByDesc('id')
            ->simplePaginate(10, ['id', 'nama', 'tampilkan_nama', 'isi', 'created_at'])
            ->fragment('komentar');

        return view('public.masukan', compact('komentar'));
    }

    public function store(StoreMasukanRequest $request)
    {
        Masukan::create($request->validated());

        // AJAX (fetch) request → return JSON
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Masukan berhasil dikirim.']);
        }

        // Fallback jika JavaScript tidak aktif
        return redirect()->route('masukan.create')->with('masukan_terkirim', true);
    }
}
