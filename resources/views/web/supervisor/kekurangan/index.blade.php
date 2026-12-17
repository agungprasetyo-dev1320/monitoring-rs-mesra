<x-layouts.shell title="">

<div class="page-header">
        <h1 class="page-title">Monitoring Kekurangan</h1>
    </div>

    <x-filter-bar>
        <select name="status" class="form-select">
            <option value="">Semua Status</option>
            <option value="baru" @selected(($filter['status'] ?? '') === 'baru')>Baru</option>
            <option value="diproses" @selected(($filter['status'] ?? '') === 'diproses')>Diproses</option>
            <option value="selesai" @selected(($filter['status'] ?? '') === 'selesai')>Selesai</option>
        </select>
    </x-filter-bar>

    @if ($laporans->isEmpty())
        <x-empty-state message="Tidak ada laporan kekurangan." />
    @else
        @foreach ($laporans as $laporan)
            <div class="section-card mb-4">
                <div class="flex items-start justify-between mb-2">
                    <div>
                        <div class="font-semibold">{{ $laporan->nama_item }}</div>
                        <div class="text-sm text-gray-500">
                            {{ $laporan->jumlah_dibutuhkan }} {{ $laporan->satuan }} &mdash;
                            Petugas: {{ $laporan->petugas?->nama_lengkap ?? '-' }} &mdash;
                            {{ $laporan->waktu_lapor?->format('d/m/Y H:i') ?? '-' }}
                        </div>
                    </div>
                    <x-status-pill :status="$laporan->status" />
                </div>

                @if ($laporan->catatan)
                    <p class="text-sm text-gray-600 mb-2">{{ $laporan->catatan }}</p>
                @endif

                @if ($laporan->catatan_respons)
                    <p class="text-sm text-blue-700 mb-2"><strong>Respons:</strong> {{ $laporan->catatan_respons }}</p>
                @endif

                @if ($laporan->foto->isNotEmpty())
                    <x-photo-grid :photos="$laporan->foto->pluck('path_foto')->toArray()" />
                @endif

                @if ($laporan->status !== 'selesai')
                    <form action="{{ route('supervisor.kekurangan.status', $laporan) }}" method="POST"
                        class="border-t pt-3 mt-3 flex flex-wrap gap-3 items-end">
                        @csrf
                        @method('PATCH')
                        @php
                            $nextStatus = $laporan->status === 'baru' ? 'diproses' : 'selesai';
                        @endphp
                        <input type="hidden" name="status" value="{{ $nextStatus }}">
                        <div>
                            <label class="form-label text-xs">Catatan Respons (opsional)</label>
                            <input type="text" name="catatan_respons" class="form-input form-input-sm"
                                placeholder="Tambahkan catatan..." maxlength="1000" style="font-size:16px">
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary">
                            Tandai {{ ucfirst($nextStatus) }}
                        </button>
                    </form>
                @endif
            </div>
        @endforeach
    @endif

</x-layouts.shell>
