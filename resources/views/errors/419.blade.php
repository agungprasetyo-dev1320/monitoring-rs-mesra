@extends('layouts.app')

@section('title', '419 — Token Kedaluwarsa')

@section('content')
    <div class="min-h-screen flex items-center justify-center p-6">
        <div class="text-center max-w-md">
            <p class="text-6xl font-bold text-gray-200 mb-4">419</p>
            <h1 class="text-xl font-semibold text-gray-800 mb-2">Token Kedaluwarsa</h1>
            <p class="text-gray-500 mb-6">
                Sesi Anda telah kedaluwarsa. Silakan refresh halaman dan kirim ulang formulir.
            </p>
            <a href="{{ url()->previous() ?: '/' }}" class="btn btn-secondary">Kembali &amp; Refresh</a>
        </div>
    </div>
@endsection
