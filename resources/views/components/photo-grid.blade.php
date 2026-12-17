{{--
    Komponen: x-photo-grid
    Props: photos (array|collection of paths or objects with 'path'/'url' key)
    Render grid responsif foto. Setiap foto adalah tautan ke berkas asli di tab baru.
--}}
@props(['photos' => []])

@if (count($photos) > 0)
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 mt-2">
        @foreach ($photos as $photo)
            @php
                if (is_string($photo)) {
                    $url = \Illuminate\Support\Facades\Storage::disk('public')->url($photo);
                } elseif (is_array($photo)) {
                    $url = isset($photo['url'])
                        ? $photo['url']
                        : \Illuminate\Support\Facades\Storage::disk('public')->url($photo['path'] ?? '');
                } else {
                    $url = isset($photo->url)
                        ? $photo->url
                        : \Illuminate\Support\Facades\Storage::disk('public')->url($photo->path ?? '');
                }
            @endphp
            <a href="{{ $url }}" target="_blank"
               class="block rounded-lg overflow-hidden border border-gray-200 aspect-square">
                <img src="{{ $url }}" alt="Foto" class="w-full h-full object-cover">
            </a>
        @endforeach
    </div>
@endif
