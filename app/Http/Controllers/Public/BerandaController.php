<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Layanan;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(): View
    {
        return view('public.beranda', ['layanan' => collect(Layanan::ringkasanTerpublikasi())]);
    }
}
