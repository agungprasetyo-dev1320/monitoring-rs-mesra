<x-layouts.shell title="">

<div class="page-header">
        <h1 class="page-title">Rekapitulasi</h1>
    </div>

    <x-filter-bar>
        <div class="flex flex-wrap gap-3">
            <div>
                <label class="form-label text-xs">Dari</label>
                <input type="date" name="dari" class="form-input" value="{{ $filter['dari'] ?? '' }}">
            </div>
            <div>
                <label class="form-label text-xs">Sampai</label>
                <input type="date" name="sampai" class="form-input" value="{{ $filter['sampai'] ?? '' }}">
            </div>
            <div>
                <label class="form-label text-xs">Filter Petugas</label>
                <select name="id_petugas" class="form-select">
                    <option value="">Semua Petugas</option>
                    @foreach ($petugasList as $p)
                        <option value="{{ $p->id }}" @selected(($filter['id_petugas'] ?? '') == $p->id)>
                            {{ $p->nama_lengkap }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </x-filter-bar>

    @if ($ringkasan)
        {{-- Kartu statistik --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <x-stat-card icon="📋" label="Total Penugasan" :value="$ringkasan['total']" />
            <x-stat-card icon="🗓️" label="Dijadwalkan" :value="$ringkasan['dijadwalkan']" />
            <x-stat-card icon="⚙️" label="Dikerjakan" :value="$ringkasan['dikerjakan']" />
            <x-stat-card icon="✅" label="Selesai" :value="$ringkasan['selesai']" />
        </div>

        {{-- Rekap per area --}}
        <div class="section-card mb-6">
            <h2 class="section-title">Rekap Per Area</h2>
            @if (empty($perArea))
                <x-empty-state message="Tidak ada data per area." />
            @else
                <x-table-card>
                    <thead>
                        <tr>
                            <th>Area</th>
                            <th>Total Penugasan</th>
                            <th>Selesai</th>
                            <th>Laporan Area Kotor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($perArea as $area)
                            <tr>
                                <td>{{ $area['nama_area'] }}</td>
                                <td>{{ $area['total_penugasan'] }}</td>
                                <td>{{ $area['penugasan_selesai'] }}</td>
                                <td>{{ $area['laporan_area_kotor'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table-card>
            @endif
        </div>

        {{-- Riwayat laporan disetujui --}}
        <div class="section-card">
            <h2 class="section-title">Riwayat Laporan Disetujui</h2>
            @if ($riwayat && $riwayat['laporans']->isEmpty())
                <x-empty-state message="Tidak ada laporan yang disetujui dalam periode ini." />
            @elseif ($riwayat)
                <x-table-card>
                    <thead>
                        <tr>
                            <th>Petugas</th>
                            <th>Area</th>
                            <th>Waktu Lapor</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayat['laporans'] as $laporan)
                            <tr>
                                <td>{{ $laporan->petugas?->nama_lengkap ?? '-' }}</td>
                                <td>{{ $laporan->penugasan?->area?->nama_area ?? '-' }}</td>
                                <td>{{ $laporan->waktu_lapor?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td class="text-sm max-w-xs truncate">{{ $laporan->catatan_pekerjaan ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table-card>
            @endif
        </div>
    @else
        <div class="section-card">
            <p class="text-sm text-gray-500">Pilih periode untuk melihat rekapitulasi.</p>
        </div>
    @endif

</x-layouts.shell>
