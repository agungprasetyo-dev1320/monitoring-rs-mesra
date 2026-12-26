@props(['action' => null])

<div class="section-card mb-4">
    <form method="GET" action="{{ $action ?? request()->url() }}" class="flex flex-wrap gap-3 items-end">
        {{ $slot }}
        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a href="{{ request()->url() }}" class="btn btn-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>
