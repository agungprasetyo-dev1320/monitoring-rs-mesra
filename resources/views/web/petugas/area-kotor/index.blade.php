<x-layouts.shell title="Laporan Area Kotor">

<div class="page-header">
    <h1 class="page-title">Laporan Area Kotor</h1>
    <a href="{{ route('petugas.areakotor.create') }}" class="btn btn-primary btn-sm">+ Buat Laporan</a>
</div>

@if ($laporans->isEmpty())
    <x-empty-state message="Belum ada laporan area kotor." />
@else
    <x-table-card title="Daftar Laporan Area Kotor">
        <thead>
            <tr>
                <th>Foto</th>
                <th>Area</th>
                <th>Deskripsi</th>
                <th>Prioritas</th>
                <th>Status</th>
                <th>Waktu Lapor</th>
                <th>Foto Bersih</th>
                <th style="width:220px">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($laporans as $laporan)
                <tr>
                    {{-- Foto kotor --}}
                    <td>
                        @if ($laporan->path_foto)
                            <a href="{{ Storage::disk('public')->url($laporan->path_foto) }}" target="_blank">
                                <img src="{{ Storage::disk('public')->url($laporan->path_foto) }}"
                                     class="w-16 h-12 object-cover rounded-lg border border-gray-200"
                                     alt="Foto kondisi">
                            </a>
                        @else
                            <span class="text-gray-400 text-sm">—</span>
                        @endif
                    </td>

                    {{-- Area --}}
                    <td class="font-medium">{{ $laporan->area?->nama_area ?? '-' }}</td>

                    {{-- Deskripsi --}}
                    <td class="text-sm text-gray-600 max-w-xs">
                        <span title="{{ $laporan->deskripsi_kondisi }}" class="line-clamp-2">
                            {{ $laporan->deskripsi_kondisi }}
                        </span>
                    </td>

                    {{-- Prioritas --}}
                    <td><x-status-pill :status="$laporan->prioritas" /></td>

                    {{-- Status tindak lanjut --}}
                    <td><x-status-pill :status="$laporan->status_tindak_lanjut" /></td>

                    {{-- Waktu lapor --}}
                    <td class="text-sm text-gray-500 whitespace-nowrap">
                        {{ $laporan->waktu_lapor?->format('d/m/Y H:i') ?? '-' }}
                    </td>

                    {{-- Foto bersih --}}
                    <td>
                        @if ($laporan->path_foto_bersih)
                            <a href="{{ Storage::disk('public')->url($laporan->path_foto_bersih) }}" target="_blank">
                                <img src="{{ Storage::disk('public')->url($laporan->path_foto_bersih) }}"
                                     class="w-16 h-12 object-cover rounded-lg border border-gray-200"
                                     alt="Foto bersih">
                            </a>
                        @else
                            <span class="text-gray-400 text-sm">—</span>
                        @endif
                    </td>

                    {{-- Aksi: form upload foto bersih (hanya jika ditugaskan & belum selesai) --}}
                    <td>
                        @if ($laporan->id_petugas_ditugaskan === auth()->id() && $laporan->status_tindak_lanjut !== 'selesai')
                            <form action="{{ route('petugas.areakotor.bersih', $laporan) }}"
                                  method="POST"
                                  enctype="multipart/form-data"
                                  class="flex flex-col gap-1.5">
                                @csrf
                                <input type="file"
                                       name="foto_bersih"
                                       class="form-input text-xs py-1 px-2"
                                       required
                                       accept="image/jpeg,image/png,image/webp"
                                       style="font-size:14px;">
                                <button type="submit" class="btn btn-primary btn-sm">
                                    Kirim Foto Bersih
                                </button>
                            </form>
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
