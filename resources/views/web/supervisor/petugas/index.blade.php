<x-layouts.shell title="Kelola Petugas">

<div class="page-header">
    <h1 class="page-title">Kelola Petugas</h1>
    <a href="{{ route('supervisor.petugas.create') }}" class="btn btn-primary btn-sm">+ Tambah Petugas</a>
</div>

<x-filter-bar>
    <div>
        <label class="form-label text-xs">Cari Nama / Email</label>
        <input type="text" name="q" class="form-input" style="width:220px"
               placeholder="Cari..." value="{{ $filter['q'] ?? '' }}">
    </div>
</x-filter-bar>

@if ($petugas->isEmpty())
    <x-empty-state message="Belum ada petugas." />
@else
    <x-table-card title="Daftar Petugas">
        <thead>
            <tr>
                <th>Nama Lengkap</th>
                <th>Email</th>
                <th>Telepon</th>
                <th>Status</th>
                <th style="width:220px">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($petugas as $p)
                <tr>
                    <td class="font-medium">{{ $p->nama_lengkap }}</td>
                    <td class="text-gray-600">{{ $p->email }}</td>
                    <td class="text-gray-600">{{ $p->nomor_telepon ?? '-' }}</td>
                    <td>
                        <span class="status-pill {{ $p->status_aktif ? 'status-aktif' : 'status-nonaktif' }}">
                            {{ $p->status_aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <div class="flex gap-1.5 flex-wrap">
                            <a href="{{ route('supervisor.petugas.edit', $p) }}" class="btn btn-secondary btn-sm">Edit</a>
                            <x-confirm-submit
                                :action="route('supervisor.petugas.status', $p)"
                                method="PATCH"
                                :label="$p->status_aktif ? 'Nonaktifkan' : 'Aktifkan'"
                                :confirmMessage="$p->status_aktif ? 'Nonaktifkan petugas ini?' : 'Aktifkan petugas ini?'"
                                class="btn btn-secondary btn-sm"
                            />
                            <x-confirm-submit
                                :action="route('supervisor.petugas.destroy', $p)"
                                method="DELETE"
                                label="Hapus"
                                confirmMessage="Hapus petugas ini secara permanen?"
                                class="btn btn-danger btn-sm"
                            />
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table-card>
@endif

</x-layouts.shell>
