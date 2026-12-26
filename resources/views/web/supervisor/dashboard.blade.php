<x-layouts.shell title="Dasbor">

@php
    /** @var \App\Models\User $authUser */
    $authUser = auth()->user();
    $namaDepan = explode(' ', trim($authUser->nama_lengkap ?? 'Supervisor'))[0];

    $jam  = (int) now('Asia/Jakarta')->format('H');
    $sapa = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 19 ? 'Selamat sore' : 'Selamat malam'));
    $tgl  = now('Asia/Jakarta')->translatedFormat('l, d F Y');

    $totalPenugasan = $penugasanHariIni['total'];
    $pctSelesai = $totalPenugasan > 0
        ? round(($penugasanHariIni['selesai'] / $totalPenugasan) * 100)
        : 0;
@endphp

{{-- Hero --}}
<div class="sv-hero">
    <div>
        <h2 class="sv-hero__name">{{ $sapa }}, {{ $namaDepan }}</h2>
        <p class="sv-hero__tgl">{{ $tgl }}</p>
    </div>
    <div class="sv-hero__meta">
        <span class="sv-hero__pct-label">Penugasan selesai hari ini</span>
        <span class="sv-hero__pct-val">{{ $pctSelesai }}%</span>
    </div>
</div>

{{-- Alert verifikasi --}}
@if ($menungguVerifikasi > 0)
<div class="sv-alert">
    <div class="sv-alert__left">
        <svg class="sv-alert__icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
        </svg>
        <span>
            <strong>{{ $menungguVerifikasi }}</strong> laporan menunggu verifikasi Anda
        </span>
    </div>
    <a href="{{ route('supervisor.verifikasi.index') }}" class="sv-alert__btn">
        Verifikasi sekarang &rsaquo;
    </a>
</div>
@endif

{{-- Penugasan Hari Ini --}}
<p class="sv-section">Penugasan hari ini</p>
<div class="sv-grid">
    <div class="sv-card" style="--accent:#2563eb;--soft:#eff6ff">
        <span class="sv-card__val">{{ $penugasanHariIni['dijadwalkan'] }}</span>
        <span class="sv-card__lbl">Dijadwalkan</span>
        <span class="sv-card__bar"></span>
    </div>
    <div class="sv-card" style="--accent:#d97706;--soft:#fffbeb">
        <span class="sv-card__val">{{ $penugasanHariIni['dikerjakan'] }}</span>
        <span class="sv-card__lbl">Dikerjakan</span>
        <span class="sv-card__bar"></span>
    </div>
    <div class="sv-card" style="--accent:#16a34a;--soft:#f0fdf4">
        <span class="sv-card__val">{{ $penugasanHariIni['selesai'] }}</span>
        <span class="sv-card__lbl">Selesai</span>
        <span class="sv-card__bar"></span>
    </div>
    <div class="sv-card sv-card--solid-blue">
        <span class="sv-card__val">{{ $penugasanHariIni['total'] }}</span>
        <span class="sv-card__lbl">Total penugasan</span>
        <a href="{{ route('supervisor.penugasan.index') }}" class="sv-card__link">Lihat &rsaquo;</a>
    </div>
</div>

{{-- Laporan Area Kotor --}}
<p class="sv-section" style="margin-top:1.75rem">Laporan area kotor</p>
<div class="sv-grid">
    <div class="sv-card" style="--accent:#dc2626;--soft:#fff1f2">
        <span class="sv-card__val">{{ $laporanAreaKotor['baru'] }}</span>
        <span class="sv-card__lbl">Baru masuk</span>
        <span class="sv-card__bar"></span>
    </div>
    <div class="sv-card" style="--accent:#ea580c;--soft:#fff7ed">
        <span class="sv-card__val">{{ $laporanAreaKotor['diproses'] }}</span>
        <span class="sv-card__lbl">Sedang diproses</span>
        <span class="sv-card__bar"></span>
    </div>
    <div class="sv-card" style="--accent:#16a34a;--soft:#f0fdf4">
        <span class="sv-card__val">{{ $laporanAreaKotor['selesai'] }}</span>
        <span class="sv-card__lbl">Sudah selesai</span>
        <span class="sv-card__bar"></span>
    </div>
    <div class="sv-card sv-card--solid-orange">
        <span class="sv-card__val">{{ $laporanAreaKotor['total'] }}</span>
        <span class="sv-card__lbl">Total laporan</span>
        <a href="{{ route('supervisor.areakotor.index') }}" class="sv-card__link">Lihat &rsaquo;</a>
    </div>
</div>

<style>
/* Hero */
.sv-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    background: linear-gradient(130deg, #1e3a8a, #2563eb);
    border-radius: 1rem;
    padding: 1.375rem 1.5rem;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}
.sv-hero__name {
    margin: 0 0 .2rem;
    font-size: 1.0625rem;
    font-weight: 700;
    color: #fff;
}
.sv-hero__tgl {
    margin: 0;
    font-size: .8125rem;
    color: rgba(255,255,255,.6);
}
.sv-hero__meta {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: .15rem;
}
.sv-hero__pct-label {
    font-size: .75rem;
    color: rgba(255,255,255,.6);
}
.sv-hero__pct-val {
    font-size: 1.75rem;
    font-weight: 800;
    color: #fff;
    line-height: 1;
    letter-spacing: -.03em;
}

/* Alert */
.sv-alert {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    background: #fffbeb;
    border: 1px solid #fde68a;
    border-radius: .875rem;
    padding: .875rem 1.125rem;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}
.sv-alert__left {
    display: flex;
    align-items: center;
    gap: .625rem;
    font-size: .875rem;
    color: #92400e;
}
.sv-alert__icon {
    width: 1.125rem;
    height: 1.125rem;
    color: #d97706;
    flex-shrink: 0;
}
.sv-alert__btn {
    display: inline-flex;
    align-items: center;
    padding: .4rem .875rem;
    border-radius: .5rem;
    background: #d97706;
    color: #fff;
    font-size: .8125rem;
    font-weight: 600;
    text-decoration: none;
    transition: background .15s;
    white-space: nowrap;
}
.sv-alert__btn:hover { background: #b45309; }

/* Label seksi */
.sv-section {
    margin: 0 0 .75rem;
    font-size: .6875rem;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: #94a3b8;
}

/* Grid kartu */
.sv-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: .875rem;
}
@media (min-width: 640px) {
    .sv-grid { grid-template-columns: repeat(4, 1fr); }
}

/* Kartu */
.sv-card {
    position: relative;
    background: #fff;
    border: 1px solid #f1f5f9;
    border-radius: .875rem;
    padding: 1.125rem 1.125rem .875rem;
    display: flex;
    flex-direction: column;
    box-shadow: 0 1px 3px rgba(0,0,0,.05);
    transition: box-shadow .15s, transform .15s;
    overflow: hidden;
}
.sv-card:hover {
    box-shadow: 0 4px 14px rgba(0,0,0,.08);
    transform: translateY(-1px);
}
.sv-card__val {
    font-size: 2.125rem;
    font-weight: 800;
    line-height: 1;
    color: var(--accent, #0f172a);
    letter-spacing: -.03em;
}
.sv-card__lbl {
    margin-top: .3rem;
    font-size: .78125rem;
    font-weight: 500;
    color: #64748b;
}
.sv-card__bar {
    display: block;
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--accent, #cbd5e1);
    opacity: .35;
    border-radius: 0 0 .875rem .875rem;
}
.sv-card__link {
    margin-top: .5rem;
    font-size: .75rem;
    font-weight: 600;
    color: rgba(255,255,255,.85);
    text-decoration: none;
    width: fit-content;
}
.sv-card__link:hover { text-decoration: underline; }

/* Kartu solid biru */
.sv-card--solid-blue {
    background: linear-gradient(130deg, #1e3a8a, #2563eb);
    border-color: transparent;
    box-shadow: 0 4px 14px rgba(37,99,235,.25);
}
.sv-card--solid-blue .sv-card__val { color: #fff; }
.sv-card--solid-blue .sv-card__lbl { color: rgba(255,255,255,.7); }

/* Kartu solid orange */
.sv-card--solid-orange {
    background: linear-gradient(130deg, #c2410c, #ea580c);
    border-color: transparent;
    box-shadow: 0 4px 14px rgba(234,88,12,.25);
}
.sv-card--solid-orange .sv-card__val { color: #fff; }
.sv-card--solid-orange .sv-card__lbl { color: rgba(255,255,255,.7); }
</style>

</x-layouts.shell>
