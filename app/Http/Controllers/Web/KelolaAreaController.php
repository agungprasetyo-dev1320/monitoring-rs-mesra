<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Services\AreaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KelolaAreaController extends Controller
{
    public function __construct(private AreaService $areaService) {}

    public function index(Request $request): View
    {
        $areas = $this->areaService->index(['q' => $request->input('q')]);

        return view('web.supervisor.area.index', [
            'areas' => $areas,
            'filter' => $request->only(['q']),
            'pageTitle' => 'Kelola Area',
        ]);
    }

    public function create(): View
    {
        return view('web.supervisor.area.create', [
            'pageTitle' => 'Tambah Area',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_area' => ['required', 'string', 'max:50', 'unique:areas,kode_area'],
            'nama_area' => ['required', 'string', 'min:3', 'max:150', 'unique:areas,nama_area'],
            'jenis_area' => ['required', 'string', 'max:100'],
            'lokasi' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $this->areaService->store($validated);

            return redirect()->route('supervisor.area.index')
                ->with('flash_success', 'Area berhasil ditambahkan.');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }
    }

    public function show(Area $area, Request $request): RedirectResponse|View
    {
        if ($request->boolean('unduh')) {
            return redirect()->back()->with('flash_error', 'Unduh QR tidak tersedia saat ini.');
        }

        return view('web.supervisor.area.show', [
            'area' => $area,
            'pageTitle' => 'Detail Area',
        ]);
    }

    public function edit(Area $area): View
    {
        return view('web.supervisor.area.edit', [
            'area' => $area,
            'pageTitle' => 'Edit Area',
        ]);
    }

    public function update(Request $request, Area $area): RedirectResponse
    {
        $validated = $request->validate([
            'kode_area' => ['required', 'string', 'max:50', 'unique:areas,kode_area,'.$area->id],
            'nama_area' => ['required', 'string', 'min:3', 'max:150', 'unique:areas,nama_area,'.$area->id],
            'jenis_area' => ['required', 'string', 'max:100'],
            'lokasi' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $this->areaService->update($area, $validated);

            return redirect()->route('supervisor.area.show', $area)
                ->with('flash_success', 'Area berhasil diperbarui.');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }
    }

    public function status(Area $area): RedirectResponse
    {
        $this->areaService->toggleStatus($area);
        $aksi = $area->status_aktif ? 'dinonaktifkan' : 'diaktifkan';

        return redirect()->back()->with('flash_success', "Area berhasil {$aksi}.");
    }
}
