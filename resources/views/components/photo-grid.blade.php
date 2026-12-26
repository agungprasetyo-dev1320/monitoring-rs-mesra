{{--
    Komponen: x-photo-grid
    Props:
      photos  — array|collection of path strings, arrays {url/path}, atau Eloquent objects {url/path_foto}
      cols    — jumlah kolom thumbnail (default 5)
    Fitur: thumbnail kecil, klik buka lightbox fullscreen dengan navigasi prev/next + tutup.
--}}
@props(['photos' => [], 'cols' => 5])

@php
    $items = [];
    foreach ($photos as $photo) {
        if (is_string($photo)) {
            $items[] = \Illuminate\Support\Facades\Storage::disk('public')->url($photo);
        } elseif (is_array($photo)) {
            $items[] = $photo['url']
                ?? \Illuminate\Support\Facades\Storage::disk('public')->url($photo['path'] ?? '');
        } else {
            $items[] = $photo->url
                ?? \Illuminate\Support\Facades\Storage::disk('public')->url($photo->path_foto ?? $photo->path ?? '');
        }
    }
@endphp

@if (count($items) > 0)
@php $pgId = 'pg' . uniqid(); @endphp

<div class="pg-wrap">
    @foreach ($items as $i => $url)
        <button type="button"
                class="pg-thumb"
                onclick="{{ $pgId }}_open({{ $i }})"
                aria-label="Lihat foto {{ $i + 1 }}">
            <img src="{{ $url }}" alt="Foto {{ $i + 1 }}" loading="lazy">
            @if ($i === 3 && count($items) > 4)
                <span class="pg-more">+{{ count($items) - 4 }}</span>
            @endif
        </button>
        @if ($i === 3 && count($items) > 4) @break @endif
    @endforeach
</div>

{{-- Lightbox --}}
<div id="{{ $pgId }}" class="pg-lb" role="dialog" aria-modal="true" onclick="{{ $pgId }}_close()">
    <div class="pg-lb__box" onclick="event.stopPropagation()">

        {{-- Tutup --}}
        <button class="pg-lb__close" onclick="{{ $pgId }}_close()" aria-label="Tutup">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>

        {{-- Gambar utama --}}
        <img id="{{ $pgId }}_img" src="" alt="Foto" class="pg-lb__img">

        {{-- Counter --}}
        <p id="{{ $pgId }}_counter" class="pg-lb__counter"></p>

        {{-- Navigasi (hanya jika lebih dari 1 foto) --}}
        @if (count($items) > 1)
        <button class="pg-lb__nav pg-lb__nav--prev" onclick="{{ $pgId }}_prev()" aria-label="Sebelumnya">
            <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </button>
        <button class="pg-lb__nav pg-lb__nav--next" onclick="{{ $pgId }}_next()" aria-label="Selanjutnya">
            <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </button>
        @endif

        {{-- Strip thumbnail --}}
        @if (count($items) > 1)
        <div class="pg-lb__strip">
            @foreach ($items as $i => $url)
                <img src="{{ $url }}"
                     id="{{ $pgId }}_t{{ $i }}"
                     class="pg-lb__strip-thumb"
                     onclick="{{ $pgId }}_go({{ $i }})"
                     alt="Thumbnail {{ $i + 1 }}"
                     loading="lazy">
            @endforeach
        </div>
        @endif
    </div>
</div>

<script>
(function(){
    var urls  = @json($items);
    var id    = '{{ $pgId }}';
    var cur   = 0;

    function render(n) {
        cur = (n + urls.length) % urls.length;
        document.getElementById(id + '_img').src = urls[cur];
        document.getElementById(id + '_counter').textContent = (cur + 1) + ' / ' + urls.length;
        // strip aktif
        document.querySelectorAll('#' + id + ' .pg-lb__strip-thumb').forEach(function(el, i){
            el.classList.toggle('active', i === cur);
        });
    }

    window[id + '_open'] = function(n) {
        render(n);
        var lb = document.getElementById(id);
        lb.classList.add('open');
        document.body.style.overflow = 'hidden';
        lb.focus();
    };
    window[id + '_close'] = function() {
        document.getElementById(id).classList.remove('open');
        document.body.style.overflow = '';
    };
    window[id + '_prev'] = function() { render(cur - 1); };
    window[id + '_next'] = function() { render(cur + 1); };
    window[id + '_go']   = function(n) { render(n); };

    // Keyboard
    document.getElementById(id).addEventListener('keydown', function(e){
        if (!this.classList.contains('open')) return;
        if (e.key === 'ArrowLeft')  { render(cur - 1); e.preventDefault(); }
        if (e.key === 'ArrowRight') { render(cur + 1); e.preventDefault(); }
        if (e.key === 'Escape')     { window[id + '_close'](); }
    });
})();
</script>
@endif

<style>
/* ── Thumbnail grid ── */
.pg-wrap {
    display: flex;
    flex-wrap: wrap;
    gap: .375rem;
    margin-top: .5rem;
}
.pg-thumb {
    position: relative;
    width: 72px;
    height: 72px;
    border-radius: .5rem;
    overflow: hidden;
    border: 1px solid #e2e8f0;
    padding: 0;
    background: #f1f5f9;
    cursor: pointer;
    transition: transform .15s, box-shadow .15s;
    flex-shrink: 0;
}
.pg-thumb:hover {
    transform: scale(1.04);
    box-shadow: 0 4px 12px rgba(0,0,0,.15);
}
.pg-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.pg-more {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,.5);
    color: #fff;
    font-size: .875rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* ── Lightbox ── */
.pg-lb {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(0,0,0,.88);
    align-items: center;
    justify-content: center;
    padding: 1rem;
    outline: none;
}
.pg-lb.open { display: flex; }

.pg-lb__box {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    max-width: 92vw;
    max-height: 92vh;
    gap: .75rem;
}

.pg-lb__img {
    max-width: 88vw;
    max-height: 72vh;
    border-radius: .625rem;
    object-fit: contain;
    box-shadow: 0 8px 40px rgba(0,0,0,.5);
}

.pg-lb__counter {
    margin: 0;
    color: rgba(255,255,255,.55);
    font-size: .8125rem;
    letter-spacing: .04em;
}

.pg-lb__close {
    position: absolute;
    top: -2.5rem;
    right: 0;
    background: rgba(255,255,255,.12);
    border: none;
    color: #fff;
    width: 2rem;
    height: 2rem;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background .15s;
}
.pg-lb__close:hover { background: rgba(255,255,255,.25); }

.pg-lb__nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(255,255,255,.12);
    border: none;
    color: #fff;
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background .15s;
    margin-top: -2rem; /* kompensasi counter + strip */
}
.pg-lb__nav:hover { background: rgba(255,255,255,.25); }
.pg-lb__nav--prev { left: -3.25rem; }
.pg-lb__nav--next { right: -3.25rem; }

.pg-lb__strip {
    display: flex;
    gap: .375rem;
    overflow-x: auto;
    max-width: 88vw;
    padding-bottom: .25rem;
    scrollbar-width: thin;
    scrollbar-color: rgba(255,255,255,.2) transparent;
}
.pg-lb__strip-thumb {
    width: 48px;
    height: 48px;
    border-radius: .375rem;
    object-fit: cover;
    flex-shrink: 0;
    cursor: pointer;
    opacity: .5;
    border: 2px solid transparent;
    transition: opacity .15s, border-color .15s;
}
.pg-lb__strip-thumb:hover,
.pg-lb__strip-thumb.active {
    opacity: 1;
    border-color: #fff;
}

@media (max-width: 480px) {
    .pg-lb__nav--prev { left: -.5rem; }
    .pg-lb__nav--next { right: -.5rem; }
}
</style>
