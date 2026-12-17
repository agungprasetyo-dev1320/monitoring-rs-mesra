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

    $namaWords = array_filter(explode(' ', $authUser->nama_lengkap ?? ''));
    $inisial = implode('', array_map(
        fn ($w) => strtoupper(mb_substr($w, 0, 1)),
        array_slice(array_values($namaWords), 0, 2)
    )) ?: '?';

    $navItems = match ($peran) {
        'petugas' => [
            ['route' => 'petugas.dashboard',        'label' => 'Dasbor'],
            ['route' => 'petugas.tugas.index',      'label' => 'Tugas Saya'],
            ['route' => 'petugas.areakotor.index',  'label' => 'Laporan Area Kotor'],
            ['route' => 'petugas.kekurangan.index', 'label' => 'Laporan Kekurangan'],
            ['route' => 'petugas.riwayat.index',    'label' => 'Riwayat Laporan'],
            ['route' => 'profil.show',              'label' => 'Profil'],
        ],
        'supervisor' => [
            ['route' => 'supervisor.dashboard',          'label' => 'Dasbor'],
            ['route' => 'supervisor.petugas.index',      'label' => 'Kelola Petugas'],
            ['route' => 'supervisor.area.index',         'label' => 'Kelola Area'],
            ['route' => 'supervisor.penugasan.index',    'label' => 'Kelola Penugasan'],
            ['route' => 'supervisor.jadwal.index',       'label' => 'Penjadwalan Bulanan'],
            ['route' => 'supervisor.verifikasi.index',   'label' => 'Verifikasi Laporan'],
            ['route' => 'supervisor.verifikasi.riwayat', 'label' => 'Riwayat Verifikasi'],
            ['route' => 'supervisor.areakotor.index',    'label' => 'Laporan Area Kotor'],
            ['route' => 'supervisor.kekurangan.index',   'label' => 'Laporan Kekurangan'],
            ['route' => 'profil.show',                   'label' => 'Profil'],
        ],
        'manajemen' => [
            ['route' => 'manajemen.dashboard',        'label' => 'Dasbor'],
            ['route' => 'manajemen.monitoring.index', 'label' => 'Monitoring Kebersihan'],
            ['route' => 'manajemen.statistik.index',  'label' => 'Statistik Petugas'],
            ['route' => 'manajemen.rekap.index',      'label' => 'Rekapitulasi'],
            ['route' => 'profil.show',                'label' => 'Profil'],
        ],
        default => [],
    };

    $themeColors = match ($peran) {
        'supervisor' => ['bg' => '#1e40af', 'hover' => '#1d4ed8'],
        'manajemen'  => ['bg' => '#4c1d95', 'hover' => '#6d28d9'],
        default      => ['bg' => '#0f766e', 'hover' => '#0d9488'],
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Kebersihan RS Mesra' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --sidebar-bg: {{ $themeColors['bg'] }};
            --sidebar-hover: {{ $themeColors['hover'] }};
        }
        body { font-family: 'Figtree', sans-serif; }
        #sidebar { background-color: var(--sidebar-bg); }
        .nav-item {
            display: flex;
            align-items: center;
            padding: 0.625rem 0.875rem;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            font-weight: 500;
            color: rgba(255,255,255,0.75);
            text-decoration: none;
            transition: background-color 0.15s, color 0.15s;
            margin-bottom: 2px;
        }
        .nav-item:hover { background-color: rgba(255,255,255,0.12); color: white; }
        .nav-item.active { background-color: rgba(255,255,255,0.2); color: white; font-weight: 600; }
        .badge-role {
            background-color: var(--sidebar-bg);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        /* Cards */
        .stat-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.25rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            border: 1px solid #f1f5f9;
        }
        .section-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            border: 1px solid #f1f5f9;
            margin-bottom: 1.5rem;
        }
        .section-title { font-size: 1rem; font-weight: 600; color: #1e293b; margin-bottom: 1rem; }
        /* Table */
        .data-table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
        .data-table thead tr { background-color: #f8fafc; border-bottom: 2px solid #e2e8f0; }
        .data-table thead th {
            padding: 0.75rem 1rem;
            text-align: left;
            font-weight: 600;
            color: #475569;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            white-space: nowrap;
        }
        .data-table tbody tr { border-bottom: 1px solid #f1f5f9; transition: background 0.1s; }
        .data-table tbody tr:last-child { border-bottom: none; }
        .data-table tbody tr:hover { background-color: #f8fafc; }
        .data-table tbody td { padding: 0.875rem 1rem; color: #374151; vertical-align: middle; }
        /* Buttons */
        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 0.5rem 1rem; border-radius: 0.5rem; font-size: 0.875rem;
            font-weight: 500; cursor: pointer; transition: all 0.15s;
            border: none; text-decoration: none; gap: 0.375rem;
        }
        .btn-primary { background-color: var(--sidebar-bg); color: white; }
        .btn-primary:hover { background-color: var(--sidebar-hover); }
        .btn-secondary { background-color: #f1f5f9; color: #374151; border: 1px solid #e2e8f0; }
        .btn-secondary:hover { background-color: #e2e8f0; }
        .btn-danger { background-color: #fee2e2; color: #dc2626; }
        .btn-danger:hover { background-color: #fecaca; }
        .btn-sm { padding: 0.375rem 0.75rem; font-size: 0.8125rem; border-radius: 0.375rem; }
        /* Forms */
        .form-label { display: block; font-size: 0.875rem; font-weight: 500; color: #374151; margin-bottom: 0.375rem; }
        .form-input, .form-select, textarea.form-input {
            width: 100%; padding: 0.625rem 0.875rem; border: 1px solid #d1d5db;
            border-radius: 0.5rem; font-size: 0.875rem; color: #111827;
            background: white; transition: border-color 0.15s, box-shadow 0.15s;
            font-size: 16px;
        }
        .form-input:focus, .form-select:focus, textarea.form-input:focus {
            outline: none; border-color: var(--sidebar-bg);
            box-shadow: 0 0 0 3px rgba(var(--sidebar-bg), 0.1);
        }
        .form-group { margin-bottom: 1.25rem; }
        /* Status pills */
        .status-pill {
            display: inline-flex; align-items: center;
            padding: 0.25rem 0.625rem; border-radius: 9999px;
            font-size: 0.75rem; font-weight: 600; white-space: nowrap;
        }
        /* Page header */
        .page-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 1.5rem; flex-wrap: wrap; gap: 0.75rem;
        }
        .page-title { font-size: 1.375rem; font-weight: 700; color: #0f172a; }
        /* Detail list */
        .detail-list { display: grid; gap: 0.75rem; }
        .detail-item { display: grid; grid-template-columns: 160px 1fr; gap: 0.5rem; align-items: start; }
        .detail-item dt { font-size: 0.875rem; font-weight: 500; color: #64748b; }
        .detail-item dd { font-size: 0.875rem; color: #0f172a; }
        /* Empty state */
        .empty-state { text-align: center; padding: 3rem 1rem; color: #94a3b8; font-size: 0.875rem; }
        /* Status aktif/nonaktif */
        .status-aktif { background: #dcfce7; color: #16a34a; }
        .status-nonaktif { background: #fee2e2; color: #dc2626; }
        /* Toast */
        .toast { padding: 0.875rem 1.25rem; border-radius: 0.625rem; font-size: 0.875rem; font-weight: 500; box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .toast-success { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
        .toast-error { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        /* Sidebar user avatar */
        #user-avatar { background: rgba(255,255,255,0.2); }
    </style>
</head>
<body class="font-sans antialiased bg-gray-50">

    {{-- SIDEBAR --}}
    <aside id="sidebar"
           class="fixed top-0 left-0 h-full w-64 z-30 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out flex flex-col"
           style="box-shadow: 2px 0 20px rgba(0,0,0,0.12);">

        {{-- Logo --}}
        <div class="flex items-center gap-3 px-5 py-5" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
            <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 bg-white bg-opacity-20">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-white font-semibold text-sm leading-tight">RS Mesra</p>
                <p class="text-xs mt-0.5" style="color:rgba(255,255,255,0.6);">{{ $roleLabel }}</p>
            </div>
        </div>

        {{-- Nav --}}
        <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto">
            @foreach ($navItems as $item)
                @php $isActive = request()->routeIs($item['route']) || request()->routeIs($item['route'].'.*'); @endphp
                <a href="{{ route($item['route']) }}" class="nav-item {{ $isActive ? 'active' : '' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- User footer --}}
        <div class="p-4" style="border-top: 1px solid rgba(255,255,255,0.1);">
            <div class="flex items-center gap-3 mb-3 min-w-0">
                <div id="user-avatar"
                     class="w-9 h-9 rounded-full flex items-center justify-center text-white text-xs font-bold shrink-0 select-none">
                    {{ $inisial }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-white text-sm font-medium truncate leading-tight">{{ $authUser->nama_lengkap ?? '' }}</p>
                    <p class="text-xs truncate leading-tight" style="color:rgba(255,255,255,0.5);">{{ $authUser->email }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-sm transition-colors"
                        style="color:rgba(255,255,255,0.65); background:rgba(255,255,255,0.08);"
                        onmouseover="this.style.background='rgba(255,255,255,0.15)';this.style.color='white';"
                        onmouseout="this.style.background='rgba(255,255,255,0.08)';this.style.color='rgba(255,255,255,0.65)';">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile overlay --}}
    <div id="sidebar-overlay" class="fixed inset-0 z-20 lg:hidden hidden" style="background:rgba(0,0,0,0.4);"></div>

    {{-- Main area --}}
    <div class="lg:pl-64 flex flex-col min-h-screen">

        {{-- Topbar --}}
        <header class="sticky top-0 z-10 bg-white border-b border-gray-200" style="box-shadow: 0 1px 3px rgba(0,0,0,0.06);">
            <div class="flex items-center gap-3 px-4 lg:px-6 h-14">
                <button id="sidebar-toggle" class="lg:hidden p-1.5 rounded-lg text-gray-500 hover:bg-gray-100 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div class="flex-1 min-w-0">
                    <h1 class="text-base font-semibold text-gray-800 truncate">{{ $title ?? '' }}</h1>
                </div>
                <span class="badge-role hidden sm:inline-flex">{{ $roleLabel }}</span>
            </div>
        </header>

        {{-- Content --}}
        <main class="flex-1 p-4 lg:p-6">
            @if (session('flash_success'))
                <div class="toast toast-success mb-4 flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    {{ session('flash_success') }}
                </div>
            @endif
            @if (session('flash_error'))
                <div class="toast toast-error mb-4 flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    {{ session('flash_error') }}
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>

    <script>
        // Sidebar toggle
        const toggle = document.getElementById('sidebar-toggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        if (toggle) {
            toggle.addEventListener('click', () => {
                sidebar.classList.toggle('-translate-x-full');
                overlay.classList.toggle('hidden');
            });
        }
        if (overlay) {
            overlay.addEventListener('click', () => {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            });
        }
        // Auto hide toast
        document.querySelectorAll('.toast').forEach(el => {
            setTimeout(() => { el.style.opacity='0'; el.style.transition='opacity 0.5s'; setTimeout(()=>el.remove(),500); }, 4000);
        });
        // Confirm submit
        document.addEventListener('submit', e => {
            const btn = e.submitter;
            if (btn && btn.dataset.confirm) {
                if (!confirm(btn.dataset.confirm)) e.preventDefault();
            }
        });
    </script>
</body>
</html>
