<x-app-layout>
    <x-slot name="header">My Shift & Rotation Schedule</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-page-banner
            title="My Shift & Rotation Schedule"
            subtitle="View your current assigned work shift hours, midnight crossing rules, and grace periods"
            icon="clock"
            badge="Shift Information"
        >
            <x-slot:actions>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-white/20 text-white border border-white/30 backdrop-blur-md mb-6">
                    {{ $employee->shift?->crossesMidnight() ? '🌙 Night Shift' : '🌞 Day Shift' }}
                </span>
            </x-slot:actions>
        </x-page-banner>
        <!-- Current Shift Card -->
        <div class="bg-white rounded-2xl border border-[#EADFD8] p-5 sm:p-6 lg:p-8 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-[#55626B]">Current Assigned Shift</span>
                    <h2 class="text-2xl font-black text-[#1F2A33] mt-1 flex items-center gap-2">
                        <x-icon name="{{ $employee->shift?->crossesMidnight() ? 'moon' : 'sun' }}" class="w-6 h-6 text-[#C71D21]" />
                        <span>{{ $employee->shift->name ?? 'No Shift Assigned' }}</span>
                    </h2>
                    <p class="text-xs text-[#55626B] mt-1">{{ $employee->shift->description ?? 'Standard office shift schedule' }}</p>
                </div>

                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold {{ $employee->shift?->crossesMidnight() ? 'bg-indigo-50 text-indigo-800 border border-indigo-200' : 'bg-amber-50 text-amber-900 border border-amber-200' }}">
                    {{ $employee->shift?->crossesMidnight() ? '🌙 Night Shift (Midnight Crossing)' : '🌞 Day Shift' }}
                </span>
            </div>

            @if($employee->shift)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4 p-4 sm:p-5 rounded-xl bg-[#FBF8F5] border border-[#EADFD8] text-xs">
                    <div>
                        <span class="text-[#55626B] block font-semibold mb-1">Scheduled Start</span>
                        <span class="font-mono font-bold text-[#1F2A33] text-base">{{ $employee->shift->formatted_start_time }}</span>
                    </div>

                    <div>
                        <span class="text-[#55626B] block font-semibold mb-1">Scheduled End</span>
                        <span class="font-mono font-bold text-[#1F2A33] text-base">
                            {{ $employee->shift->formatted_end_time }}
                            @if($employee->shift->crossesMidnight())
                                <span class="text-[10px] text-indigo-700 block font-sans">(Next Day Morning)</span>
                            @endif
                        </span>
                    </div>

                    <div>
                        <span class="text-[#55626B] block font-semibold mb-1">Grace Period</span>
                        <span class="font-mono font-bold text-[#1F2A33] text-base">{{ $employee->shift->grace_period }} mins</span>
                        <span class="text-[10px] text-[#55626B] block">Arrival threshold</span>
                    </div>

                    <div>
                        <span class="text-[#55626B] block font-semibold mb-1">Break Duration</span>
                        <span class="font-mono font-bold text-[#1F2A33] text-base">{{ $employee->shift->break_duration }} mins</span>
                        <span class="text-[10px] text-[#55626B] block">Deducted from total</span>
                    </div>
                </div>

                @if($employee->shift->crossesMidnight())
                    <!-- Special Night Shift Explanation -->
                    <div class="mt-5 p-4 rounded-xl bg-indigo-50/60 border border-indigo-200 text-indigo-950 text-xs flex items-start gap-3">
                        <x-icon name="moon" class="w-5 h-5 text-indigo-700 shrink-0 mt-0.5" />
                        <div>
                            <strong class="font-bold text-indigo-900">Overnight Shift Policy:</strong>
                            <p class="mt-1 text-indigo-800 leading-relaxed">
                                Your shift crosses midnight. When you check in at night and check out the following morning, your check-out automatically attaches to the date your shift began. No duplicate attendance days are recorded.
                            </p>
                        </div>
                    </div>
                @endif
            @endif
        </div>

        <!-- Shift History / Rotation Timeline -->
        <div class="bg-white rounded-2xl border border-[#EADFD8] p-5 sm:p-6 lg:p-8 shadow-xs">
            <h3 class="text-sm font-bold text-[#1F2A33] uppercase tracking-wider mb-5 flex items-center gap-2">
                <x-icon name="history" class="w-4 h-4 text-[#C71D21]" />
                <span>My Shift Assignment &amp; Rotation History</span>
            </h3>
            
            <div class="space-y-3">
                @forelse($shiftHistory as $sh)
                    <div class="p-3.5 sm:p-4 rounded-xl bg-[#FBF8F5] border border-[#EADFD8] flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-white border border-[#EADFD8] flex items-center justify-center shrink-0">
                                <x-icon name="{{ $sh->shift->type === 'night' ? 'moon' : 'sun' }}" class="w-4 h-4 text-[#C71D21]" />
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-[#1F2A33]">{{ $sh->shift->name }}</h4>
                                <p class="text-xs text-[#55626B] font-mono mt-0.5">
                                    {{ $sh->shift->formatted_start_time }} &rarr; {{ $sh->shift->formatted_end_time }}
                                </p>
                                @if($sh->notes)
                                    <p class="text-[11px] text-[#55626B] italic mt-0.5">{{ $sh->notes }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="sm:text-right">
                            <span class="text-xs font-mono font-bold text-[#1F2A33]">
                                {{ $sh->start_date->format('M d, Y') }} &rarr; {{ $sh->end_date ? $sh->end_date->format('M d, Y') : 'Present' }}
                            </span>
                            @if($sh->is_active)
                                <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#DDF3E6] text-[#14683A] text-[10px] font-bold uppercase tracking-wider mt-1 sm:block border border-[#C3EAD2]">
                                    Active Now
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8 px-4 bg-[#FBF8F5] rounded-xl border border-dashed border-[#EADFD8]">
                        <x-icon name="clock" class="w-8 h-8 text-[#55626B] mx-auto mb-2" />
                        <p class="text-xs font-bold text-[#1F2A33]">No past shift rotations found</p>
                        <p class="text-[11px] text-[#55626B] mt-0.5">You are currently assigned to your default work shift.</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</x-app-layout>
