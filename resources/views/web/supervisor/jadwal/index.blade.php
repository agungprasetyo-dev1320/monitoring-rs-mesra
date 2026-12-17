<x-layouts.shell title="">

<div class="page-header">
        <h1 class="page-title">Penjadwalan Bulanan</h1>
        <a href="{{ route('supervisor.penugasan.create') }}" class="btn btn-primary btn-sm">+ Buat Penugasan</a>
    </div>

    <div class="section-card mb-4">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="form-label">Filter Petugas</label>
                <select name="petugas" class="form-select">
                    <option value="">Semua Petugas</option>
                    @foreach ($petugasList as $p)
                        <option value="{{ $p->id }}" @selected($petugasId == $p->id)>{{ $p->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
            <input type="hidden" name="bulan" value="{{ $bulan }}">
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
        </form>
    </div>

    <x-calendar-month
        :penugasans="$penugasans"
        :bulan="$bulan"
        :tahun="$tahun"
        :petugasList="$petugasList"
        :petugasId="$petugasId"
    />

</x-layouts.shell>
