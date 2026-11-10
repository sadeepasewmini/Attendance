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
        <div class="bg-white rounded-2xl sm:rounded-3xl border {{ $employee->shift?->crossesMidnight() ? 'border-indigo-200 shadow-indigo-100/50' : 'border-amber-200 shadow-amber-100/50' }} p-4 sm:p-6 lg:p-8 shadow-lg">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Current Assigned Shift</span>
                    <h2 class="text-2xl font-black text-slate-900 mt-1 flex items-center gap-2">
                        <span>{{ $employee->shift?->crossesMidnight() ? '🌙' : '🌞' }}</span>
                        {{ $employee->shift->name ?? 'No Shift Assigned' }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">{{ $employee->shift->description ?? 'Standard office shift schedule' }}</p>
                </div>

                <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-2xl text-xs font-bold {{ $employee->shift?->crossesMidnight() ? 'bg-indigo-100 text-indigo-800 border border-indigo-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                    {{ $employee->shift?->crossesMidnight() ? '🌙 Night Shift (Midnight Crossing)' : '🌞 Day Shift' }}
                </span>
            </div>

            @if($employee->shift)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4 p-4 sm:p-6 rounded-2xl bg-slate-50 border border-slate-100 text-xs">
                    <div>
                        <span class="text-slate-400 block font-semibold mb-1">Scheduled Start</span>
                        <span class="font-mono font-bold text-slate-900 text-base">{{ $employee->shift->formatted_start_time }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block font-semibold mb-1">Scheduled End</span>
                        <span class="font-mono font-bold text-slate-900 text-base">
                            {{ $employee->shift->formatted_end_time }}
                            @if($employee->shift->crossesMidnight())
                                <span class="text-[10px] text-indigo-600 block">(Next Day Morning)</span>
                            @endif
                        </span>
                    </div>

                    <div>
                        <span class="text-slate-400 block font-semibold mb-1">Grace Period</span>
                        <span class="font-mono font-bold text-slate-900 text-base">{{ $employee->shift->grace_period }} mins</span>
                        <span class="text-[10px] text-slate-400 block">Arrival threshold</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block font-semibold mb-1">Break Duration</span>
                        <span class="font-mono font-bold text-slate-900 text-base">{{ $employee->shift->break_duration }} mins</span>
                        <span class="text-[10px] text-slate-400 block">Deducted from total</span>
                    </div>
                </div>

                @if($employee->shift->crossesMidnight())
                    <!-- Special Night Shift Explanation -->
                    <div class="mt-6 p-4 rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-950 text-xs flex items-start gap-3">
                        <span class="text-xl flex-shrink-0">🌙</span>
                        <div>
                            <strong class="font-bold text-indigo-900">Overnight Shift Policy:</strong>
                            <p class="mt-1 text-indigo-800">
                                Your shift crosses midnight. When you check in at night and check out the following morning, your check-out automatically attaches to the date your shift began. No duplicate attendance days are recorded.
                            </p>
                        </div>
                    </div>
                @endif
            @endif
        </div>

        <!-- Shift History / Rotation Timeline -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 p-4 sm:p-6 lg:p-8 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-6">My Shift Assignment & Rotation History</h3>
            
            <div class="space-y-4">
                @forelse($shiftHistory as $sh)
                    <div class="p-3.5 sm:p-5 rounded-2xl bg-slate-50 border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
                        <div class="flex items-center gap-4">
                            <span class="text-2xl">{{ $sh->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                            <div>
                                <h4 class="text-sm font-bold text-slate-900">{{ $sh->shift->name }}</h4>
                                <p class="text-xs text-slate-500 font-mono mt-0.5">
                                    {{ $sh->shift->formatted_start_time }} &rarr; {{ $sh->shift->formatted_end_time }}
                                </p>
                                @if($sh->notes)
                                    <p class="text-[11px] text-slate-400 italic mt-1">{{ $sh->notes }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="sm:text-right">
                            <span class="text-xs font-mono font-bold text-slate-800">
                                {{ $sh->start_date->format('M d, Y') }} &rarr; {{ $sh->end_date ? $sh->end_date->format('M d, Y') : 'Present' }}
                            </span>
                            @if($sh->is_active)
                                <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase tracking-wider mt-1 sm:block">
                                    Active Now
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 italic">No shift history found.</p>
                @endforelse
            </div>
        </div>

    </div>
</x-app-layout>
