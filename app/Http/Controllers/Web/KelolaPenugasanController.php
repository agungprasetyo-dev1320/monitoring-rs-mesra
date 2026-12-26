<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Penugasan;
use App\Models\User;
use App\Services\PenugasanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KelolaPenugasanController extends Controller
{
    public function __construct(private PenugasanService $penugasanService) {}

    public function index(Request $request): View
    {
        $tab = $request->input('tab', 'hari_ini');

        $filterHariIni = $request->only(['status', 'id_petugas', 'q']);
        $filterRiwayat = $request->only(['status', 'id_petugas', 'q']);

        if ($tab === 'riwayat') {
            $penugasans = $this->penugasanService->indexRiwayat($filterRiwayat);
        } else {
            $tab = 'hari_ini';
            $penugasans = $this->penugasanService->indexHariIni($filterHariIni);
        }

        $petugasList = User::where('peran', 'petugas')
            ->where('status_aktif', true)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap']);

        $areas = Area::where('status_aktif', true)
            ->orderBy('nama_area')
            ->get(['id', 'nama_area', 'kode_area']);

        return view('web.supervisor.penugasan.index', [
            'penugasans' => $penugasans,
            'tab' => $tab,
            'filterHariIni' => $filterHariIni,
            'filterRiwayat' => $filterRiwayat,
            'petugasList' => $petugasList,
            'areas' => $areas,
            'pageTitle' => 'Kelola Penugasan',
            'hariIniLabel' => now('Asia/Jakarta')->translatedFormat('d/m/Y'),
            'now' => now('Asia/Jakarta'),
        ]);
    }

    /**
     * Form buat penugasan — dipakai oleh halaman Penjadwalan Bulanan.
     */
    public function create(): View
    {
        $petugasList = User::where('peran', 'petugas')
            ->where('status_aktif', true)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap']);

        $areas = Area::where('status_aktif', true)
            ->orderBy('nama_area')
            ->get(['id', 'nama_area', 'kode_area']);

        return view('web.supervisor.penugasan.create', [
            'petugasList' => $petugasList,
            'areas' => $areas,
            'pageTitle' => 'Buat Penugasan',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_petugas' => ['required', 'integer', 'exists:users,id'],
            'id_area' => ['required', 'integer', 'exists:areas,id'],
            'tanggal_tugas' => ['required', 'date'],
            'jam_mulai_rencana' => ['required', 'date_format:H:i'],
            'jam_selesai_rencana' => ['required', 'date_format:H:i', 'after:jam_mulai_rencana'],
            'instruksi' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['id_pembuat'] = auth()->id();

        try {
            $this->penugasanService->store($validated);

            return redirect()->route('supervisor.penugasan.index')
                ->with('flash_success', 'Penugasan berhasil dibuat.');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }
    }

    public function show(Penugasan $penugasan): View
    {
        $penugasan->load([
            'petugas:id,nama_lengkap',
            'area',
            'laporanPekerjaan.foto',
            'laporanPekerjaan.verifikasi.supervisor',
        ]);

        $statusEfektif = $this->penugasanService->statusEfektif($penugasan);

        return view('web.supervisor.penugasan.show', [
            'penugasan' => $penugasan,
            'statusEfektif' => $statusEfektif,
            'pageTitle' => 'Detail Penugasan',
        ]);
    }

    public function update(Request $request, Penugasan $penugasan): RedirectResponse
    {
        $validated = $request->validate([
            'jam_mulai_rencana' => ['required', 'date_format:H:i'],
            'jam_selesai_rencana' => ['required', 'date_format:H:i', 'after:jam_mulai_rencana'],
        ]);

        try {
            $this->penugasanService->update($penugasan, $validated);

            return redirect()->back()->with('flash_success', 'Jam penugasan berhasil diperbarui.');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }
    }

    public function destroy(Penugasan $penugasan): RedirectResponse
    {
        try {
            $this->penugasanService->destroy($penugasan);

            return redirect()->route('supervisor.penugasan.index')
                ->with('flash_success', 'Penugasan berhasil dihapus.');
        } catch (ValidationException $e) {
            $pesanError = collect($e->errors())->flatten()->first() ?? 'Gagal menghapus penugasan.';

            return redirect()->back()->with('flash_error', $pesanError);
        }
    }
}
