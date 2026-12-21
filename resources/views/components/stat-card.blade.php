@props([
    'title' => '',
    'value' => '0',
    'subtext' => null,
    'icon' => null,
    'badge' => null,
])

<div {{ $attributes->merge(['class' => 'bg-[var(--surface)] rounded-2xl p-4 sm:p-5 border border-[var(--border)] shadow-[0_1px_2px_rgba(15,23,42,0.04)] flex flex-col justify-between transition-all duration-150 hover:shadow-md min-w-0']) }}>
    <div class="flex items-center justify-between gap-2 mb-2">
        <span class="text-[11px] font-bold uppercase tracking-wider text-[var(--muted)] truncate">{{ $title }}</span>
        @if($icon)
            <div class="w-8 h-8 rounded-xl bg-[var(--accent-soft)] text-[var(--accent-ink)] flex items-center justify-center shrink-0">
                <x-icon :name="$icon" class="w-4 h-4" />
            </div>
        @elseif($badge)
            {{ $badge }}
        @endif
    </div>
    
    <div>
        <div class="text-2xl sm:text-3xl font-extrabold text-[var(--ink)] tracking-tight tabular-nums truncate">
            {{ $value }}
        </div>
        @if($subtext)
            <p class="text-xs text-[var(--muted)] mt-1 truncate">{{ $subtext }}</p>
        @endif
    </div>

    @if(isset($slot) && !empty((string)$slot))
        <div class="mt-3 pt-3 border-t border-[var(--border)] text-xs">
            {{ $slot }}
        </div>
    @endif
</div>
