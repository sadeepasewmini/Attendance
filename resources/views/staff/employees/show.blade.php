<x-app-layout>
    <x-slot name="header">Staff &bull; Employee Details</x-slot>

    <div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0">
        <x-page-banner
            title="{{ $employee->full_name }}"
            subtitle="{{ $employee->job_position }} &bull; ID: {{ $employee->employee_id }} &bull; Shift: {{ $employee->shift->name ?? 'Unassigned' }}"
            icon="user"
            badge="Display Only &bull; Staff View"
            badge-icon="eye"
        >
            <x-slot:actions>
                <a href="{{ route('staff.employees.index') }}" 
                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white text-[#E4262A] hover:bg-white/90 text-xs font-black shadow-lg shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer min-h-[42px] sm:min-h-0 text-center">
                    <x-icon name="arrow-left" class="w-4 h-4 text-[#E4262A] shrink-0" />
                    <span>Back to Roster</span>
                </a>
            </x-slot:actions>
        </x-page-banner>

        <!-- Main Profile Card -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 p-4 sm:p-6 lg:p-8 shadow-sm">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 sm:gap-6">
                <div class="flex flex-col xs:flex-row items-center xs:items-start text-center xs:text-left gap-3.5 sm:gap-5 min-w-0">
                    <img src="{{ $employee->avatar_url }}" alt="{{ $employee->full_name }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-4 ring-slate-100 shadow-md shrink-0">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center justify-center xs:justify-start gap-2">
                            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight break-words">{{ $employee->full_name }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold border shrink-0 {{ $employee->status === 'active' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                {{ ucfirst($employee->status) }}
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm font-semibold text-[#E4262A] mt-0.5 truncate">{{ $employee->job_position }}</p>
                        <div class="flex flex-wrap items-center justify-center xs:justify-start gap-2 sm:gap-4 text-xs text-slate-500 mt-2 font-mono">
                            <span>ID: <strong class="text-slate-700">{{ $employee->employee_id }}</strong></span>
                            <span>&bull;</span>
                            <span>Joined: <strong class="text-slate-700">{{ $employee->joining_date->format('M d, Y') }}</strong></span>
                        </div>
                    </div>
                </div>

                <!-- Assigned Shift Card -->
                <div class="bg-slate-50 p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-100 w-full md:w-auto min-w-0 md:min-w-[240px]">
                    <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Assigned Shift Schedule</p>
                    @if($employee->shift)
                        <div class="flex items-center gap-2">
                            <span class="text-base sm:text-lg">{{ $employee->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                            <span class="text-sm font-bold text-slate-900">{{ $employee->shift->name }}</span>
                        </div>
                        <p class="text-xs font-mono text-slate-600 mt-1">
                            {{ $employee->shift->formatted_start_time }} &rarr; {{ $employee->shift->formatted_end_time }}
                        </p>
                    @else
                        <p class="text-xs text-slate-400 italic">No shift assigned</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- RECENT ATTENDANCE TABLE (READ-ONLY) -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-sm overflow-hidden w-full max-w-full">
            <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider">Attendance Logs (Read-Only)</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Recent recorded punches and shift hours for {{ $employee->full_name }}</p>
                </div>
            </div>

            <!-- Mobile Swipe Hint -->
            <div class="sm:hidden px-4 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-400 font-medium">
                <span>&larr; Swipe table horizontally &rarr;</span>
                <span class="font-mono text-[10px]">6 Columns</span>
            </div>

            <div class="overflow-x-auto overscroll-x-contain pb-2 scrollbar-thin">
                <table class="w-full text-left text-xs min-w-[650px] whitespace-nowrap">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3.5 align-middle">Date</th>
                            <th class="px-6 py-3.5 align-middle">Shift</th>
                            <th class="px-6 py-3.5 align-middle">Check-In</th>
                            <th class="px-6 py-3.5 align-middle">Check-Out</th>
                            <th class="px-6 py-3.5 text-center align-middle">Work Hours</th>
                            <th class="px-6 py-3.5 text-center align-middle">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentAttendances as $att)
                            @php $badge = $att->status_badge; @endphp
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="px-6 py-3.5 align-middle font-mono font-medium text-slate-900">{{ $att->attendance_date->format('M d, Y') }}</td>
                                <td class="px-6 py-3.5 align-middle">{{ $att->shift->name ?? 'N/A' }}</td>
                                <td class="px-6 py-3.5 align-middle font-mono">{{ $att->formatted_check_in ?? '—' }}</td>
                                <td class="px-6 py-3.5 align-middle font-mono">
                                    @if($att->check_out)
                                        {{ $att->formatted_check_out }}
                                    @elseif($att->check_in)
                                        <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs whitespace-nowrap shrink-0">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping shrink-0"></span>
                                            <span>In&nbsp;progress</span>
                                        </span>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                <td class="px-6 py-3.5 text-center align-middle font-mono font-bold text-slate-800">{{ $att->formatted_duration }}</td>
                                <td class="px-6 py-3.5 text-center align-middle">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap shrink-0 {{ $badge['color'] }}">
                                        <span class="shrink-0">{{ $badge['icon'] }}</span>
                                        <span>{!! str_replace(' ', '&nbsp;', $badge['label']) !!}</span>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center align-middle text-slate-400">No recent attendance records.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
