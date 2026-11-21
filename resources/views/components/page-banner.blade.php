@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'badge' => null,
    'badgeIcon' => null,
])

@php
    $isFinance = request()->routeIs('admin.finance.*');
@endphp

<!-- GLOBAL STANDARDIZED PAGE BANNER (Inscript Signature Red Gradient or Finance Executive Dark) -->
<div {{ $attributes->merge(['class' => ($isFinance ? 'bg-gradient-to-r from-[#091219] via-[#14262F] to-[#1C3642] border border-[#24404D] text-[#E8EEF1] shadow-xl shadow-black/40' : 'bg-gradient-to-r from-[#E4262A] via-[#C91F23] to-[#B91C1C] border border-red-400/30 text-white shadow-xl shadow-red-500/15') . ' rounded-2xl p-3.5 sm:p-5 sm:px-6 md:px-8 relative overflow-hidden min-h-[104px] sm:min-h-[116px] flex flex-col justify-center']) }}>
    <!-- Ambient decorative accents -->
    <div class="absolute -top-24 -right-24 w-96 h-96 {{ $isFinance ? 'bg-[#F2B84B]/10' : 'bg-white/10' }} rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-black/20 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:16px_16px] {{ $isFinance ? 'opacity-5' : 'opacity-10' }} pointer-events-none"></div>

    <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-3.5 sm:gap-4">
        <!-- Left Content Section -->
        <div class="space-y-1.5 min-w-0 flex-1">
            @if($badge || isset($badgeSlot))
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                    @if(isset($badgeSlot))
                        {{ $badgeSlot }}
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase {{ $isFinance ? 'bg-[#F2B84B]/15 text-[#F2B84B] border border-[#F2B84B]/30' : 'bg-white/20 text-white border border-white/30' }} backdrop-blur-md shadow-2xs max-w-full">
                            @if($badgeIcon)
                                <x-icon :name="$badgeIcon" class="w-3 h-3 {{ $isFinance ? 'text-[#F2B84B]' : 'text-white' }} shrink-0" />
                            @else
                                <span class="w-1.5 h-1.5 rounded-full {{ $isFinance ? 'bg-[#F2B84B]' : 'bg-white' }} animate-pulse shrink-0"></span>
                            @endif
                            <span class="truncate">{!! $badge !!}</span>
                        </span>
                    @endif
                </div>
            @endif

            <div class="min-w-0">
                <h1 class="text-[15px] sm:text-xl lg:text-2xl font-black tracking-tight {{ $isFinance ? 'text-[#E8EEF1]' : 'text-white' }} font-display break-words">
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
                <p class="text-[11px] sm:text-xs md:text-sm {{ $isFinance ? 'text-[#9DB1BB]' : 'text-white/85' }} font-normal break-words max-w-4xl leading-relaxed">
                    {!! $subtitle !!}
                </p>
            @elseif(isset($subtitleSlot))
                <div class="text-xs sm:text-sm {{ $isFinance ? 'text-[#9DB1BB]' : 'text-white/85' }} font-normal break-words max-w-4xl leading-relaxed">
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
