@props(['label'])

<div {{ $attributes->merge(['class' => 'pt-3 pb-1']) }}>
    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-[var(--muted,#55626B)] select-none">
        {{ $label }}
    </p>
    <div x-show="sidebarCollapsed" class="w-6 h-px bg-[var(--border,#EADFD8)] mx-auto my-2 select-none" x-cloak></div>
</div>
