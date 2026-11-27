@props([
    'label',
    'icon' => null,
    'active' => false,
])

<div x-data="{ open: {{ $active ? 'true' : 'false' }}, flyoutOpen: false }" @click.outside="flyoutOpen = false" @keydown.escape.window="flyoutOpen = false" class="relative group">
    <!-- Group Toggle Button (Expanded State) -->
    <button @click="open = !open" 
            x-show="!sidebarCollapsed"
            type="button"
            class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $active ? 'text-[var(--ink,#1F2A33)] font-bold bg-[var(--bg,#FBF8F5)]' : 'text-[var(--ink,#1F2A33)] hover:text-black hover:bg-[var(--bg,#FBF8F5)]' }}">
        <div class="flex items-center gap-3 min-w-0">
            @if($icon)
                <x-icon :name="$icon" class="w-4 h-4 shrink-0 {{ $active ? 'text-[var(--accent,#C71D21)]' : 'text-[var(--muted,#55626B)]' }}" />
            @endif
            <span class="truncate">{{ $label }}</span>
        </div>
        <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none" 
             :class="open ? 'rotate-180 text-[var(--ink,#1F2A33)]' : 'text-[var(--muted,#55626B)]'" 
             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="m6 9 6 6 6-6"/>
        </svg>
    </button>

    <!-- Sub-Items Container (Expanded) with Thin Left Border -->
    <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-[var(--border,#EADFD8)]">
        {{ $slot }}
    </div>

    <!-- Collapsed Trigger Button -->
    <button type="button" x-show="sidebarCollapsed" @click="flyoutOpen = !flyoutOpen" :aria-expanded="flyoutOpen.toString()" aria-label="{{ $label }}" title="{{ $label }}" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $active ? 'bg-[var(--accent-soft,#FDE8E8)] text-[var(--accent-ink,#9F1619)] font-bold' : 'text-[var(--muted,#55626B)] hover:bg-[var(--bg,#FBF8F5)] hover:text-[var(--ink,#1F2A33)]' }}" x-cloak>
        @if($icon)
            <x-icon :name="$icon" class="w-4 h-4 shrink-0" />
        @endif
    </button>

    <!-- Collapsed Popover Flyout -->
    <div x-show="sidebarCollapsed" :class="flyoutOpen ? 'block' : 'hidden group-hover:block'" class="absolute left-full top-0 pl-2.5 z-50 min-w-[200px] pointer-events-auto" x-cloak>
        <div class="relative bg-white text-slate-800 text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-slate-200">
            <div class="absolute -left-1 top-4 w-2 h-2 bg-white rotate-45 border-l border-b border-slate-200"></div>
            <p class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-600 tracking-wider border-b border-slate-100">{{ $label }}</p>
            <div class="pt-1 space-y-0.5">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
