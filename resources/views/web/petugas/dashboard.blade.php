<x-layouts.shell title="Dasbor">

@php
    $jam  = (int) $now->format('H');
    $sapa = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 19 ? 'Selamat sore' : 'Selamat malam'));
    $tgl  = $now->translatedFormat('l, d F Y');
@endphp

{{-- Sapaan --}}
<div class="db-hero">
    <div>
        <h2 class="db-hero__name">{{ $sapa }}, {{ $namaDepan }}</h2>
        <p class="db-hero__tgl">{{ $tgl }}</p>
    </div>
    <a href="{{ route('petugas.tugas.index') }}" class="db-hero__btn">
        Tugas hari ini
        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
    </a>
</div>

{{-- Tugas hari ini --}}
<p class="db-section">Tugas hari ini</p>
<div class="db-grid">
    <div class="db-card" style="--accent:#2563eb;--soft:#eff6ff">
        <span class="db-card__val">{{ $kartuTugas['dijadwalkan'] }}</span>
        <span class="db-card__lbl">Dijadwalkan</span>
        <span class="db-card__bar"></span>
    </div>
    <div class="db-card" style="--accent:#d97706;--soft:#fffbeb">
        <span class="db-card__val">{{ $kartuTugas['dikerjakan'] }}</span>
        <span class="db-card__lbl">Dikerjakan</span>
        <span class="db-card__bar"></span>
    </div>
    <div class="db-card" style="--accent:#16a34a;--soft:#f0fdf4">
        <span class="db-card__val">{{ $kartuTugas['selesai'] }}</span>
        <span class="db-card__lbl">Selesai</span>
        <span class="db-card__bar"></span>
    </div>
    <div class="db-card db-card--solid">
        <span class="db-card__val">{{ $kartuTugas['total'] }}</span>
        <span class="db-card__lbl">Total tugas</span>
    </div>
</div>

{{-- Laporan --}}
<p class="db-section" style="margin-top:1.75rem">Laporan pekerjaan</p>
<div class="db-grid">
    <div class="db-card" style="--accent:#475569;--soft:#f8fafc">
        <span class="db-card__val">{{ $kartuLaporan['menunggu'] }}</span>
        <span class="db-card__lbl">Menunggu</span>
        <span class="db-card__bar"></span>
    </div>
    <div class="db-card" style="--accent:#ea580c;--soft:#fff7ed">
        <span class="db-card__val">{{ $kartuLaporan['minta_revisi'] }}</span>
        <span class="db-card__lbl">Minta revisi</span>
        <span class="db-card__bar"></span>
        @if ($kartuLaporan['minta_revisi'] > 0)
            <a href="{{ route('petugas.riwayat.index') }}" class="db-card__link">Lihat &rsaquo;</a>
        @endif
    </div>
    <div class="db-card" style="--accent:#16a34a;--soft:#f0fdf4">
        <span class="db-card__val">{{ $kartuLaporan['disetujui'] }}</span>
        <span class="db-card__lbl">Disetujui</span>
        <span class="db-card__bar"></span>
    </div>
    <div class="db-card" style="--accent:#dc2626;--soft:#fff1f2">
        <span class="db-card__val">{{ $kartuLaporan['ditolak'] }}</span>
        <span class="db-card__lbl">Ditolak</span>
        <span class="db-card__bar"></span>
    </div>
</div>

<style>
/* Hero */
.db-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    background: linear-gradient(130deg, #0f766e, #14b8a6);
    border-radius: 1rem;
    padding: 1.375rem 1.5rem;
    margin-bottom: 1.75rem;
    flex-wrap: wrap;
}
.db-hero__name {
    margin: 0 0 .2rem;
    font-size: 1.0625rem;
    font-weight: 700;
    color: #fff;
}
.db-hero__tgl {
    margin: 0;
    font-size: .8125rem;
    color: rgba(255,255,255,.6);
}
.db-hero__btn {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    padding: .5rem 1rem;
    border-radius: .625rem;
    background: rgba(255,255,255,.15);
    color: #fff;
    font-size: .8125rem;
    font-weight: 600;
    text-decoration: none;
    transition: background .15s;
}
.db-hero__btn:hover { background: rgba(255,255,255,.25); }

/* Label seksi */
.db-section {
    margin: 0 0 .75rem;
    font-size: .6875rem;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: #94a3b8;
}

/* Grid */
.db-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: .875rem;
}
@media (min-width: 640px) {
    .db-grid { grid-template-columns: repeat(4, 1fr); }
}

/* Kartu */
.db-card {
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
.db-card:hover {
    box-shadow: 0 4px 14px rgba(0,0,0,.08);
    transform: translateY(-1px);
}
.db-card__val {
    font-size: 2.125rem;
    font-weight: 800;
    line-height: 1;
    color: var(--accent, #0f172a);
    letter-spacing: -.03em;
}
.db-card__lbl {
    margin-top: .3rem;
    font-size: .78125rem;
    font-weight: 500;
    color: #64748b;
}
/* Garis warna bawah */
.db-card__bar {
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
/* Link kecil */
.db-card__link {
    margin-top: .5rem;
    font-size: .75rem;
    font-weight: 600;
    color: var(--accent);
    text-decoration: none;
    width: fit-content;
}
.db-card__link:hover { text-decoration: underline; }

/* Kartu solid (Total tugas) */
.db-card--solid {
    background: linear-gradient(130deg, #0f766e, #14b8a6);
    border-color: transparent;
    box-shadow: 0 4px 14px rgba(15,118,110,.25);
}
.db-card--solid .db-card__val { color: #fff; }
.db-card--solid .db-card__lbl { color: rgba(255,255,255,.7); }
</style>

</x-layouts.shell>
