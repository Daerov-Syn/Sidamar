<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateMasukanStatusRequest;
use App\Models\Masukan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MasukanController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $query  = Masukan::latest();

        if ($status && in_array($status, ['Baru', 'Ditinjau', 'Selesai'])) {
            $query->where('status', $status);
        }

        $masukan = $query->paginate(20)->withQueryString();

        $counts = [
            'semua'    => Masukan::count(),
            'Baru'     => Masukan::where('status', 'Baru')->count(),
            'Ditinjau' => Masukan::where('status', 'Ditinjau')->count(),
            'Selesai'  => Masukan::where('status', 'Selesai')->count(),
        ];

        return view('admin.masukan.index', compact('masukan', 'counts', 'status'));
    }

    public function updatePublikasi(Request $request, Masukan $masukan): RedirectResponse
    {
        $data = $request->validate([
            'terpublikasi' => ['required', 'boolean'],
            'tampilkan_nama' => ['sometimes', 'boolean'],
        ]);
        $masukan->terpublikasi = (bool) $data['terpublikasi'];
        $masukan->tampilkan_nama = $masukan->terpublikasi && filled($masukan->nama) && ($data['tampilkan_nama'] ?? false);
        $masukan->save();

        return back()->with('success', $masukan->terpublikasi ? 'Komentar ditampilkan di portal publik.' : 'Komentar disembunyikan dari portal publik.');
    }

    public function updateStatus(UpdateMasukanStatusRequest $request, Masukan $masukan)
    {
        $masukan->update(['status' => $request->validated('status')]);

        return back()->with('success', 'Status masukan berhasil diperbarui.');
    }
}
