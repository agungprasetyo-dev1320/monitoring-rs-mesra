<?php

namespace App\Services;

use App\Models\Area;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

class AreaService
{
    /**
     * Ambil daftar area dengan filter opsional.
     *
     * @param  array{q?: string|null, aktif?: bool|null}  $filter
     * @return Collection<int, Area>
     */
    public function index(array $filter = []): Collection
    {
        $query = Area::query();

        if (isset($filter['aktif']) && $filter['aktif'] !== null) {
            $query->where('status_aktif', $filter['aktif']);
        }

        if (! empty($filter['q'])) {
            $query->where(function ($q) use ($filter) {
                $q->where('nama_area', 'like', '%'.$filter['q'].'%')
                    ->orWhere('kode_area', 'like', '%'.$filter['q'].'%');
            });
        }

        return $query->orderBy('nama_area')->get();
    }

    /**
     * Buat area baru dengan QR code yang dihasilkan otomatis.
     *
     * Format qr_code_data: `AREA-<KODE>-<RANDOM8>` (semua huruf kapital).
     *
     * @param  array{kode_area: string, nama_area: string, jenis_area: string, lokasi?: string|null, deskripsi?: string|null}  $data
     */
    public function store(array $data): Area
    {
        $data['status_aktif'] = true;
        $data['qr_code_data'] = $this->generateQr($data['kode_area']);

        return Area::create($data);
    }

    /**
     * Perbarui data area.
     *
     * @param  Area  $area  Area yang akan diperbarui.
     * @param  array{kode_area?: string, nama_area?: string, jenis_area?: string, lokasi?: string|null, deskripsi?: string|null}  $data
     */
    public function update(Area $area, array $data): Area
    {
        $area->update($data);

        return $area->fresh();
    }

    /**
     * Hasilkan nilai qr_code_data unik dengan format `AREA-<KODE>-<RANDOM8>`.
     *
     * @param  string  $kodeArea  Kode area (akan dikonversi ke huruf kapital).
     * @return string Contoh: `AREA-RKOR-AB12CD34`
     */
    public function generateQr(string $kodeArea): string
    {
        return 'AREA-'.strtoupper($kodeArea).'-'.strtoupper(Str::random(8));
    }

    /**
     * Toggle status aktif area (aktif → nonaktif, nonaktif → aktif).
     *
     * @param  Area  $area  Area yang akan diubah statusnya.
     */
    public function toggleStatus(Area $area): Area
    {
        $area->update(['status_aktif' => ! $area->status_aktif]);

        return $area->fresh();
    }

    /**
     * Temukan Area berdasarkan qr_code_data.
     *
     * @param  string  $qrCodeData  Nilai QR code yang dikirimkan.
     *
     * @throws ModelNotFoundException Bila tidak ada area dengan qr_code_data tersebut.
     */
    public function qrscanResolve(string $qrCodeData): Area
    {
        $area = Area::where('qr_code_data', $qrCodeData)->first();

        if (! $area) {
            throw (new ModelNotFoundException)->setModel(Area::class);
        }

        return $area;
    }
}
