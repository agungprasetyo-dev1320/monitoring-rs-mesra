<x-layouts.shell title="">

<div class="page-header">
        <a href="{{ route('supervisor.area.index') }}" class="btn btn-sm btn-secondary mb-4">&larr; Kembali</a>
        <h1 class="page-title">Detail Area</h1>
        <a href="{{ route('supervisor.area.edit', $area) }}" class="btn btn-sm btn-secondary">Edit</a>
    </div>

    <div class="section-card mb-6">
        <h2 class="section-title">Informasi Area</h2>
        <dl class="detail-list">
            <div class="detail-item"><dt>Kode</dt><dd class="font-mono">{{ $area->kode_area }}</dd></div>
            <div class="detail-item"><dt>Nama</dt><dd>{{ $area->nama_area }}</dd></div>
            <div class="detail-item"><dt>Jenis</dt><dd>{{ $area->jenis_area }}</dd></div>
            <div class="detail-item"><dt>Lokasi</dt><dd>{{ $area->lokasi ?? '-' }}</dd></div>
            <div class="detail-item">
                <dt>Status</dt>
                <dd>
                    @if ($area->status_aktif)
                        <span class="status-pill status-aktif">Aktif</span>
                    @else
                        <span class="status-pill status-nonaktif">Nonaktif</span>
                    @endif
                </dd>
            </div>
        </dl>
    </div>

    <div class="section-card">
        <h2 class="section-title">QR Code Area</h2>
        <x-qr-code :qrCodeData="$area->qr_code_data" :areaName="$area->nama_area" />
    </div>

</x-layouts.shell>
