<x-layouts.shell title="">

<div class="page-header">
        <h1 class="page-title">Monitoring Kebersihan</h1>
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
                <label class="form-label text-xs">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    <option value="baru" @selected(($filter['status'] ?? '') === 'baru')>Baru</option>
                    <option value="diproses" @selected(($filter['status'] ?? '') === 'diproses')>Diproses</option>
                    <option value="selesai" @selected(($filter['status'] ?? '') === 'selesai')>Selesai</option>
                </select>
            </div>
        </div>
    </x-filter-bar>

    {{-- Ringkasan status --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <x-stat-card icon="📋" label="Total Laporan" :value="$data['ringkasan_status']['total']" />
        <x-stat-card icon="🔴" label="Baru" :value="$data['ringkasan_status']['baru']" />
        <x-stat-card icon="🟡" label="Diproses" :value="$data['ringkasan_status']['diproses']" />
        <x-stat-card icon="🟢" label="Selesai" :value="$data['ringkasan_status']['selesai']" />
    </div>

    {{-- Top-5 area --}}
    @if ($data['area_sering_dilaporkan']->isNotEmpty())
        <div class="section-card mb-6">
            <h2 class="section-title">Area Paling Sering Dilaporkan (Top 5)</h2>
            <x-table-card>
                <thead>
                    <tr>
                        <th>Area</th>
                        <th>Lokasi</th>
                        <th>Jumlah Laporan</th>
                        <th>Masih Baru</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data['area_sering_dilaporkan'] as $item)
                        <tr>
                            <td>{{ $item['nama_area'] }}</td>
                            <td>{{ $item['lokasi'] ?? '-' }}</td>
                            <td>{{ $item['jumlah_laporan'] }}</td>
                            <td>{{ $item['masih_baru'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table-card>
        </div>
    @endif

    {{-- Daftar laporan --}}
    @if ($data['laporans']->isEmpty())
        <x-empty-state message="Tidak ada laporan area kotor dalam periode ini." />
    @else
        <x-table-card title="Daftar Laporan Area Kotor">
            <thead>
                <tr>
                    <th>Area</th>
                    <th>Pelapor</th>
                    <th>Petugas Ditugaskan</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Waktu Lapor</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['laporans'] as $laporan)
                    <tr>
                        <td>{{ $laporan->area?->nama_area ?? '-' }}</td>
                        <td>{{ $laporan->pelapor?->nama_lengkap ?? '-' }}</td>
                        <td>{{ $laporan->petugasDitugaskan?->nama_lengkap ?? '-' }}</td>
                        <td><x-status-pill :status="$laporan->prioritas" /></td>
                        <td><x-status-pill :status="$laporan->status_tindak_lanjut" /></td>
                        <td>{{ $laporan->waktu_lapor?->format('d/m/Y H:i') ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </x-table-card>
    @endif

</x-layouts.shell>
