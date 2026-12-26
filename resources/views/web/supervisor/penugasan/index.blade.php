<x-layouts.shell title="Kelola Penugasan">

{{-- ═══════════════════════════════════════════════════════════
     HEADER
═══════════════════════════════════════════════════════════ --}}
<div class="page-header">
    <h1 class="page-title">Kelola Penugasan</h1>
    <button type="button" class="btn btn-primary btn-sm" onclick="bukaModalBuat()">+ Buat Penugasan</button>
</div>

{{-- ═══════════════════════════════════════════════════════════
     TAB
═══════════════════════════════════════════════════════════ --}}
<div class="section-card mb-0 pb-0" style="border-bottom-left-radius:0;border-bottom-right-radius:0;border-bottom:none;">
    <div class="flex gap-1" style="border-bottom:2px solid #e2e8f0;margin:0 -1.5rem;padding:0 1.5rem;">
        <a href="{{ route('supervisor.penugasan.index', ['tab' => 'hari_ini']) }}"
           class="tab-btn {{ $tab === 'hari_ini' ? 'tab-active' : '' }}">
            Hari Ini
            <span class="tab-badge">{{ $hariIniLabel }}</span>
        </a>
        <a href="{{ route('supervisor.penugasan.index', ['tab' => 'riwayat']) }}"
           class="tab-btn {{ $tab === 'riwayat' ? 'tab-active' : '' }}">
            Riwayat
        </a>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     FILTER — Hari Ini
═══════════════════════════════════════════════════════════ --}}
@if ($tab === 'hari_ini')
    <div class="section-card mb-4" style="border-top-left-radius:0;border-top-right-radius:0;">
        <form method="GET" action="{{ route('supervisor.penugasan.index') }}" class="flex flex-wrap gap-3 items-end">
            <input type="hidden" name="tab" value="hari_ini">
            <div>
                <label class="form-label text-xs">Status</label>
                <select name="status" class="form-select" style="width:155px">
                    <option value="">Semua Status</option>
                    <option value="dijadwalkan" @selected(($filterHariIni['status'] ?? '') === 'dijadwalkan')>Dijadwalkan</option>
                    <option value="dikerjakan"  @selected(($filterHariIni['status'] ?? '') === 'dikerjakan')>Dikerjakan</option>
                    <option value="selesai"     @selected(($filterHariIni['status'] ?? '') === 'selesai')>Selesai</option>
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Petugas</label>
                <select name="id_petugas" class="form-select" style="width:185px">
                    <option value="">Semua Petugas</option>
                    @foreach ($petugasList as $p)
                        <option value="{{ $p->id }}" @selected(($filterHariIni['id_petugas'] ?? '') == $p->id)>{{ $p->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Cari Area</label>
                <input type="text" name="q" class="form-input" style="width:185px"
                       placeholder="Nama area..." value="{{ $filterHariIni['q'] ?? '' }}">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="{{ route('supervisor.penugasan.index', ['tab' => 'hari_ini']) }}" class="btn btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

{{-- ═══════════════════════════════════════════════════════════
     FILTER — Riwayat
═══════════════════════════════════════════════════════════ --}}
@else
    <div class="section-card mb-4" style="border-top-left-radius:0;border-top-right-radius:0;">
        <form method="GET" action="{{ route('supervisor.penugasan.index') }}" class="flex flex-wrap gap-3 items-end">
            <input type="hidden" name="tab" value="riwayat">
            <div>
                <label class="form-label text-xs">Status</label>
                <select name="status" class="form-select" style="width:155px">
                    <option value="">Semua Status</option>
                    <option value="dijadwalkan" @selected(($filterRiwayat['status'] ?? '') === 'dijadwalkan')>Dijadwalkan</option>
                    <option value="dikerjakan"  @selected(($filterRiwayat['status'] ?? '') === 'dikerjakan')>Dikerjakan</option>
                    <option value="selesai"     @selected(($filterRiwayat['status'] ?? '') === 'selesai')>Selesai</option>
                    <option value="terlambat"   @selected(($filterRiwayat['status'] ?? '') === 'terlambat')>Terlambat</option>
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Petugas</label>
                <select name="id_petugas" class="form-select" style="width:185px">
                    <option value="">Semua Petugas</option>
                    @foreach ($petugasList as $p)
                        <option value="{{ $p->id }}" @selected(($filterRiwayat['id_petugas'] ?? '') == $p->id)>{{ $p->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Cari Area</label>
                <input type="text" name="q" class="form-input" style="width:185px"
                       placeholder="Nama area..." value="{{ $filterRiwayat['q'] ?? '' }}">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="{{ route('supervisor.penugasan.index', ['tab' => 'riwayat']) }}" class="btn btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
@endif

{{-- ═══════════════════════════════════════════════════════════
     TABEL
═══════════════════════════════════════════════════════════ --}}
@if ($penugasans->isEmpty())
    <x-empty-state message="Tidak ada penugasan{{ $tab === 'hari_ini' ? ' untuk hari ini' : ' dalam riwayat' }}." />
@else
    <x-table-card>
        <thead>
            <tr>
                <th>Petugas</th>
                <th>Area</th>
                <th>Tanggal</th>
                <th>Jam</th>
                <th>Status</th>
                <th style="width:{{ $tab === 'hari_ini' ? '160px' : '90px' }}">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($penugasans as $penugasan)
                <tr>
                    <td>{{ $penugasan->petugas?->nama_lengkap ?? '-' }}</td>
                    <td>
                        <div class="font-medium">{{ $penugasan->area?->nama_area ?? '-' }}</div>
                        <div class="text-xs text-gray-400">{{ $penugasan->area?->kode_area ?? '' }}</div>
                    </td>
                    <td class="whitespace-nowrap">{{ $penugasan->tanggal_tugas->format('d/m/Y') }}</td>
                    <td class="whitespace-nowrap text-sm">
                        {{ substr($penugasan->jam_mulai_rencana, 0, 5) }} – {{ substr($penugasan->jam_selesai_rencana, 0, 5) }}
                    </td>
                    <td><x-status-pill :status="$penugasan->status_efektif" /></td>
                    <td>
                        <div class="flex gap-1.5 flex-nowrap">
                            <a href="{{ route('supervisor.penugasan.show', $penugasan) }}"
                               class="btn btn-secondary btn-sm">Detail</a>
                            @if ($tab === 'hari_ini' && $penugasan->status_penugasan === 'dijadwalkan')
                                <x-confirm-submit
                                    :action="route('supervisor.penugasan.destroy', $penugasan)"
                                    method="DELETE"
                                    label="Hapus"
                                    confirmMessage="Hapus penugasan ini?"
                                    class="btn btn-danger btn-sm"
                                />
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table-card>

    {{-- Pagination --}}
    @if ($penugasans->hasPages())
        <div class="mt-4 flex justify-end">
            {{ $penugasans->links() }}
        </div>
    @endif
@endif

{{-- ═══════════════════════════════════════════════════════════
     MODAL BUAT PENUGASAN
═══════════════════════════════════════════════════════════ --}}
<div id="modal-buat" class="modal-overlay hidden" onclick="tutupModalBuat(event)">
    <div class="modal-box" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-base font-semibold text-gray-900">Buat Penugasan Baru</h2>
            <button type="button" onclick="tutupModalBuat()" class="text-gray-400 hover:text-gray-600 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form action="{{ route('supervisor.penugasan.store') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label">Petugas <span class="text-red-500">*</span></label>
                <select name="id_petugas" class="form-select" required>
                    <option value="">— Pilih Petugas —</option>
                    @foreach ($petugasList as $p)
                        <option value="{{ $p->id }}" @selected(old('id_petugas') == $p->id)>{{ $p->nama_lengkap }}</option>
                    @endforeach
                </select>
                @error('id_petugas')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="form-group">
                <label class="form-label">Area <span class="text-red-500">*</span></label>
                <select name="id_area" class="form-select" required>
                    <option value="">— Pilih Area —</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(old('id_area') == $area->id)>
                            {{ $area->nama_area }} — {{ $area->kode_area }}
                        </option>
                    @endforeach
                </select>
                @error('id_area')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="form-group">
                <label class="form-label">Tanggal Tugas <span class="text-red-500">*</span></label>
                <input type="date" name="tanggal_tugas" class="form-input" required
                       value="{{ old('tanggal_tugas', now('Asia/Jakarta')->toDateString()) }}">
                @error('tanggal_tugas')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="form-group">
                    <label class="form-label">Jam Mulai <span class="text-red-500">*</span></label>
                    <input type="time" name="jam_mulai_rencana" class="form-input" required
                           value="{{ old('jam_mulai_rencana') }}">
                    @error('jam_mulai_rencana')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Jam Selesai <span class="text-red-500">*</span></label>
                    <input type="time" name="jam_selesai_rencana" class="form-input" required
                           value="{{ old('jam_selesai_rencana') }}">
                    @error('jam_selesai_rencana')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="form-group mb-5">
                <label class="form-label">Instruksi <span class="text-gray-400 font-normal text-xs">(opsional)</span></label>
                <textarea name="instruksi" class="form-input" rows="2" maxlength="1000"
                          placeholder="Instruksi tambahan...">{{ old('instruksi') }}</textarea>
                @error('instruksi')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            @error('duplikat')
                <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-600 text-sm">{{ $message }}</div>
            @enderror

            <div class="flex gap-3">
                <button type="submit" class="btn btn-primary flex-1">Simpan</button>
                <button type="button" onclick="tutupModalBuat()" class="btn btn-secondary flex-1">Batal</button>
            </div>
        </form>
    </div>
</div>

<style>
    /* ── Tab ── */
    .tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.625rem 1rem;
        font-size: 0.875rem;
        font-weight: 500;
        color: #64748b;
        border-bottom: 2px solid transparent;
        margin-bottom: -2px;
        text-decoration: none;
        transition: color 0.15s, border-color 0.15s;
        white-space: nowrap;
    }
    .tab-btn:hover { color: #0f172a; }
    .tab-active { color: #0f766e; border-bottom-color: #0f766e; }
    .tab-badge {
        font-size: 0.7rem;
        font-weight: 600;
        padding: 0.1rem 0.4rem;
        border-radius: 9999px;
        background: #f1f5f9;
        color: #64748b;
    }
    .tab-active .tab-badge { background: #ccfbf1; color: #0f766e; }

    /* ── Modal ── */
    .modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 50;
        background: rgba(0,0,0,0.45);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    .modal-overlay.hidden { display: none; }
    .modal-box {
        background: white;
        border-radius: 0.875rem;
        padding: 1.5rem;
        width: 100%;
        max-width: 540px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 20px 60px rgba(0,0,0,0.2);
    }
</style>

<script>
    function bukaModalBuat() {
        document.getElementById('modal-buat').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
    function tutupModalBuat(e) {
        if (e && e.target !== document.getElementById('modal-buat')) { return; }
        document.getElementById('modal-buat').classList.add('hidden');
        document.body.style.overflow = '';
    }

    // Buka modal otomatis jika ada error validasi dari store
    @if ($errors->any())
        document.addEventListener('DOMContentLoaded', () => bukaModalBuat());
    @endif
</script>

</x-layouts.shell>
