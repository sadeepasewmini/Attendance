@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'badge' => null,
    'badgeIcon' => null,
])

<!-- GLOBAL STANDARDIZED PAGE BANNER (Inscript Signature Red Gradient) -->
<div {{ $attributes->merge(['class' => 'bg-gradient-to-r from-[#E4262A] via-[#C91F23] to-[#B91C1C] rounded-2xl p-3.5 sm:p-5 sm:px-6 md:px-8 text-white shadow-xl shadow-red-500/15 border border-red-400/30 relative overflow-hidden min-h-[104px] sm:min-h-[116px] flex flex-col justify-center']) }}>
    <!-- Ambient decorative accents -->
    <div class="absolute -top-24 -right-24 w-96 h-96 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-black/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:16px_16px] opacity-10 pointer-events-none"></div>

    <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-3.5 sm:gap-4">
        <!-- Left Content Section -->
        <div class="space-y-1.5 min-w-0 flex-1">
            @if($badge || isset($badgeSlot))
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                    @if(isset($badgeSlot))
                        {{ $badgeSlot }}
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-white/20 text-white border border-white/30 backdrop-blur-md shadow-2xs max-w-full">
                            @if($badgeIcon)
                                <x-icon :name="$badgeIcon" class="w-3 h-3 text-white shrink-0" />
                            @else
                                <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse shrink-0"></span>
                            @endif
                            <span class="truncate">{!! $badge !!}</span>
                        </span>
                    @endif
                </div>
            @endif

            <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                @if($icon)
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-white/20 border border-white/30 flex items-center justify-center shrink-0 shadow-xs">
                        <x-icon :name="$icon" class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-white" />
                    </div>
                @endif
                
                <h1 class="text-[15px] sm:text-xl lg:text-2xl font-black tracking-tight text-white font-display break-words">
                    @if($title)
                        {!! $title !!}
                    @elseif(isset($titleSlot))
                        {{ $titleSlot }}
                    @else
                        {{ $header ?? 'Dashboard' }}
                    @endif
                </h1>
            </div>

            @if($subtitle)
                <p class="text-[11px] sm:text-xs md:text-sm text-white/85 font-normal break-words max-w-4xl leading-relaxed">
                    {!! $subtitle !!}
                </p>
            @elseif(isset($subtitleSlot))
                <div class="text-xs sm:text-sm text-white/85 font-normal break-words max-w-4xl leading-relaxed">
                    {{ $subtitleSlot }}
                </div>
            @endif

            {{ $slot ?? '' }}
        </div>

        <!-- Right Actions / Controls Section -->
        @if(isset($actions))
            <div class="flex flex-wrap items-center gap-2 sm:gap-2.5 shrink-0 w-full xl:w-auto pt-1 xl:pt-0">
                {{ $actions }}
            </div>
        @endif
    </div>
</div>
