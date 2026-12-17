<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\RekapService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ManajemenController extends Controller
{
    public function __construct(private RekapService $rekapService) {}

    public function monitoring(Request $request): View
    {
        $filter = $request->only(['dari', 'sampai', 'status']);
        $data = $this->rekapService->monitoring($filter);

        return view('web.manajemen.monitoring.index', [
            'data' => $data,
            'filter' => $filter,
            'pageTitle' => 'Monitoring Kebersihan',
        ]);
    }

    public function statistik(Request $request): View
    {
        $filter = $request->only(['dari', 'sampai']);

        try {
            $data = $this->rekapService->statistikPetugas($filter);
        } catch (ValidationException $e) {
            $data = ['periode' => $filter, 'petugas' => collect()];

            return view('web.manajemen.statistik.index', [
                'data' => $data,
                'filter' => $filter,
                'pageTitle' => 'Statistik Petugas',
            ])->withErrors($e->errors());
        }

        return view('web.manajemen.statistik.index', [
            'data' => $data,
            'filter' => $filter,
            'pageTitle' => 'Statistik Petugas',
        ]);
    }

    public function rekap(Request $request): View
    {
        $filter = $request->only(['dari', 'sampai', 'id_petugas']);
        $petugasList = User::where('peran', 'petugas')->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap']);

        try {
            $ringkasan = $this->rekapService->ringkasan($filter);
            $perArea = $this->rekapService->perArea($filter);
            $riwayat = $this->rekapService->riwayat($filter);
        } catch (ValidationException $e) {
            return view('web.manajemen.rekap.index', [
                'ringkasan' => null,
                'perArea' => [],
                'riwayat' => null,
                'filter' => $filter,
                'petugasList' => $petugasList,
                'pageTitle' => 'Rekapitulasi',
            ])->withErrors($e->errors());
        }

        return view('web.manajemen.rekap.index', [
            'ringkasan' => $ringkasan,
            'perArea' => $perArea,
            'riwayat' => $riwayat,
            'filter' => $filter,
            'petugasList' => $petugasList,
            'pageTitle' => 'Rekapitulasi',
        ]);
    }
}
