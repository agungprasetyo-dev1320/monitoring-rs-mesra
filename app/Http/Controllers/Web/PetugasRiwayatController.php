<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LaporanPekerjaan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PetugasRiwayatController extends Controller
{
    /**
     * Riwayat laporan pekerjaan milik petugas yang login.
     * Mendukung filter status, pencarian area, dan filter tanggal tugas.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = auth()->user();

        $filterStatus = $request->input('status', '');
        $filterArea = $request->input('area', '');
        $filterTanggal = $request->input('tanggal', '');

        $query = LaporanPekerjaan::where('id_petugas', $user->id)
            ->with(['foto', 'penugasan.area', 'verifikasi.supervisor'])
            ->orderByDesc('waktu_lapor');

        if ($filterStatus !== '') {
            $query->where('status_laporan', $filterStatus);
        }

        if ($filterArea !== '') {
            $query->whereHas('penugasan.area', function ($q) use ($filterArea): void {
                $q->where('nama_area', 'like', '%'.$filterArea.'%');
            });
        }

        if ($filterTanggal !== '') {
            $query->whereHas('penugasan', function ($q) use ($filterTanggal): void {
                $q->whereDate('tanggal_tugas', $filterTanggal);
            });
        }

        $laporans = $query->paginate(10)->withQueryString();

        return view('web.petugas.riwayat.index', [
            'laporans' => $laporans,
            'filterStatus' => $filterStatus,
            'filterArea' => $filterArea,
            'filterTanggal' => $filterTanggal,
            'pageTitle' => 'Riwayat Laporan',
        ]);
    }
}
