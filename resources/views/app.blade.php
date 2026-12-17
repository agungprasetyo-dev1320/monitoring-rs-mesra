{{--
    SPA lama (token localStorage) telah digantikan oleh halaman Blade server-rendered.
    File ini dipertahankan agar tidak mematahkan referensi yang mungkin ada,
    tetapi hanya melakukan redirect ke halaman login / dasbor.
--}}
<?php
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

if (Auth::check()) {
    $peran = Auth::user()->peran;
    $rute = match ($peran) {
        'supervisor' => 'supervisor.dashboard',
        'manajemen'  => 'manajemen.dashboard',
        default      => 'petugas.dashboard',
    };
    echo Redirect::route($rute)->send();
} else {
    echo Redirect::route('login')->send();
}
exit;
