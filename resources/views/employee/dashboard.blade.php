<x-app-layout>
    <x-slot name="header">Employee Portal &bull; Personal Workspace</x-slot>

    <!-- EMPLOYEE WELCOME HERO BANNER (Inscript Red & White Theme - Slim Compact Banner) -->
    <div class="bg-gradient-to-r from-[#E4262A] via-[#C91F23] to-[#B91C1C] rounded-2xl p-5 sm:py-5 sm:px-8 text-white shadow-xl shadow-red-500/15 border border-red-400/30 relative overflow-hidden">
        <!-- Ambient decorative accents -->
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-black/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:16px_16px] opacity-10 pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            
            <!-- Employee Profile & Greeting -->
            <div class="flex items-center gap-4 sm:gap-5">
                <div class="relative shrink-0">
                    <img src="{{ $employee->avatar_url }}" alt="{{ $employee->full_name }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-4 ring-white/40 shadow-xl">
                    <span class="w-4 h-4 rounded-full absolute -bottom-1 -right-1 bg-emerald-400 ring-4 ring-[#C91F23] shadow-sm animate-pulse"></span>
                </div>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-white/90">Personal Workspace</span>
                        <span class="text-white/60">&bull;</span>
                        <span class="text-xs text-white/90 font-mono font-bold">{{ $employee->employee_id }}</span>
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-black tracking-tight text-white font-display">
                        {{ $employee->full_name }}
                    </h2>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-white/20 text-white border border-white/30 backdrop-blur-md">
                            {{ $employee->job_position }}
                        </span>
                        <span class="text-white/80 text-xs font-sans">&bull; {{ $employee->department ?? 'Engineering' }}</span>
                    </div>
                </div>
            </div>

            <!-- Right: Today's Live Attendance Status Badge -->
            <div class="bg-white/15 backdrop-blur-xl px-5 py-4 rounded-2xl border border-white/25 flex items-center gap-4 shadow-lg">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $todayAttendance ? ($todayAttendance->check_out ? 'bg-white/20 text-white border border-white/30' : 'bg-white/20 text-white border border-white/30') : 'bg-black/20 text-white/70' }}">
                    @if($todayAttendance && $todayAttendance->check_in && !$todayAttendance->check_out)
                        <svg class="w-5 h-5 text-emerald-300 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    @elseif($todayAttendance && $todayAttendance->check_out)
                        <svg class="w-5 h-5 text-indigo-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @else
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @endif
                </div>
                <div>
                    <p class="text-[10px] font-black uppercase tracking-wider text-white/80">Today's Attendance Status</p>
                    <p class="text-xs text-white font-mono font-bold mt-0.5">
                        @if(!$todayAttendance)
                            <span class="text-white/90">Shift Scheduled</span> &bull; <span class="text-white/70 font-normal">Awaiting Check-In</span>
                        @elseif($todayAttendance->status === 'off_day')
                            <span class="text-white font-bold">Weekend Off</span> &bull; <span class="text-white/80 font-normal">Non-working Day</span>
                        @elseif($todayAttendance->status === 'absent')
                            <span class="text-rose-200 font-bold">Marked Absent</span> &bull; <span class="text-white/80 font-normal">Unexcused</span>
                        @elseif($todayAttendance->check_out)
                            <span class="text-emerald-300 font-bold">Shift Completed</span> &bull; <span class="text-white">{{ $todayAttendance->formatted_duration }}</span>
                        @else
                            <span class="text-emerald-300 font-bold">Clocked In at {{ $todayAttendance->formatted_check_in }}</span> &bull; <span class="text-white font-normal">Active Duty</span>
                        @endif
                    </p>
                </div>
            </div>

        </div>
    </div>

    <!-- PRIMARY SUMMARY GRID -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        
        <!-- CARD 1: TODAY'S SHIFT PUNCH STATUS -->
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Today's Shift Log</span>
                    </span>
                    @if($todayAttendance)
                        @php $b = $todayAttendance->status_badge; @endphp
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs {{ $b['color'] }}">
                            <span>{{ $b['icon'] }}</span>
                            <span>{{ $b['label'] }}</span>
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">Pending</span>
                    @endif
                </div>

                <div class="space-y-3 font-mono text-xs">
                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-500 font-sans font-semibold">Check-In Time:</span>
                        <span class="font-black text-slate-900">{{ $todayAttendance?->formatted_check_in ?? 'Not recorded' }}</span>
                    </div>

                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-500 font-sans font-semibold">Check-Out Time:</span>
                        <span class="font-black text-slate-900">{{ $todayAttendance?->formatted_check_out ?? ($todayAttendance?->check_in ? 'In progress...' : 'Not recorded') }}</span>
                    </div>

                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-100">
                        <span class="text-emerald-800 font-sans font-bold">Total Work Duration:</span>
                        <span class="font-black text-emerald-700 text-sm">{{ $todayAttendance?->formatted_duration ?? '0h 00m' }}</span>
                    </div>
                </div>
            </div>

            <div class="pt-4 mt-3 border-t border-slate-100">
                @if($todayAttendance && $todayAttendance->late_minutes > 0)
                    <p class="text-[11px] text-amber-700 font-bold bg-amber-50 p-2.5 rounded-xl border border-amber-200">
                        ⚠️ Late Arrival: +{{ $todayAttendance->late_minutes }} minutes after scheduled start time.
                    </p>
                @else
                    <p class="text-[11px] text-slate-400 font-medium">
                        🛡️ Biometric and administrator attendance logging policy active.
                    </p>
                @endif
            </div>
        </div>

        <!-- CARD 2: MY ASSIGNED SHIFT -->
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Assigned Shift</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs {{ $employee->shift?->type === 'night' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                        {{ $employee->shift?->type === 'night' ? '🌙 Night Shift' : '🌞 Day Shift' }}
                    </span>
                </div>

                @if($employee->shift)
                    <h3 class="text-xl font-black text-slate-900 font-display">{{ $employee->shift->name }}</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">{{ $employee->shift->description }}</p>

                    <div class="mt-4 p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 font-semibold">Scheduled Hours:</span>
                            <span class="font-mono font-black text-slate-800">{{ $employee->shift->formatted_start_time }} &rarr; {{ $employee->shift->formatted_end_time }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 font-semibold">Working Days:</span>
                            <span class="font-mono font-bold text-slate-700">Mon &ndash; Fri (Sat &amp; Sun Off)</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 font-semibold">Grace Period:</span>
                            <span class="font-mono font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">{{ $employee->shift->grace_period }} mins</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 font-semibold">Break Allowance:</span>
                            <span class="font-mono font-bold text-slate-700">{{ $employee->shift->break_duration }} mins</span>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic">No shift currently assigned.</p>
                @endif
            </div>

            <div class="pt-4 mt-3 border-t border-slate-100">
                <a href="{{ route('employee.shift.index') }}" class="text-xs font-black text-brand-600 hover:text-brand-800 flex items-center justify-between group">
                    <span>View Schedule & Rotation History</span>
                    <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                </a>
            </div>
        </div>

        <!-- CARD 3: MY LEAVE & OVERTIME BALANCE -->
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                        <span>Leave & Overtime</span>
                    </span>
                    <a href="{{ route('employee.leave.index') }}" class="text-xs font-black text-emerald-600 hover:text-emerald-800 hover:underline">
                        Apply Leave
                    </a>
                </div>

                <!-- 2-Col Metric Cards -->
                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-100">
                        <span class="text-[10px] font-black uppercase tracking-wider text-emerald-800">Remaining Leave</span>
                        <p class="text-2xl font-black text-emerald-700 font-mono mt-1">{{ $remainingLeave }} <span class="text-xs font-sans">Days</span></p>
                        <span class="text-[10px] text-emerald-600 font-semibold block mt-0.5">Used: {{ $usedLeave }} / {{ $totalQuota }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-purple-50/70 border border-purple-100">
                        <span class="text-[10px] font-black uppercase tracking-wider text-purple-800">This Month's OT</span>
                        <p class="text-2xl font-black text-purple-700 font-mono mt-1">{{ number_format($monthlyOvertime, 1) }} <span class="text-xs font-sans">hrs</span></p>
                        <span class="text-[10px] text-purple-600 font-semibold block mt-0.5">Total: {{ number_format($totalOvertime, 1) }}h</span>
                    </div>
                </div>

                <!-- Leave Quota Breakdown -->
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 text-xs space-y-1.5">
                    <span class="text-slate-400 block font-black text-[10px] uppercase tracking-wider">Leave Quota Entitlement:</span>
                    <div class="flex items-center justify-between text-xs font-mono">
                        <span class="text-slate-600 font-sans font-medium">Annual Leave:</span>
                        <span class="font-bold text-slate-800">{{ $employee->annual_leave_quota }} Days</span>
                    </div>
                    <div class="flex items-center justify-between text-xs font-mono">
                        <span class="text-slate-600 font-sans font-medium">Sick / Medical:</span>
                        <span class="font-bold text-slate-800">{{ $employee->sick_leave_quota }} Days</span>
                    </div>
                    <div class="flex items-center justify-between text-xs font-mono">
                        <span class="text-slate-600 font-sans font-medium">Casual Leave:</span>
                        <span class="font-bold text-slate-800">{{ $employee->casual_leave_quota }} Days</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between pt-4 mt-3 border-t border-slate-100 text-xs">
                <a href="{{ route('employee.leave.index') }}" class="font-bold text-emerald-600 hover:text-emerald-800">Leave History &rarr;</a>
                <a href="{{ route('employee.overtime.index') }}" class="font-bold text-purple-600 hover:text-purple-800">Overtime History &rarr;</a>
            </div>
        </div>

    </div>

    <!-- RECENT ATTENDANCE HISTORY TABLE -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <span>My Recent Attendance History</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">Your personal check-in, check-out, duration, and overtime logs</p>
            </div>
            <a href="{{ route('employee.attendance.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 text-xs font-bold transition-all shadow-2xs">
                <span>View Full Attendance Log</span>
                <span>&rarr;</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/90 text-slate-500 font-extrabold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Shift Date</th>
                        <th class="px-6 py-4 text-left align-middle">Shift</th>
                        <th class="px-6 py-4 text-left align-middle">Check-In</th>
                        <th class="px-6 py-4 text-left align-middle">Check-Out</th>
                        <th class="px-6 py-4 text-center align-middle">Duration</th>
                        <th class="px-6 py-4 text-center align-middle">Overtime</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentAttendances as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-6 py-4 font-mono font-black text-slate-900 align-middle">
                                <div>{{ $att->attendance_date->format('M d, Y') }}</div>
                                <span class="text-[10px] text-slate-400 font-sans font-semibold">{{ $att->attendance_date->format('l') }}</span>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                <span class="font-extrabold text-slate-800">{{ $att->shift->name ?? 'N/A' }}</span>
                                <span class="block text-[10px] text-slate-400 font-mono">{{ $att->shift->type === 'night' ? '🌙 Night' : '🌞 Day' }}</span>
                            </td>
                            <td class="px-6 py-4 font-mono align-middle">
                                @if($att->check_in)
                                    <div class="font-black text-slate-800">{{ $att->formatted_check_in }}</div>
                                    @if($att->late_minutes > 0)
                                        <span class="text-[10px] text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded font-black border border-amber-200 block mt-0.5 w-fit">+{{ $att->late_minutes }}m late</span>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic">No check-in</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-mono align-middle">
                                @if($att->check_out)
                                    <div class="font-black text-slate-800">{{ $att->formatted_check_out }}</div>
                                @elseif($att->check_in)
                                    <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                        In progress
                                    </span>
                                @else
                                    <span class="text-slate-400 font-sans">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-mono font-black text-slate-900 text-center align-middle">
                                {{ $att->formatted_duration }}
                            </td>
                            <td class="px-6 py-4 font-mono font-black text-purple-700 text-center align-middle">
                                {{ $att->overtime_hours > 0 ? '+' . $att->overtime_hours . 'h OT' : '—' }}
                            </td>
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs {{ $badge['color'] }}">
                                    <span>{{ $badge['icon'] }}</span>
                                    <span>{{ $badge['label'] }}</span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400 text-xs">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                        📅
                                    </div>
                                    <p class="font-bold text-slate-700">No attendance records found</p>
                                    <p class="text-slate-400 text-[11px]">Your completed shift logs will appear here once recorded.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
