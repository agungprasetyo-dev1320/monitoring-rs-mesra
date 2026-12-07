<?php

namespace App\Http\Controllers;

use App\Models\LaporanPekerjaan;
use App\Models\VerifikasiPekerjaan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerifikasiController extends Controller
{
    public function index(): JsonResponse
    {
        $laporan = LaporanPekerjaan::where('status_laporan', 'menunggu')
            ->with([
                'penugasan.area:id,nama_area',
                'petugas:id,nama_lengkap',
                'foto',
            ])
            ->orderBy('waktu_lapor')
            ->get();

        return response()->json(['data' => $laporan]);
    }

    /**
     * Riwayat laporan yang sudah diverifikasi — filter per tanggal/bulan/tahun.
     */
    public function riwayat(Request $request): JsonResponse
    {
        $request->validate([
            'tanggal' => 'nullable|date_format:Y-m-d',
            'bulan' => 'nullable|integer|between:1,12',
            'tahun' => 'nullable|integer|min:2020|max:2100',
        ]);

        $query = LaporanPekerjaan::whereIn('status_laporan', ['disetujui', 'minta_revisi', 'ditolak'])
            ->with([
                'penugasan.area:id,nama_area,lokasi',
                'petugas:id,nama_lengkap',
                'foto',
                'verifikasi.supervisor:id,nama_lengkap',
            ]);

        if ($request->filled('tanggal')) {
            $query->whereDate('waktu_lapor', $request->tanggal);
        } elseif ($request->filled('bulan') && $request->filled('tahun')) {
            $query->whereMonth('waktu_lapor', $request->bulan)
                ->whereYear('waktu_lapor', $request->tahun);
        } elseif ($request->filled('tahun')) {
            $query->whereYear('waktu_lapor', $request->tahun);
        } else {
            // Default: hari ini
            $query->whereDate('waktu_lapor', today());
        }

        $laporan = $query->orderBy('waktu_lapor', 'desc')->get();

        return response()->json(['data' => $laporan]);
    }

    public function store(Request $request, string $id_laporan): JsonResponse
    {
        $laporan = LaporanPekerjaan::findOrFail($id_laporan);

        // Cek laporan belum final
        if ($laporan->status_laporan === 'disetujui') {
            return response()->json([
                'message' => 'Laporan sudah final dan tidak dapat diverifikasi ulang.',
            ], 422);
        }

        $validated = $request->validate([
            'status_verifikasi' => 'required|in:disetujui,minta_revisi,ditolak',
            'catatan_verifikasi' => [
                'nullable',
                'string',
                'max:500',
                function ($attribute, $value, $fail) use ($request) {
                    if (in_array($request->status_verifikasi, ['minta_revisi', 'ditolak']) && empty($value)) {
                        $fail('Catatan wajib diisi saat meminta revisi atau menolak laporan.');
                    }
                },
            ],
        ]);

        DB::beginTransaction();
        try {
            $verifikasi = VerifikasiPekerjaan::create([
                'id_laporan' => $laporan->id,
                'id_supervisor' => $request->user()->id,
                'status_verifikasi' => $validated['status_verifikasi'],
                'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
                'waktu_verifikasi' => now(),
            ]);

            // Update status laporan
            $laporan->update(['status_laporan' => $validated['status_verifikasi']]);

            // Jika disetujui, update status penugasan
            if ($validated['status_verifikasi'] === 'disetujui') {
                $laporan->penugasan()->update(['status_penugasan' => 'selesai']);
            }

            DB::commit();

            $verifikasi->load(['laporan', 'supervisor:id,nama_lengkap']);

            return response()->json(['data' => $verifikasi]);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
