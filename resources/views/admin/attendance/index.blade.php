<x-app-layout>
    <x-slot name="header">Attendance Management</x-slot>

    <!-- Header Actions -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Master Attendance Records</h2>
            <p class="text-xs text-slate-500">Live & historical check-ins, day/night shifts, working duration & late penalties</p>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="document.getElementById('quickClockModal').classList.remove('hidden')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition-all shadow-md">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Admin Quick Clock
            </button>
            <a href="{{ route('admin.attendance.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold shadow-md shadow-brand-500/20 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Manual Attendance Entry
            </a>
        </div>
    </div>

    <!-- Search & Dynamic Filter Panel -->
    <div class="bg-white p-6 rounded-3xl border border-slate-200 mb-6 shadow-sm">
        <form action="{{ route('admin.attendance.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
            
            <!-- Employee Search -->
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Search Employee</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or EMP-ID..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-brand-500">
            </div>

            <!-- Specific Date -->
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Single Date</label>
                <input type="date" name="date" value="{{ request('date') }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono focus:ring-2 focus:ring-brand-500">
            </div>

            <!-- Shift Filter -->
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Shift</label>
                <select name="shift_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-brand-500">
                    <option value="">All Shifts</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                            {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Status Filter -->
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Status</label>
                <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-brand-500">
                    <option value="">All Statuses</option>
                    <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>🟢 Present</option>
                    <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>🟠 Late</option>
                    <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>🔴 Absent</option>
                    <option value="half_day" {{ request('status') === 'half_day' ? 'selected' : '' }}>🟡 Half Day</option>
                    <option value="leave" {{ request('status') === 'leave' ? 'selected' : '' }}>🔵 Leave</option>
                    <option value="off_day" {{ request('status') === 'off_day' ? 'selected' : '' }}>⚪ Weekend Off</option>
                </select>
            </div>

            <!-- Actions -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-brand-600 hover:bg-brand-500 text-white rounded-xl text-xs font-bold transition-colors">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'date', 'shift_id', 'status', 'start_date', 'end_date']))
                    <a href="{{ route('admin.attendance.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold">
                        Clear
                    </a>
                @endif
            </div>

        </form>
    </div>

    <!-- Attendance Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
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
                        <th class="px-6 py-4 text-center align-middle">Duration</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                        <th class="px-6 py-4 text-right align-middle">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($attendances as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">
                                {{ $att->attendance_date->format('d/m/Y') }}
                                <span class="block text-[10px] text-slate-400 font-normal">{{ $att->attendance_date->format('l') }}</span>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $att->employee->avatar_url }}" alt="" class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200">
                                    <div>
                                        <a href="{{ route('admin.employees.show', $att->employee) }}" class="font-bold text-slate-900 hover:text-brand-600 block truncate">
                                            {{ $att->employee->full_name }}
                                        </a>
                                        <span class="text-[11px] text-slate-400 font-mono">{{ $att->employee->employee_id }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-mono align-middle">
                                @if($att->check_in)
                                    <span class="font-bold text-slate-800">{{ $att->formatted_check_in }}</span>
                                    @if($att->late_minutes > 0)
                                        <span class="text-[10px] text-amber-600 font-bold block">+{{ $att->late_minutes }}m late</span>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic">No check-in</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-mono align-middle">
                                @if($att->check_out)
                                    <span class="font-bold text-slate-800">{{ $att->formatted_check_out }}</span>
                                    @if($att->early_departure_minutes > 0)
                                        <span class="text-[10px] text-rose-600 font-bold block">-{{ $att->early_departure_minutes }}m early</span>
                                    @endif
                                @else
                                    @if($att->check_in)
                                        <span class="inline-flex items-center gap-1 text-emerald-600 font-semibold text-[11px] bg-emerald-50 px-2 py-0.5 rounded-full">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                            Working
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
                            <td class="px-6 py-4 font-mono text-center align-middle">
                                <span class="font-bold text-slate-800">{{ $att->formatted_duration }}</span>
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
                                <div class="flex items-center justify-end gap-2">
                                    @if($att->check_in && !$att->check_out)
                                        <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="inline" onsubmit="return confirm('Punch out {{ $att->employee->full_name }} now?');">
                                            @csrf
                                            <input type="hidden" name="employee_id" value="{{ $att->employee_id }}">
                                            <input type="hidden" name="attendance_id" value="{{ $att->id }}">
                                            <input type="hidden" name="action" value="clock_out">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] border border-rose-200 transition-colors cursor-pointer" title="Punch Out">
                                                Punch Out
                                            </button>
                                        </form>
                                    @elseif(!$att->check_in && $att->status === 'leave')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-bold text-[11px] border border-blue-200">
                                            Leave
                                        </span>
                                    @elseif(!$att->check_in && $att->status === 'off_day')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 font-bold text-[11px] border border-slate-200" title="Non-working weekend day">
                                            Weekend Off
                                        </span>
                                    @elseif(!$att->check_in)
                                        <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="employee_id" value="{{ $att->employee_id }}">
                                            <input type="hidden" name="attendance_id" value="{{ $att->id }}">
                                            <input type="hidden" name="action" value="clock_in">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-[11px] border border-emerald-200 transition-colors cursor-pointer" title="Punch In">
                                                Punch In
                                            </button>
                                        </form>
                                    @elseif($att->check_in && $att->check_out)
                                        <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="inline" onsubmit="return confirm('Undo punch-out for {{ $att->employee->full_name }} and restore active shift?');">
                                            @csrf
                                            <input type="hidden" name="employee_id" value="{{ $att->employee_id }}">
                                            <input type="hidden" name="attendance_id" value="{{ $att->id }}">
                                            <input type="hidden" name="action" value="undo_clock_out">
                                            <button type="submit" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 font-bold text-[11px] border border-amber-200 transition-colors cursor-pointer" title="Accidental punch out? Click to undo and restore shift in progress">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a5 5 0 015 5v2M3 10l6-6m-6 6l6 6"/></svg>
                                                <span>Undo Out</span>
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('admin.attendance.edit', $att) }}" class="p-1.5 text-slate-400 hover:text-brand-600 hover:bg-slate-100 rounded-lg transition-colors" title="Edit Attendance">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    </a>
                                    <form action="{{ route('admin.attendance.destroy', $att) }}" method="POST" onsubmit="return confirm('Delete this attendance entry?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Delete">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                No attendance records found for the selected criteria.
                            </td>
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

    <!-- QUICK CLOCK MODAL (Admin action on behalf of employee) -->
    <div id="quickClockModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900">Admin Live Clock In/Out</h3>
                <button type="button" onclick="document.getElementById('quickClockModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
            </div>
            <p class="text-xs text-slate-500 mb-6">Instantly record check-in or check-out for an employee. Automatically factors night shift cross-midnight rules.</p>

            <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Select Employee *</label>
                    <select name="employee_id" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}">
                                {{ $e->full_name }} ({{ $e->employee_id }} - {{ $e->shift->name ?? 'No Shift' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Action *</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-2 p-3 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-50">
                            <input type="radio" name="action" value="clock_in" checked class="text-brand-600 focus:ring-brand-500">
                            <span class="text-xs font-bold text-emerald-700">🟢 Clock In</span>
                        </label>
                        <label class="flex items-center gap-2 p-3 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-50">
                            <input type="radio" name="action" value="clock_out" class="text-brand-600 focus:ring-brand-500">
                            <span class="text-xs font-bold text-rose-700">🔴 Clock Out</span>
                        </label>
                    </div>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3">
                    <button type="button" onclick="document.getElementById('quickClockModal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-bold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-xl text-xs font-bold">Submit Timestamp</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
