<!-- PUNCH CARD (Navy Background #032E42, Large Live Timer, 56px Action Button) -->
<div class="bg-[#032E42] text-white rounded-2xl p-5 sm:p-6 shadow-md border border-[#032E42] relative overflow-hidden">
    <div class="flex items-center justify-between gap-2 mb-3">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-white/10 text-white border border-white/20">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
            <span>Biometric &amp; Web Punch</span>
        </span>
        @if($todayAttendance && $todayAttendance->check_in && !$todayAttendance->check_out)
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                On Duty
            </span>
        @elseif($todayAttendance && $todayAttendance->check_out)
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-white/10 text-white/80 border border-white/20">
                Completed
            </span>
        @else
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-400/30">
                Not Clocked In
            </span>
        @endif
    </div>

    <!-- Large Live Digital Timer -->
    <div x-data="{ time: new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true }) }"
         x-init="setInterval(() => time = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true }), 1000)"
         class="text-center py-3 my-1">
        <span class="text-3xl sm:text-4xl lg:text-[42px] font-black font-mono tracking-tight text-white tabular-nums block" x-text="time"></span>
        <p class="text-xs text-slate-300 font-medium mt-1">{{ \Carbon\Carbon::now()->format('l, F d, Y') }}</p>
    </div>

    <!-- Clock In / Clock Out Form Action Button (56px Full-Width Red Button) -->
    <div class="mt-4 pt-3 border-t border-white/10">
        @if($todayAttendance && $todayAttendance->check_in && !$todayAttendance->check_out)
            <!-- CLOCK OUT FORM -->
            <form action="{{ route('employee.clockOut') }}" method="POST" x-data="{ submitting: false }" @submit="if (submitting) { $event.preventDefault(); return; } submitting = true">
                @csrf
                <button type="submit" 
                        :disabled="submitting" 
                        class="w-full h-14 min-h-[56px] rounded-xl bg-[#E4262A] hover:bg-[#C71D21] text-white text-base font-extrabold shadow-lg shadow-red-950/40 flex items-center justify-center gap-2 transition-all active:scale-[0.98] cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                    <x-icon name="log-out" class="w-5 h-5 text-white" />
                    <span x-show="!submitting">Clock out</span>
                    <span x-show="submitting" x-cloak>Recording check-out...</span>
                </button>
            </form>
        @elseif($todayAttendance && $todayAttendance->check_out)
            <!-- ALREADY CHECKED OUT -->
            <button type="button" 
                    disabled 
                    class="w-full h-14 min-h-[56px] rounded-xl bg-white/15 text-white/70 text-base font-bold flex items-center justify-center gap-2 cursor-not-allowed border border-white/20">
                <x-icon name="check-circle" class="w-5 h-5 text-emerald-400" />
                <span>Shift Completed Today</span>
            </button>
        @else
            <!-- CLOCK IN FORM -->
            <form action="{{ route('employee.clockIn') }}" method="POST" x-data="{ submitting: false }" @submit="if (submitting) { $event.preventDefault(); return; } submitting = true">
                @csrf
                <button type="submit" 
                        :disabled="submitting" 
                        class="w-full h-14 min-h-[56px] rounded-xl bg-[#E4262A] hover:bg-[#C71D21] text-white text-base font-extrabold shadow-lg shadow-red-950/40 flex items-center justify-center gap-2 transition-all active:scale-[0.98] cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                    <x-icon name="log-in" class="w-5 h-5 text-white" />
                    <span x-show="!submitting">Clock in</span>
                    <span x-show="submitting" x-cloak>Recording check-in...</span>
                </button>
            </form>
        @endif

        <!-- Subtitle status note -->
        <p class="text-center text-xs text-slate-300 font-medium mt-3">
            {{ $punchSubtitle }}
        </p>
    </div>
</div>
