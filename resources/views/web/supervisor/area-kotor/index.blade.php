<x-layouts.shell title="">

<div class="page-header">
        <h1 class="page-title">Monitoring Area Kotor</h1>
        <a href="{{ route('supervisor.areakotor.create') }}" class="btn btn-primary btn-sm">+ Laporkan Area Kotor</a>
    </div>

    @if ($laporans->isEmpty())
        <x-empty-state message="Tidak ada laporan area kotor." />
    @else
        @foreach ($laporans as $laporan)
            <div class="section-card mb-4">
                <div class="flex items-start justify-between mb-2">
                    <div>
                        <div class="font-semibold">{{ $laporan->area?->nama_area ?? '-' }}</div>
                        <div class="text-sm text-gray-500">
                            Pelapor: {{ $laporan->pelapor?->nama_lengkap ?? '-' }} &mdash;
                            {{ $laporan->waktu_lapor?->format('d/m/Y H:i') ?? '-' }}
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <x-status-pill :status="$laporan->prioritas" />
                        <x-status-pill :status="$laporan->status_tindak_lanjut" />
                    </div>
                </div>

                <p class="text-sm text-gray-700 mb-3">{{ $laporan->deskripsi_kondisi }}</p>

                @if ($laporan->path_foto)
                    <x-photo-grid :photos="[$laporan->path_foto]" />
                @endif

                <div class="border-t pt-3 mt-3 flex flex-wrap gap-3">
                    {{-- Assign petugas --}}
                    @if ($laporan->status_tindak_lanjut === 'baru')
                        <form action="{{ route('supervisor.areakotor.assign', $laporan) }}" method="POST" class="flex gap-2 items-end">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label class="form-label text-xs">Tugaskan Petugas</label>
                                <select name="id_petugas_ditugaskan" class="form-select form-select-sm" required>
                                    <option value="">— Pilih —</option>
                                    @foreach ($petugasList as $p)
                                        <option value="{{ $p->id }}" @selected($laporan->id_petugas_ditugaskan == $p->id)>{{ $p->nama_lengkap }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary">Tugaskan</button>
                        </form>
                    @else
                        <div class="text-sm text-gray-600">
                            Petugas: <strong>{{ $laporan->petugasDitugaskan?->nama_lengkap ?? '-' }}</strong>
                        </div>
                    @endif

                    {{-- Ubah status --}}
                    @if (in_array($laporan->status_tindak_lanjut, ['baru', 'diproses']))
                        <form action="{{ route('supervisor.areakotor.status', $laporan) }}" method="POST" class="flex gap-2 items-end">
                            @csrf
                            @method('PATCH')
                            @php
                                $nextStatus = $laporan->status_tindak_lanjut === 'baru' ? 'diproses' : 'selesai';
                            @endphp
                            <input type="hidden" name="status_tindak_lanjut" value="{{ $nextStatus }}">
                            <button type="submit" class="btn btn-sm btn-secondary">
                                Tandai {{ ucfirst($nextStatus) }}
                            </button>
                        </form>
                    @endif
                </div>

                @if ($laporan->path_foto_bersih)
                    <div class="mt-3">
                        <p class="text-xs text-gray-500 mb-1">Foto Bersih:</p>
                        <x-photo-grid :photos="[$laporan->path_foto_bersih]" />
                    </div>
                @endif
            </div>
        @endforeach
    @endif

</x-layouts.shell>
