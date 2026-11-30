<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\KalkulasiRequest;
use App\Services\KalkulasiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KalkulasiController extends Controller
{
    public function index(Request $request): View
    {
        $metode = $request->query('metode');
        if (! in_array($metode, ['manual', 'tunggakan'], true)) {
            $metode = 'referensi';
        }

        return view('public.estimasi', ['metode' => $metode, 'hasil' => null, 'input' => []]);
    }

    public function hitung(KalkulasiRequest $request, KalkulasiService $kalkulasi): View
    {
        $input = $request->validated();
        $metode = $input['mode'] === 'tunggakan' ? 'tunggakan' : 'referensi';
        if (($input['kendaraan'] ?? null) === 'manual') {
            $metode = 'manual';
        }

        return view('public.estimasi', ['metode' => $metode, 'hasil' => $kalkulasi->hitung($input), 'input' => $input]);
    }
}
