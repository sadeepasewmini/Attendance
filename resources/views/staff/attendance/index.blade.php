<x-app-layout>
    <x-slot name="header">Staff &bull; Attendance Monitoring</x-slot>

    <!-- Top Action Header -->
    <x-page-banner
        :title="$title ?? 'Attendance Monitoring'"
        subtitle="Read-only monitoring of employee attendance, timestamps, and work hours"
        icon="calendar-check"
        badge="Staff Supervisory"
    >
        <x-slot:actions>
            <a href="{{ route('staff.attendance.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('staff.attendance.index') ? 'bg-white text-[#E4262A] shadow-md font-black' : 'bg-white/15 text-white border border-white/25 hover:bg-white/25' }}">
                <span>All Records</span>
            </a>
            <a href="{{ route('staff.attendance.dayShift') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('staff.attendance.dayShift') ? 'bg-white text-amber-700 shadow-md font-black' : 'bg-white/15 text-white border border-white/25 hover:bg-white/25' }}">
                <span>🌞 Day Shift</span>
            </a>
            <a href="{{ route('staff.attendance.nightShift') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('staff.attendance.nightShift') ? 'bg-white text-indigo-800 shadow-md font-black' : 'bg-white/15 text-white border border-white/25 hover:bg-white/25' }}">
                <span>🌙 Night Shift</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <!-- Filters Bar -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200/90 mb-6 shadow-sm">
        <form action="{{ url()->current() }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider">Search Employee</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or ID..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider">Date</label>
                <input type="date" name="date" value="{{ request('date') }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider">Status</label>
                <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    <option value="">All Statuses</option>
                    <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>🟢 Present</option>
                    <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>🟠 Late</option>
                    <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>🔴 Absent</option>
                    <option value="half_day" {{ request('status') === 'half_day' ? 'selected' : '' }}>🟡 Half Day</option>
                    <option value="leave" {{ request('status') === 'leave' ? 'selected' : '' }}>🔵 Leave</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-[#E4262A] hover:bg-[#C91F23] text-white rounded-xl text-xs font-bold shadow-sm shadow-red-500/20 transition-all cursor-pointer">Filter</button>
                @if(request()->hasAny(['search', 'date', 'status']))
                    <a href="{{ url()->current() }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 transition-colors">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Attendance Table -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden mb-8">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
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
                                    <img src="{{ $att->employee->avatar_url }}" alt="" class="w-8 h-8 rounded-xl object-cover ring-2 ring-slate-100 group-hover:ring-red-200 shadow-2xs transition-all">
                                    <div>
                                        <p class="font-black text-slate-900 group-hover:text-[#E4262A] transition-colors">{{ $att->employee->full_name }}</p>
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
                                        <span class="inline-flex items-center gap-1.5 text-emerald-700 font-black text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs whitespace-nowrap shrink-0" style="white-space: nowrap !important;">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping shrink-0"></span>
                                            <span class="whitespace-nowrap" style="white-space: nowrap !important;">In&nbsp;progress</span>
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
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs whitespace-nowrap shrink-0 {{ $badge['color'] }}" style="white-space: nowrap !important;">
                                    <span class="shrink-0">{{ $badge['icon'] }}</span>
                                    <span class="whitespace-nowrap" style="white-space: nowrap !important;">{!! str_replace(' ', '&nbsp;', $badge['label']) !!}</span>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right align-middle">
                                <a href="{{ route('staff.attendance.show', $att) }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 text-xs font-bold border border-slate-200 transition-colors">
                                    Inspect &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-slate-500">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                        📋
                                    </div>
                                    <p class="font-bold text-slate-700">No attendance entries found</p>
                                    <p class="text-slate-400 text-[11px]">No attendance logs matching selected criteria.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attendances->hasPages())
            <div class="p-4 border-t border-slate-200 bg-slate-50">
                {{ $attendances->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
