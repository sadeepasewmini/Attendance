@props([
    'class' => ''
])

<div {{ $attributes->merge(['class' => 'w-full overflow-hidden rounded-2xl border border-[#EADFD8] bg-white shadow-xs']) }}>
    <div class="overflow-x-auto scrollbar-thin">
        <div class="min-w-[520px]">
            {{ $slot }}
        </div>
    </div>
</div>
