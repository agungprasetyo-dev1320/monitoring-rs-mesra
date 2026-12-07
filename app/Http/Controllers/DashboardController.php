<?php

namespace App\Http\Controllers;

use App\Models\LaporanAreaKotor;
use App\Models\Penugasan;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function penugasanHariIni(): JsonResponse
    {
        $today = now()->toDateString();

        $counts = Penugasan::select('status_penugasan', DB::raw('count(*) as total'))
            ->whereDate('tanggal_tugas', $today)
            ->groupBy('status_penugasan')
            ->pluck('total', 'status_penugasan')
            ->toArray();

        return response()->json([
            'data' => [
                'tanggal' => $today,
                'dijadwalkan' => $counts['dijadwalkan'] ?? 0,
                'dikerjakan' => $counts['dikerjakan'] ?? 0,
                'selesai' => $counts['selesai'] ?? 0,
                'total' => array_sum($counts),
            ],
        ]);
    }

    public function laporanAreaKotor(): JsonResponse
    {
        $counts = LaporanAreaKotor::select('status_tindak_lanjut', DB::raw('count(*) as total'))
            ->groupBy('status_tindak_lanjut')
            ->pluck('total', 'status_tindak_lanjut')
            ->toArray();

        return response()->json([
            'data' => [
                'baru' => $counts['baru'] ?? 0,
                'diproses' => $counts['diproses'] ?? 0,
                'selesai' => $counts['selesai'] ?? 0,
                'total' => array_sum($counts),
            ],
        ]);
    }
}
