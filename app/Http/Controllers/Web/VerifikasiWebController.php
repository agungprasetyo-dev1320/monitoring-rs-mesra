<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LaporanPekerjaan;
use App\Models\User;
use App\Services\VerifikasiService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VerifikasiWebController extends Controller
{
    public function __construct(private VerifikasiService $verifikasiService) {}

    public function index(): View
    {
        $laporans = $this->verifikasiService->index();

        // Hitung penanda terlambat secara turunan: waktu_lapor > jam_selesai_rencana pada tanggal_tugas
        $laporans->each(function (LaporanPekerjaan $laporan): void {
            $penugasan = $laporan->penugasan;
            if ($penugasan && $laporan->waktu_lapor) {
                $batasSesi = Carbon::parse(
                    $penugasan->tanggal_tugas->format('Y-m-d').' '.$penugasan->jam_selesai_rencana
                );
                $laporan->terlambat = $laporan->waktu_lapor->gt($batasSesi);
            } else {
                $laporan->terlambat = false;
            }
        });

        return view('web.supervisor.verifikasi.index', [
            'laporans' => $laporans,
            'pageTitle' => 'Verifikasi Laporan',
        ]);
    }

    public function store(Request $request, LaporanPekerjaan $laporan): RedirectResponse
    {
        $validated = $request->validate([
            'status_verifikasi' => ['required', 'in:disetujui,minta_revisi,ditolak'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = auth()->user();

        try {
            $this->verifikasiService->store($user, $laporan, $validated);

            return redirect()->back()->with('flash_success', 'Verifikasi berhasil disimpan.');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }
    }

    public function riwayat(Request $request): View
    {
        $filter = $request->only(['tanggal', 'bulan', 'tahun']);
        $laporans = $this->verifikasiService->riwayat($filter);

        return view('web.supervisor.verifikasi.riwayat', [
            'laporans' => $laporans,
            'filter' => $filter,
            'pageTitle' => 'Riwayat Verifikasi',
        ]);
    }
}
