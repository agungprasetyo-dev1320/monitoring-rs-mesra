<x-layouts.shell title="Riwayat Laporan">

@php
    $statusOptions = [
        ''             => 'Semua',
        'menunggu'     => 'Menunggu',
        'minta_revisi' => 'Minta Revisi',
        'disetujui'    => 'Disetujui',
        'ditolak'      => 'Ditolak',
    ];

    $statusColors = [
        'menunggu'     => 'bg-yellow-100 text-yellow-700',
        'minta_revisi' => 'bg-orange-100 text-orange-700',
        'disetujui'    => 'bg-green-100 text-green-700',
        'ditolak'      => 'bg-red-100 text-red-700',
    ];

    $statusLabels = [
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

{{-- ═══ FILTER ═══ --}}
<div class="section-card mb-4">
    {{-- Tab Status --}}
    <div class="flex flex-wrap gap-2 mb-4">
        @foreach ($statusOptions as $value => $label)
            <a href="{{ route('petugas.riwayat.index', array_merge(request()->except(['status', 'page']), ['status' => $value])) }}"
               class="px-3 py-1.5 rounded-full text-sm font-medium border transition-colors
                      {{ $filterStatus === $value
                          ? 'bg-teal-700 text-white border-teal-700'
                          : 'bg-white text-gray-600 border-gray-300 hover:border-teal-500 hover:text-teal-700' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Pencarian & tanggal --}}
    <form method="GET" action="{{ route('petugas.riwayat.index') }}"
          class="flex flex-wrap gap-3 items-end">
        @if ($filterStatus !== '')
            <input type="hidden" name="status" value="{{ $filterStatus }}">
        @endif

        <div class="flex-1 min-w-0" style="min-width:160px; max-width:280px;">
            <label class="form-label text-xs">Nama Area</label>
            <input type="text" name="area" value="{{ $filterArea }}"
                   placeholder="Cari nama area..."
                   class="form-input">
        </div>

        <div style="min-width:140px;">
            <label class="form-label text-xs">Tanggal Tugas</label>
            <input type="date" name="tanggal" value="{{ $filterTanggal }}"
                   class="form-input">
        </div>

        <button type="submit" class="btn btn-primary btn-sm">Cari</button>

        @if ($adaFilter)
            <a href="{{ route('petugas.riwayat.index') }}"
               class="btn btn-secondary btn-sm">Reset</a>
        @endif
    </form>
</div>

{{-- ═══ TABEL ═══ --}}
@if ($laporans->isEmpty())
    <div class="section-card">
        <x-empty-state message="Tidak ada laporan yang sesuai." />
    </div>
@else
    {{-- Tabel — desktop --}}
    <div class="section-card hidden md:block p-0 overflow-hidden">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:72px;">Foto</th>
                    <th>Area &amp; Tanggal Tugas</th>
                    <th>Waktu Lapor</th>
                    <th>Catatan</th>
                    <th>Status</th>
                    <th style="width:80px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($laporans as $laporan)
                    @php
                        $foto  = $laporan->foto->first();
                        $warna = $statusColors[$laporan->status_laporan] ?? 'bg-gray-100 text-gray-600';
                        $label = $statusLabels[$laporan->status_laporan] ?? ucfirst($laporan->status_laporan);
                        $catatan = $laporan->catatan_pekerjaan
                            ? \Illuminate\Support\Str::limit($laporan->catatan_pekerjaan, 60)
                            : null;
                    @endphp
                    <tr>
                        {{-- Foto thumbnail --}}
                        <td class="px-3">
                            @if ($foto)
                                <img src="{{ $foto->url }}"
                                     alt="Foto"
                                     class="w-14 h-14 object-cover rounded-lg border border-gray-200 cursor-pointer"
                                     onclick="bukaModal({{ $laporan->id }})">
                            @else
                                <div class="w-14 h-14 rounded-lg bg-gray-100 border border-gray-200 flex items-center justify-center">
                                    <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                              d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                            @endif
                        </td>

                        {{-- Area & tanggal --}}
                        <td>
                            <div class="font-semibold text-gray-900 text-sm">
                                {{ $laporan->penugasan?->area?->nama_area ?? '-' }}
                            </div>
                            <div class="text-xs text-gray-500 mt-0.5">
                                {{ $laporan->penugasan?->tanggal_tugas?->format('d/m/Y') ?? '-' }}
                            </div>
                        </td>

                        {{-- Waktu lapor --}}
                        <td class="text-sm text-gray-700 whitespace-nowrap">
                            {{ $laporan->waktu_lapor?->format('d/m/Y H:i') ?? '-' }}
                        </td>

                        {{-- Catatan --}}
                        <td class="text-sm text-gray-600">
                            @if ($catatan)
                                {{ $catatan }}
                            @else
                                <span class="text-gray-400 italic">Tanpa catatan</span>
                            @endif
                        </td>

                        {{-- Status --}}
                        <td>
                            <span class="status-pill {{ $warna }}">{{ $label }}</span>
                        </td>

                        {{-- Aksi --}}
                        <td>
                            <button type="button"
                                    onclick="bukaModal({{ $laporan->id }})"
                                    class="btn btn-secondary btn-sm">
                                Detail
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Kartu — mobile --}}
    <div class="md:hidden space-y-3">
        @foreach ($laporans as $laporan)
            @php
                $foto  = $laporan->foto->first();
                $warna = $statusColors[$laporan->status_laporan] ?? 'bg-gray-100 text-gray-600';
                $label = $statusLabels[$laporan->status_laporan] ?? ucfirst($laporan->status_laporan);
                $catatan = $laporan->catatan_pekerjaan
                    ? \Illuminate\Support\Str::limit($laporan->catatan_pekerjaan, 80)
                    : null;
            @endphp
            <div class="section-card mb-0 flex gap-3 items-start">
                {{-- Foto --}}
                @if ($foto)
                    <img src="{{ $foto->url }}" alt="Foto"
                         class="w-14 h-14 object-cover rounded-lg border border-gray-200 shrink-0 cursor-pointer"
                         onclick="bukaModal({{ $laporan->id }})">
                @else
                    <div class="w-14 h-14 rounded-lg bg-gray-100 border border-gray-200 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                  d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                @endif

                {{-- Info --}}
                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-2 mb-1">
                        <span class="font-semibold text-sm text-gray-900">
                            {{ $laporan->penugasan?->area?->nama_area ?? '-' }}
                        </span>
                        <span class="status-pill {{ $warna }} shrink-0">{{ $label }}</span>
                    </div>
                    <div class="text-xs text-gray-500 mb-1">
                        {{ $laporan->penugasan?->tanggal_tugas?->format('d/m/Y') ?? '-' }}
                        &bull; {{ $laporan->waktu_lapor?->format('d/m/Y H:i') ?? '-' }}
                    </div>
                    <p class="text-xs text-gray-600 mb-2">
                        @if ($catatan)
                            {{ $catatan }}
                        @else
                            <span class="text-gray-400 italic">Tanpa catatan</span>
                        @endif
                    </p>
                    <button type="button"
                            onclick="bukaModal({{ $laporan->id }})"
                            class="btn btn-secondary btn-sm text-xs">
                        Lihat Detail
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Pagination --}}
    <div class="mt-4">
        {{ $laporans->links() }}
    </div>
@endif

{{-- ═══ MODAL DETAIL ═══ --}}
<div id="modal-detail"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden"
     style="background:rgba(0,0,0,0.55);"
     onclick="if(event.target===this) tutupModal()">

    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-screen overflow-y-auto"
         onclick="event.stopPropagation()">

        {{-- Header modal --}}
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-900 text-base" id="modal-judul">Detail Laporan</h3>
            <button type="button" onclick="tutupModal()"
                    class="text-gray-400 hover:text-gray-600 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Body modal --}}
        <div class="px-6 py-5 space-y-4">
            {{-- Status --}}
            <div class="flex items-center gap-3">
                <span class="text-sm font-medium text-gray-500">Status:</span>
                <span id="modal-status-pill" class="status-pill"></span>
            </div>

            {{-- Waktu lapor --}}
            <div>
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Waktu Lapor</div>
                <div id="modal-waktu" class="text-sm text-gray-800"></div>
            </div>

            {{-- Catatan --}}
            <div>
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Catatan Pekerjaan</div>
                <div id="modal-catatan" class="text-sm text-gray-800"></div>
            </div>

            {{-- Foto --}}
            <div id="modal-foto-wrap">
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-2">Foto Dokumentasi</div>
                <div id="modal-foto-grid" class="flex flex-wrap gap-2"></div>
            </div>

            {{-- Catatan supervisor --}}
            <div id="modal-verifikasi-wrap" class="hidden">
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Catatan Supervisor</div>
                <div id="modal-verifikasi" class="text-sm text-gray-800 p-3 bg-gray-50 rounded-lg border border-gray-200"></div>
                <div id="modal-verifikator" class="text-xs text-gray-400 mt-1"></div>
            </div>
        </div>

        {{-- Footer modal --}}
        <div class="px-6 pb-5" id="modal-footer">
            <button type="button" onclick="tutupModal()"
                    class="btn btn-secondary w-full">Tutup</button>
        </div>
    </div>
</div>

{{-- Data laporan untuk JS --}}
<script>
    const dataLaporans = @json($laporans->map(function ($l) use ($statusColors, $statusLabels) {
        return [
            'id'          => $l->id,
            'area'        => $l->penugasan?->area?->nama_area ?? '-',
            'tanggal'     => $l->penugasan?->tanggal_tugas?->format('d/m/Y') ?? '-',
            'waktu_lapor' => $l->waktu_lapor?->format('d/m/Y H:i') ?? '-',
            'catatan'     => $l->catatan_pekerjaan ?? null,
            'status'      => $l->status_laporan,
            'status_label'=> $statusLabels[$l->status_laporan] ?? ucfirst($l->status_laporan),
            'status_color'=> $statusColors[$l->status_laporan] ?? 'bg-gray-100 text-gray-600',
            'fotos'       => $l->foto->map(fn ($f) => $f->url)->values()->toArray(),
            'verifikasi'  => $l->verifikasi ? [
                'catatan'    => $l->verifikasi->catatan_verifikasi,
                'supervisor' => $l->verifikasi->supervisor?->nama_lengkap ?? '-',
                'waktu'      => $l->verifikasi->waktu_verifikasi?->format('d/m/Y H:i') ?? '-',
            ] : null,
            'url_tugas'   => $l->id_penugasan
                ? route('petugas.tugas.show', $l->id_penugasan)
                : null,
        ];
    })->keyBy('id'));

    function bukaModal(id) {
        const d = dataLaporans[id];
        if (!d) return;

        document.getElementById('modal-judul').textContent = d.area + ' — ' + d.tanggal;

        // Status
        const pill = document.getElementById('modal-status-pill');
        pill.textContent = d.status_label;
        pill.className = 'status-pill ' + d.status_color;

        // Waktu
        document.getElementById('modal-waktu').textContent = d.waktu_lapor;

        // Catatan
        const catatanEl = document.getElementById('modal-catatan');
        if (d.catatan) {
            catatanEl.textContent = d.catatan;
            catatanEl.classList.remove('text-gray-400', 'italic');
        } else {
            catatanEl.textContent = 'Tanpa catatan';
            catatanEl.classList.add('text-gray-400', 'italic');
        }

        // Foto
        const grid = document.getElementById('modal-foto-grid');
        const wrap = document.getElementById('modal-foto-wrap');
        grid.innerHTML = '';
        if (d.fotos.length > 0) {
            wrap.classList.remove('hidden');
            d.fotos.forEach(url => {
                const a = document.createElement('a');
                a.href = url;
                a.target = '_blank';
                const img = document.createElement('img');
                img.src = url;
                img.className = 'w-24 h-24 object-cover rounded-xl border border-gray-200 hover:opacity-90 transition-opacity';
                img.alt = 'Foto dokumentasi';
                a.appendChild(img);
                grid.appendChild(a);
            });
        } else {
            wrap.classList.add('hidden');
        }

        // Verifikasi supervisor
        const vWrap = document.getElementById('modal-verifikasi-wrap');
        if (d.verifikasi && d.verifikasi.catatan) {
            vWrap.classList.remove('hidden');
            document.getElementById('modal-verifikasi').textContent = d.verifikasi.catatan;
            document.getElementById('modal-verifikator').textContent =
                'oleh ' + d.verifikasi.supervisor + ' · ' + d.verifikasi.waktu;
        } else {
            vWrap.classList.add('hidden');
        }

        // Footer: tombol perbaiki jika minta_revisi
        const footer = document.getElementById('modal-footer');
        footer.innerHTML = '';
        if (d.status === 'minta_revisi' && d.url_tugas) {
            const a = document.createElement('a');
            a.href = d.url_tugas;
            a.className = 'btn btn-primary w-full mb-2';
            a.textContent = 'Perbaiki Laporan';
            footer.appendChild(a);
        }
        const tutup = document.createElement('button');
        tutup.type = 'button';
        tutup.onclick = tutupModal;
        tutup.className = 'btn btn-secondary w-full';
        tutup.textContent = 'Tutup';
        footer.appendChild(tutup);

        document.getElementById('modal-detail').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function tutupModal() {
        document.getElementById('modal-detail').classList.add('hidden');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') tutupModal();
    });
</script>

</x-layouts.shell>
