<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LaporanPekerjaan;
use App\Models\Penugasan;
use App\Models\User;
use App\Services\LaporanPekerjaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PetugasLaporanPekerjaanController extends Controller
{
    public function __construct(private LaporanPekerjaanService $laporanPekerjaanService) {}

    /**
     * Simpan laporan pekerjaan baru beserta foto dokumentasi.
     *
     * Validasi: foto wajib, mime jpeg/png/webp, max 5120 KB, penugasan harus `dikerjakan`.
     * Redirect ke `petugas.tugas.show` + flash sukses / balik + withErrors.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_penugasan' => 'required|integer|exists:penugasan,id',
            'catatan_pekerjaan' => 'nullable|string|max:1000',
            'foto' => 'required|array|min:1',
            'foto.*' => 'required|file|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        $penugasan = Penugasan::findOrFail($validated['id_penugasan']);

        /** @var User $user */
        $user = auth()->user();

        try {
            $this->laporanPekerjaanService->store(
                $user,
                $penugasan,
                $validated,
                $request->file('foto'),
            );

            return redirect()
                ->route('petugas.tugas.show', $penugasan)
                ->with('flash_success', 'Laporan pekerjaan berhasil dikirim.');
        } catch (ValidationException $e) {
            return redirect()
                ->back()
                ->withErrors($e->errors())
                ->withInput();
        }
    }

    /**
     * Perbarui catatan dan/atau foto laporan pekerjaan yang masih `menunggu`.
     *
     * Redirect balik + flash sukses, atau balik + withErrors bila gagal.
     */
    public function update(Request $request, LaporanPekerjaan $laporan): RedirectResponse
    {
        $request->validate([
            'catatan_pekerjaan' => 'nullable|string|max:1000',
            'foto_baru' => 'nullable|array',
            'foto_baru.*' => 'file|mimes:jpeg,jpg,png,webp|max:5120',
            'hapus_foto_ids' => 'nullable|array',
            'hapus_foto_ids.*' => 'integer',
        ]);

        $laporan->load('foto');

        /** @var User $user */
        $user = auth()->user();

        try {
            $this->laporanPekerjaanService->update(
                $user,
                $laporan,
                $request->only('catatan_pekerjaan'),
                $request->hasFile('foto_baru') ? $request->file('foto_baru') : [],
                $request->input('hapus_foto_ids', []),
            );

            return redirect()
                ->back()
                ->with('flash_success', 'Laporan pekerjaan berhasil diperbarui.');
        } catch (ValidationException $e) {
            return redirect()
                ->back()
                ->withErrors($e->errors())
                ->withInput();
        }
    }

    /**
     * Hapus laporan pekerjaan yang masih berstatus `menunggu`.
     *
     * Redirect ke `petugas.tugas.index` + flash sukses, atau balik + flash error bila gagal.
     */
    public function destroy(LaporanPekerjaan $laporan): RedirectResponse
    {
        $laporan->load('foto');

        /** @var User $user */
        $user = auth()->user();

        try {
            $this->laporanPekerjaanService->destroy($user, $laporan);

            return redirect()
                ->route('petugas.tugas.index')
                ->with('flash_success', 'Laporan pekerjaan berhasil dihapus.');
        } catch (ValidationException $e) {
            $pesanError = collect($e->errors())->flatten()->first() ?? 'Gagal menghapus laporan.';

            return redirect()
                ->back()
                ->with('flash_error', $pesanError);
        }
    }
}
