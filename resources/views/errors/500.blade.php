@extends('layouts.app')

@section('title', '500 — Terjadi Kesalahan Server')

@section('content')
    <div class="min-h-screen flex items-center justify-center p-6">
        <div class="text-center max-w-md">
            <p class="text-6xl font-bold text-gray-200 mb-4">500</p>
            <h1 class="text-xl font-semibold text-gray-800 mb-2">Terjadi Kesalahan Server</h1>
            <p class="text-gray-500 mb-6">
                Terjadi kesalahan pada server. Silakan coba beberapa saat lagi.
            </p>
            <a href="{{ url('/') }}" class="btn btn-secondary">Kembali ke Beranda</a>
        </div>
    </div>
@endsection
