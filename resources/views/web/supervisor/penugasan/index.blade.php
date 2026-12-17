<x-layouts.shell title="Kelola Penugasan">

<div class="page-header">
    <h1 class="page-title">Kelola Penugasan</h1>
    <a href="{{ route('supervisor.penugasan.create') }}" class="btn btn-primary btn-sm">+ Buat Penugasan</a>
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
        <label class="form-label text-xs">Tanggal</label>
        <input type="date" name="tanggal" class="form-input" style="width:160px" value="{{ $filter['tanggal'] ?? '' }}">
    </div>
</x-filter-bar>

@if ($penugasans->isEmpty())
    <x-empty-state message="Belum ada penugasan." />
@else
    <x-table-card title="Daftar Penugasan">
        <thead>
            <tr>
                <th>Petugas</th>
                <th>Area</th>
                <th>Tanggal</th>
                <th>Jam Mulai</th>
                <th>Jam Selesai</th>
                <th>Status</th>
                <th style="width:160px">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($penugasans as $penugasan)
                <tr>
                    <td>{{ $penugasan->petugas?->nama_lengkap ?? '-' }}</td>
                    <td>{{ $penugasan->area?->nama_area ?? '-' }}</td>
                    <td>{{ $penugasan->tanggal_tugas->format('d/m/Y') }}</td>
                    <td>{{ $penugasan->jam_mulai_rencana }}</td>
                    <td>{{ $penugasan->jam_selesai_rencana }}</td>
                    <td><x-status-pill :status="$penugasan->status_penugasan" /></td>
                    <td>
                        <div class="flex gap-1.5">
                            <a href="{{ route('supervisor.penugasan.show', $penugasan) }}" class="btn btn-secondary btn-sm">Detail</a>
                            @if ($penugasan->status_penugasan === 'dijadwalkan')
                                <x-confirm-submit
                                    :action="route('supervisor.penugasan.destroy', $penugasan)"
                                    method="DELETE"
                                    label="Hapus"
                                    confirmMessage="Hapus penugasan ini?"
                                    class="btn btn-danger btn-sm"
                                />
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table-card>
@endif

</x-layouts.shell>
