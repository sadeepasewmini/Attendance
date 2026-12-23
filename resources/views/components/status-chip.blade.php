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
        'holiday_worked' => 'bg-teal-50 text-teal-800 border-teal-300 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-700/60',
        'off_day'   => 'chip-leave',
        'off_day_work' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'wfh'       => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
        'hybrid'    => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800/60',
        'cancelled' => 'bg-slate-100 text-slate-600 border-slate-300 dark:bg-slate-800/60 dark:text-slate-400 dark:border-slate-700',
        'after_hours_remote' => 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-800/60',
        'early_morning_remote' => 'bg-cyan-50 text-cyan-700 border-cyan-200 dark:bg-cyan-950/40 dark:text-cyan-300 dark:border-cyan-800/60',
        'early_morning_office' => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/60',
        'after_hours_office' => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60',
        'weekend_remote' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
        'weekend_office' => 'bg-orange-100 text-orange-800 border-orange-300 dark:bg-orange-950/50 dark:text-orange-300 dark:border-orange-700/60',
        'weekend'   => 'chip-leave',
    ];

    $chipClass = $map[$key] ?? 'bg-slate-100 text-slate-700 border-slate-200';
    $sizeClass = $size === 'xs' ? 'text-[9px] px-2 py-0.5' : ($size === 'md' ? 'text-xs px-3 py-1' : 'text-[11px] px-2.5 py-0.5');
    $displayText = $label ?? match ($key) {
        'wfh' => 'WFH',
        'hybrid' => 'HYB',
        'holiday_worked' => 'Holiday Worked',
        'after_hours_remote' => 'AHR',
        'early_morning_remote' => 'EMR',
        'early_morning_office' => 'EMO',
        'after_hours_office' => 'OT (AHO)',
        'overtime' => 'OT',
        'weekend_remote' => 'WR',
        'weekend_office' => 'WO',
        'night_work' => 'NIGHT',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 font-bold rounded-full border shadow-2xs whitespace-nowrap {$chipClass} {$sizeClass}"]) }}>
    @if($key === 'holiday_worked')
        <span class="text-amber-500 shrink-0" aria-hidden="true">&#9733;</span>
    @endif
    {{ $displayText }}
</span>
