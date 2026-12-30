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

        $statusColors = [
            'menunggu' => 'bg-yellow-100 text-yellow-700',
            'minta_revisi' => 'bg-orange-100 text-orange-700',
            'disetujui' => 'bg-green-100 text-green-700',
            'ditolak' => 'bg-red-100 text-red-700',
        ];

        $statusLabels = [
            'menunggu' => 'Menunggu',
            'minta_revisi' => 'Minta Revisi',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
        ];

        $laporanData = $laporans->map(function ($l) use ($statusColors, $statusLabels): array {
            return [
                'id' => $l->id,
                'area' => $l->penugasan?->area?->nama_area ?? '-',
                'tanggal' => $l->penugasan?->tanggal_tugas?->format('d/m/Y') ?? '-',
                'waktu_lapor' => $l->waktu_lapor?->format('d/m/Y H:i') ?? '-',
                'catatan' => $l->catatan_pekerjaan ?? null,
                'status' => $l->status_laporan,
                'status_label' => $statusLabels[$l->status_laporan] ?? ucfirst($l->status_laporan),
                'status_color' => $statusColors[$l->status_laporan] ?? 'bg-gray-100 text-gray-600',
                'fotos' => $l->foto->map(fn ($f) => $f->url)->values()->toArray(),
                'verifikasi' => $l->verifikasi ? [
                    'catatan' => $l->verifikasi->catatan_verifikasi,
                    'supervisor' => $l->verifikasi->supervisor?->nama_lengkap ?? '-',
                    'waktu' => $l->verifikasi->waktu_verifikasi?->format('d/m/Y H:i') ?? '-',
                ] : null,
                'url_tugas' => $l->id_penugasan
                    ? route('petugas.tugas.show', $l->id_penugasan)
                    : null,
            ];
        })->keyBy('id');

        return view('web.petugas.riwayat.index', [
            'laporans' => $laporans,
            'laporanData' => $laporanData,
            'statusColors' => $statusColors,
            'statusLabels' => $statusLabels,
            'filterStatus' => $filterStatus,
            'filterArea' => $filterArea,
            'filterTanggal' => $filterTanggal,
            'pageTitle' => 'Riwayat Laporan',
        ]);
    }
}
