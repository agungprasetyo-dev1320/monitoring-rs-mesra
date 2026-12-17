<?php

namespace App\Http\Controllers;

use App\Models\LaporanPekerjaan;
use App\Models\Penugasan;
use App\Services\LaporanPekerjaanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LaporanPekerjaanController extends Controller
{
    public function __construct(
        private readonly LaporanPekerjaanService $laporanPekerjaanService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = LaporanPekerjaan::with([
            'penugasan.area:id,nama_area',
            'petugas:id,nama_lengkap',
            'foto',
            'verifikasi.supervisor:id,nama_lengkap',
        ]);

        if ($request->filled('status_verifikasi')) {
            if ($request->status_verifikasi === 'menunggu') {
                $query->where('status_laporan', 'menunggu');
            } else {
                $query->where('status_laporan', $request->status_verifikasi);
            }
        }

        $laporan = $query->orderBy('waktu_lapor', 'desc')->get();

        return response()->json(['data' => $laporan]);
    }

    public function indexSaya(Request $request): JsonResponse
    {
        $laporan = LaporanPekerjaan::where('id_petugas', $request->user()->id)
            ->with([
                'penugasan.area:id,nama_area',
                'foto',
                'verifikasi',
            ])
            ->orderBy('waktu_lapor', 'desc')
            ->get();

        return response()->json(['data' => $laporan]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_penugasan' => 'required|integer|exists:penugasan,id',
            'catatan_pekerjaan' => 'nullable|string',
            'foto' => 'required|array|min:1',
            'foto.*' => 'required|file|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        $penugasan = Penugasan::findOrFail($validated['id_penugasan']);

        try {
            $laporan = $this->laporanPekerjaanService->store(
                $request->user(),
                $penugasan,
                $validated,
                $request->file('foto'),
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first();

            $errorCode = match (true) {
                str_contains($firstMessage ?? '', 'Mulai tugas') => 'BELUM_MULAI',
                str_contains($firstMessage ?? '', 'bisa dikirim pukul') => 'LUAR_SESI',
                default => null,
            };

            $payload = ['message' => $firstMessage];
            if ($errorCode !== null) {
                $payload['error_code'] = $errorCode;
            }

            return response()->json($payload, 422);
        }

        return response()->json(['data' => $laporan], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanPekerjaan::with([
            'penugasan.area:id,nama_area,kode_area',
            'petugas:id,nama_lengkap',
            'foto',
            'verifikasi.supervisor:id,nama_lengkap',
        ])->findOrFail($id);

        // Petugas hanya bisa akses laporan miliknya
        if ($request->user()->peran === 'petugas' && $laporan->id_petugas !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        return response()->json(['data' => $laporan]);
    }

    /**
     * Edit catatan + tambah/ganti foto — hanya laporan berstatus 'menunggu'.
     * Foto lama yang tidak disertakan dalam request tidak dihapus (append).
     * Jika request menyertakan foto baru, foto baru ditambahkan ke laporan.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanPekerjaan::with('foto')->findOrFail($id);

        $request->validate([
            'catatan_pekerjaan' => 'nullable|string|max:1000',
            'foto_baru' => 'nullable|array',
            'foto_baru.*' => 'file|mimes:jpeg,jpg,png,webp|max:5120',
            'hapus_foto_ids' => 'nullable|array',
            'hapus_foto_ids.*' => 'integer',
        ]);

        try {
            $laporan = $this->laporanPekerjaanService->update(
                $request->user(),
                $laporan,
                $request->only('catatan_pekerjaan'),
                $request->hasFile('foto_baru') ? $request->file('foto_baru') : [],
                $request->input('hapus_foto_ids', []),
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first();

            return response()->json(['message' => $firstMessage], 422);
        }

        return response()->json(['data' => $laporan]);
    }

    /**
     * Hapus laporan — hanya jika masih berstatus 'menunggu'.
     * Mengembalikan status penugasan ke 'dijadwalkan' jika tidak ada laporan lain.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanPekerjaan::with('foto')->findOrFail($id);

        try {
            $this->laporanPekerjaanService->destroy($request->user(), $laporan);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first();

            return response()->json(['message' => $firstMessage], 422);
        }

        return response()->json(['message' => 'Laporan berhasil dihapus.']);
    }
}
