<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\KalkulasiRequest;
use App\Services\KalkulasiService;
use Illuminate\Http\JsonResponse;

class KalkulasiController extends Controller
{
    public function hitung(KalkulasiRequest $request, KalkulasiService $kalkulasi): JsonResponse
    {
        return response()->json(['data' => $kalkulasi->hitung($request->validated())]);
    }
}
