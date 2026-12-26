{{--
    Komponen: x-qr-code
    Props: qrCodeData (string), areaName (string)
    Menampilkan gambar QR Code yang bisa discan menggunakan simplesoftwareio/simple-qrcode.
--}}
@props(['qrCodeData' => '', 'areaName' => ''])

@php
    use SimpleSoftwareIO\QrCode\Facades\QrCode;
    $qrSvg = QrCode::size(220)->margin(1)->generate($qrCodeData);
@endphp

<div class="text-center">
    {{-- Gambar QR --}}
    <div class="inline-block bg-white border border-gray-200 rounded-2xl p-5 shadow-sm mb-4">
        <div class="mb-3">
            {!! $qrSvg !!}
        </div>
        <p class="font-mono text-xs font-semibold text-gray-600 tracking-widest break-all px-2">
            {{ $qrCodeData }}
        </p>
    </div>

    {{-- Nama area --}}
    <p class="text-sm font-medium text-gray-700 mb-4">{{ $areaName }}</p>

    {{-- Tombol cetak --}}
    <button type="button"
            onclick="printQR()"
            class="btn btn-secondary btn-sm inline-flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
        </svg>
        Cetak QR
    </button>
</div>

<style>
    @media print {
        body > * { display: none !important; }
        #print-qr-area { display: flex !important; }
    }
</style>

<div id="print-qr-area"
     style="display:none; flex-direction:column; align-items:center; justify-content:center; padding:2rem; font-family:monospace;">
    <p style="font-size:1rem; font-weight:600; margin-bottom:1rem;">RS Mesra — {{ $areaName }}</p>
    {!! $qrSvg !!}
    <p style="font-size:0.85rem; margin-top:0.75rem; letter-spacing:0.1em;">{{ $qrCodeData }}</p>
</div>

<script>
    function printQR() {
        const area = document.getElementById('print-qr-area');
        area.style.display = 'flex';
        window.print();
        setTimeout(() => { area.style.display = 'none'; }, 500);
    }
</script>
