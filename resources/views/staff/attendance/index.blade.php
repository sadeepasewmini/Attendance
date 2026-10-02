<x-app-layout>
    <x-slot name="header">Staff &bull; Attendance Monitoring</x-slot>

    <!-- Top Action Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">{{ $title ?? 'Attendance Monitoring' }}</h2>
            <p class="text-xs text-slate-500">Read-only monitoring of employee attendance, timestamps, and work hours</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('staff.attendance.index') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('staff.attendance.index') ? 'bg-slate-900 text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100' }}">
                All Records
            </a>
            <a href="{{ route('staff.attendance.dayShift') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('staff.attendance.dayShift') ? 'bg-amber-600 text-white shadow-sm' : 'bg-white text-amber-800 border border-amber-200 hover:bg-amber-50' }}">
                🌞 Day Shift
            </a>
            <a href="{{ route('staff.attendance.nightShift') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('staff.attendance.nightShift') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-indigo-800 border border-indigo-200 hover:bg-indigo-50' }}">
                🌙 Night Shift (Midnight Crossings)
            </a>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200 mb-6 shadow-sm">
        <form action="{{ url()->current() }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Search Employee</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or ID..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Date</label>
                <input type="date" name="date" value="{{ request('date') }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Status</label>
                <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                    <option value="">All Statuses</option>
                    <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>🟢 Present</option>
                    <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>🟠 Late</option>
                    <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>🔴 Absent</option>
                    <option value="half_day" {{ request('status') === 'half_day' ? 'selected' : '' }}>🟡 Half Day</option>
                    <option value="leave" {{ request('status') === 'leave' ? 'selected' : '' }}>🔵 Leave</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold">Filter</button>
                @if(request()->hasAny(['search', 'date', 'status']))
                    <a href="{{ url()->current() }}" class="py-2 px-3 bg-slate-100 text-slate-600 rounded-xl text-xs font-semibold">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Attendance Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Date</th>
                        <th class="px-6 py-4 text-left align-middle">Name</th>
                        <th class="px-6 py-4 text-left align-middle">In Time</th>
                        <th class="px-6 py-4 text-left align-middle">Out Time</th>
                        <th class="px-4 py-4 text-center align-middle">Day</th>
                        <th class="px-4 py-4 text-center align-middle">Night</th>
                        <th class="px-6 py-4 text-center align-middle">Work Hours</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                        <th class="px-6 py-4 text-right align-middle">Inspection</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($attendances as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">
                                {{ $att->attendance_date->format('d/m/Y') }}
                                <span class="block text-[10px] text-slate-400 font-normal">{{ $att->attendance_date->format('l') }}</span>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $att->employee->avatar_url }}" alt="" class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $att->employee->full_name }}</p>
                                        <p class="text-[11px] text-slate-400 font-mono">{{ $att->employee->employee_id }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-mono align-middle">
                                @if($att->check_in)
                                    <span class="font-bold text-slate-800">{{ $att->formatted_check_in }}</span>
                                    @if($att->late_minutes > 0)
                                        <span class="text-[10px] text-amber-600 block font-bold">+{{ $att->late_minutes }}m late</span>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic">No check-in</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-mono align-middle">
                                @if($att->check_out)
                                    <span class="font-bold text-slate-800">{{ $att->formatted_check_out }}</span>
                                @else
                                    @if($att->check_in)
                                        <span class="inline-flex items-center gap-1 text-emerald-600 font-semibold text-[11px] bg-emerald-50 px-2 py-0.5 rounded-full">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                            In progress
                                        </span>
                                    @else
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center align-middle">
                                @if($att->shift->type === 'day' && $att->check_out)
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-emerald-600 text-white font-bold text-xs shadow-sm" title="Day Shift (Completed)">✓</span>
                                @elseif($att->shift->type === 'day' && $att->check_in)
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg border-2 border-emerald-500 bg-emerald-50 text-emerald-700 font-bold text-[10px]" title="Day Shift (In Progress)">●</span>
                                @else
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg border border-slate-200 bg-slate-50 text-slate-300 font-mono text-xs">☐</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center align-middle">
                                @if($att->shift->type === 'night' && $att->check_out)
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-indigo-600 text-white font-bold text-xs shadow-sm" title="Night Shift (Completed)">✓</span>
                                @elseif($att->shift->type === 'night' && $att->check_in)
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg border-2 border-indigo-500 bg-indigo-50 text-indigo-700 font-bold text-[10px]" title="Night Shift (In Progress)">●</span>
                                @else
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg border border-slate-200 bg-slate-50 text-slate-300 font-mono text-xs">☐</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-mono font-bold text-slate-800 text-center align-middle">
                                {{ $att->formatted_duration }}
                                @if($att->overtime_hours > 0)
                                    <span class="text-[10px] font-bold text-purple-600 block">+{{ $att->overtime_hours }}h OT</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badge['color'] }}">
                                    <span>{{ $badge['icon'] }}</span>
                                    <span>{{ $badge['label'] }}</span>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right align-middle">
                                <a href="{{ route('staff.attendance.show', $att) }}" class="px-3 py-1 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                                    Inspect &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-400">No attendance logs matching selected criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attendances->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $attendances->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
