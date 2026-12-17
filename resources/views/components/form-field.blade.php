{{--
    Komponen: x-form-field
    Props: name, label, type (default 'text'), required (bool), accept, min, max,
           value, placeholder, options (array [value => label] untuk select), rows (textarea)
    Render label + input/select/textarea + pesan error per kolom.
    style="font-size:16px" mencegah auto-zoom pada perangkat mobile.
--}}
@props([
    'name'        => '',
    'label'       => '',
    'type'        => 'text',
    'required'    => false,
    'accept'      => null,
    'min'         => null,
    'max'         => null,
    'value'       => null,
    'placeholder' => '',
    'options'     => [],
    'rows'        => 3,
])

<div>
    <label for="{{ $name }}" class="form-label">
        {{ $label }}
        @if ($required)
            <span class="text-red-500 ml-0.5">*</span>
        @endif
    </label>

    @if ($type === 'select')
        <select
            id="{{ $name }}"
            name="{{ $name }}"
            class="form-select"
            style="font-size: 16px;"
            {{ $required ? 'required' : '' }}
        >
            <option value="">— Pilih —</option>
            @foreach ($options as $optValue => $optLabel)
                <option value="{{ $optValue }}" {{ old($name, $value) == $optValue ? 'selected' : '' }}>
                    {{ $optLabel }}
                </option>
            @endforeach
        </select>

    @elseif ($type === 'textarea')
        <textarea
            id="{{ $name }}"
            name="{{ $name }}"
            class="form-input"
            rows="{{ $rows }}"
            placeholder="{{ $placeholder }}"
            style="font-size: 16px;"
            {{ $required ? 'required' : '' }}
        >{{ old($name, $value) }}</textarea>

    @elseif ($type === 'file')
        <input
            type="file"
            id="{{ $name }}"
            name="{{ $name }}"
            class="form-input"
            style="font-size: 16px;"
            {{ $accept  ? "accept=\"$accept\""   : '' }}
            {{ $required ? 'required' : '' }}
        >

    @else
        <input
            type="{{ $type }}"
            id="{{ $name }}"
            name="{{ $name }}"
            class="form-input"
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            style="font-size: 16px;"
            {{ $min      ? "min=\"$min\""         : '' }}
            {{ $max      ? "max=\"$max\""         : '' }}
            {{ $required ? 'required' : '' }}
        >
    @endif

    @error($name)
        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
    @enderror
</div>
