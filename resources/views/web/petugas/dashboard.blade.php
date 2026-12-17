<x-layouts.shell title="Dasbor">

@php $pageTitle = 'Dasbor'; @endphp


    {{-- Kartu statistik tugas hari ini --}}
    <div class="grid grid-cols-2 gap-4 mb-4 lg:grid-cols-4">
        <x-stat-card
            label="Dijadwalkan"
            :value="$kartuTugas['dijadwalkan']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>'
        />
        <x-stat-card
            label="Dikerjakan"
            :value="$kartuTugas['dikerjakan']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
        />
        <x-stat-card
            label="Selesai"
            :value="$kartuTugas['selesai']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>'
        />
        <x-stat-card
            label="Total Tugas"
            :value="$kartuTugas['total']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>'
            :accent="true"
        />
    </div>

    {{-- Kartu statistik laporan --}}
    <div class="grid grid-cols-2 gap-4 mb-6 lg:grid-cols-4">
        <x-stat-card
            label="Menunggu"
            :value="$kartuLaporan['menunggu']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
        />
        <x-stat-card
            label="Minta Revisi"
            :value="$kartuLaporan['minta_revisi']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>'
        />
        <x-stat-card
            label="Disetujui"
            :value="$kartuLaporan['disetujui']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>'
        />
        <x-stat-card
            label="Ditolak"
            :value="$kartuLaporan['ditolak']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>'
        />
    </div>

    {{-- Daftar tugas hari ini --}}
    <x-table-card title="Tugas Hari Ini">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Area</th>
                    <th>Status</th>
                    <th>Jam Mulai</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tugasHariIni as $tugas)
                    <tr>
                        <td>{{ $tugas->area->nama_area ?? '-' }}</td>
                        <td><x-status-pill :status="$tugas->status_penugasan" /></td>
                        <td>{{ $tugas->jam_mulai_rencana ?? '-' }}</td>
                        <td>
                            <a href="{{ route('petugas.tugas.show', $tugas->id) }}" class="btn btn-secondary btn-sm">
                                Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <x-empty-state message="Tidak ada tugas hari ini." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-table-card>

</x-layouts.shell>
