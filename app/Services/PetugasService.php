<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class PetugasService
{
    /**
     * Ambil daftar semua petugas (aktif dan nonaktif) dengan filter opsional.
     *
     * @param  array{q?: string|null}  $filter
     * @return Collection<int, User>
     */
    public function index(array $filter = []): Collection
    {
        $query = User::where('peran', 'petugas');

        if (! empty($filter['q'])) {
            $query->where(function ($q) use ($filter) {
                $q->where('nama_lengkap', 'like', '%'.$filter['q'].'%')
                    ->orWhere('email', 'like', '%'.$filter['q'].'%');
            });
        }

        return $query->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'email', 'nomor_telepon', 'status_aktif', 'created_at']);
    }

    /**
     * Tambah petugas baru.
     *
     * @param  array{nama_lengkap: string, email: string, password: string, nomor_telepon?: string|null}  $data
     *
     * @throws ValidationException 422 bila email sudah terdaftar.
     */
    public function store(array $data): User
    {
        $petugas = User::create([
            'nama_lengkap' => $data['nama_lengkap'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'peran' => 'petugas',
            'nomor_telepon' => $data['nomor_telepon'] ?? null,
            'status_aktif' => true,
        ]);

        return $petugas;
    }

    /**
     * Edit data petugas (tanpa ganti password).
     *
     * @param  User  $petugas  Model User berperan petugas.
     * @param  array{nama_lengkap?: string, email?: string, nomor_telepon?: string|null}  $data
     */
    public function update(User $petugas, array $data): User
    {
        $petugas->update($data);

        return $petugas->fresh();
    }

    /**
     * Aktifkan atau nonaktifkan petugas.
     * Status baru diambil dari nilai saat ini yang di-toggle.
     *
     * @param  User  $petugas  Model User berperan petugas.
     */
    public function toggleStatus(User $petugas): User
    {
        $petugas->update(['status_aktif' => ! $petugas->status_aktif]);

        return $petugas->fresh();
    }

    /**
     * Reset password petugas oleh supervisor.
     *
     * @param  User  $petugas  Model User berperan petugas.
     * @param  array{password: string}  $data  Data berisi password baru yang sudah tervalidasi.
     */
    public function resetPassword(User $petugas, array $data): void
    {
        $petugas->update(['password' => Hash::make($data['password'])]);
    }

    /**
     * Hapus petugas secara permanen.
     *
     * @param  User  $petugas  Model User berperan petugas.
     */
    public function destroy(User $petugas): void
    {
        $petugas->delete();
    }
}
