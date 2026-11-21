<x-app-layout>
    <x-slot name="header">Attendance Summary &bull; INSCRIPT</x-slot>

<div class="space-y-6 w-full max-w-full overflow-hidden min-w-0">

    <!-- 1. HEADER & FILTER BAR -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#032E42] text-white">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                    <span>Attendance Summary &bull; Read-Only</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F4F6F8] text-[#4B5C66] border border-[#DDE4E9]">
                    <x-icon name="calendar" class="w-3 h-3 text-[#4B5C66]" />
                    <span>{{ \Carbon\Carbon::parse($selectedDate)->format('l, F j, Y') }}</span>
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-[#16232B] tracking-tight font-display">
                Attendance Summary Ledger
            </h1>
            <p class="text-xs text-[#4B5C66] mt-0.5">
                Daily attendance records, clock times, shift allocations, and working hour summaries.
            </p>
        </div>

        <!-- Date & Status Filter Form -->
        <form method="GET" action="{{ route('super_admin.attendance.summary') }}" class="flex flex-wrap items-center gap-2.5 shrink-0">
            <div class="flex items-center gap-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl px-3 py-1.5">
                <x-icon name="calendar" class="w-4 h-4 text-[#4B5C66]" />
                <input type="date" 
                       name="date" 
                       value="{{ $selectedDate }}" 
                       onchange="this.form.submit()" 
                       class="bg-transparent text-xs font-bold text-[#16232B] border-none focus:outline-hidden focus:ring-0 cursor-pointer">
            </div>

            <select name="status" 
                    onchange="this.form.submit()" 
                    class="bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl px-3 py-2 text-xs font-bold text-[#16232B] focus:outline-hidden focus:ring-0 cursor-pointer">
                <option value="">All Statuses</option>
                <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>Present</option>
                <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>Late</option>
                <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>Absent</option>
                <option value="half_day" {{ request('status') === 'half_day' ? 'selected' : '' }}>Half Day</option>
                <option value="leave" {{ request('status') === 'leave' ? 'selected' : '' }}>On Leave</option>
            </select>

            <div class="relative">
                <input type="text" 
                       name="search" 
                       value="{{ request('search') }}" 
                       placeholder="Search employee..." 
                       class="bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl pl-8 pr-3 py-2 text-xs font-bold text-[#16232B] placeholder:text-[#4B5C66]/60 focus:bg-white focus:outline-hidden">
                <x-icon name="search" class="w-3.5 h-3.5 text-[#4B5C66] absolute left-2.5 top-1/2 -translate-y-1/2" />
            </div>

            @if(request()->hasAny(['date', 'status', 'search']))
                <a href="{{ route('super_admin.attendance.summary') }}" 
                   class="px-2.5 py-2 rounded-xl text-xs font-bold text-[#C71D21] hover:bg-rose-50 border border-rose-200 transition-colors"
                   title="Reset Filters">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- 2. ATTENDANCE METRIC TILES STRIP -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
        <!-- Present -->
        <div class="bg-white rounded-xl p-3 border border-[#DDE4E9] shadow-2xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase">Present</span>
            <div class="text-xl font-black text-emerald-600 mt-0.5">{{ $presentCount }}</div>
        </div>
        <!-- Absent -->
        <div class="bg-white rounded-xl p-3 border border-[#DDE4E9] shadow-2xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase">Absent</span>
            <div class="text-xl font-black text-[#C71D21] mt-0.5">{{ $absentCount }}</div>
        </div>
        <!-- Late -->
        <div class="bg-white rounded-xl p-3 border border-[#DDE4E9] shadow-2xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase">Late Arrivals</span>
            <div class="text-xl font-black text-amber-600 mt-0.5">{{ $lateCount }}</div>
        </div>
        <!-- Leave -->
        <div class="bg-white rounded-xl p-3 border border-[#DDE4E9] shadow-2xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase">On Leave</span>
            <div class="text-xl font-black text-blue-600 mt-0.5">{{ $leaveCount }}</div>
        </div>
        <!-- Office Work -->
        <div class="bg-white rounded-xl p-3 border border-[#DDE4E9] shadow-2xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase">Office</span>
            <div class="text-xl font-black text-[#16232B] mt-0.5">{{ $officeCount }}</div>
        </div>
        <!-- Remote Work -->
        <div class="bg-white rounded-xl p-3 border border-[#DDE4E9] shadow-2xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase">Remote</span>
            <div class="text-xl font-black text-purple-600 mt-0.5">{{ $remoteCount }}</div>
        </div>
        <!-- Day Shift -->
        <div class="bg-white rounded-xl p-3 border border-[#DDE4E9] shadow-2xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase">Day Shift</span>
            <div class="text-xl font-black text-amber-700 mt-0.5">{{ $dayShiftCount }}</div>
        </div>
        <!-- Night Shift -->
        <div class="bg-white rounded-xl p-3 border border-[#DDE4E9] shadow-2xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase">Night Shift</span>
            <div class="text-xl font-black text-indigo-700 mt-0.5">{{ $nightShiftCount }}</div>
        </div>
    </div>

    <!-- 3. READ-ONLY ATTENDANCE TABLE -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-xs overflow-hidden">
        
        <div class="px-5 py-3.5 bg-[#F4F6F8]/70 border-b border-[#DDE4E9] flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#032E42]"></span>
                <span class="text-xs font-bold text-[#16232B]">
                    Showing {{ $attendances->firstItem() ?? 0 }} to {{ $attendances->lastItem() ?? 0 }} of {{ $attendances->total() }} records
                </span>
            </div>
            <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider bg-slate-100 px-2 py-0.5 rounded">
                Summary View &bull; Read-Only
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F8FAFC] border-b border-[#DDE4E9] text-[10px] font-black uppercase text-[#4B5C66] tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Employee</th>
                        <th class="py-3 px-3">Location / Shift</th>
                        <th class="py-3 px-3 text-center">Day</th>
                        <th class="py-3 px-3 text-center">Night</th>
                        <th class="py-3 px-3">Punch In</th>
                        <th class="py-3 px-3">Punch Out</th>
                        <th class="py-3 px-3 text-right">Work Hours</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($attendances as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            
                            <!-- Employee Details -->
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full overflow-hidden bg-slate-100 shrink-0 ring-1 ring-slate-200">
                                        <img src="{{ $att->employee?->photo_url ?? asset('images/avatar-default.png') }}" 
                                             alt="{{ $att->employee?->full_name }}" 
                                             class="w-full h-full object-cover">
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#16232B] truncate">{{ $att->employee?->full_name ?? 'N/A' }}</p>
                                        <p class="text-[10px] text-[#4B5C66]">{{ $att->employee?->employee_id ?? 'EMP' }} &bull; {{ $att->employee?->job_position ?? 'General' }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- Location / Shift -->
                            <td class="py-3 px-3">
                                <div class="space-y-0.5">
                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold {{ $att->work_location === 'remote' ? 'text-purple-700' : 'text-slate-700' }}">
                                        @if($att->work_location === 'remote')
                                            <x-icon name="laptop" class="w-3 h-3 text-purple-600" />
                                            <span>Remote</span>
                                        @else
                                            <x-icon name="building-2" class="w-3 h-3 text-slate-500" />
                                            <span>Office</span>
                                        @endif
                                    </span>
                                    <p class="text-[10px] text-[#4B5C66]">{{ $att->shift?->name ?? 'Default Shift' }}</p>
                                </div>
                            </td>

                            <!-- Day Icon (Yellow only when completed punch out) -->
                            <td class="py-3 px-3 text-center">
                                @if($att->is_day_active)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-amber-400 text-amber-950 font-black text-xs shadow-xs ring-2 ring-amber-300" title="Day Shift: Completed">
                                        <span>🌞</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-slate-300" title="Day Shift: Inactive / Incomplete">
                                        <span class="text-xs opacity-30">🌞</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Night Icon (Purple when night activated) -->
                            <td class="py-3 px-3 text-center">
                                @if($att->is_night_shift)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-indigo-600 text-white font-black text-xs shadow-xs ring-2 ring-indigo-300" title="Night Shift: Active">
                                        <span>🌙</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-slate-300" title="Night Shift: Inactive">
                                        <span class="text-xs opacity-30">🌙</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Punch In -->
                            <td class="py-3 px-3">
                                @if($att->check_in)
                                    <div class="space-y-0.5">
                                        <span class="font-bold text-[#16232B]">{{ \Carbon\Carbon::parse($att->check_in)->format('h:i A') }}</span>
                                        @if($att->late_minutes > 0)
                                            <span class="block text-[10px] font-bold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200 w-fit">
                                                +{{ $att->late_minutes }}m late
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">--:--</span>
                                @endif
                            </td>

                            <!-- Punch Out -->
                            <td class="py-3 px-3">
                                @if($att->check_out)
                                    <span class="font-bold text-[#16232B]">{{ \Carbon\Carbon::parse($att->check_out)->format('h:i A') }}</span>
                                @elseif($att->check_in)
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        <span>In Progress</span>
                                    </span>
                                @else
                                    <span class="text-slate-400 italic">--:--</span>
                                @endif
                            </td>

                            <!-- Work Hours & OT -->
                            <td class="py-3 px-3 text-right">
                                <div class="space-y-0.5">
                                    <span class="font-black text-[#16232B]">{{ $att->total_hours > 0 ? number_format($att->total_hours, 1).'h' : '0.0h' }}</span>
                                    @if($att->overtime_hours > 0)
                                        <span class="block text-[10px] font-black text-purple-700">
                                            +{{ number_format($att->overtime_hours, 2) }}h OT
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- Status Badge -->
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $badge['class'] ?? 'bg-slate-100 text-slate-700' }}">
                                    {{ $badge['label'] ?? ucfirst($att->status) }}
                                </span>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-12 text-xs text-[#4B5C66]">
                                No attendance records found for this date and filter selection.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attendances->hasPages())
            <div class="p-4 border-t border-[#DDE4E9]">
                {{ $attendances->links() }}
            </div>
        @endif

    </div>

</div>
</x-app-layout>
