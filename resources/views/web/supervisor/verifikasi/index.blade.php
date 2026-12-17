<x-layouts.shell title="">

<div class="page-header">
        <h1 class="page-title">Verifikasi Laporan</h1>
        <a href="{{ route('supervisor.verifikasi.riwayat') }}" class="btn btn-secondary btn-sm">Riwayat Verifikasi</a>
    </div>

    @if ($laporans->isEmpty())
        <x-empty-state message="Tidak ada laporan yang menunggu verifikasi." />
    @else
        @foreach ($laporans as $laporan)
            <div class="section-card mb-6">
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <div class="font-semibold">{{ $laporan->petugas?->nama_lengkap ?? '-' }}</div>
                        <div class="text-sm text-gray-500">
                            {{ $laporan->penugasan?->area?->nama_area ?? '-' }} &mdash;
                            {{ $laporan->waktu_lapor?->format('d/m/Y H:i') ?? '-' }}
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if ($laporan->terlambat)
                            <span class="status-pill status-ditolak text-xs">Terlambat</span>
                        @endif
                        <x-status-pill :status="$laporan->status_laporan" />
                    </div>
                </div>

                @if ($laporan->catatan_pekerjaan)
                    <p class="text-sm text-gray-700 mb-3">{{ $laporan->catatan_pekerjaan }}</p>
                @endif

                @if ($laporan->foto->isNotEmpty())
                    <div class="mb-4">
                        <x-photo-grid :photos="$laporan->foto->pluck('path')->toArray()" />
                    </div>
                @endif

                @if ($laporan->status_laporan !== 'disetujui')
                    <form action="{{ route('supervisor.verifikasi.store', $laporan) }}" method="POST" class="border-t pt-4">
                        @csrf
                        <div class="form-group">
                            <label class="form-label" for="status_verifikasi_{{ $laporan->id }}">Keputusan <span class="text-red-500">*</span></label>
                            <select name="status_verifikasi" id="status_verifikasi_{{ $laporan->id }}" class="form-select" required>
                                <option value="">— Pilih —</option>
                                <option value="disetujui">Disetujui</option>
                                <option value="minta_revisi">Minta Revisi</option>
                                <option value="ditolak">Ditolak</option>
                            </select>
                            @error('status_verifikasi')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="catatan_verifikasi_{{ $laporan->id }}">Catatan</label>
                            <textarea name="catatan_verifikasi" id="catatan_verifikasi_{{ $laporan->id }}"
                                class="form-input" rows="2" maxlength="1000" style="font-size:16px"
                                placeholder="Wajib untuk Minta Revisi / Ditolak..."></textarea>
                            @error('catatan_verifikasi')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Keputusan</button>
                    </form>
                @else
                    <p class="text-sm text-green-700 border-t pt-3">Laporan ini sudah disetujui (final).</p>
                @endif
            </div>
        @endforeach
    @endif

</x-layouts.shell>
