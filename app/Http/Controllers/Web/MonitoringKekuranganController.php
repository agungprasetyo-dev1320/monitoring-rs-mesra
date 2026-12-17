<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LaporanKekurangan;
use App\Services\LaporanKekuranganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MonitoringKekuranganController extends Controller
{
    public function __construct(private LaporanKekuranganService $laporanKekuranganService) {}

    public function index(Request $request): View
    {
        $query = LaporanKekurangan::with(['petugas:id,nama_lengkap', 'foto'])
            ->orderByDesc('waktu_lapor');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $laporans = $query->get();

        return view('web.supervisor.kekurangan.index', [
            'laporans' => $laporans,
            'filter' => $request->only(['status']),
            'pageTitle' => 'Monitoring Kekurangan',
        ]);
    }

    public function updateStatus(Request $request, LaporanKekurangan $laporan): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:baru,diproses,selesai'],
            'catatan_respons' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->laporanKekuranganService->updateStatus(
                $laporan,
                $validated['status'],
                $validated['catatan_respons'] ?? null
            );

            return redirect()->back()->with('flash_success', 'Status laporan kekurangan berhasil diperbarui.');
        } catch (ValidationException $e) {
            $pesanError = collect($e->errors())->flatten()->first() ?? 'Gagal memperbarui status.';

            return redirect()->back()->with('flash_error', $pesanError);
        }
    }
}
