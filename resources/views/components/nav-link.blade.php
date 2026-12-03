@props([
    'href' => '#',
    'active' => false,
    'icon' => null,
    'label' => '',
    'badge' => null,
    'dot' => false,
])

<div class="relative group">
    <a href="{{ $href }}" 
       {{ $attributes->merge(['class' => 'flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 ' . ($active ? 'bg-[var(--accent-soft,#FDE8E8)] text-[var(--accent-ink,#9F1619)] font-bold shadow-2xs' : 'text-[var(--ink,#1F2A33)] hover:text-black hover:bg-[var(--bg,#FBF8F5)]')]) }}
       :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
        @if($icon)
            <x-icon :name="$icon" class="w-4 h-4 shrink-0 {{ $active ? 'text-[var(--accent,#C71D21)]' : 'text-[var(--muted,#55626B)] group-hover:text-[var(--ink,#1F2A33)]' }}" />
        @endif
        <span x-show="!sidebarCollapsed" class="truncate flex-1">{{ $label }}</span>
        
        @if($dot)
            <span x-show="!sidebarCollapsed" class="w-2 h-2 rounded-full bg-[var(--accent,#C71D21)] shrink-0"></span>
        @endif

        @if($badge !== null && $badge !== '')
            <span x-show="!sidebarCollapsed" class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $active ? 'bg-[var(--accent,#C71D21)] text-white' : 'bg-slate-100 text-slate-700' }} shrink-0">
                {{ $badge }}
            </span>
        @endif
    </a>

    <!-- Collapsed Tooltip -->
    <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
        <div class="relative bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xl whitespace-nowrap flex items-center gap-2">
            <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
            <span>{{ $label }}</span>
            @if($badge !== null && $badge !== '')
                <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-[#E4262A] text-white">{{ $badge }}</span>
            @endif
        </div>
    </div>
</div>
