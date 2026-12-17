<x-layouts.shell title="Dasbor">

@php $pageTitle = 'Dasbor'; @endphp


    {{-- Kartu statistik petugas --}}
    <div class="grid grid-cols-2 gap-4 mb-4 lg:grid-cols-4">
        <x-stat-card
            label="Petugas Aktif"
            :value="$data['petugas']['aktif']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>'
        />
        <x-stat-card
            label="Total Petugas"
            :value="$data['petugas']['total']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>'
            :accent="true"
        />
        <x-stat-card
            label="Menunggu Verifikasi"
            :value="$data['menunggu_verifikasi']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>'
        />
        <x-stat-card
            label="Laporan Area Kotor"
            :value="$data['kondisi_kebersihan']['total']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>'
        />
    </div>

    {{-- Kartu statistik penugasan hari ini --}}
    <div class="grid grid-cols-2 gap-4 mb-4 lg:grid-cols-4">
        <x-stat-card
            label="Dijadwalkan"
            :value="$data['penugasan_hari_ini']['dijadwalkan']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>'
        />
        <x-stat-card
            label="Dikerjakan"
            :value="$data['penugasan_hari_ini']['dikerjakan']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
        />
        <x-stat-card
            label="Selesai"
            :value="$data['penugasan_hari_ini']['selesai']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>'
        />
        <x-stat-card
            label="Total Penugasan"
            :value="$data['penugasan_hari_ini']['total']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>'
            :accent="true"
        />
    </div>

    {{-- Kartu kondisi kebersihan --}}
    <div class="grid grid-cols-2 gap-4 mb-6 lg:grid-cols-4">
        <x-stat-card
            label="Area Kotor Baru"
            :value="$data['kondisi_kebersihan']['baru']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>'
        />
        <x-stat-card
            label="Sedang Diproses"
            :value="$data['kondisi_kebersihan']['diproses']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
        />
        <x-stat-card
            label="Area Bersih"
            :value="$data['kondisi_kebersihan']['selesai']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>'
        />
        <x-stat-card
            label="Belum Selesai"
            :value="$data['penugasan_hari_ini']['belum_selesai']"
            icon='<svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>'
        />
    </div>

</x-layouts.shell>
