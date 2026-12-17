{{--
    Komponen: x-calendar-month
    Props:
        penugasans   — koleksi Penugasan (dengan relasi area, petugas)
        bulan        — int (1–12)
        tahun        — int
        petugasList  — koleksi User petugas (default [])
        petugasId    — int|null, ID petugas yang sedang difilter
        createRoute  — nama rute buat penugasan baru (default 'supervisor.penugasan.create')
    Render kalender bulanan bergrid 7 kolom dengan navigasi bulan dan filter petugas.
--}}
@props([
    'penugasans'  => collect(),
    'bulan'       => now()->month,
    'tahun'       => now()->year,
    'petugasList' => collect(),
    'petugasId'   => null,
    'createRoute' => 'supervisor.penugasan.create',
])

@php
    use Carbon\Carbon;

    $firstDay    = Carbon::createFromDate($tahun, $bulan, 1);
    $lastDay     = $firstDay->copy()->endOfMonth();
    $daysInMonth = $lastDay->day;

    // Senin = 1 … Minggu = 7, kita jadikan Senin = kolom-0
    $startDow = ($firstDay->dayOfWeekIso - 1); // 0–6

    $prevMonth = $firstDay->copy()->subMonth();
    $nextMonth = $firstDay->copy()->addMonth();

    $prevQuery = http_build_query(array_filter([
        'bulan'   => $prevMonth->month,
        'tahun'   => $prevMonth->year,
        'petugas' => $petugasId,
    ]));
    $nextQuery = http_build_query(array_filter([
        'bulan'   => $nextMonth->month,
        'tahun'   => $nextMonth->year,
        'petugas' => $petugasId,
    ]));

    // Kelompokkan penugasan per tanggal (Y-m-d)
    $grouped = $penugasans->groupBy(fn ($p) => $p->tanggal_tugas instanceof Carbon
        ? $p->tanggal_tugas->format('Y-m-d')
        : Carbon::parse($p->tanggal_tugas)->format('Y-m-d')
    );

    $hariHeader = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
@endphp

<div class="section-card overflow-visible">

    {{-- ===== Header: navigasi + judul + filter ===== --}}
    <div class="section-card-header flex-wrap gap-3">

        {{-- Navigasi bulan --}}
        <div class="flex items-center gap-2">
            <a href="?{{ $prevQuery }}" class="btn btn-secondary btn-sm">&lsaquo;</a>
            <span class="font-semibold text-gray-800 min-w-[140px] text-center">
                {{ $firstDay->translatedFormat('F Y') }}
            </span>
            <a href="?{{ $nextQuery }}" class="btn btn-secondary btn-sm">&rsaquo;</a>
        </div>

        {{-- Filter petugas --}}
        @if ($petugasList->isNotEmpty())
            <form method="GET" class="flex items-center gap-2">
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <select name="petugas" class="form-select text-sm py-1" style="font-size:16px;"
                        onchange="this.form.submit()">
                    <option value="">— Semua Petugas —</option>
                    @foreach ($petugasList as $petugas)
                        <option value="{{ $petugas->id }}"
                                {{ $petugasId == $petugas->id ? 'selected' : '' }}>
                            {{ $petugas->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif

        {{-- Tambah penugasan --}}
        <a href="{{ route($createRoute) }}" class="btn btn-primary btn-sm ml-auto">
            + Penugasan Baru
        </a>
    </div>

    {{-- ===== Grid kalender ===== --}}
    <div class="p-4">

        {{-- Header hari --}}
        <div class="grid grid-cols-7 mb-1">
            @foreach ($hariHeader as $hari)
                <div class="text-center text-xs font-semibold text-gray-500 py-1">{{ $hari }}</div>
            @endforeach
        </div>

        {{-- Sel kalender --}}
        <div class="grid grid-cols-7 gap-px bg-gray-100 border border-gray-100 rounded-xl overflow-hidden">

            {{-- Sel kosong sebelum hari pertama --}}
            @for ($i = 0; $i < $startDow; $i++)
                <div class="bg-gray-50 min-h-[80px]"></div>
            @endfor

            {{-- Hari-hari dalam bulan --}}
            @for ($day = 1; $day <= $daysInMonth; $day++)
                @php
                    $dateKey   = Carbon::createFromDate($tahun, $bulan, $day)->format('Y-m-d');
                    $dayItems  = $grouped->get($dateKey, collect());
                    $isToday   = $dateKey === now()->format('Y-m-d');
                @endphp
                <div class="bg-white min-h-[80px] p-1.5 flex flex-col gap-0.5">
                    <span class="text-xs font-medium self-end px-1 py-0.5 rounded-full
                        {{ $isToday ? 'bg-blue-600 text-white' : 'text-gray-600' }}">
                        {{ $day }}
                    </span>
                    @foreach ($dayItems as $penugasan)
                        <a href="{{ route('supervisor.penugasan.show', $penugasan->id) }}"
                           class="block truncate">
                            <x-status-pill :status="$penugasan->status_penugasan" />
                        </a>
                    @endforeach
                </div>
            @endfor

            {{-- Sel kosong setelah hari terakhir agar baris penuh --}}
            @php
                $trailingCells = (7 - (($startDow + $daysInMonth) % 7)) % 7;
            @endphp
            @for ($i = 0; $i < $trailingCells; $i++)
                <div class="bg-gray-50 min-h-[80px]"></div>
            @endfor

        </div>
    </div>
</div>
