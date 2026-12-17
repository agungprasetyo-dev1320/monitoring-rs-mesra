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

class PetugasAreaKotorController extends Controller
{
    public function __construct(private LaporanAreaKotorService $laporanAreaKotorService) {}

    /**
     * Daftar laporan area kotor yang dibuat sendiri atau ditugaskan kepada petugas yang login.
     */
    public function index(): View
    {
        /** @var User $user */
        $user = auth()->user();

        $laporans = LaporanAreaKotor::with('area')
            ->where(function ($query) use ($user): void {
                $query->where('id_pelapor', $user->id)
                    ->orWhere('id_petugas_ditugaskan', $user->id);
            })
            ->orderByDesc('waktu_lapor')
            ->get();

        return view('web.petugas.area-kotor.index', [
            'laporans' => $laporans,
            'pageTitle' => 'Laporan Area Kotor',
        ]);
    }

    /**
     * Form buat laporan area kotor baru.
     */
    public function create(): View
    {
        $areas = Area::where('status_aktif', true)->orderBy('nama_area')->get();

        return view('web.petugas.area-kotor.create', [
            'areas' => $areas,
            'pageTitle' => 'Buat Laporan Area Kotor',
        ]);
    }

    /**
     * Simpan laporan area kotor baru.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();

        $validated = $request->validate([
            'id_area' => ['required', 'integer', 'exists:areas,id'],
            'deskripsi_kondisi' => ['required', 'string', 'min:10', 'max:500'],
            'prioritas' => ['required', 'in:rendah,normal,tinggi,darurat'],
            'foto' => ['required', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
        ]);

        try {
            $this->laporanAreaKotorService->store($user, $validated, $request->file('foto'));

            return redirect()->route('petugas.areakotor.index')
                ->with('flash_success', 'Laporan area kotor berhasil dibuat.');
        } catch (ValidationException $e) {
            return redirect()->back()
                ->withErrors($e->errors())
                ->withInput();
        }
    }

    /**
     * Unggah foto bersih untuk laporan yang ditugaskan kepada petugas yang login.
     */
    public function bersih(Request $request, LaporanAreaKotor $laporan): RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();

        $request->validate([
            'foto_bersih' => ['required', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
        ]);

        try {
            $this->laporanAreaKotorService->kirimFotoBersih($user, $laporan, $request->file('foto_bersih'));

            return redirect()->back()
                ->with('flash_success', 'Foto bersih berhasil diunggah. Laporan ditandai selesai.');
        } catch (ValidationException $e) {
            $pesanError = collect($e->errors())->flatten()->first() ?? 'Gagal mengunggah foto bersih.';

            return redirect()->back()->with('flash_error', $pesanError);
        }
    }
}
