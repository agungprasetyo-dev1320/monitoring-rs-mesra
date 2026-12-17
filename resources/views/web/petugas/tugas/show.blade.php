<x-layouts.shell title="Detail Tugas">

<div class="page-header">
    <div>
        <a href="{{ route('petugas.tugas.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali ke Daftar Tugas</a>
        <h1 class="page-title mt-1">Detail Tugas</h1>
    </div>
</div>

{{-- Info Penugasan --}}
<div class="section-card">
    <h2 class="section-title">Informasi Tugas</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Area</div>
            <div class="font-semibold text-gray-900">{{ $penugasan->area?->nama_area ?? '-' }}</div>
            <div class="text-sm text-gray-500">{{ $penugasan->area?->kode_area ?? '' }} &bull; {{ $penugasan->area?->lokasi ?? '' }}</div>
        </div>
        <div>
            <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Status</div>
            <x-status-pill :status="$penugasan->status_penugasan" />
        </div>
        <div>
            <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Tanggal</div>
            <div class="text-gray-900">{{ $penugasan->tanggal_tugas->format('d F Y') }}</div>
        </div>
        <div>
            <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Jam Rencana</div>
            <div class="text-gray-900">{{ $penugasan->jam_mulai_rencana }} &ndash; {{ $penugasan->jam_selesai_rencana }}</div>
        </div>
        @if ($penugasan->instruksi)
            <div class="md:col-span-2">
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Instruksi</div>
                <div class="text-gray-900 text-sm">{{ $penugasan->instruksi }}</div>
            </div>
        @endif
    </div>
</div>

{{-- Form Mulai Kerja --}}
@if ($penugasan->status_penugasan === 'dijadwalkan')
    <div class="section-card">
        <h2 class="section-title">Mulai Pekerjaan</h2>
        <p class="text-sm text-gray-500 mb-4">Pindai atau masukkan kode QR yang tertera pada area kebersihan untuk memulai tugas.</p>
        @if (session('flash_error'))
            <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm border border-red-200">
                {{ session('flash_error') }}
            </div>
        @endif
        <form action="{{ route('petugas.tugas.mulai', $penugasan) }}" method="POST" class="flex gap-3 items-end flex-wrap">
            @csrf
            <div class="flex-1 min-w-0" style="max-width:360px">
                <label class="form-label">Kode QR Area <span class="text-red-500">*</span></label>
                <input type="text" name="qr_code_data" class="form-input"
                       placeholder="Contoh: AREA-IGD-AB12CD34" required value="{{ old('qr_code_data') }}">
            </div>
            <button type="submit" class="btn btn-primary">Mulai Pekerjaan</button>
        </form>
    </div>
@endif

{{-- Laporan Pekerjaan --}}
<div class="section-card">
    <div class="flex items-center justify-between mb-4">
        <h2 class="section-title mb-0">Laporan Pekerjaan</h2>
        @if ($penugasan->status_penugasan === 'dikerjakan')
            <span class="text-xs text-green-700 bg-green-50 px-3 py-1 rounded-full font-medium">Tugas sedang dikerjakan</span>
        @endif
    </div>

    @if ($penugasan->laporanPekerjaan->isEmpty())
        <x-empty-state message="Belum ada laporan pekerjaan untuk tugas ini." />
    @else
        <div class="space-y-4">
            @foreach ($penugasan->laporanPekerjaan as $laporan)
                <div class="border border-gray-200 rounded-xl p-4">
                    <div class="flex items-center justify-between mb-3">
                        <div class="text-sm text-gray-500">{{ $laporan->waktu_lapor?->format('d/m/Y H:i') ?? '-' }}</div>
                        <x-status-pill :status="$laporan->status_laporan" />
                    </div>
                    @if ($laporan->catatan_pekerjaan)
                        <p class="text-sm text-gray-700 mb-3">{{ $laporan->catatan_pekerjaan }}</p>
                    @endif
                    @if ($laporan->foto->isNotEmpty())
                        <div class="flex flex-wrap gap-2 mb-3">
                            @foreach ($laporan->foto as $foto)
                                <a href="{{ Storage::disk('public')->url($foto->path) }}" target="_blank">
                                    <img src="{{ Storage::disk('public')->url($foto->path) }}"
                                         class="w-20 h-20 object-cover rounded-lg border border-gray-200" alt="Foto">
                                </a>
                            @endforeach
                        </div>
                    @endif
                    @if ($laporan->verifikasi)
                        <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-xs font-semibold text-gray-600">Verifikasi Supervisor:</span>
                                <x-status-pill :status="$laporan->verifikasi->status_verifikasi" />
                            </div>
                            @if ($laporan->verifikasi->catatan_verifikasi)
                                <p class="text-sm text-gray-700">{{ $laporan->verifikasi->catatan_verifikasi }}</p>
                            @endif
                            <p class="text-xs text-gray-400 mt-1">
                                oleh {{ $laporan->verifikasi->supervisor?->nama_lengkap ?? '-' }}
                                &bull; {{ $laporan->verifikasi->waktu_verifikasi?->format('d/m/Y H:i') ?? '-' }}
                            </p>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- Form kirim laporan --}}
    @if ($penugasan->status_penugasan === 'dikerjakan')
        <div class="mt-6 pt-6 border-t border-gray-200">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Kirim Laporan Pekerjaan</h3>
            <form action="{{ route('petugas.laporan.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id_penugasan" value="{{ $penugasan->id }}">
                <div class="form-group">
                    <label class="form-label">Catatan Pekerjaan</label>
                    <textarea name="catatan_pekerjaan" class="form-input" rows="3"
                              placeholder="Deskripsikan pekerjaan yang telah dilakukan...">{{ old('catatan_pekerjaan') }}</textarea>
                    @error('catatan_pekerjaan')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Foto Dokumentasi <span class="text-red-500">*</span></label>
                    <input type="file" name="foto[]" class="form-input" multiple required
                           accept="image/jpeg,image/png,image/webp">
                    <p class="text-xs text-gray-500 mt-1">JPEG/PNG/WEBP, maks. 5 MB per file</p>
                    @error('foto')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                    @error('foto.*')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn btn-primary">Kirim Laporan</button>
            </form>
        </div>
    @endif
</div>

</x-layouts.shell>
