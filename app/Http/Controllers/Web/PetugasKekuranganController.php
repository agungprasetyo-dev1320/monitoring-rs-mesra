<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LaporanKekurangan;
use App\Models\User;
use App\Services\LaporanKekuranganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PetugasKekuranganController extends Controller
{
    public function __construct(private LaporanKekuranganService $laporanKekuranganService) {}

    /**
     * Daftar laporan kekurangan milik petugas yang login.
     */
    public function index(): View
    {
        /** @var User $user */
        $user = auth()->user();

        $laporans = LaporanKekurangan::where('id_petugas', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('web.petugas.kekurangan.index', [
            'laporans' => $laporans,
            'pageTitle' => 'Laporan Kekurangan',
        ]);
    }

    /**
     * Formulir buat laporan kekurangan baru.
     */
    public function create(): View
    {
        return view('web.petugas.kekurangan.create', [
            'pageTitle' => 'Buat Laporan Kekurangan',
        ]);
    }

    /**
     * Simpan laporan kekurangan baru.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();

        $validated = $request->validate([
            'nama_item' => ['required', 'string', 'max:255'],
            'jumlah_dibutuhkan' => ['required', 'integer', 'min:1', 'max:9999'],
            'satuan' => ['required', 'string', 'max:50'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'array', 'max:3'],
            'foto.*' => ['file', 'mimes:jpeg,png,webp', 'max:5120'],
        ]);

        $files = $request->hasFile('foto') ? $request->file('foto') : [];

        try {
            $this->laporanKekuranganService->store($user, $validated, $files);

            return redirect()->back()->with('flash_success', 'Laporan kekurangan berhasil disimpan.');
        } catch (ValidationException $e) {
            $pesanError = collect($e->errors())->flatten()->first() ?? 'Gagal menyimpan laporan.';

            return redirect()->back()->with('flash_error', $pesanError);
        }
    }

    /**
     * Hapus laporan kekurangan (hanya status baru).
     */
    public function destroy(LaporanKekurangan $laporan): RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();

        if ($laporan->id_petugas !== $user->id) {
            abort(403);
        }

        try {
            $this->laporanKekuranganService->destroy($user, $laporan);

            return redirect()->route('petugas.kekurangan.index')
                ->with('flash_success', 'Laporan kekurangan berhasil dihapus.');
        } catch (ValidationException $e) {
            $pesanError = collect($e->errors())->flatten()->first() ?? 'Gagal menghapus laporan.';

            return redirect()->route('petugas.kekurangan.index')
                ->with('flash_error', $pesanError);
        }
    }
}
