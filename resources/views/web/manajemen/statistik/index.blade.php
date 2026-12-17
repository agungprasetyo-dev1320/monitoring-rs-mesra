<x-layouts.shell title="">

<div class="page-header">
        <h1 class="page-title">Statistik Petugas</h1>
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
        </div>
    </x-filter-bar>

    @if (!empty($data['periode']))
        <p class="text-sm text-gray-500 mb-4">
            Periode: {{ $data['periode']['dari'] }} s.d. {{ $data['periode']['sampai'] }}
        </p>
    @endif

    @if (empty($data['petugas']) || collect($data['petugas'])->isEmpty())
        <x-empty-state message="Tidak ada data petugas." />
    @else
        <x-table-card title="Statistik Kinerja Petugas">
            <thead>
                <tr>
                    <th>Nama Petugas</th>
                    <th>Status Akun</th>
                    <th>Tugas Diberikan</th>
                    <th>Tugas Selesai</th>
                    <th>Perlu Diperbaiki</th>
                    <th>% Penyelesaian</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['petugas'] as $p)
                    <tr>
                        <td class="font-medium">{{ $p['nama_lengkap'] }}</td>
                        <td>
                            @if ($p['status_aktif'])
                                <span class="status-pill status-aktif">Aktif</span>
                            @else
                                <span class="status-pill status-nonaktif">Nonaktif</span>
                            @endif
                        </td>
                        <td>{{ $p['tugas_diberikan'] }}</td>
                        <td>{{ $p['tugas_selesai'] }}</td>
                        <td>{{ $p['perlu_diperbaiki'] }}</td>
                        <td>{{ number_format($p['persentase_penyelesaian'], 1) }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </x-table-card>
    @endif

</x-layouts.shell>
