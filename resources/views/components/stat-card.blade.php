@props([
    'title' => '',
    'value' => '0',
    'subtext' => null,
    'icon' => null,
    'badge' => null,
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl p-4 sm:p-5 border border-[#EADFD8] shadow-xs flex flex-col justify-between transition-shadow hover:shadow-md min-w-0']) }}>
    <div class="flex items-center justify-between gap-2 mb-2">
        <span class="text-[11px] font-black uppercase tracking-wider text-[#55626B] truncate">{{ $title }}</span>
        @if($icon)
            <div class="w-8 h-8 rounded-xl bg-[#FDE8E8] text-[#C71D21] flex items-center justify-center shrink-0">
                <x-icon :name="$icon" class="w-4 h-4" />
            </div>
        @elseif($badge)
            {{ $badge }}
        @endif
    </div>
    
    <div>
        <div class="text-2xl sm:text-3xl font-extrabold text-[#1F2A33] tracking-tight tabular-nums truncate">
            {{ $value }}
        </div>
        @if($subtext)
            <p class="text-xs text-[#55626B] mt-1 truncate">{{ $subtext }}</p>
        @endif
    </div>

    @if(isset($slot) && !empty((string)$slot))
        <div class="mt-3 pt-3 border-t border-[#EADFD8]/60 text-xs">
            {{ $slot }}
        </div>
    @endif
</div>
