<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="base-url" content="{{ rtrim(config('app.url'), '/') }}">
    <title>Kebersihan RS Mesra</title>

    {{-- Google Fonts: Inter --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 antialiased">

    {{-- ===== HALAMAN LOGIN ===== --}}
    <div id="page-login" class="hidden min-h-screen flex items-center justify-center p-4"
         style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 50%, #1e293b 100%);">

        {{-- Dekorasi background --}}
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <div class="absolute -top-40 -right-40 w-80 h-80 rounded-full opacity-10"
                 style="background: radial-gradient(circle, #38bdf8, transparent)"></div>
            <div class="absolute -bottom-40 -left-40 w-96 h-96 rounded-full opacity-10"
                 style="background: radial-gradient(circle, #818cf8, transparent)"></div>
        </div>

        <div class="w-full max-w-md relative">

            {{-- Logo / Header --}}
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl mb-4"
                     style="background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.15);">
                    <svg class="w-9 h-9 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-white tracking-tight">RS Mesra</h1>
                <p class="text-slate-400 text-sm mt-1">Sistem Manajemen Kebersihan</p>
            </div>

            {{-- Card Login --}}
            <div class="bg-white rounded-2xl p-8" style="box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);">
                <h2 class="text-lg font-semibold text-gray-800 mb-6">Masuk ke Akun Anda</h2>

                <div id="login-error" class="hidden mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded-xl flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                    <span id="login-error-text"></span>
                </div>

                <form id="login-form" class="space-y-5" novalidate>
                    <div>
                        <label class="form-label" for="login-email">Email</label>
                        <input id="login-email" type="email" placeholder="nama@rsmesra.id"
                            class="form-input" autocomplete="email" />
                    </div>
                    <div>
                        <label class="form-label" for="login-password">Password</label>
                        <div class="relative">
                            <input id="login-password" type="password" placeholder="••••••••"
                                class="form-input" style="padding-right: 44px;" autocomplete="current-password" />
                            <button type="button" id="toggle-password"
                                class="absolute inset-y-0 right-3 flex items-center text-gray-400 hover:text-gray-600 transition-colors">
                                <svg id="eye-open" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg id="eye-closed" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </button>
                        </div>
                    </div>
                    <button type="submit" id="login-btn"
                        class="w-full py-2.5 text-white text-sm font-semibold rounded-xl transition-all flex items-center justify-center gap-2"
                        style="background-color: #1e293b;">
                        <span id="login-btn-text">Masuk</span>
                        <svg id="login-spinner" class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                    </button>
                </form>

                {{-- Demo hint --}}
                <div class="mt-6 p-3 bg-slate-50 rounded-xl border border-slate-100">
                    <p class="text-xs text-slate-500 font-medium mb-2">Akun Demo:</p>
                    <div class="space-y-1 text-xs text-slate-500">
                        <div class="flex justify-between"><span>Supervisor</span><span class="font-mono">supervisor@rsmesra.id</span></div>
                        <div class="flex justify-between"><span>Petugas</span><span class="font-mono">petugas1@rsmesra.id</span></div>
                        <div class="flex justify-between"><span>Manajemen</span><span class="font-mono">manajemen@rsmesra.id</span></div>
                        <div class="flex justify-between border-t border-slate-200 pt-1 mt-1"><span>Password semua</span><span class="font-mono">password123</span></div>
                    </div>
                </div>
            </div>

            <p class="text-center text-slate-500 text-xs mt-6">© {{ date('Y') }} RS Mesra · Sistem Kebersihan &amp; Sanitasi</p>
        </div>
    </div>

    {{-- ===== SHELL APLIKASI (setelah login) ===== --}}
    <div id="app-shell" class="hidden min-h-screen">

        {{-- Sidebar --}}
        <aside id="sidebar"
            class="fixed top-0 left-0 h-full w-64 z-30 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out"
            style="box-shadow: 4px 0 24px rgba(0,0,0,0.15);">

            {{-- Sidebar Header --}}
            <div id="sidebar-header" class="flex items-center gap-3 px-5 py-5" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                <div id="sidebar-icon" class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                     style="background: rgba(255,255,255,0.15);">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-white font-semibold text-sm">RS Mesra</p>
                    <p id="sidebar-role-label" class="text-xs font-medium mt-0.5" style="opacity:0.65;"></p>
                </div>
            </div>

            {{-- Nav Menu --}}
            <nav id="sidebar-nav" class="px-3 py-4 space-y-0.5"></nav>

            {{-- Sidebar Footer --}}
            <div class="absolute bottom-0 left-0 right-0 p-4" style="border-top: 1px solid rgba(255,255,255,0.1);">
                <div class="flex items-center gap-3 mb-3 min-w-0">
                    <div id="user-avatar"
                         class="w-9 h-9 rounded-full flex items-center justify-center text-white text-xs font-bold shrink-0 select-none"></div>
                    <div class="min-w-0 flex-1">
                        <p id="user-name" class="text-white text-sm font-medium truncate leading-tight"></p>
                        <p id="user-email" class="text-xs truncate leading-tight" style="color:rgba(255,255,255,0.5);"></p>
                    </div>
                </div>
                <button id="logout-btn"
                    class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-sm transition-colors"
                    style="color:rgba(255,255,255,0.6);"
                    onmouseover="this.style.background='rgba(255,255,255,0.1)';this.style.color='white';"
                    onmouseout="this.style.background='';this.style.color='rgba(255,255,255,0.6)';">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Keluar
                </button>
            </div>
        </aside>

        {{-- Overlay mobile --}}
        <div id="sidebar-overlay" class="fixed inset-0 z-20 lg:hidden hidden" style="background:rgba(0,0,0,0.5);"></div>

        {{-- Main Content Area --}}
        <div class="lg:pl-64 flex flex-col min-h-screen">

            {{-- Top bar --}}
            <header id="topbar" class="sticky top-0 z-10 border-b bg-white"
                    style="backdrop-filter: blur(8px); background: rgba(255,255,255,0.97);">
                <div class="flex items-center gap-3 px-4 lg:px-6 h-14">
                    <button id="sidebar-toggle"
                        class="lg:hidden p-1.5 rounded-lg text-gray-500 hover:bg-gray-100 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="flex-1 min-w-0">
                        <h1 id="page-title" class="text-base font-semibold text-gray-800 truncate"></h1>
                    </div>
                    <span id="topbar-role-badge"
                          class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold badge-role shrink-0"></span>
                </div>
            </header>

            {{-- Page content --}}
            <main id="main-content" class="flex-1 p-4 lg:p-6 space-y-4">
            </main>
        </div>
    </div>

    {{-- ===== MODAL ===== --}}
    <div id="modal-backdrop"
         class="fixed inset-0 z-50 hidden items-center justify-center p-4"
         style="background:rgba(0,0,0,0.55); backdrop-filter:blur(4px);">
        <div id="modal-box"
             class="bg-white rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto"
             style="box-shadow: 0 25px 50px -12px rgba(0,0,0,0.4);">
            <div class="flex items-center justify-between p-5 border-b border-gray-100">
                <h3 id="modal-title" class="text-base font-semibold text-gray-800"></h3>
                <button id="modal-close"
                    class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div id="modal-body" class="p-5"></div>
        </div>
    </div>

    {{-- ===== TOAST ===== --}}
    <div id="toast-container" class="fixed bottom-5 right-5 z-50 space-y-2 pointer-events-none"></div>

</body>
</html>
