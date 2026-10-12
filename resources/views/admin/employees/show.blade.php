<x-app-layout>
    <x-slot name="header">Employee Profile</x-slot>

    <!-- Header Actions -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <a href="{{ route('admin.employees.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 flex items-center gap-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back to Employee Roster
        </a>
        <div class="flex items-center gap-2">
            @if($employee->profile_photo && file_exists(public_path('uploads/'.$employee->profile_photo)))
                <form action="{{ route('admin.employees.removePhoto', $employee) }}" method="POST" onsubmit="return confirm('Remove profile photo and revert to initials avatar?');">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold transition-all cursor-pointer" title="Remove profile photo">
                        <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        Remove Photo
                    </button>
                </form>
            @endif
            <a href="{{ route('admin.reports.analytics', ['employee_id' => $employee->id]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-red-50 hover:bg-[#E4262A] text-[#E4262A] hover:text-white text-xs font-bold transition-all shadow-2xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                Attendance Analytics
            </a>
            <a href="{{ route('admin.employees.edit', $employee) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                Edit Profile
            </a>
            <form action="{{ route('admin.employees.destroy', $employee) }}" method="POST" onsubmit="return confirm('Delete this employee and their records?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold transition-all">
                    Delete Employee
                </button>
            </form>
        </div>
    </div>

    <!-- Main Profile Hero Card -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 mb-8 shadow-sm">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="flex items-center gap-5">
                <img src="{{ $employee->avatar_url }}" alt="{{ $employee->full_name }}" class="w-20 h-20 rounded-2xl object-cover ring-4 ring-slate-100 shadow-md">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-2xl font-black text-slate-900 tracking-tight">{{ $employee->full_name }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $employee->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                            {{ ucfirst($employee->status) }}
                        </span>
                    </div>
                    <p class="text-sm font-semibold text-brand-600 mt-0.5">{{ $employee->job_position }}</p>
                    <div class="flex flex-wrap items-center gap-4 text-xs text-slate-500 mt-2 font-mono">
                        <span>ID: <strong class="text-slate-700">{{ $employee->employee_id }}</strong></span>
                        <span>&bull;</span>
                        <span>Joined: <strong class="text-slate-700">{{ $employee->joining_date->format('M d, Y') }}</strong></span>
                    </div>
                </div>
            </div>

            <!-- Quick Shift Badge -->
            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 min-w-[240px]">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Current Assigned Shift</p>
                @if($employee->shift)
                    <div class="flex items-center gap-2">
                        <span class="text-lg">{{ $employee->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                        <span class="text-sm font-bold text-slate-900">{{ $employee->shift->name }}</span>
                    </div>
                    <p class="text-xs font-mono text-slate-600 mt-1">
                        {{ $employee->shift->formatted_start_time }} &rarr; {{ $employee->shift->formatted_end_time }}
                    </p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Grace period: {{ $employee->shift->grace_period }} mins &bull; Break: {{ $employee->shift->break_duration }} mins</p>
                @else
                    <p class="text-xs text-slate-400 italic">No shift assigned</p>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-6 pt-6 border-t border-slate-100 text-xs">
            <div>
                <span class="text-slate-400 block font-semibold">Email:</span>
                <span class="font-medium text-slate-800">{{ $employee->email }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold">Phone:</span>
                <span class="font-medium text-slate-800">{{ $employee->phone ?? 'Not provided' }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold">Address:</span>
                <span class="font-medium text-slate-800">{{ $employee->address ?? 'Not provided' }}</span>
            </div>
        </div>
    </div>

    <!-- LEAVE BALANCE OVERVIEW -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">Total Leave Quota</span>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ $employee->total_leave_quota }} Days</p>
            <span class="text-[11px] text-slate-400">Annual + Sick + Casual</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">Used Leave</span>
            <p class="text-2xl font-black text-amber-600 mt-1">{{ $employee->used_leave_days }} Days</p>
            <span class="text-[11px] text-slate-400">Approved this year</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">Remaining Leave</span>
            <p class="text-2xl font-black text-emerald-600 mt-1">{{ $employee->remaining_leave_days }} Days</p>
            <span class="text-[11px] text-slate-400">Available to take</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">Quotas Breakdown</span>
            <p class="text-xs font-mono text-slate-700 mt-2">
                A: {{ $employee->annual_leave_quota }} | S: {{ $employee->sick_leave_quota }} | C: {{ $employee->casual_leave_quota }}
            </p>
        </div>
    </div>

    <!-- RECENT ATTENDANCE HISTORY -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="p-6 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Recent Attendance History</h3>
            <a href="{{ route('admin.attendance.index', ['employee_id' => $employee->id]) }}" class="text-xs font-semibold text-brand-600 hover:text-brand-800">View All Attendance &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3.5 text-left align-middle">Date</th>
                        <th class="px-6 py-3.5 text-left align-middle">Shift</th>
                        <th class="px-6 py-3.5 text-left align-middle">Check-In</th>
                        <th class="px-6 py-3.5 text-left align-middle">Check-Out</th>
                        <th class="px-6 py-3.5 text-center align-middle">Work Hours</th>
                        <th class="px-6 py-3.5 text-center align-middle">Overtime</th>
                        <th class="px-6 py-3.5 text-center align-middle">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentAttendances as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-3.5 font-mono font-medium text-slate-900 align-middle">{{ $att->attendance_date->format('M d, Y') }}</td>
                            <td class="px-6 py-3.5 align-middle">{{ $att->shift->name ?? 'N/A' }}</td>
                            <td class="px-6 py-3.5 font-mono align-middle">
                                {{ $att->formatted_check_in ?? '—' }}
                                @if($att->late_minutes > 0)
                                    <span class="text-[10px] text-amber-600 block">+{{ $att->late_minutes }}m late</span>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 font-mono align-middle">{{ $att->formatted_check_out ?? ($att->check_in ? 'In progress' : '—') }}</td>
                            <td class="px-6 py-3.5 font-mono text-center align-middle">{{ $att->formatted_duration }}</td>
                            <td class="px-6 py-3.5 font-mono text-center align-middle">{{ $att->overtime_hours > 0 ? '+' . $att->overtime_hours . 'h' : '—' }}</td>
                            <td class="px-6 py-3.5 text-center align-middle">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badge['color'] }}">
                                    <span>{{ $badge['icon'] }}</span>
                                    <span>{{ $badge['label'] }}</span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-slate-400">No recent attendance records.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- SHIFT ROTATION HISTORY -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4">Shift Assignment History & Rotation Timeline</h3>
        <div class="space-y-3">
            @forelse($employee->shiftHistory as $sh)
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="text-xl">{{ $sh->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                        <div>
                            <p class="text-xs font-bold text-slate-900">{{ $sh->shift->name }}</p>
                            <p class="text-[11px] text-slate-500 font-mono">{{ $sh->shift->formatted_start_time }} to {{ $sh->shift->formatted_end_time }}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-xs font-mono font-semibold text-slate-700">
                            {{ $sh->start_date->format('M d, Y') }} &rarr; {{ $sh->end_date ? $sh->end_date->format('M d, Y') : 'Present' }}
                        </span>
                        @if($sh->is_active)
                            <span class="block text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Currently Active</span>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 italic">No previous shift rotation history.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
