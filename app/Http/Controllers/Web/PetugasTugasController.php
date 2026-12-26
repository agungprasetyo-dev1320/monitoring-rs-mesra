<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Penugasan;
use App\Models\User;
use App\Services\PenugasanService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PetugasTugasController extends Controller
{
    public function __construct(private PenugasanService $penugasanService) {}

    /**
     * Daftar tugas milik petugas yang login.
     * Tab "hari_ini" (default) dan "riwayat".
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = auth()->user();

        $tab = $request->input('tab', 'hari_ini');

        $filterHariIni = $request->only(['status', 'q']);
        $filterRiwayat = $request->only(['status', 'q', 'tanggal']);

        if ($tab === 'riwayat') {
            $penugasans = $this->penugasanService->indexSayaRiwayat($user, $filterRiwayat);
        } else {
            $tab = 'hari_ini';
            $penugasans = $this->penugasanService->indexSayaHariIni($user, $filterHariIni);
        }

        return view('web.petugas.tugas.index', [
            'penugasans' => $penugasans,
            'tab' => $tab,
            'filterHariIni' => $filterHariIni,
            'filterRiwayat' => $filterRiwayat,
            'now' => now('Asia/Jakarta'),
            'pageTitle' => 'Tugas Saya',
        ]);
    }

    /**
     * Detail satu tugas milik petugas yang login.
     */
    public function show(Penugasan $penugasan): View
    {
        if ($penugasan->id_petugas !== auth()->id()) {
            abort(403);
        }

        $penugasan->load([
            'area',
            'laporanPekerjaan.foto',
            'laporanPekerjaan.verifikasi.supervisor',
        ]);

        $statusEfektif = $this->penugasanService->statusEfektif($penugasan);

        return view('web.petugas.tugas.show', [
            'penugasan' => $penugasan,
            'statusEfektif' => $statusEfektif,
            'now' => now('Asia/Jakarta'),
            'pageTitle' => 'Detail Tugas',
        ]);
    }

    /**
     * Mulai mengerjakan tugas dengan validasi QR code.
     */
    public function mulai(Request $request, Penugasan $penugasan): RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();

        try {
            $this->penugasanService->mulai($user, $penugasan, (string) $request->input('qr_code_data', ''));

            return redirect()->back()->with('flash_success', 'Tugas berhasil dimulai.');
        } catch (ValidationException $e) {
            $pesanError = collect($e->errors())->flatten()->first() ?? 'Gagal memulai tugas.';

            return redirect()->back()->with('flash_error', $pesanError);
        } catch (AuthorizationException) {
            return redirect()->back()->with('flash_error', 'Akses ditolak.');
        }
    }
}
