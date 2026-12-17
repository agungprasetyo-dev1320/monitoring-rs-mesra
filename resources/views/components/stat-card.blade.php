@props(['label' => '', 'value' => 0, 'icon' => null, 'color' => 'default'])

<div class="stat-card">
    <div class="text-sm font-medium text-gray-500 mb-1">{{ $label }}</div>
    <div class="text-3xl font-bold text-gray-900">{{ $value }}</div>
</div>
