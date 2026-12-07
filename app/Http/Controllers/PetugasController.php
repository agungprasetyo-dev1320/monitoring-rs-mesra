<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PetugasController extends Controller
{
    /**
     * Daftar semua petugas (aktif & nonaktif).
     */
    public function index(): JsonResponse
    {
        $petugas = User::where('peran', 'petugas')
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'email', 'nomor_telepon', 'status_aktif', 'created_at']);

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

        $petugas = User::create([
            'nama_lengkap' => $validated['nama_lengkap'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'peran' => 'petugas',
            'nomor_telepon' => $validated['nomor_telepon'] ?? null,
            'status_aktif' => true,
        ]);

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

        $petugas->update($validated);

        return response()->json([
            'data' => $petugas->fresh()->only(['id', 'nama_lengkap', 'email', 'nomor_telepon', 'status_aktif']),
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

        $petugas->update(['status_aktif' => $request->boolean('status_aktif')]);

        $aksi = $petugas->fresh()->status_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return response()->json([
            'message' => "Petugas berhasil {$aksi}.",
            'data' => $petugas->fresh()->only(['id', 'nama_lengkap', 'status_aktif']),
        ]);
    }

    /**
     * Reset password petugas oleh supervisor.
     */
    public function resetPassword(Request $request, string $id): JsonResponse
    {
        $petugas = User::where('peran', 'petugas')->findOrFail($id);

        $request->validate([
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        $petugas->update(['password' => Hash::make($request->password)]);

        return response()->json(['message' => 'Password petugas berhasil direset.']);
    }

    /**
     * Hapus petugas permanen.
     */
    public function destroy(string $id): JsonResponse
    {
        $petugas = User::where('peran', 'petugas')->findOrFail($id);
        $petugas->delete();

        return response()->json(['message' => 'Petugas berhasil dihapus.']);
    }
}
