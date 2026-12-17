<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilController extends Controller
{
    /**
     * Tampilkan halaman profil hanya-baca untuk pengguna yang sedang login.
     */
    public function show(Request $request): View
    {
        return view('web.profil', [
            'user' => $request->user(),
        ]);
    }
}
