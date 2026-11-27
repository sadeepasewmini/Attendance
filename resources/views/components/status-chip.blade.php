@props([
    'status' => 'pending',
    'label' => null,
    'size' => 'sm'
])

@php
    $key = strtolower(trim((string)$status));
    $map = [
        'present'   => 'chip-present',
        'approved'  => 'chip-present',
        'completed' => 'chip-present',
        'active'    => 'chip-present',
        'on_time'   => 'chip-present',
        'late'      => 'chip-late',
        'pending'   => 'chip-pending',
        'absent'    => 'chip-absent',
        'rejected'  => 'chip-absent',
        'overdue'   => 'chip-absent',
        'leave'     => 'chip-leave',
        'holiday'   => 'bg-purple-50 text-purple-700 border-purple-200',
        'off_day'   => 'chip-leave',
        'off_day_work' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'weekend'   => 'chip-leave',
    ];

    $chipClass = $map[$key] ?? 'bg-slate-100 text-slate-700 border-slate-200';
    $sizeClass = $size === 'xs' ? 'text-[9px] px-2 py-0.5' : ($size === 'md' ? 'text-xs px-3 py-1' : 'text-[11px] px-2.5 py-0.5');
    $displayText = $label ?? ucfirst(str_replace('_', ' ', $status));
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 font-bold rounded-full border shadow-2xs whitespace-nowrap {$chipClass} {$sizeClass}"]) }}>
    {{ $displayText }}
</span>
