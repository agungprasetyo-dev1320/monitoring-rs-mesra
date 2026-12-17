<x-layouts.shell title="Tugas Saya">

<div class="page-header">
    <h1 class="page-title">Tugas Saya</h1>
</div>

<x-filter-bar>
    <div>
        <label class="form-label text-xs">Status</label>
        <select name="status" class="form-select" style="width:160px">
            <option value="">Semua Status</option>
            <option value="dijadwalkan" @selected(($filter['status'] ?? '') === 'dijadwalkan')>Dijadwalkan</option>
            <option value="dikerjakan"  @selected(($filter['status'] ?? '') === 'dikerjakan')>Dikerjakan</option>
            <option value="selesai"     @selected(($filter['status'] ?? '') === 'selesai')>Selesai</option>
        </select>
    </div>
    <div>
        <label class="form-label text-xs">Cari Area</label>
        <input type="text" name="q" class="form-input" style="width:200px"
               placeholder="Nama area..." value="{{ $filter['q'] ?? '' }}">
    </div>
</x-filter-bar>

@if ($penugasans->isEmpty())
    <x-empty-state message="Tidak ada tugas ditemukan." />
@else
    <x-table-card title="Daftar Tugas">
        <thead>
            <tr>
                <th>Area</th>
                <th>Tanggal</th>
                <th>Jam Mulai</th>
                <th>Jam Selesai</th>
                <th>Status</th>
                <th style="width:100px">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($penugasans as $penugasan)
                <tr>
                    <td>
                        <div class="font-medium">{{ $penugasan->area?->nama_area ?? '-' }}</div>
                        <div class="text-xs text-gray-500">{{ $penugasan->area?->kode_area ?? '' }}</div>
                    </td>
                    <td>{{ $penugasan->tanggal_tugas->format('d/m/Y') }}</td>
                    <td>{{ $penugasan->jam_mulai_rencana }}</td>
                    <td>{{ $penugasan->jam_selesai_rencana }}</td>
                    <td><x-status-pill :status="$penugasan->status_penugasan" /></td>
                    <td>
                        <a href="{{ route('petugas.tugas.show', $penugasan) }}" class="btn btn-primary btn-sm">Detail</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table-card>
@endif

</x-layouts.shell>
