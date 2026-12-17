<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\LaporanAreaKotor;
use App\Models\User;
use App\Services\LaporanAreaKotorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MonitoringSupervisorController extends Controller
{
    public function __construct(private LaporanAreaKotorService $laporanAreaKotorService) {}

    public function areaKotorIndex(): View
    {
        $laporans = LaporanAreaKotor::with(['area', 'pelapor:id,nama_lengkap', 'petugasDitugaskan:id,nama_lengkap'])
            ->orderByDesc('waktu_lapor')
            ->get();

        $petugasList = User::where('peran', 'petugas')->where('status_aktif', true)
            ->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']);

        return view('web.supervisor.area-kotor.index', [
            'laporans' => $laporans,
            'petugasList' => $petugasList,
            'pageTitle' => 'Monitoring Area Kotor',
        ]);
    }

    public function areaKotorCreate(): View
    {
        $areas = Area::where('status_aktif', true)->orderBy('nama_area')->get();
        $petugasList = User::where('peran', 'petugas')->where('status_aktif', true)
            ->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']);

        return view('web.supervisor.area-kotor.create', [
            'areas' => $areas,
            'petugasList' => $petugasList,
            'pageTitle' => 'Laporkan Area Kotor',
        ]);
    }

    public function areaKotorStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_area' => ['required', 'integer', 'exists:areas,id'],
            'deskripsi_kondisi' => ['required', 'string', 'min:10', 'max:500'],
            'prioritas' => ['required', 'in:rendah,normal,tinggi,darurat'],
            'foto' => ['required', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
            'id_petugas_ditugaskan' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        /** @var User $user */
        $user = auth()->user();

        try {
            $this->laporanAreaKotorService->store($user, $validated, $request->file('foto'));

            return redirect()->route('supervisor.areakotor.index')
                ->with('flash_success', 'Laporan area kotor berhasil dibuat.');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }
    }

    public function assign(Request $request, LaporanAreaKotor $laporan): RedirectResponse
    {
        $validated = $request->validate([
            'id_petugas_ditugaskan' => ['required', 'integer', 'exists:users,id'],
        ]);

        try {
            $this->laporanAreaKotorService->assignPetugas($laporan, $validated['id_petugas_ditugaskan']);

            return redirect()->back()->with('flash_success', 'Petugas berhasil ditugaskan.');
        } catch (ValidationException $e) {
            $pesanError = collect($e->errors())->flatten()->first() ?? 'Gagal menugaskan petugas.';

            return redirect()->back()->with('flash_error', $pesanError);
        }
    }

    public function updateStatusAreaKotor(Request $request, LaporanAreaKotor $laporan): RedirectResponse
    {
        $validated = $request->validate([
            'status_tindak_lanjut' => ['required', 'in:baru,diproses,selesai'],
        ]);

        try {
            $this->laporanAreaKotorService->updateStatus($laporan, $validated['status_tindak_lanjut']);

            return redirect()->back()->with('flash_success', 'Status laporan berhasil diperbarui.');
        } catch (ValidationException $e) {
            $pesanError = collect($e->errors())->flatten()->first() ?? 'Gagal memperbarui status.';

            return redirect()->back()->with('flash_error', $pesanError);
        }
    }
}
