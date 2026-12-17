@extends('layouts.app')

@section('title', '403 — Akses Ditolak')

@section('content')
    <div class="min-h-screen flex items-center justify-center p-6">
        <div class="text-center max-w-md">
            <p class="text-6xl font-bold text-gray-200 mb-4">403</p>
            <h1 class="text-xl font-semibold text-gray-800 mb-2">Akses Ditolak</h1>
            <p class="text-gray-500 mb-6">Anda tidak memiliki izin untuk mengakses halaman ini.</p>
            <a href="{{ url()->previous() ?: '/' }}" class="btn btn-secondary">Kembali</a>
        </div>
    </div>
@endsection
