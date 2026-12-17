<x-layouts.shell title="">

<div class="page-header">
        <h1 class="page-title">Riwayat Verifikasi</h1>
        <a href="{{ route('supervisor.verifikasi.index') }}" class="btn btn-secondary btn-sm">Antrian Verifikasi</a>
    </div>

    <x-filter-bar>
        <div class="flex flex-wrap gap-3">
            <div>
                <label class="form-label text-xs">Tanggal Spesifik</label>
                <input type="date" name="tanggal" class="form-input" value="{{ $filter['tanggal'] ?? '' }}">
            </div>
            <div>
                <label class="form-label text-xs">Bulan</label>
                <select name="bulan" class="form-select">
                    <option value="">—</option>
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected(($filter['bulan'] ?? '') == $m)>
                            {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Tahun</label>
                <input type="number" name="tahun" class="form-input w-24" min="2020" max="2099"
                    value="{{ $filter['tahun'] ?? '' }}" placeholder="{{ now()->year }}">
            </div>
        </div>
    </x-filter-bar>

    @if ($laporans->isEmpty())
        <x-empty-state message="Tidak ada riwayat verifikasi." />
    @else
        <x-table-card title="Riwayat Verifikasi">
            <thead>
                <tr>
                    <th>Petugas</th>
                    <th>Area</th>
                    <th>Waktu Lapor</th>
                    <th>Status Laporan</th>
                    <th>Status Verifikasi</th>
                    <th>Catatan Verifikasi</th>
                    <th>Waktu Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($laporans as $laporan)
                    <tr>
                        <td>{{ $laporan->petugas?->nama_lengkap ?? '-' }}</td>
                        <td>{{ $laporan->penugasan?->area?->nama_area ?? '-' }}</td>
                        <td>{{ $laporan->waktu_lapor?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td><x-status-pill :status="$laporan->status_laporan" /></td>
                        <td>
                            @if ($laporan->verifikasi)
                                <x-status-pill :status="$laporan->verifikasi->status_verifikasi" />
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="max-w-xs text-sm">{{ $laporan->verifikasi?->catatan_verifikasi ?? '-' }}</td>
                        <td>{{ $laporan->verifikasi?->waktu_verifikasi?->format('d/m/Y H:i') ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </x-table-card>
    @endif

</x-layouts.shell>
