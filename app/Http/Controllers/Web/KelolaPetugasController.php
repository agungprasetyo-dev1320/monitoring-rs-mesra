<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PetugasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KelolaPetugasController extends Controller
{
    public function __construct(private PetugasService $petugasService) {}

    public function index(Request $request): View
    {
        $petugas = $this->petugasService->index(['q' => $request->input('q')]);

        return view('web.supervisor.petugas.index', [
            'petugas' => $petugas,
            'filter' => $request->only(['q']),
            'pageTitle' => 'Kelola Petugas',
        ]);
    }

    public function create(): View
    {
        return view('web.supervisor.petugas.create', [
            'pageTitle' => 'Tambah Petugas',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
        ]);

        try {
            $this->petugasService->store($validated);

            return redirect()->route('supervisor.petugas.index')
                ->with('flash_success', 'Petugas berhasil ditambahkan.');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }
    }

    public function edit(User $user): View
    {
        if ($user->peran !== 'petugas') {
            abort(404);
        }

        return view('web.supervisor.petugas.edit', [
            'petugas' => $user,
            'pageTitle' => 'Edit Petugas',
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email,'.$user->id],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
        ]);

        try {
            $this->petugasService->update($user, $validated);

            return redirect()->back()->with('flash_success', 'Data petugas berhasil diperbarui.');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }
    }

    public function status(User $user): RedirectResponse
    {
        $this->petugasService->toggleStatus($user);

        $aksi = $user->status_aktif ? 'dinonaktifkan' : 'diaktifkan';

        return redirect()->back()->with('flash_success', "Petugas berhasil {$aksi}.");
    }

    public function reset(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $this->petugasService->resetPassword($user, $request->only('password'));

        return redirect()->back()->with('flash_success', 'Password petugas berhasil direset.');
    }

    public function destroy(User $user): RedirectResponse
    {
        try {
            $this->petugasService->destroy($user);

            return redirect()->route('supervisor.petugas.index')
                ->with('flash_success', 'Petugas berhasil dihapus.');
        } catch (ValidationException $e) {
            $pesanError = collect($e->errors())->flatten()->first() ?? 'Gagal menghapus petugas.';

            return redirect()->back()->with('flash_error', $pesanError);
        }
    }
}
