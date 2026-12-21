@props([
    'class' => '',
    'stickyFirst' => true,
])

<div {{ $attributes->merge(['class' => 'w-full max-w-full min-w-0 overflow-hidden rounded-2xl border border-[#EADFD8] bg-white shadow-xs']) }}>
    <div class="overflow-x-auto scrollbar-thin {{ $stickyFirst ? 'table-sticky-first' : '' }}">
        <div class="min-w-[520px]">
            {{ $slot }}
        </div>
    </div>
</div>
