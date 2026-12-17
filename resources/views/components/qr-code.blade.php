{{--
    Komponen: x-qr-code
    Props: qrCodeData (string), areaName (string)
    Fallback QR display: tampilkan qr_code_data sebagai teks monospace besar
    dengan label dan tombol cetak. Petugas dapat memasukkan kode secara manual
    pada form "Mulai Kerja" (Req 9.5).
--}}
@props(['qrCodeData' => '', 'areaName' => ''])

<div class="section-card p-6 text-center">
    <p class="text-sm text-gray-500 mb-3">QR Code — {{ $areaName }}</p>

    <div class="inline-block border-2 border-dashed border-gray-300 rounded-xl p-6 mb-4">
        <p class="font-mono text-lg font-bold text-gray-800 tracking-widest break-all">{{ $qrCodeData }}</p>
    </div>

    <div class="flex justify-center gap-3">
        <button type="button" data-print class="btn btn-secondary btn-sm">Cetak</button>
    </div>

    <p class="text-xs text-gray-400 mt-3">Masukkan kode di atas pada form "Mulai Kerja".</p>
</div>
