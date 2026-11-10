<x-app-layout>
    <x-slot name="header">Staff &bull; Attendance Monitoring</x-slot>

    <div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0" x-data="{
        viewMode: 'cards',
        init() {
            if (window.innerWidth >= 1024) {
                this.viewMode = 'table';
            }
        }
    }">
        <!-- Top Action Header -->
        <x-page-banner
            :title="$title ?? 'Attendance Monitoring'"
            subtitle="Read-only monitoring of employee attendance, timestamps, and work hours"
            icon="calendar-check"
            badge="Staff Supervisory"
        >
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    <a href="{{ route('staff.attendance.index') }}" 
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl text-xs font-bold transition-all min-h-[42px] sm:min-h-0 flex-1 sm:flex-initial text-center shrink-0 {{ request()->routeIs('staff.attendance.index') ? 'bg-white text-[#E4262A] shadow-md font-black' : 'bg-white/15 text-white border border-white/25 hover:bg-white/25' }}">
                        <span>All Records</span>
                    </a>
                    <a href="{{ route('staff.attendance.dayShift') }}" 
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl text-xs font-bold transition-all min-h-[42px] sm:min-h-0 flex-1 sm:flex-initial text-center shrink-0 {{ request()->routeIs('staff.attendance.dayShift') ? 'bg-white text-amber-700 shadow-md font-black' : 'bg-white/15 text-white border border-white/25 hover:bg-white/25' }}">
                        <span>🌞 Day Shift</span>
                    </a>
                    <a href="{{ route('staff.attendance.nightShift') }}" 
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl text-xs font-bold transition-all min-h-[42px] sm:min-h-0 flex-1 sm:flex-initial text-center shrink-0 {{ request()->routeIs('staff.attendance.nightShift') ? 'bg-white text-indigo-800 shadow-md font-black' : 'bg-white/15 text-white border border-white/25 hover:bg-white/25' }}">
                        <span>🌙 Night Shift</span>
                    </a>
                </div>
            </x-slot:actions>
        </x-page-banner>

        <!-- Filters Bar -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-sm">
            <form action="{{ url()->current() }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase text-slate-500 mb-1.5 tracking-wider">Search Employee</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or ID..." 
                           class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase text-slate-500 mb-1.5 tracking-wider">Date</label>
                    <input type="date" name="date" value="{{ request('date') }}" 
                           class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase text-slate-500 mb-1.5 tracking-wider">Status</label>
                    <select name="status" class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                        <option value="">All Statuses</option>
                        <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>🟢 Present</option>
                        <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>🟠 Late</option>
                        <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>🔴 Absent</option>
                        <option value="half_day" {{ request('status') === 'half_day' ? 'selected' : '' }}>🟡 Half Day</option>
                        <option value="leave" {{ request('status') === 'leave' ? 'selected' : '' }}>🔵 Leave</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2.5 sm:py-2 px-4 bg-[#E4262A] hover:bg-[#C91F23] text-white rounded-xl text-xs font-black shadow-sm shadow-red-500/20 transition-all cursor-pointer min-h-[42px] sm:min-h-0 text-center">
                        Filter
                    </button>
                    @if(request()->hasAny(['search', 'date', 'status']))
                        <a href="{{ url()->current() }}" class="py-2.5 sm:py-2 px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 transition-colors min-h-[42px] sm:min-h-0 flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Attendance Table & View Toggle -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden w-full max-w-full">
            <div class="p-4 sm:p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A] shrink-0"></span>
                        <span>{{ $title ?? 'Attendance Monitoring' }}</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">Showing {{ $attendances->firstItem() ?? 0 }} - {{ $attendances->lastItem() ?? 0 }} of {{ $attendances->total() }} records</p>
                </div>

                <!-- View Switcher -->
                <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl shrink-0 self-start sm:self-auto border border-slate-200/70">
                    <button type="button" 
                            @click="viewMode = 'cards'"
                            :class="viewMode === 'cards' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                        <x-icon name="layout-grid" class="w-3.5 h-3.5 shrink-0" />
                        <span>Cards</span>
                    </button>
                    <button type="button" 
                            @click="viewMode = 'table'"
                            :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                        <x-icon name="table" class="w-3.5 h-3.5 shrink-0" />
                        <span>Table</span>
                    </button>
                </div>
            </div>

            <!-- 1. MOBILE RESPONSIVE CARDS VIEW -->
            <div x-show="viewMode === 'cards'" class="p-3.5 sm:p-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                    @forelse($attendances as $att)
                        @php $badge = $att->status_badge; @endphp
                        <div class="bg-white p-4 sm:p-5 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-3.5 min-w-0">
                            <!-- Card Header -->
                            <div class="flex items-start justify-between gap-2 min-w-0">
                                @if($att->employee)
                                    <div class="flex items-center gap-3 min-w-0">
                                        <img src="{{ $att->employee->avatar_url }}" alt="" class="w-10 h-10 rounded-xl object-cover ring-2 ring-slate-100 shadow-2xs shrink-0">
                                        <div class="min-w-0">
                                            <p class="font-black text-slate-900 text-sm tracking-tight truncate">{{ $att->employee->full_name }}</p>
                                            <div class="flex items-center gap-1.5 text-xs text-slate-500 mt-0.5 font-mono">
                                                <span>{{ $att->employee->employee_id }}</span>
                                                <span>&bull;</span>
                                                <span class="text-slate-600 font-sans truncate">{{ $att->employee->job_position }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400 italic">Unknown Employee</span>
                                @endif

                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-black border shadow-2xs whitespace-nowrap shrink-0 {{ $badge['color'] }}">
                                    <span class="shrink-0">{{ $badge['icon'] }}</span>
                                    <span>{!! str_replace(' ', '&nbsp;', $badge['label']) !!}</span>
                                </span>
                            </div>

                            <!-- Card Middle: Shift & Timestamps -->
                            <div class="grid grid-cols-2 gap-2 p-3 bg-slate-50 rounded-xl border border-slate-100 text-xs">
                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Shift Date</span>
                                    <span class="font-bold text-slate-900 block font-mono">{{ $att->attendance_date->format('M d, Y') }}</span>
                                    <span class="text-[10px] text-slate-400 block">{{ $att->attendance_date->format('l') }}</span>
                                </div>

                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Shift Type</span>
                                    <span class="font-bold text-slate-800 flex items-center gap-1 truncate">
                                        @if($att->is_night_shift)
                                            <x-icon name="moon" class="w-3.5 h-3.5 text-indigo-600 shrink-0" />
                                            <span>Night Shift</span>
                                        @else
                                            <x-icon name="sun" class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                                            <span>Day Shift</span>
                                        @endif
                                    </span>
                                    <span class="text-[10px] text-slate-400 font-mono block mt-0.5">{{ $att->shift->name ?? 'Standard' }}</span>
                                </div>

                                <div class="pt-2 border-t border-slate-200/60">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Check-In</span>
                                    @if($att->check_in)
                                        <span class="font-black text-slate-900 font-mono text-xs">{{ $att->formatted_check_in }}</span>
                                        @if($att->late_minutes > 0)
                                            <span class="text-[10px] text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded font-bold border border-amber-200 block mt-0.5 w-fit">
                                                ⚠️ +{{ $att->late_minutes }}m late
                                            </span>
                                            @if($att->late_reason)
                                                <span class="text-[10px] text-slate-600 italic block mt-0.5 truncate" title="{{ $att->late_reason }}">
                                                    Reason: {{ $att->late_reason }}
                                                </span>
                                            @endif
                                        @endif
                                    @else
                                        <span class="text-slate-400 italic">No check-in</span>
                                    @endif
                                </div>

                                <div class="pt-2 border-t border-slate-200/60">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Check-Out & Hours</span>
                                    @if($att->check_out)
                                        <span class="font-black text-slate-900 font-mono text-xs">{{ $att->formatted_check_out }}</span>
                                        <span class="text-[10px] font-bold text-slate-600 block mt-0.5">{{ $att->formatted_duration }}</span>
                                    @elseif($att->check_in)
                                        <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[10px] bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                            <span>In Progress</span>
                                        </span>
                                    @else
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </div>
                            </div>

                            <!-- Card Footer -->
                            <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-xs">
                                <div>
                                    @if($att->overtime_hours > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black text-purple-700 bg-purple-50 border border-purple-200">
                                            +{{ $att->overtime_hours }}h OT
                                        </span>
                                    @endif
                                </div>
                                <a href="{{ route('staff.attendance.show', $att) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-[#E4262A] text-slate-700 hover:text-white text-xs font-bold transition-all shadow-2xs min-h-[34px]">
                                    <span>Inspect</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-slate-400 text-xs">
                            <x-icon name="calendar-x" class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                            <p class="font-bold text-slate-700 text-sm">No attendance records found.</p>
                            <p class="mt-1">Try adjusting your date range or status filters above.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 2. CONTAINED HORIZONTAL TABLE VIEW -->
            <div x-show="viewMode === 'table'" class="w-full">
                <!-- Mobile Swipe Hint -->
                <div class="sm:hidden px-4 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-400 font-medium">
                    <span>&larr; Swipe table horizontally &rarr;</span>
                    <span class="font-mono text-[10px]">9 Columns</span>
                </div>

                <div class="overflow-x-auto overscroll-x-contain pb-2 scrollbar-thin">
                    <table class="w-full text-left text-xs min-w-[850px] whitespace-nowrap">
                        <thead class="bg-slate-50 text-slate-600 font-extrabold uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-4 text-left align-middle">Date</th>
                                <th class="px-6 py-4 text-left align-middle">Name</th>
                                <th class="px-6 py-4 text-left align-middle">In Time</th>
                                <th class="px-6 py-4 text-left align-middle">Out Time</th>
                                <th class="px-4 py-4 text-center align-middle"><span class="inline-flex items-center justify-center gap-1"><span>🌞</span><span>Day</span></span></th>
                                <th class="px-4 py-4 text-center align-middle"><span class="inline-flex items-center justify-center gap-1"><span>🌙</span><span>Night</span></span></th>
                                <th class="px-6 py-4 text-center align-middle">Work Hours</th>
                                <th class="px-6 py-4 text-center align-middle">Status</th>
                                <th class="px-6 py-4 text-right align-middle">Inspection</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($attendances as $att)
                                @php $badge = $att->status_badge; @endphp
                                <tr class="hover:bg-red-50/20 transition-colors group">
                                    <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">
                                        {{ $att->attendance_date->format('d/m/Y') }}
                                        <span class="block text-[10px] text-slate-500 font-normal font-sans">{{ $att->attendance_date->format('l') }}</span>
                                    </td>
                                    <td class="px-6 py-4 align-middle">
                                        @if($att->employee)
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $att->employee->avatar_url }}" alt="" class="w-8 h-8 rounded-xl object-cover ring-2 ring-slate-100 group-hover:ring-red-200 shadow-2xs transition-all shrink-0">
                                            <div class="min-w-0">
                                                <p class="font-black text-slate-900 group-hover:text-[#E4262A] transition-colors truncate">{{ $att->employee->full_name }}</p>
                                                <span class="text-[11px] text-slate-500 font-mono">{{ $att->employee->employee_id }}</span>
                                            </div>
                                        </div>
                                        @else
                                        <span class="text-xs text-slate-400 italic">Unknown Employee</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 font-mono align-middle">
                                        @if($att->check_in)
                                            <span class="font-black text-slate-900 text-xs">{{ $att->formatted_check_in }}</span>
                                            @if($att->late_minutes > 0)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200 mt-0.5 block w-max">
                                                    ⚠️ +{{ $att->late_minutes }}m late
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-slate-400 italic">No check-in</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 font-mono align-middle">
                                        @if($att->check_out)
                                            <span class="font-black text-slate-900 text-xs">{{ $att->formatted_check_out }}</span>
                                        @else
                                            @if($att->check_in)
                                                <span class="inline-flex items-center gap-1.5 text-emerald-700 font-black text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs whitespace-nowrap shrink-0">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping shrink-0"></span>
                                                    <span>In&nbsp;progress</span>
                                                </span>
                                            @else
                                                <span class="text-slate-400 font-sans">&mdash;</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-center align-middle">
                                        @if($att->is_day_shift && $att->check_out)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-amber-500 text-white font-black text-xs shadow-sm" title="Day Shift (Completed)">✓</span>
                                        @elseif($att->is_day_shift && $att->check_in)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl border-2 border-amber-500 bg-amber-50 text-amber-700 font-black text-[11px]" title="Day Shift (In Progress)">●</span>
                                        @elseif($att->is_day_shift)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 font-black text-xs" title="Day Shift (Assigned)">🌞</span>
                                        @else
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl border border-slate-200 bg-slate-50 text-slate-400 text-xs opacity-35" title="Not Assigned to Day Shift">🌞</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-center align-middle">
                                        @if($att->is_night_shift && $att->check_out)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-indigo-600 text-white font-black text-xs shadow-sm" title="Night Shift (Completed)">✓</span>
                                        @elseif($att->is_night_shift && $att->check_in)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl border-2 border-indigo-500 bg-indigo-50 text-indigo-700 font-black text-[11px]" title="Night Shift (In Progress)">●</span>
                                        @elseif($att->is_night_shift)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-700 font-black text-xs" title="Night Shift (Assigned)">🌙</span>
                                        @else
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl border border-slate-200 bg-slate-50 text-slate-400 text-xs opacity-35" title="Not Assigned to Night Shift">🌙</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 font-mono text-center align-middle">
                                        <span class="font-black text-slate-900 text-xs">{{ $att->formatted_duration }}</span>
                                        @if($att->overtime_hours > 0)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black text-purple-700 bg-purple-50 border border-purple-200 mt-0.5 block w-max mx-auto">
                                                +{{ $att->overtime_hours }}h OT
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center align-middle">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs whitespace-nowrap shrink-0 {{ $badge['color'] }}">
                                            <span class="shrink-0">{{ $badge['icon'] }}</span>
                                            <span>{!! str_replace(' ', '&nbsp;', $badge['label']) !!}</span>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right align-middle">
                                        <a href="{{ route('staff.attendance.show', $att) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-[#E4262A] text-slate-700 hover:text-white text-xs font-bold transition-all shadow-2xs min-h-[32px]">
                                            <span>Inspect</span>
                                            <span>&rarr;</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-6 py-12 text-center text-slate-400">No attendance entries match your filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($attendances->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $attendances->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
