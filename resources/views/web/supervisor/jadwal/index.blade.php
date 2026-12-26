<x-layouts.shell title="Penjadwalan Bulanan">
@php
    $firstDay    = \Carbon\Carbon::createFromDate($tahun, $bulan, 1);
    $lastDay     = $firstDay->copy()->endOfMonth();
    $daysInMonth = $lastDay->day;
    $startDow    = $firstDay->dayOfWeekIso - 1; // 0=Sen … 6=Min

    $prevMonth = $firstDay->copy()->subMonth();
    $nextMonth = $firstDay->copy()->addMonth();

    $prevQ = http_build_query(array_filter([
        'bulan'   => $prevMonth->month,
        'tahun'   => $prevMonth->year,
        'petugas' => $petugasId,
    ]));
    $nextQ = http_build_query(array_filter([
        'bulan'   => $nextMonth->month,
        'tahun'   => $nextMonth->year,
        'petugas' => $petugasId,
    ]));

    $hariHeader = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    $today      = now('Asia/Jakarta')->format('Y-m-d');

    // Warna badge status
    $statusStyle = [
        'dijadwalkan' => ['bg' => '#dbeafe', 'color' => '#1d4ed8', 'label' => 'jadwal'],
        'dikerjakan'  => ['bg' => '#fef9c3', 'color' => '#a16207', 'label' => 'proses'],
        'selesai'     => ['bg' => '#dcfce7', 'color' => '#15803d', 'label' => 'selesai'],
        'terlambat'   => ['bg' => '#fee2e2', 'color' => '#dc2626', 'label' => 'terlambat'],
    ];

    $statusLabelFull = [
        'dijadwalkan' => 'Dijadwalkan',
        'dikerjakan'  => 'Dikerjakan',
        'selesai'     => 'Selesai',
        'terlambat'   => 'Terlambat',
    ];

    // JSON untuk Alpine
    $detailJson = json_encode($detailPerTanggal, JSON_UNESCAPED_UNICODE);
@endphp

<div
    x-data="jadwalKalender({{ $detailJson }}, '{{ $today }}')"
    x-init="init()"
    class="jk-wrap"
>
    {{-- ===== BARIS ATAS ===== --}}
    <div class="jk-toolbar">

        {{-- Navigasi bulan --}}
        <div class="jk-nav">
            <a href="?{{ $prevQ }}" class="jk-nav__btn" title="Bulan sebelumnya">&#8249;</a>
            <span class="jk-nav__label">{{ $firstDay->translatedFormat('F Y') }}</span>
            <a href="?{{ $nextQ }}" class="jk-nav__btn" title="Bulan berikutnya">&#8250;</a>
        </div>

        {{-- Filter petugas --}}
        <form method="GET" class="jk-filter-form">
            <input type="hidden" name="bulan" value="{{ $bulan }}">
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <select name="petugas" class="form-select jk-select" onchange="this.form.submit()">
                <option value="">— Semua Petugas —</option>
                @foreach ($petugasList as $p)
                    <option value="{{ $p->id }}" @selected($petugasId == $p->id)>
                        {{ $p->nama_lengkap }}
                    </option>
                @endforeach
            </select>
        </form>

        {{-- Tombol tambah jadwal --}}
        <a href="{{ route('supervisor.penugasan.create') }}" class="btn btn-primary btn-sm jk-add-btn">
            + Jadwal
        </a>
    </div>

    {{-- ===== LAYOUT KALENDER + PANEL ===== --}}
    <div class="jk-layout">

        {{-- ── KALENDER ── --}}
        <div class="jk-calendar-wrap">

            {{-- Header hari --}}
            <div class="jk-day-header">
                @foreach ($hariHeader as $h)
                    <div>{{ $h }}</div>
                @endforeach
            </div>

            {{-- Grid sel --}}
            <div class="jk-grid">

                {{-- Sel kosong awal --}}
                @for ($i = 0; $i < $startDow; $i++)
                    <div class="jk-cell jk-cell--empty"></div>
                @endfor

                {{-- Hari-hari --}}
                @for ($day = 1; $day <= $daysInMonth; $day++)
                    @php
                        $dateKey = \Carbon\Carbon::createFromDate($tahun, $bulan, $day)->format('Y-m-d');
                        $ag      = $agPerTanggal[$dateKey] ?? [];
                        $isToday = $dateKey === $today;
                    @endphp

                    <button
                        type="button"
                        class="jk-cell"
                        :class="{ 'jk-cell--selected': selectedDate === '{{ $dateKey }}' }"
                        @click="selectDate('{{ $dateKey }}')"
                    >
                        {{-- Nomor tanggal --}}
                        <span class="jk-cell__num {{ $isToday ? 'jk-cell__num--today' : '' }}">
                            {{ $day }}
                        </span>

                        {{-- Badge ringkasan per status (hanya jika > 0) --}}
                        @if (!empty($ag))
                            <div class="jk-cell__badges">
                                @foreach (['dijadwalkan','dikerjakan','selesai','terlambat'] as $st)
                                    @if (!empty($ag[$st]) && $ag[$st] > 0)
                                        @php $s = $statusStyle[$st]; @endphp
                                        <span class="jk-badge"
                                              style="background:{{ $s['bg'] }};color:{{ $s['color'] }}">
                                            {{ $ag[$st] }} {{ $s['label'] }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </button>
                @endfor

                {{-- Sel kosong akhir --}}
                @php $trailing = (7 - (($startDow + $daysInMonth) % 7)) % 7; @endphp
                @for ($i = 0; $i < $trailing; $i++)
                    <div class="jk-cell jk-cell--empty"></div>
                @endfor

            </div>
        </div>

        {{-- ── PANEL DETAIL ── --}}
        <div class="jk-panel">

            {{-- Judul panel --}}
            <div class="jk-panel__head">
                <div>
                    <p class="jk-panel__title" x-text="panelTitle"></p>
                    <p class="jk-panel__sub"
                       x-show="selectedDate"
                       x-text="panelSub"></p>
                </div>
                <a x-show="selectedDate"
                   :href="'{{ route('supervisor.penugasan.create') }}'"
                   class="btn btn-primary btn-sm"
                   style="font-size:.75rem;padding:.35rem .75rem;">
                    + Jadwal
                </a>
            </div>

            {{-- Daftar tugas --}}
            <div class="jk-panel__list">

                {{-- Kosong --}}
                <template x-if="!selectedDate">
                    <p class="jk-panel__hint">Klik tanggal di kalender untuk melihat detail tugas.</p>
                </template>

                <template x-if="selectedDate && visibleItems.length === 0">
                    <p class="jk-panel__hint">Belum ada jadwal di tanggal ini.</p>
                </template>

                <template x-for="item in visibleItems" :key="item.id">
                    <a :href="'{{ url('supervisor/penugasan') }}/' + item.id"
                       class="jk-item">
                        <div class="jk-item__left">
                            <span class="jk-item__area" x-text="item.area"></span>
                            <span class="jk-item__meta">
                                <svg class="jk-icon" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                </svg>
                                <span x-text="item.jam"></span>
                                <span class="jk-item__dot">·</span>
                                <svg class="jk-icon" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"/>
                                </svg>
                                <span x-text="item.petugas"></span>
                            </span>
                        </div>
                        <span class="status-pill jk-item__pill"
                              :style="statusStyle(item.status)">
                        </span>
                        <span class="jk-item__pill-label"
                              :style="statusStyle(item.status)"
                              x-text="statusLabel(item.status)"></span>
                    </a>
                </template>

                {{-- Tombol lihat lebih --}}
                <template x-if="hasMore">
                    <button @click="showAll = true"
                            class="jk-panel__more"
                            type="button">
                        Lihat tugas lainnya
                        (<span x-text="allItems.length - 5"></span> lagi)
                    </button>
                </template>

            </div>
        </div>

    </div>{{-- /jk-layout --}}
</div>{{-- /x-data --}}

<script>
function jadwalKalender(detail, today) {
    return {
        detail: detail,
        selectedDate: today,
        showAll: false,

        statusMap: {
            dijadwalkan: { bg: '#dbeafe', color: '#1d4ed8', label: 'Dijadwalkan' },
            dikerjakan:  { bg: '#fef9c3', color: '#a16207', label: 'Dikerjakan'  },
            selesai:     { bg: '#dcfce7', color: '#15803d', label: 'Selesai'     },
            terlambat:   { bg: '#fee2e2', color: '#dc2626', label: 'Terlambat'   },
        },

        init() {
            // default terpilih hari ini
        },

        selectDate(date) {
            if (this.selectedDate === date) return;
            this.selectedDate = date;
            this.showAll = false;
        },

        get allItems() {
            if (!this.selectedDate) { return []; }
            return this.detail[this.selectedDate] || [];
        },

        get visibleItems() {
            return this.showAll ? this.allItems : this.allItems.slice(0, 5);
        },

        get hasMore() {
            return !this.showAll && this.allItems.length > 5;
        },

        get panelTitle() {
            if (!this.selectedDate) { return 'Detail Jadwal'; }
            const d = new Date(this.selectedDate + 'T00:00:00');
            const opts = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' };
            return d.toLocaleDateString('id-ID', opts);
        },

        get panelSub() {
            const n = this.allItems.length;
            if (n === 0) { return 'Tidak ada tugas'; }
            const selesai = this.allItems.filter(i => i.status === 'selesai').length;
            return n + ' tugas · ' + selesai + ' selesai';
        },

        statusStyle(status) {
            const s = this.statusMap[status] || { bg: '#f1f5f9', color: '#475569' };
            return 'background:' + s.bg + ';color:' + s.color + ';';
        },

        statusLabel(status) {
            return (this.statusMap[status] || { label: status }).label;
        },
    };
}
</script>

<style>
/* ── Wrapper utama ── */
.jk-wrap {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

/* ── Toolbar ── */
.jk-toolbar {
    display: flex;
    align-items: center;
    gap: .75rem;
    flex-wrap: wrap;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: .875rem;
    padding: .875rem 1.125rem;
    box-shadow: 0 1px 3px rgba(0,0,0,.05);
}

.jk-nav {
    display: flex;
    align-items: center;
    gap: .375rem;
}
.jk-nav__btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 2rem;
    height: 2rem;
    border-radius: .5rem;
    background: #f1f5f9;
    color: #374151;
    font-size: 1.125rem;
    text-decoration: none;
    transition: background .15s;
    line-height: 1;
    border: 1px solid #e2e8f0;
}
.jk-nav__btn:hover { background: #e2e8f0; }
.jk-nav__label {
    min-width: 9rem;
    text-align: center;
    font-size: .9375rem;
    font-weight: 700;
    color: #0f172a;
}

.jk-filter-form { display: flex; align-items: center; }
.jk-select {
    font-size: .8125rem !important;
    padding: .375rem .75rem !important;
    height: 2rem;
    min-width: 11rem;
}

.jk-add-btn { margin-left: auto; white-space: nowrap; }

/* ── Layout kalender + panel ── */
.jk-layout {
    display: grid;
    grid-template-columns: 1fr 22rem;
    gap: 1rem;
    align-items: start;
}
@media (max-width: 900px) {
    .jk-layout { grid-template-columns: 1fr; }
}

/* ── Kalender ── */
.jk-calendar-wrap {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: .875rem;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,.05);
}

.jk-day-header {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.jk-day-header > div {
    text-align: center;
    padding: .5rem 0;
    font-size: .6875rem;
    font-weight: 700;
    letter-spacing: .05em;
    text-transform: uppercase;
    color: #64748b;
}

.jk-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
}

/* Sel kalender */
.jk-cell {
    min-height: 5.75rem;
    border-right: 1px solid #f1f5f9;
    border-bottom: 1px solid #f1f5f9;
    padding: .375rem .4rem .375rem;
    display: flex;
    flex-direction: column;
    gap: .25rem;
    background: #fff;
    text-align: left;
    cursor: pointer;
    transition: background .1s;
    position: relative;
}
.jk-cell:hover { background: #f8fafc; }
.jk-cell:nth-child(7n) { border-right: none; }

.jk-cell--empty {
    background: #fafafa;
    cursor: default;
}
.jk-cell--empty:hover { background: #fafafa; }

/* Sel terpilih */
.jk-cell--selected {
    background: #eff6ff !important;
    box-shadow: inset 0 0 0 2px #3b82f6;
    border-radius: 0;
    z-index: 1;
}

/* Nomor tanggal */
.jk-cell__num {
    font-size: .75rem;
    font-weight: 600;
    color: #475569;
    align-self: flex-end;
    line-height: 1.4rem;
    min-width: 1.4rem;
    text-align: center;
    border-radius: 9999px;
}
.jk-cell__num--today {
    background: #2563eb;
    color: #fff;
    padding: 0 .25rem;
}

/* Badge ringkasan */
.jk-cell__badges {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.jk-badge {
    display: inline-block;
    font-size: .6rem;
    font-weight: 700;
    padding: 1px 5px;
    border-radius: 9999px;
    white-space: nowrap;
    line-height: 1.5;
}

/* ── Panel detail ── */
.jk-panel {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: .875rem;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,.05);
    display: flex;
    flex-direction: column;
    min-height: 24rem;
}

.jk-panel__head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: .75rem;
    padding: 1rem 1.125rem .75rem;
    border-bottom: 1px solid #f1f5f9;
}
.jk-panel__title {
    font-size: .9375rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.3;
    text-transform: capitalize;
}
.jk-panel__sub {
    margin-top: .2rem;
    font-size: .78125rem;
    color: #64748b;
}

.jk-panel__list {
    flex: 1;
    overflow-y: auto;
    padding: .625rem .75rem;
    display: flex;
    flex-direction: column;
    gap: .375rem;
}

.jk-panel__hint {
    padding: 2rem 0;
    text-align: center;
    color: #94a3b8;
    font-size: .84375rem;
}

/* Item tugas */
.jk-item {
    display: flex;
    align-items: center;
    gap: .625rem;
    padding: .625rem .75rem;
    border-radius: .625rem;
    border: 1px solid #f1f5f9;
    background: #fafafa;
    text-decoration: none;
    transition: background .12s, border-color .12s;
}
.jk-item:hover {
    background: #f1f5f9;
    border-color: #e2e8f0;
}

.jk-item__left {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: .2rem;
}
.jk-item__area {
    font-size: .84375rem;
    font-weight: 600;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.jk-item__meta {
    display: flex;
    align-items: center;
    gap: .25rem;
    font-size: .75rem;
    color: #64748b;
}
.jk-item__dot { color: #cbd5e1; }
.jk-icon {
    width: .875rem;
    height: .875rem;
    flex-shrink: 0;
    color: #94a3b8;
}

/* Pill status pada item */
.jk-item__pill,
.jk-item__pill-label {
    display: inline-flex;
    align-items: center;
    padding: .2rem .55rem;
    border-radius: 9999px;
    font-size: .6875rem;
    font-weight: 700;
    white-space: nowrap;
    flex-shrink: 0;
}
/* Sembunyikan elemen .status-pill kosong, tampilkan label saja */
.jk-item__pill { display: none; }

.jk-panel__more {
    margin-top: .25rem;
    text-align: center;
    font-size: .8125rem;
    font-weight: 600;
    color: #2563eb;
    background: none;
    border: none;
    cursor: pointer;
    padding: .5rem;
    border-radius: .5rem;
    transition: background .12s;
    width: 100%;
}
.jk-panel__more:hover { background: #eff6ff; }
</style>
</x-layouts.shell>
