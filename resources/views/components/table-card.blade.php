@props(['title' => null])

<div class="section-card">
    @if ($title)
        <h2 class="section-title">{{ $title }}</h2>
    @endif
    <div class="overflow-x-auto -mx-6 -mb-6 mt-2">
        <table class="data-table">
            {{ $slot }}
        </table>
    </div>
</div>
