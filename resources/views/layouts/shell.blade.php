@extends('layouts.app')

@section('title', $pageTitle ?? 'Kebersihan RS Mesra')

@section('content')
    @php
        /** @var \App\Models\User $authUser */
        $authUser = auth()->user();
        $peran = $authUser->peran ?? '';

        $roleLabel = match ($peran) {
            'petugas'    => 'Petugas',
            'supervisor' => 'Supervisor',
            'manajemen'  => 'Manajemen',
            default      => ucfirst($peran),
        };

        // Build initials from the first two words of the full name
        $namaWords = array_filter(explode(' ', $authUser->nama_lengkap ?? ''));
        $inisial = implode('', array_map(
            fn ($w) => strtoupper(mb_substr($w, 0, 1)),
            array_slice(array_values($namaWords), 0, 2)
        )) ?: '?';

        // Nav items per peran
        $navItems = match ($peran) {
            'petugas' => [
                ['route' => 'petugas.dashboard',       'label' => 'Dasbor',               'icon' => 'house'],
                ['route' => 'petugas.tugas.index',     'label' => 'Tugas Saya',            'icon' => 'clipboard'],
                ['route' => 'petugas.areakotor.index', 'label' => 'Laporan Area Kotor',    'icon' => 'exclamation'],
                ['route' => 'petugas.kekurangan.index','label' => 'Laporan Kekurangan',    'icon' => 'wrench'],
                ['route' => 'petugas.riwayat.index',   'label' => 'Riwayat Laporan',       'icon' => 'clock'],
                ['route' => 'profil.show',             'label' => 'Profil',                'icon' => 'user'],
            ],
            'supervisor' => [
                ['route' => 'supervisor.dashboard',           'label' => 'Dasbor',                 'icon' => 'house'],
                ['route' => 'supervisor.petugas.index',       'label' => 'Kelola Petugas',          'icon' => 'users'],
                ['route' => 'supervisor.area.index',          'label' => 'Kelola Area',             'icon' => 'map'],
                ['route' => 'supervisor.penugasan.index',     'label' => 'Kelola Penugasan',        'icon' => 'clipboard-list'],
                ['route' => 'supervisor.jadwal.index',        'label' => 'Penjadwalan Bulanan',     'icon' => 'calendar'],
                ['route' => 'supervisor.verifikasi.index',    'label' => 'Verifikasi Laporan',      'icon' => 'check-circle'],
                ['route' => 'supervisor.verifikasi.riwayat',  'label' => 'Riwayat Verifikasi',      'icon' => 'clock'],
                ['route' => 'supervisor.areakotor.index',     'label' => 'Laporan Area Kotor',      'icon' => 'exclamation'],
                ['route' => 'supervisor.kekurangan.index',    'label' => 'Laporan Kekurangan',      'icon' => 'wrench'],
                ['route' => 'profil.show',                    'label' => 'Profil',                  'icon' => 'user'],
            ],
            'manajemen' => [
                ['route' => 'manajemen.dashboard',         'label' => 'Dasbor',                 'icon' => 'house'],
                ['route' => 'manajemen.monitoring.index',  'label' => 'Monitoring Kebersihan',   'icon' => 'chart-bar'],
                ['route' => 'manajemen.statistik.index',   'label' => 'Statistik Petugas',       'icon' => 'users'],
                ['route' => 'manajemen.rekap.index',       'label' => 'Rekapitulasi',            'icon' => 'document'],
                ['route' => 'profil.show',                 'label' => 'Profil',                  'icon' => 'user'],
            ],
            default => [],
        };
    @endphp

    <div class="theme-{{ $peran }} min-h-screen">

        {{-- ===== SIDEBAR ===== --}}
        <aside id="sidebar"
               class="fixed top-0 left-0 h-full w-64 z-30 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out"
               style="box-shadow: 4px 0 24px rgba(0,0,0,0.15);">

            {{-- Sidebar Header --}}
            <div class="flex items-center gap-3 px-5 py-5" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                <div id="sidebar-icon" class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-white font-semibold text-sm">RS Mesra</p>
                    <p id="sidebar-role-label" class="text-xs font-medium mt-0.5">{{ $roleLabel }}</p>
                </div>
            </div>

            {{-- Nav Menu --}}
            <nav id="sidebar-nav" class="px-3 py-4 space-y-0.5">
                @foreach ($navItems as $item)
                    @php
                        $isActive = request()->routeIs($item['route']) || request()->routeIs($item['route'] . '.*');
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       class="nav-item {{ $isActive ? 'active' : '' }}">
                        @include('layouts._nav-icon', ['icon' => $item['icon']])
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            {{-- Sidebar Footer --}}
            <div class="absolute bottom-0 left-0 right-0 p-4" style="border-top: 1px solid rgba(255,255,255,0.1);">
                <div class="flex items-center gap-3 mb-3 min-w-0">
                    <div id="user-avatar"
                         class="w-9 h-9 rounded-full flex items-center justify-center text-white text-xs font-bold shrink-0 select-none">
                        {{ $inisial }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p id="user-name" class="text-white text-sm font-medium truncate leading-tight">
                            {{ $authUser->nama_lengkap ?? $authUser->name ?? '' }}
                        </p>
                        <p id="user-email" class="text-xs truncate leading-tight" style="color: rgba(255,255,255,0.5);">
                            {{ $authUser->email }}
                        </p>
                    </div>
                </div>

                {{-- Logout button --}}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-sm transition-colors"
                            style="color: rgba(255,255,255,0.6);"
                            onmouseover="this.style.background='rgba(255,255,255,0.1)';this.style.color='white';"
                            onmouseout="this.style.background='';this.style.color='rgba(255,255,255,0.6)';">
                        {{-- Logout icon (from app.blade.php #logout-btn) --}}
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        {{-- ===== SIDEBAR OVERLAY (mobile) ===== --}}
        <div id="sidebar-overlay"
             class="fixed inset-0 z-20 lg:hidden hidden"
             style="background: rgba(0,0,0,0.5);"></div>

        {{-- ===== MAIN CONTENT AREA ===== --}}
        <div class="lg:pl-64 flex flex-col min-h-screen">

            {{-- Topbar --}}
            <header id="topbar"
                    class="sticky top-0 z-10 border-b bg-white"
                    style="backdrop-filter: blur(8px); background: rgba(255,255,255,0.97);">
                <div class="flex items-center gap-3 px-4 lg:px-6 h-14">
                    {{-- Hamburger (mobile only) --}}
                    <button id="sidebar-toggle"
                            class="lg:hidden p-1.5 rounded-lg text-gray-500 hover:bg-gray-100 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <div class="flex-1 min-w-0">
                        <h1 id="page-title" class="text-base font-semibold text-gray-800 truncate">
                            {{ $pageTitle ?? '' }}
                        </h1>
                    </div>

                    <span id="topbar-role-badge"
                          class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold badge-role shrink-0">
                        {{ $roleLabel }}
                    </span>
                </div>
            </header>

            {{-- Page content --}}
            <main class="lg:pl-0 flex-1 p-4 lg:p-6 space-y-4">
                @if (session('flash_success') || session('flash_error'))
                    <x-flash-toast/>
                @endif

                @yield('content')
            </main>
        </div>

    </div>
@endsection
