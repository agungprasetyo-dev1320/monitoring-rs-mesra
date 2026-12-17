<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LaporanPekerjaan;
use App\Models\User;
use Illuminate\View\View;

class PetugasRiwayatController extends Controller
{
    /**
     * Riwayat laporan pekerjaan milik petugas yang login.
     */
    public function index(): View
    {
        /** @var User $user */
        $user = auth()->user();

        $laporans = LaporanPekerjaan::where('id_petugas', $user->id)
            ->with(['foto', 'penugasan.area', 'verifikasi'])
            ->orderByDesc('waktu_lapor')
            ->get();

        return view('web.petugas.riwayat.index', [
            'laporans' => $laporans,
            'pageTitle' => 'Riwayat Laporan',
        ]);
    }
}
