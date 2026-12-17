@props([
    'action'         => '',
    'method'         => 'POST',
    'label'          => 'Hapus',
    'confirmMessage' => 'Yakin ingin melanjutkan?',
    'class'          => 'btn btn-danger btn-sm',
])

<form method="POST" action="{{ $action }}" class="inline">
    @csrf
    @if (! in_array(strtoupper($method), ['GET', 'POST']))
        @method($method)
    @endif
    <button type="submit" class="{{ $class }}" data-confirm="{{ $confirmMessage }}">
        {{ $label }}
    </button>
</form>
