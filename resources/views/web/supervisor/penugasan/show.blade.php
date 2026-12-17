<x-layouts.shell title="">

<div class="page-header">
        <a href="{{ route('supervisor.penugasan.index') }}" class="btn btn-sm btn-secondary mb-4">&larr; Kembali</a>
        <h1 class="page-title">Detail Penugasan</h1>
    </div>

    <div class="section-card mb-6">
        <h2 class="section-title">Informasi Penugasan</h2>
        <dl class="detail-list">
            <div class="detail-item"><dt>Petugas</dt><dd>{{ $penugasan->petugas?->nama_lengkap ?? '-' }}</dd></div>
            <div class="detail-item"><dt>Area</dt><dd>{{ $penugasan->area?->nama_area ?? '-' }} ({{ $penugasan->area?->kode_area ?? '' }})</dd></div>
            <div class="detail-item"><dt>Tanggal</dt><dd>{{ $penugasan->tanggal_tugas->format('d/m/Y') }}</dd></div>
            <div class="detail-item"><dt>Jam Rencana</dt><dd>{{ $penugasan->jam_mulai_rencana }} – {{ $penugasan->jam_selesai_rencana }}</dd></div>
            <div class="detail-item"><dt>Status</dt><dd><x-status-pill :status="$penugasan->status_penugasan" /></dd></div>
            @if ($penugasan->instruksi)
                <div class="detail-item"><dt>Instruksi</dt><dd>{{ $penugasan->instruksi }}</dd></div>
            @endif
        </dl>
    </div>

    {{-- Form ubah jam (hanya untuk dijadwalkan) --}}
    @if ($penugasan->status_penugasan === 'dijadwalkan')
        <div class="section-card mb-6">
            <h2 class="section-title">Ubah Jam Rencana</h2>
            <form action="{{ route('supervisor.penugasan.update', $penugasan) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-4">
                    <x-form-field name="jam_mulai_rencana" label="Jam Mulai" type="time" :required="true" :value="$penugasan->jam_mulai_rencana" />
                    <x-form-field name="jam_selesai_rencana" label="Jam Selesai" type="time" :required="true" :value="$penugasan->jam_selesai_rencana" />
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-secondary">Simpan Jam</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Daftar laporan pekerjaan --}}
    <div class="section-card">
        <h2 class="section-title">Laporan Pekerjaan</h2>
        @if ($penugasan->laporanPekerjaan->isEmpty())
            <x-empty-state message="Belum ada laporan untuk penugasan ini." />
        @else
            @foreach ($penugasan->laporanPekerjaan as $laporan)
                <div class="border rounded-lg p-4 mb-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm text-gray-500">{{ $laporan->waktu_lapor?->format('d/m/Y H:i') ?? '-' }}</span>
                        <x-status-pill :status="$laporan->status_laporan" />
                    </div>
                    @if ($laporan->catatan_pekerjaan)
                        <p class="text-sm mb-2">{{ $laporan->catatan_pekerjaan }}</p>
                    @endif
                    @if ($laporan->foto->isNotEmpty())
                        <x-photo-grid :photos="$laporan->foto->pluck('path')->toArray()" />
                    @endif
                    @if ($laporan->verifikasi)
                        <div class="mt-3 p-3 bg-gray-50 rounded">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-xs font-medium text-gray-600">Verifikasi:</span>
                                <x-status-pill :status="$laporan->verifikasi->status_verifikasi" />
                            </div>
                            @if ($laporan->verifikasi->catatan_verifikasi)
                                <p class="text-sm text-gray-700">{{ $laporan->verifikasi->catatan_verifikasi }}</p>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        @endif
    </div>

</x-layouts.shell>
