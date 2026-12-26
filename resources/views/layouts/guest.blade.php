<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            .login-bg {
                background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 50%, #1e40af 100%);
                min-height: 100vh;
            }
            .login-card {
                backdrop-filter: blur(10px);
                background: rgba(255, 255, 255, 0.97);
                border-radius: 1.5rem;
                box-shadow: 0 25px 60px rgba(0, 0, 0, 0.25);
            }
            .login-input {
                transition: all 0.2s ease;
            }
            .login-input:focus {
                box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
            }
            .login-btn {
                background: linear-gradient(135deg, #2563eb, #1d4ed8);
                transition: all 0.2s ease;
            }
            .login-btn:hover {
                background: linear-gradient(135deg, #1d4ed8, #1e40af);
                box-shadow: 0 4px 15px rgba(37, 99, 235, 0.4);
                transform: translateY(-1px);
            }
        </style>
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="login-bg flex items-center justify-center px-4 py-10">
            <div class="w-full max-w-sm">
                {{-- Card --}}
                <div class="login-card px-8 py-10">

                    {{-- Logo & Header --}}
                    <div class="flex flex-col items-center mb-8">
                        <img src="{{ asset('rumah-sakit-mesra.jpg') }}"
                             alt="Logo RS Mesra"
                             class="w-24 h-24 object-contain mb-4"
                             style="filter: drop-shadow(0 4px 8px rgba(0,0,0,0.12));">
                        <h1 class="text-xl font-bold text-gray-800 text-center leading-tight">RS Mesra</h1>
                        <p class="text-sm text-gray-500 mt-1 text-center">Sistem Monitoring Kebersihan</p>
                    </div>

                    {{ $slot }}
                </div>

                {{-- Footer --}}
                <p class="text-center text-xs text-white/60 mt-6">
                    &copy; {{ date('Y') }} Rumah Sakit Mesra. Hak cipta dilindungi.
                </p>
            </div>
        </div>
    </body>
</html>
