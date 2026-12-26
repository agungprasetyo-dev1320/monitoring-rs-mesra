<x-layouts.shell title="Laporan Area Kotor">

{{-- Lightbox sederhana (shared satu halaman) --}}
<div id="ak-lb"
     style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.88);
            align-items:center;justify-content:center;padding:1rem;"
     onclick="akLbClose()"
     role="dialog" aria-modal="true">
    <div style="position:relative;display:flex;flex-direction:column;align-items:center;gap:.75rem;max-width:92vw;max-height:92vh;"
         onclick="event.stopPropagation()">
        <button onclick="akLbClose()"
                aria-label="Tutup"
                style="position:absolute;top:-2.5rem;right:0;background:rgba(255,255,255,.12);border:none;
                       color:#fff;width:2rem;height:2rem;border-radius:50%;display:flex;
                       align-items:center;justify-content:center;cursor:pointer;font-size:1.25rem;line-height:1;">
            &times;
        </button>
        <img id="ak-lb-img" src="" alt="Foto"
             style="max-width:88vw;max-height:76vh;border-radius:.625rem;object-fit:contain;
                    box-shadow:0 8px 40px rgba(0,0,0,.5);">
        <p id="ak-lb-cap" style="margin:0;color:rgba(255,255,255,.6);font-size:.8125rem;"></p>
    </div>
</div>

<script>
function akLbOpen(src, cap) {
    document.getElementById('ak-lb-img').src = src;
    document.getElementById('ak-lb-cap').textContent = cap || '';
    var lb = document.getElementById('ak-lb');
    lb.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function akLbClose() {
    document.getElementById('ak-lb').style.display = 'none';
    document.getElementById('ak-lb-img').src = '';
    document.body.style.overflow = '';
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') akLbClose();
});
</script>

<div class="page-header">
    <h1 class="page-title">Laporan Area Kotor</h1>
    <a href="{{ route('petugas.areakotor.create') }}" class="btn btn-primary btn-sm">+ Buat Laporan</a>
</div>

@if ($laporans->isEmpty())
    <x-empty-state message="Belum ada laporan area kotor." />
@else
    <x-table-card title="Daftar Laporan Area Kotor">
        <thead>
            <tr>
                <th>Foto</th>
                <th>Area</th>
                <th>Deskripsi</th>
                <th>Prioritas</th>
                <th>Status</th>
                <th>Waktu Lapor</th>
                <th>Foto Bersih</th>
                <th style="width:220px">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($laporans as $laporan)
                <tr>
                    {{-- Foto kotor --}}
                    <td>
                        @if ($laporan->path_foto)
                            @php $urlKotor = Storage::disk('public')->url($laporan->path_foto); @endphp
                            <button type="button"
                                    onclick="akLbOpen('{{ $urlKotor }}', 'Foto kondisi kotor')"
                                    class="ak-thumb-btn"
                                    aria-label="Lihat foto kondisi">
                                <img src="{{ $urlKotor }}"
                                     class="w-16 h-12 object-cover rounded-lg border border-gray-200"
                                     alt="Foto kondisi">
                            </button>
                        @else
                            <span class="text-gray-400 text-sm">—</span>
                        @endif
                    </td>

                    {{-- Area --}}
                    <td class="font-medium">{{ $laporan->area?->nama_area ?? '-' }}</td>

                    {{-- Deskripsi --}}
                    <td class="text-sm text-gray-600 max-w-xs">
                        <span title="{{ $laporan->deskripsi_kondisi }}" class="line-clamp-2">
                            {{ $laporan->deskripsi_kondisi }}
                        </span>
                    </td>

                    {{-- Prioritas --}}
                    <td><x-status-pill :status="$laporan->prioritas" /></td>

                    {{-- Status tindak lanjut --}}
                    <td><x-status-pill :status="$laporan->status_tindak_lanjut" /></td>

                    {{-- Waktu lapor --}}
                    <td class="text-sm text-gray-500 whitespace-nowrap">
                        {{ $laporan->waktu_lapor?->format('d/m/Y H:i') ?? '-' }}
                    </td>

                    {{-- Foto bersih --}}
                    <td>
                        @if ($laporan->path_foto_bersih)
                            @php $urlBersih = Storage::disk('public')->url($laporan->path_foto_bersih); @endphp
                            <button type="button"
                                    onclick="akLbOpen('{{ $urlBersih }}', 'Foto kondisi bersih')"
                                    class="ak-thumb-btn"
                                    aria-label="Lihat foto bersih">
                                <img src="{{ $urlBersih }}"
                                     class="w-16 h-12 object-cover rounded-lg border border-gray-200"
                                     alt="Foto bersih">
                            </button>
                        @else
                            <span class="text-gray-400 text-sm">—</span>
                        @endif
                    </td>

                    {{-- Aksi: form upload foto bersih (hanya jika ditugaskan & belum selesai) --}}
                    <td>
                        @if ($laporan->id_petugas_ditugaskan === auth()->id() && $laporan->status_tindak_lanjut !== 'selesai')
                            <form action="{{ route('petugas.areakotor.bersih', $laporan) }}"
                                  method="POST"
                                  enctype="multipart/form-data"
                                  class="flex flex-col gap-1.5">
                                @csrf
                                <input type="file"
                                       name="foto_bersih"
                                       class="form-input text-xs py-1 px-2"
                                       required
                                       accept="image/jpeg,image/png,image/webp"
                                       style="font-size:14px;">
                                <button type="submit" class="btn btn-primary btn-sm">
                                    Kirim Foto Bersih
                                </button>
                            </form>
                        @else
                            <span class="text-gray-400 text-sm">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table-card>
@endif

<style>
.ak-thumb-btn {
    background: none;
    border: none;
    padding: 0;
    cursor: pointer;
    display: block;
    border-radius: .5rem;
    overflow: hidden;
    transition: transform .15s, box-shadow .15s;
}
.ak-thumb-btn:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 12px rgba(0,0,0,.18);
}
</style>

</x-layouts.shell>
