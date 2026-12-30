<x-layouts.shell title="Riwayat Laporan">

@php
    $statusOptions = [
        ''             => 'Semua',
        'menunggu'     => 'Menunggu',
        'minta_revisi' => 'Minta Revisi',
        'disetujui'    => 'Disetujui',
        'ditolak'      => 'Ditolak',
    ];
    $adaFilter = $filterStatus !== '' || $filterArea !== '' || $filterTanggal !== '';
@endphp

<div class="page-header">
    <h1 class="page-title">Riwayat Laporan Pekerjaan</h1>
</div>

<div class="section-card" style="padding:1rem 1.25rem;">

    {{-- ═══ FILTER BAR (satu baris) ═══ --}}
    <form method="GET" action="{{ route('petugas.riwayat.index') }}">
        <div class="flex flex-wrap items-center gap-2 mb-3">

            {{-- Tab status --}}
            @foreach ($statusOptions as $value => $label)
                <button type="submit" name="status" value="{{ $value }}"
                        onclick="this.form.dataset.submittedStatus='{{ $value }}'"
                        class="px-3 py-1.5 rounded-full text-sm font-medium border transition-colors whitespace-nowrap
                               {{ $filterStatus === $value
                                   ? 'bg-teal-700 text-white border-teal-700'
                                   : 'bg-white text-gray-600 border-gray-300 hover:border-teal-500 hover:text-teal-700' }}">
                    {{ $label }}
                </button>
            @endforeach

            {{-- Spacer --}}
            <div class="flex-1"></div>

            {{-- Cari area --}}
            <input type="hidden" name="status" value="{{ $filterStatus }}">
            <input type="text" name="area" value="{{ $filterArea }}"
                   placeholder="Cari area..."
                   class="form-input" style="width:160px; padding:0.4rem 0.75rem; font-size:0.875rem;">

            {{-- Tanggal --}}
            <input type="date" name="tanggal" value="{{ $filterTanggal }}"
                   class="form-input" style="width:150px; padding:0.4rem 0.75rem; font-size:0.875rem;"
                   onchange="this.form.submit()">

            {{-- Tombol cari (muncul jika ada nilai di area) --}}
            @if ($filterArea !== '')
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            @endif

            {{-- Reset --}}
            @if ($adaFilter)
                <a href="{{ route('petugas.riwayat.index') }}"
                   class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </div>
    </form>

    {{-- ═══ TABEL ═══ --}}
    @if ($laporans->isEmpty())
        <div class="text-center py-10 text-gray-400 text-sm">Tidak ada laporan yang sesuai.</div>
    @else
        {{-- Desktop --}}
        <div class="hidden md:block overflow-x-auto -mx-1">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:64px;">Foto</th>
                        <th>Area</th>
                        <th>Waktu Lapor</th>
                        <th>Catatan</th>
                        <th>Status</th>
                        <th style="width:72px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($laporans as $laporan)
                        @php
                            $d     = $laporanData[$laporan->id];
                            $foto  = $laporan->foto->first();
                        @endphp
                        <tr>
                            {{-- Foto --}}
                            <td style="padding:0.5rem 0.75rem;">
                                @if ($foto)
                                    <img src="{{ $foto->url }}" alt="Foto"
                                         onclick="bukaModal({{ $laporan->id }})"
                                         class="rounded-lg border border-gray-200 object-cover cursor-pointer"
                                         style="width:48px;height:48px;">
                                @else
                                    <div class="rounded-lg border border-gray-200 bg-gray-100 flex items-center justify-center text-gray-400 text-xs"
                                         style="width:48px;height:48px;">Foto</div>
                                @endif
                            </td>

                            {{-- Area --}}
                            <td>
                                <div class="font-semibold text-gray-900 text-sm leading-tight">{{ $d['area'] }}</div>
                                <div class="text-xs text-gray-400">Tugas {{ $d['tanggal'] }}</div>
                            </td>

                            {{-- Waktu lapor --}}
                            <td class="text-sm text-gray-700 whitespace-nowrap">
                                Dilaporkan {{ $laporan->waktu_lapor?->format('d/m, H:i') ?? '-' }}
                            </td>

                            {{-- Catatan --}}
                            <td class="text-sm text-gray-600">
                                @if ($d['catatan'])
                                    {{ \Illuminate\Support\Str::limit($d['catatan'], 50) }}
                                @else
                                    <span class="text-gray-400 italic">Tanpa catatan</span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td>
                                <span class="status-pill {{ $d['status_color'] }}">{{ $d['status_label'] }}</span>
                            </td>

                            {{-- Aksi --}}
                            <td>
                                <button type="button" onclick="bukaModal({{ $laporan->id }})"
                                        class="btn btn-secondary btn-sm">Detail</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile: kartu kompak --}}
        <div class="md:hidden space-y-2 mt-1">
            @foreach ($laporans as $laporan)
                @php
                    $d    = $laporanData[$laporan->id];
                    $foto = $laporan->foto->first();
                @endphp
                <div class="flex items-center gap-3 p-3 rounded-xl border border-gray-100 bg-gray-50">
                    @if ($foto)
                        <img src="{{ $foto->url }}" alt="Foto"
                             onclick="bukaModal({{ $laporan->id }})"
                             class="rounded-lg border border-gray-200 object-cover shrink-0 cursor-pointer"
                             style="width:48px;height:48px;">
                    @else
                        <div class="rounded-lg border border-gray-200 bg-white flex items-center justify-center text-gray-400 text-xs shrink-0"
                             style="width:48px;height:48px;">Foto</div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-sm text-gray-900 truncate">{{ $d['area'] }}</span>
                            <span class="status-pill {{ $d['status_color'] }} shrink-0" style="font-size:0.7rem;">{{ $d['status_label'] }}</span>
                        </div>
                        <div class="text-xs text-gray-400">Tugas {{ $d['tanggal'] }} · {{ $laporan->waktu_lapor?->format('d/m H:i') }}</div>
                        @if ($d['catatan'])
                            <div class="text-xs text-gray-600 truncate">{{ $d['catatan'] }}</div>
                        @endif
                    </div>
                    <button type="button" onclick="bukaModal({{ $laporan->id }})"
                            class="btn btn-secondary btn-sm shrink-0" style="font-size:0.75rem;">Detail</button>
                </div>
            @endforeach
        </div>

        {{-- Pagination --}}
        <div class="mt-3">
            {{ $laporans->links() }}
        </div>
    @endif
</div>

{{-- ═══ MODAL DETAIL ═══ --}}
<div id="modal-detail"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden"
     style="background:rgba(0,0,0,0.5);"
     onclick="if(event.target===this)tutupModal()">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md max-h-screen overflow-y-auto"
         onclick="event.stopPropagation()">

        {{-- Header --}}
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <div>
                <h3 class="font-semibold text-gray-900 text-sm" id="modal-judul">Detail Laporan</h3>
                <div class="text-xs text-gray-400 mt-0.5" id="modal-sub"></div>
            </div>
            <button type="button" onclick="tutupModal()" class="text-gray-400 hover:text-gray-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Body --}}
        <div class="px-5 py-4 space-y-4">
            <div class="flex items-center gap-2">
                <span class="text-xs text-gray-500">Status:</span>
                <span id="modal-status-pill" class="status-pill"></span>
            </div>

            <div id="modal-foto-wrap">
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-2">Foto</div>
                <div id="modal-foto-grid" class="flex flex-wrap gap-2"></div>
            </div>

            <div>
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Catatan</div>
                <div id="modal-catatan" class="text-sm text-gray-800"></div>
            </div>

            <div id="modal-verifikasi-wrap" class="hidden p-3 bg-gray-50 rounded-xl border border-gray-200">
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Catatan Supervisor</div>
                <div id="modal-verifikasi" class="text-sm text-gray-800"></div>
                <div id="modal-verifikator" class="text-xs text-gray-400 mt-1"></div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="px-5 pb-5" id="modal-footer"></div>
    </div>
</div>

<script>
    const dataLaporans = @json($laporanData);

    function bukaModal(id) {
        const d = dataLaporans[id];
        if (!d) return;

        document.getElementById('modal-judul').textContent = d.area;
        document.getElementById('modal-sub').textContent   = 'Tugas ' + d.tanggal + ' · Dilaporkan ' + d.waktu_lapor;

        const pill = document.getElementById('modal-status-pill');
        pill.textContent = d.status_label;
        pill.className   = 'status-pill ' + d.status_color;

        // Foto
        const grid = document.getElementById('modal-foto-grid');
        const wrap = document.getElementById('modal-foto-wrap');
        grid.innerHTML = '';
        if (d.fotos.length > 0) {
            wrap.classList.remove('hidden');
            d.fotos.forEach(url => {
                const a   = document.createElement('a');
                a.href    = url;
                a.target  = '_blank';
                const img = document.createElement('img');
                img.src   = url;
                img.className = 'rounded-xl border border-gray-200 object-cover hover:opacity-90 transition-opacity';
                img.style.cssText = 'width:88px;height:88px;';
                img.alt   = 'Foto';
                a.appendChild(img);
                grid.appendChild(a);
            });
        } else {
            wrap.classList.add('hidden');
        }

        // Catatan
        const catatanEl = document.getElementById('modal-catatan');
        if (d.catatan) {
            catatanEl.textContent = d.catatan;
            catatanEl.className   = 'text-sm text-gray-800';
        } else {
            catatanEl.textContent = 'Tanpa catatan';
            catatanEl.className   = 'text-sm text-gray-400 italic';
        }

        // Verifikasi supervisor
        const vWrap = document.getElementById('modal-verifikasi-wrap');
        if (d.verifikasi && d.verifikasi.catatan) {
            vWrap.classList.remove('hidden');
            document.getElementById('modal-verifikasi').textContent  = d.verifikasi.catatan;
            document.getElementById('modal-verifikator').textContent = 'oleh ' + d.verifikasi.supervisor + ' · ' + d.verifikasi.waktu;
        } else {
            vWrap.classList.add('hidden');
        }

        // Footer
        const footer = document.getElementById('modal-footer');
        footer.innerHTML = '';
        if (d.status === 'minta_revisi' && d.url_tugas) {
            const a       = document.createElement('a');
            a.href        = d.url_tugas;
            a.className   = 'btn btn-primary w-full mb-2';
            a.textContent = 'Perbaiki Laporan';
            footer.appendChild(a);
        }
        const tutup       = document.createElement('button');
        tutup.type        = 'button';
        tutup.onclick     = tutupModal;
        tutup.className   = 'btn btn-secondary w-full';
        tutup.textContent = 'Tutup';
        footer.appendChild(tutup);

        document.getElementById('modal-detail').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function tutupModal() {
        document.getElementById('modal-detail').classList.add('hidden');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', e => { if (e.key === 'Escape') tutupModal(); });
</script>

</x-layouts.shell>
