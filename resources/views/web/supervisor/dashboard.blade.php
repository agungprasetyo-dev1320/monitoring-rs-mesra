<x-layouts.shell title="Dasbor">

@php $pageTitle = 'Dasbor'; @endphp


    {{-- Kartu statistik penugasan hari ini --}}
    <div class="grid grid-cols-2 gap-4 mb-4 lg:grid-cols-4">
        <x-stat-card
            label="Dijadwalkan"
            :value="$penugasanHariIni['dijadwalkan']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>'
        />
        <x-stat-card
            label="Dikerjakan"
            :value="$penugasanHariIni['dikerjakan']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
        />
        <x-stat-card
            label="Selesai"
            :value="$penugasanHariIni['selesai']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>'
        />
        <x-stat-card
            label="Total Penugasan"
            :value="$penugasanHariIni['total']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>'
            :accent="true"
        />
    </div>

    {{-- Kartu statistik laporan area kotor --}}
    <div class="grid grid-cols-2 gap-4 mb-6 lg:grid-cols-4">
        <x-stat-card
            label="Baru"
            :value="$laporanAreaKotor['baru']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>'
        />
        <x-stat-card
            label="Diproses"
            :value="$laporanAreaKotor['diproses']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
        />
        <x-stat-card
            label="Selesai"
            :value="$laporanAreaKotor['selesai']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>'
        />
        <x-stat-card
            label="Total Laporan"
            :value="$laporanAreaKotor['total']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>'
            :accent="true"
        />
    </div>

    {{-- Alert menunggu verifikasi --}}
    @if ($menungguVerifikasi > 0)
        <div class="flex items-center justify-between gap-4 p-4 mb-6 rounded-2xl bg-yellow-50 border border-yellow-200">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-yellow-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
                <span class="text-sm font-medium text-yellow-800">
                    {{ $menungguVerifikasi }} laporan menunggu verifikasi
                </span>
            </div>
            <a href="{{ route('supervisor.verifikasi.index') }}" class="btn btn-sm btn-primary flex-shrink-0">
                Lihat Semua
            </a>
        </div>
    @endif

</x-layouts.shell>
