<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PetugasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class PetugasController extends Controller
{
    public function __construct(private readonly PetugasService $petugasService) {}

    /**
     * Daftar semua petugas (aktif & nonaktif).
     */
    public function index(): JsonResponse
    {
        $petugas = $this->petugasService->index();

        return response()->json(['data' => $petugas]);
    }

    /**
     * Detail satu petugas.
     */
    public function show(string $id): JsonResponse
    {
        $petugas = User::where('peran', 'petugas')->findOrFail($id);

        return response()->json(['data' => $petugas->only([
            'id', 'nama_lengkap', 'email', 'nomor_telepon', 'status_aktif', 'created_at', 'updated_at',
        ])]);
    }

    /**
     * Tambah petugas baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'string', Password::min(8)],
            'nomor_telepon' => 'nullable|string|max:20',
        ]);

        $petugas = $this->petugasService->store($validated);

        return response()->json([
            'data' => $petugas->only(['id', 'nama_lengkap', 'email', 'nomor_telepon', 'status_aktif']),
        ], 201);
    }

    /**
     * Edit data petugas (tanpa ganti password).
     * Gunakan endpoint terpisah jika perlu reset password.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $petugas = User::where('peran', 'petugas')->findOrFail($id);

        $validated = $request->validate([
            'nama_lengkap' => 'sometimes|string|max:100',
            'email' => 'sometimes|email|max:255|unique:users,email,'.$id,
            'nomor_telepon' => 'nullable|string|max:20',
        ]);

        $petugas = $this->petugasService->update($petugas, $validated);

        return response()->json([
            'data' => $petugas->only(['id', 'nama_lengkap', 'email', 'nomor_telepon', 'status_aktif']),
        ]);
    }

    /**
     * Nonaktifkan atau aktifkan kembali petugas.
     * Body: { "status_aktif": false }
     */
    public function toggleStatus(Request $request, string $id): JsonResponse
    {
        $petugas = User::where('peran', 'petugas')->findOrFail($id);

        $request->validate([
            'status_aktif' => 'required|boolean',
        ]);

        // Set status sesuai request (bukan toggle bebas) agar idempoten.
        $petugas->update(['status_aktif' => $request->boolean('status_aktif')]);
        $petugas = $petugas->fresh();

        $aksi = $petugas->status_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return response()->json([
            'message' => "Petugas berhasil {$aksi}.",
            'data' => $petugas->only(['id', 'nama_lengkap', 'status_aktif']),
        ]);
    }

    /**
     * Reset password petugas oleh supervisor.
     */
    public function resetPassword(Request $request, string $id): JsonResponse
    {
        $petugas = User::where('peran', 'petugas')->findOrFail($id);

        $validated = $request->validate([
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        $this->petugasService->resetPassword($petugas, $validated);

        return response()->json(['message' => 'Password petugas berhasil direset.']);
    }

    /**
     * Hapus petugas permanen.
     */
    public function destroy(string $id): JsonResponse
    {
        $petugas = User::where('peran', 'petugas')->findOrFail($id);

        $this->petugasService->destroy($petugas);

        return response()->json(['message' => 'Petugas berhasil dihapus.']);
    }
}
