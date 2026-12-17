<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function index(Request $request): View
    {
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);
        $petugasId = $request->input('petugas');

        $query = Penugasan::with(['petugas:id,nama_lengkap', 'area:id,nama_area'])
            ->whereMonth('tanggal_tugas', $bulan)
            ->whereYear('tanggal_tugas', $tahun);

        if ($petugasId) {
            $query->where('id_petugas', $petugasId);
        }

        $penugasans = $query->orderBy('tanggal_tugas')->orderBy('jam_mulai_rencana')->get();

        $petugasList = User::where('peran', 'petugas')->where('status_aktif', true)
            ->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']);

        return view('web.supervisor.jadwal.index', [
            'penugasans' => $penugasans,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'petugasList' => $petugasList,
            'petugasId' => $petugasId,
            'pageTitle' => 'Penjadwalan Bulanan',
        ]);
    }
}
