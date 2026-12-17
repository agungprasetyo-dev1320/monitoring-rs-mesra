<x-layouts.shell title="Riwayat Laporan">

<div class="page-header">
    <h1 class="page-title">Riwayat Laporan Pekerjaan</h1>
</div>

@if ($laporans->isEmpty())
    <x-empty-state message="Belum ada riwayat laporan pekerjaan." />
@else
    <div class="space-y-4">
        @foreach ($laporans as $laporan)
            <div class="section-card">
                <div class="flex items-start justify-between gap-4 mb-2">
                    <div>
                        <div class="font-semibold">{{ $laporan->penugasan?->area?->nama_area ?? '-' }}</div>
                        <div class="text-sm text-gray-500">
                            {{ $laporan->penugasan?->tanggal_tugas?->format('d/m/Y') ?? '-' }}
                            &bull; Dilaporkan: {{ $laporan->waktu_lapor?->format('d/m/Y H:i') ?? '-' }}
                        </div>
                    </div>
                    <x-status-pill :status="$laporan->status_laporan" />
                </div>
                @if ($laporan->catatan_pekerjaan)
                    <p class="text-sm text-gray-600 mb-3">{{ $laporan->catatan_pekerjaan }}</p>
                @endif
                @if ($laporan->foto->isNotEmpty())
                    <div class="flex flex-wrap gap-2 mb-3">
                        @foreach ($laporan->foto as $foto)
                            <a href="{{ Storage::disk('public')->url($foto->path) }}" target="_blank">
                                <img src="{{ Storage::disk('public')->url($foto->path) }}"
                                     class="w-16 h-16 object-cover rounded-lg border border-gray-200" alt="Foto">
                            </a>
                        @endforeach
                    </div>
                @endif
                @if ($laporan->verifikasi?->catatan_verifikasi)
                    <div class="p-3 bg-gray-50 rounded-lg text-sm text-gray-700 border border-gray-200">
                        <span class="font-medium">Catatan Verifikasi:</span> {{ $laporan->verifikasi->catatan_verifikasi }}
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@endif

</x-layouts.shell>
