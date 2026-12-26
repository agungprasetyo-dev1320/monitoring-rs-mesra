<x-layouts.shell title="Tugas Saya">

<div class="page-header">
    <h1 class="page-title">Tugas Saya</h1>
</div>

{{-- ═══ TAB ═══ --}}
<div class="section-card mb-0 pb-0" style="border-bottom-left-radius:0;border-bottom-right-radius:0;border-bottom:none;">
    <div class="flex gap-1" style="border-bottom:2px solid #e2e8f0;margin:0 -1.5rem;padding:0 1.5rem;">
        <a href="{{ route('petugas.tugas.index', ['tab' => 'hari_ini']) }}"
           class="tab-btn {{ $tab === 'hari_ini' ? 'tab-active' : '' }}">
            Tugas Hari Ini
            <span class="tab-badge">{{ $now->translatedFormat('d/m/Y') }}</span>
        </a>
        <a href="{{ route('petugas.tugas.index', ['tab' => 'riwayat']) }}"
           class="tab-btn {{ $tab === 'riwayat' ? 'tab-active' : '' }}">
            Riwayat
        </a>
    </div>
</div>

{{-- ═══ FILTER — Hari Ini ═══ --}}
@if ($tab === 'hari_ini')
    <div class="section-card mb-4" style="border-top-left-radius:0;border-top-right-radius:0;">
        <form method="GET" action="{{ route('petugas.tugas.index') }}" class="flex flex-wrap gap-3 items-end">
            <input type="hidden" name="tab" value="hari_ini">
            <div>
                <label class="form-label text-xs">Status</label>
                <select name="status" class="form-select" style="width:160px">
                    <option value="">Semua Status</option>
                    <option value="dijadwalkan" @selected(($filterHariIni['status'] ?? '') === 'dijadwalkan')>Dijadwalkan</option>
                    <option value="dikerjakan"  @selected(($filterHariIni['status'] ?? '') === 'dikerjakan')>Dikerjakan</option>
                    <option value="selesai"     @selected(($filterHariIni['status'] ?? '') === 'selesai')>Selesai</option>
                    <option value="terlambat"   @selected(($filterHariIni['status'] ?? '') === 'terlambat')>Terlambat</option>
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Cari Area</label>
                <input type="text" name="q" class="form-input" style="width:200px"
                       placeholder="Nama area..." value="{{ $filterHariIni['q'] ?? '' }}">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="{{ route('petugas.tugas.index', ['tab' => 'hari_ini']) }}" class="btn btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

{{-- ═══ FILTER — Riwayat ═══ --}}
@else
    <div class="section-card mb-4" style="border-top-left-radius:0;border-top-right-radius:0;">
        <form method="GET" action="{{ route('petugas.tugas.index') }}" class="flex flex-wrap gap-3 items-end">
            <input type="hidden" name="tab" value="riwayat">
            <div>
                <label class="form-label text-xs">Status</label>
                <select name="status" class="form-select" style="width:160px">
                    <option value="">Semua Status</option>
                    <option value="dijadwalkan" @selected(($filterRiwayat['status'] ?? '') === 'dijadwalkan')>Dijadwalkan</option>
                    <option value="dikerjakan"  @selected(($filterRiwayat['status'] ?? '') === 'dikerjakan')>Dikerjakan</option>
                    <option value="selesai"     @selected(($filterRiwayat['status'] ?? '') === 'selesai')>Selesai</option>
                    <option value="terlambat"   @selected(($filterRiwayat['status'] ?? '') === 'terlambat')>Terlambat</option>
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Cari Area</label>
                <input type="text" name="q" class="form-input" style="width:200px"
                       placeholder="Nama area..." value="{{ $filterRiwayat['q'] ?? '' }}">
            </div>
            <div>
                <label class="form-label text-xs">Tanggal</label>
                <input type="date" name="tanggal" class="form-input" style="width:155px"
                       value="{{ $filterRiwayat['tanggal'] ?? '' }}">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="{{ route('petugas.tugas.index', ['tab' => 'riwayat']) }}" class="btn btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
@endif

{{-- ═══ TABEL ═══ --}}
@if ($penugasans->isEmpty())
    <x-empty-state message="Tidak ada tugas{{ $tab === 'hari_ini' ? ' untuk hari ini' : ' dalam riwayat' }}." />
@else
    @php
        $nowMenit = (int) $now->format('H') * 60 + (int) $now->format('i');
        $today    = $now->toDateString();
    @endphp

    <x-table-card>
        <thead>
            <tr>
                @if ($tab === 'riwayat')
                    <th>Tanggal</th>
                @endif
                <th>Area</th>
                <th>Jam</th>
                <th>Status</th>
                <th style="width:90px">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($penugasans as $penugasan)
                @php
                    $tglTugas   = $penugasan->tanggal_tugas->toDateString();
                    $mulaiMenit = (int) substr($penugasan->jam_mulai_rencana, 0, 2) * 60
                                + (int) substr($penugasan->jam_mulai_rencana, 3, 2);
                    $jamMulaiStr = substr($penugasan->jam_mulai_rencana, 0, 5);
                @endphp
                <tr>
                    @if ($tab === 'riwayat')
                        <td class="whitespace-nowrap text-sm">{{ $penugasan->tanggal_tugas->format('d/m/Y') }}</td>
                    @endif
                    <td>
                        <div class="font-medium">{{ $penugasan->area?->nama_area ?? '-' }}</div>
                        <div class="text-xs text-gray-400">{{ $penugasan->area?->kode_area ?? '' }}</div>
                    </td>
                    <td class="whitespace-nowrap text-sm">
                        {{ $jamMulaiStr }} – {{ substr($penugasan->jam_selesai_rencana, 0, 5) }}
                    </td>
                    <td>
                        <x-status-pill :status="$penugasan->status_efektif" />
                        @if ($tab === 'hari_ini' && $penugasan->status_penugasan === 'dijadwalkan' && $tglTugas === $today && $nowMenit < $mulaiMenit)
                            <div class="text-xs text-gray-400 mt-0.5">Mulai pukul {{ $jamMulaiStr }}</div>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('petugas.tugas.show', $penugasan) }}"
                           class="btn btn-primary btn-sm">Detail</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table-card>

    @if ($penugasans->hasPages())
        <div class="mt-4">
            {{ $penugasans->links() }}
        </div>
    @endif
@endif

<style>
    .tab-btn {
        display: inline-flex; align-items: center; gap: .5rem;
        padding: .625rem 1rem; font-size: .875rem; font-weight: 500;
        color: #64748b; border-bottom: 2px solid transparent;
        margin-bottom: -2px; text-decoration: none;
        transition: color .15s, border-color .15s; white-space: nowrap;
    }
    .tab-btn:hover { color: #0f172a; }
    .tab-active { color: #0f766e; border-bottom-color: #0f766e; }
    .tab-badge {
        font-size: .7rem; font-weight: 600; padding: .1rem .4rem;
        border-radius: 9999px; background: #f1f5f9; color: #64748b;
    }
    .tab-active .tab-badge { background: #ccfbf1; color: #0f766e; }
</style>

</x-layouts.shell>
