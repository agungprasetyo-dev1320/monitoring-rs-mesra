@props(['status' => ''])

@php
$map = [
    // Status Penugasan
    'dijadwalkan' => ['label' => 'Dijadwalkan', 'bg' => '#dbeafe', 'color' => '#1d4ed8'],
    'dikerjakan'  => ['label' => 'Dikerjakan',  'bg' => '#fef9c3', 'color' => '#a16207'],
    'selesai'     => ['label' => 'Selesai',     'bg' => '#dcfce7', 'color' => '#15803d'],
    'terlambat'   => ['label' => 'Terlambat',   'bg' => '#fee2e2', 'color' => '#dc2626'],
    // Status Laporan
    'menunggu'    => ['label' => 'Menunggu',    'bg' => '#fef9c3', 'color' => '#a16207'],
    'minta_revisi'=> ['label' => 'Minta Revisi','bg' => '#ffedd5', 'color' => '#c2410c'],
    'disetujui'   => ['label' => 'Disetujui',   'bg' => '#dcfce7', 'color' => '#15803d'],
    'ditolak'     => ['label' => 'Ditolak',     'bg' => '#fee2e2', 'color' => '#dc2626'],
    // Status Tindak Lanjut & Kekurangan
    'baru'        => ['label' => 'Baru',        'bg' => '#dbeafe', 'color' => '#1d4ed8'],
    'diproses'    => ['label' => 'Diproses',    'bg' => '#fef9c3', 'color' => '#a16207'],
    // Prioritas
    'rendah'      => ['label' => 'Rendah',      'bg' => '#f0fdf4', 'color' => '#16a34a'],
    'normal'      => ['label' => 'Normal',      'bg' => '#eff6ff', 'color' => '#2563eb'],
    'tinggi'      => ['label' => 'Tinggi',      'bg' => '#fff7ed', 'color' => '#ea580c'],
    'darurat'     => ['label' => 'Darurat',     'bg' => '#fee2e2', 'color' => '#dc2626'],
];

$item = $map[$status] ?? ['label' => ucfirst(str_replace('_', ' ', $status)), 'bg' => '#f1f5f9', 'color' => '#475569'];
@endphp

<span class="status-pill" style="background:{{ $item['bg'] }};color:{{ $item['color'] }};">
    {{ $item['label'] }}
</span>
