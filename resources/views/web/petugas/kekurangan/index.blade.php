<x-layouts.shell :title="$pageTitle ?? 'Laporan Kekurangan'">

<div class="page-header">
    <h1 class="page-title">Laporan Kekurangan</h1>
    <a href="{{ route('petugas.kekurangan.create') }}" class="btn btn-primary btn-sm">+ Buat Laporan</a>
</div>

@if ($laporans->isEmpty())
    <x-empty-state message="Belum ada laporan kekurangan." />
@else
    <x-table-card title="Daftar Laporan Kekurangan">
        <thead>
            <tr>
                <th>Nama Item</th>
                <th>Jumlah</th>
                <th>Satuan</th>
                <th>Status</th>
                <th>Tanggal</th>
                <th style="width:80px">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($laporans as $laporan)
                <tr>
                    <td class="font-medium">{{ $laporan->nama_item }}</td>
                    <td>{{ $laporan->jumlah_dibutuhkan }}</td>
                    <td class="text-gray-500">{{ $laporan->satuan }}</td>
                    <td><x-status-pill :status="$laporan->status" /></td>
                    <td class="text-gray-500 text-sm">{{ $laporan->created_at->format('d/m/Y') }}</td>
                    <td>
                        @if ($laporan->status === 'baru')
                            <x-confirm-submit
                                :action="route('petugas.kekurangan.destroy', $laporan)"
                                method="DELETE"
                                label="Hapus"
                                confirmMessage="Hapus laporan ini?"
                                class="btn btn-danger btn-sm"
                            />
                        @else
                            <span class="text-gray-400 text-sm">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table-card>
@endif

</x-layouts.shell>
