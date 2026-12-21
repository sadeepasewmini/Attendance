@props([
    'title' => null,
    'subtitle' => null,
    'action' => null,
    'icon' => null,
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl border border-[#EADFD8] shadow-xs overflow-hidden min-w-0 max-w-full']) }}>
    @if($title || $action || isset($header))
        <div class="px-4 sm:px-6 py-4 border-b border-[#EADFD8] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            @if(isset($header))
                {{ $header }}
            @else
                <div class="min-w-0 flex-1">
                    <h3 class="text-sm sm:text-base font-extrabold text-[#1F2A33] flex items-center gap-2 truncate">
                        @if($icon)
                            <x-icon :name="$icon" class="w-4 h-4 text-[#C71D21] shrink-0" />
                        @endif
                        <span>{{ $title }}</span>
                    </h3>
                    @if($subtitle)
                        <p class="text-xs text-[#55626B] mt-0.5 truncate">{{ $subtitle }}</p>
                    @endif
                </div>
                @if($action)
                    <div class="shrink-0 flex items-center gap-2">
                        {{ $action }}
                    </div>
                @endif
            @endif
        </div>
    @endif

    <div class="p-4 sm:p-6">
        {{ $slot }}
    </div>

    @if(isset($footer))
        <div class="px-4 sm:px-6 py-3 bg-[#FBF8F5] border-t border-[#EADFD8] text-xs text-[#55626B]">
            {{ $footer }}
        </div>
    @endif
</div>
