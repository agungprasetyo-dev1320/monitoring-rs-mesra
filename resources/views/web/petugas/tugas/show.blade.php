<x-layouts.shell title="Detail Tugas">

@php
    $today        = $now->toDateString();
    $tglTugas     = $penugasan->tanggal_tugas->toDateString();
    $nowMenit     = (int) $now->format('H') * 60 + (int) $now->format('i');
    $mulaiMenit   = (int) substr($penugasan->jam_mulai_rencana, 0, 2) * 60
                  + (int) substr($penugasan->jam_mulai_rencana, 3, 2);
    $selesaiMenit = (int) substr($penugasan->jam_selesai_rencana, 0, 2) * 60
                  + (int) substr($penugasan->jam_selesai_rencana, 3, 2);
    $jamMulaiStr   = substr($penugasan->jam_mulai_rencana, 0, 5);
    $jamSelesaiStr = substr($penugasan->jam_selesai_rencana, 0, 5);
    $statusDb      = $penugasan->status_penugasan;

    // Kondisi waktu
    $hariIni          = $tglTugas === $today;
    $sudahLewatHari   = $tglTugas < $today;
    $belumWaktunya    = $hariIni && $nowMenit < $mulaiMenit;
    $dalamSesi        = $hariIni && $nowMenit >= $mulaiMenit && $nowMenit <= $selesaiMenit;
    $lewatJamSelesai  = $hariIni && $nowMenit > $selesaiMenit;

    // Apakah bisa mulai
    $bisaMulai = $statusDb === 'dijadwalkan' && $hariIni && $nowMenit >= $mulaiMenit;

    // Apakah bisa lapor (antara jam mulai–selesai atau terlambat di hari yang sama)
    $bisaLapor = $statusDb === 'dikerjakan' && $hariIni;

    // Apakah ada laporan yang bisa direvisi (minta_revisi)
    $laporanRevisi = $penugasan->laporanPekerjaan->firstWhere('status_laporan', 'minta_revisi');
@endphp

<div class="page-header">
    <div>
        <a href="{{ route('petugas.tugas.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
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
            <x-status-pill :status="$statusEfektif" />
        </div>
        <div>
            <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Tanggal</div>
            <div class="text-gray-900">{{ $penugasan->tanggal_tugas->format('d F Y') }}</div>
        </div>
        <div>
            <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Jam Rencana</div>
            <div class="text-gray-900">{{ $jamMulaiStr }} &ndash; {{ $jamSelesaiStr }}</div>
        </div>
        @if ($penugasan->instruksi)
            <div class="md:col-span-2">
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Instruksi</div>
                <div class="text-gray-900 text-sm">{{ $penugasan->instruksi }}</div>
            </div>
        @endif
    </div>
</div>

{{-- ═══ MULAI PEKERJAAN ═══ --}}
@if ($statusDb === 'dijadwalkan' && $hariIni)
    <div class="section-card">
        <h2 class="section-title">Mulai Pekerjaan</h2>

        @if ($belumWaktunya)
            {{-- Belum waktunya: tombol nonaktif --}}
            <div class="flex items-center gap-3 p-3 rounded-lg bg-amber-50 border border-amber-200 mb-4">
                <svg class="w-5 h-5 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="text-sm text-amber-700">Belum waktunya, mulai pukul <strong>{{ $jamMulaiStr }}</strong>.</span>
            </div>
            <button type="button" class="btn btn-primary opacity-50 cursor-not-allowed" disabled>
                Mulai Pekerjaan
            </button>

        @else
            {{-- Sudah waktunya atau lewat jam selesai tapi hari sama --}}
            @if ($lewatJamSelesai)
                <div class="flex items-center gap-3 p-3 rounded-lg bg-red-50 border border-red-200 mb-4">
                    <svg class="w-5 h-5 text-red-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                    <span class="text-sm text-red-700">Waktu tugas sudah lewat (pukul {{ $jamSelesaiStr }}). Laporan tetap tercatat terlambat.</span>
                </div>
            @endif

            <p class="text-sm text-gray-500 mb-4">Pindai QR Code pada area kebersihan atau masukkan kode secara manual untuk memulai tugas.</p>
            @if (session('flash_error'))
                <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm border border-red-200">
                    {{ session('flash_error') }}
                </div>
            @endif

            {{-- QR Scanner --}}
            <div x-data="qrScanner()" class="mb-4">
                {{-- Tombol buka scanner --}}
                <button type="button" @click="toggleScanner()"
                        class="btn btn-secondary btn-sm mb-3 inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                    </svg>
                    <span x-text="scanning ? 'Tutup Kamera' : 'Scan QR dengan Kamera'"></span>
                </button>

                {{-- Area kamera --}}
                <div x-show="scanning" x-transition class="mb-3">
                    <div class="rounded-xl overflow-hidden border border-gray-200 bg-black" style="max-width:360px;">
                        <div id="qr-reader" style="width:100%;"></div>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Arahkan kamera ke QR Code area kebersihan.</p>
                </div>

                {{-- Notif hasil scan --}}
                <div x-show="scanResult" x-transition
                     class="mb-3 p-3 rounded-lg bg-green-50 border border-green-200 flex items-center gap-2 text-green-700 text-sm"
                     style="max-width:360px;">
                    <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span>QR berhasil dipindai: <strong x-text="scanResult"></strong></span>
                </div>
            </div>

            <form action="{{ route('petugas.tugas.mulai', $penugasan) }}" method="POST"
                  class="flex gap-3 items-end flex-wrap" id="form-mulai-tugas">
                @csrf
                <div class="flex-1 min-w-0" style="max-width:360px">
                    <label class="form-label">Kode QR Area <span class="text-red-500">*</span></label>
                    <input type="text" name="qr_code_data" id="qr_code_data_input" class="form-input"
                           placeholder="Contoh: AREA-IGD-AB12CD34" required value="{{ old('qr_code_data') }}">
                </div>
                <button type="submit" class="btn btn-primary">Mulai Pekerjaan</button>
            </form>

            {{-- html5-qrcode CDN --}}
            <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
            <script>
                function qrScanner() {
                    return {
                        scanning: false,
                        scanResult: '',
                        scanner: null,

                        toggleScanner() {
                            if (this.scanning) {
                                this.stopScanner();
                            } else {
                                this.startScanner();
                            }
                        },

                        startScanner() {
                            this.scanning = true;
                            this.scanResult = '';

                            this.$nextTick(() => {
                                this.scanner = new Html5Qrcode('qr-reader');
                                const config = {
                                    fps: 10,
                                    qrbox: { width: 250, height: 250 },
                                    aspectRatio: 1.0,
                                };
                                this.scanner.start(
                                    { facingMode: 'environment' },
                                    config,
                                    (decodedText) => {
                                        this.onScanSuccess(decodedText);
                                    },
                                    () => {}
                                ).catch(() => {
                                    this.scanning = false;
                                    alert('Tidak dapat mengakses kamera. Pastikan izin kamera diizinkan di browser.');
                                });
                            });
                        },

                        onScanSuccess(decodedText) {
                            this.scanResult = decodedText;
                            document.getElementById('qr_code_data_input').value = decodedText;
                            this.stopScanner();
                        },

                        stopScanner() {
                            if (this.scanner) {
                                this.scanner.stop().then(() => {
                                    this.scanner.clear();
                                    this.scanner = null;
                                }).catch(() => {});
                            }
                            this.scanning = false;
                        },
                    };
                }
            </script>
        @endif
    </div>

@elseif ($statusDb === 'dijadwalkan' && $sudahLewatHari)
    {{-- Tanggal sudah lewat, belum sempat dimulai --}}
    <div class="section-card">
        <div class="flex items-center gap-3 p-3 rounded-lg bg-red-50 border border-red-200">
            <svg class="w-5 h-5 text-red-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
            </svg>
            <span class="text-sm text-red-700">Tugas tidak dapat dikerjakan. Tanggal penugasan sudah lewat.</span>
        </div>
    </div>
@endif

{{-- ═══ LAPORAN PEKERJAAN ═══ --}}
<div class="section-card">
    <div class="flex items-center justify-between mb-4">
        <h2 class="section-title mb-0">Laporan Pekerjaan</h2>
        @if ($bisaLapor)
            @if ($dalamSesi)
                <span class="text-xs text-green-700 bg-green-50 px-3 py-1 rounded-full font-medium">Tugas sedang dikerjakan</span>
            @elseif ($lewatJamSelesai)
                <span class="text-xs text-red-700 bg-red-50 px-3 py-1 rounded-full font-medium">Terlambat — laporan masih bisa dikirim</span>
            @endif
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
                                <img src="{{ $foto->url }}"
                                     onclick="bukaLightbox('{{ $foto->url }}')"
                                     class="w-20 h-20 object-cover rounded-lg border border-gray-200 cursor-pointer hover:opacity-90 transition-opacity" alt="Foto">
                            @endforeach
                        </div>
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

    {{-- Form kirim laporan (hari yang sama, status dikerjakan, belum lewat tanggal) --}}
    @if ($bisaLapor)
        <div class="mt-6 pt-6 border-t border-gray-200">
            @if ($lewatJamSelesai)
                <div class="flex items-center gap-2 mb-4 p-3 rounded-lg bg-amber-50 border border-amber-200">
                    <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                    <span class="text-sm text-amber-700">Jam selesai sudah lewat. Laporan ini akan tercatat terlambat.</span>
                </div>
            @endif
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
                    @error('sesi')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn btn-primary">Kirim Laporan</button>
            </form>
        </div>
    @elseif ($sudahLewatHari && $statusDb === 'dikerjakan')
        {{-- Dikerjakan tapi tanggal sudah lewat: hanya tampilkan info --}}
        <div class="mt-4 pt-4 border-t border-gray-200 flex items-center gap-3 p-3 rounded-lg bg-red-50 border border-red-200">
            <svg class="w-5 h-5 text-red-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 115.636 5.636m12.728 12.728L5.636 5.636"/>
            </svg>
            <span class="text-sm text-red-700">Laporan tidak dapat dikirim. Tanggal penugasan sudah lewat.</span>
        </div>
    @endif

    {{-- Laporan yang diminta revisi: tetap bisa diperbaiki --}}
    @if ($laporanRevisi)
        <div class="mt-6 pt-6 border-t border-gray-200">
            <div class="flex items-center gap-2 mb-4 p-3 rounded-lg bg-orange-50 border border-orange-200">
                <svg class="w-4 h-4 text-orange-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                <span class="text-sm text-orange-700 font-medium">Supervisor meminta revisi laporan. Silakan perbarui laporan di bawah.</span>
            </div>
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Perbarui Laporan #{{ $laporanRevisi->id }}</h3>
            <form action="{{ route('petugas.laporan.update', $laporanRevisi) }}"
                  method="POST" enctype="multipart/form-data">
                @csrf
                @method('POST')
                <div class="form-group">
                    <label class="form-label">Catatan Pekerjaan</label>
                    <textarea name="catatan_pekerjaan" class="form-input" rows="3">{{ old('catatan_pekerjaan', $laporanRevisi->catatan_pekerjaan) }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Tambah Foto Baru</label>
                    <input type="file" name="foto_baru[]" class="form-input" multiple
                           accept="image/jpeg,image/png,image/webp">
                    <p class="text-xs text-gray-500 mt-1">JPEG/PNG/WEBP, maks. 5 MB per file</p>
                </div>
                <button type="submit" class="btn btn-primary">Simpan Revisi</button>
            </form>
        </div>
    @endif
</div>

{{-- Lightbox foto --}}
<div id="lightbox"
     class="fixed inset-0 z-50 hidden items-center justify-center"
     style="background:rgba(0,0,0,0.85);"
     onclick="tutupLightbox()">
    <button type="button"
            onclick="tutupLightbox()"
            class="absolute top-4 right-5 text-white text-3xl leading-none opacity-80 hover:opacity-100"
            style="font-size:2rem;">&times;</button>
    <img id="lightbox-img"
         src=""
         alt="Foto besar"
         class="max-w-full max-h-screen rounded-xl shadow-2xl"
         style="max-width:90vw; max-height:90vh; object-fit:contain;"
         onclick="event.stopPropagation()">
</div>

<script>
    function bukaLightbox(url) {
        const lb = document.getElementById('lightbox');
        document.getElementById('lightbox-img').src = url;
        lb.classList.remove('hidden');
        lb.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }
    function tutupLightbox() {
        const lb = document.getElementById('lightbox');
        lb.classList.add('hidden');
        lb.classList.remove('flex');
        document.body.style.overflow = '';
    }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') tutupLightbox(); });
</script>

</x-layouts.shell>
