<x-layouts.shell title="Kelola Area">

<div class="page-header">
    <h1 class="page-title">Kelola Area</h1>
    <a href="{{ route('supervisor.area.create') }}" class="btn btn-primary btn-sm">+ Tambah Area</a>
</div>

<x-filter-bar>
    <div>
        <label class="form-label text-xs">Cari Nama / Kode</label>
        <input type="text" name="q" class="form-input" style="width:220px"
               placeholder="Cari..." value="{{ $filter['q'] ?? '' }}">
    </div>
</x-filter-bar>

@if ($areas->isEmpty())
    <x-empty-state message="Belum ada area." />
@else
    <x-table-card title="Daftar Area">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Area</th>
                <th>Jenis</th>
                <th>Lokasi</th>
                <th>Status</th>
                <th style="width:200px">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($areas as $area)
                <tr>
                    <td><span class="font-mono text-sm text-gray-600">{{ $area->kode_area }}</span></td>
                    <td class="font-medium">{{ $area->nama_area }}</td>
                    <td class="text-gray-600">{{ $area->jenis_area }}</td>
                    <td class="text-gray-600">{{ $area->lokasi ?? '-' }}</td>
                    <td>
                        <span class="status-pill {{ $area->status_aktif ? 'status-aktif' : 'status-nonaktif' }}">
                            {{ $area->status_aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <div class="flex gap-1.5 flex-wrap">
                            <a href="{{ route('supervisor.area.show', $area) }}" class="btn btn-secondary btn-sm">Detail</a>
                            <a href="{{ route('supervisor.area.edit', $area) }}" class="btn btn-secondary btn-sm">Edit</a>
                            <x-confirm-submit
                                :action="route('supervisor.area.status', $area)"
                                method="PATCH"
                                :label="$area->status_aktif ? 'Nonaktifkan' : 'Aktifkan'"
                                :confirmMessage="$area->status_aktif ? 'Nonaktifkan area ini?' : 'Aktifkan area ini?'"
                                class="btn btn-secondary btn-sm"
                            />
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table-card>
@endif

</x-layouts.shell>
