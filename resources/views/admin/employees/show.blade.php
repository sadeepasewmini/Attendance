<x-app-layout>
    <x-slot name="header">Employee Profile</x-slot>

    <!-- Header Actions -->
    <x-page-banner
        title="{{ $employee->full_name }}"
        subtitle="{{ $employee->job_position }} • {{ $employee->department ?? 'General' }} • ID: {{ $employee->employee_id }}"
        icon="user"
        badge="Employee Profile"
        class="mb-6"
    >
        <x-slot:actions>
            <a href="{{ route('admin.employees.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                <span>&larr; Back to Roster</span>
            </a>
            <a href="{{ route('admin.reports.analytics', ['employee_id' => $employee->id]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all">
                <x-icon name="chart-no-axes-combined" class="w-3.5 h-3.5 text-white" />
                <span>Analytics</span>
            </a>
            <a href="{{ route('admin.employees.edit', $employee) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all border border-white/80 cursor-pointer">
                <x-icon name="pencil" class="w-3.5 h-3.5 text-[#E4262A]" />
                <span>Edit Profile</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <!-- Main Profile Hero Card -->
    <div class="bg-white rounded-3xl border border-slate-200 p-4 sm:p-6 md:p-8 mb-8 shadow-sm">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-5 sm:gap-6">
            <div class="flex items-start sm:items-center gap-4 sm:gap-5 min-w-0">
                <img src="{{ $employee->avatar_url }}" alt="{{ $employee->full_name }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-4 ring-slate-100 shadow-md shrink-0">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">{{ $employee->full_name }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {{ $employee->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                            {{ ucfirst($employee->status) }}
                        </span>
                    </div>
                    <p class="text-sm font-semibold text-[#E4262A] mt-0.5">{{ $employee->job_position }}</p>
                    <div class="flex flex-wrap items-center gap-2 sm:gap-4 text-xs text-slate-500 mt-2 font-mono">
                        <span>ID: <strong class="text-slate-700">{{ $employee->employee_id }}</strong></span>
                        <span>&bull;</span>
                        <span>Joined: <strong class="text-slate-700">{{ $employee->joining_date->format('M d, Y') }}</strong></span>
                    </div>
                </div>
            </div>

            <!-- Quick Shift Badge -->
            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 w-full md:w-auto md:min-w-[240px]">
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
                <span class="font-medium text-slate-800 break-all sm:break-normal">{{ $employee->email }}</span>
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
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-8">
        <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">Total Leave Quota</span>
            <p class="text-xl sm:text-2xl font-black text-slate-900 mt-1">{{ $employee->total_leave_quota }} Days</p>
            <span class="text-[10px] sm:text-[11px] text-slate-400">Annual + Sick + Casual</span>
        </div>
        <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">Used Leave</span>
            <p class="text-xl sm:text-2xl font-black text-amber-600 mt-1">{{ $employee->used_leave_days }} Days</p>
            <span class="text-[10px] sm:text-[11px] text-slate-400">Approved this year</span>
        </div>
        <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">Remaining Leave</span>
            <p class="text-xl sm:text-2xl font-black text-emerald-600 mt-1">{{ $employee->remaining_leave_days }} Days</p>
            <span class="text-[10px] sm:text-[11px] text-slate-400">Available to take</span>
        </div>
        <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">Quotas Breakdown</span>
            <p class="text-xs font-mono text-slate-700 mt-2">
                A: {{ $employee->annual_leave_quota }} | S: {{ $employee->sick_leave_quota }} | C: {{ $employee->casual_leave_quota }}
            </p>
        </div>
    </div>

    <!-- RECENT ATTENDANCE HISTORY -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Recent Attendance History</h3>
            <a href="{{ route('admin.attendance.index', ['employee_id' => $employee->id]) }}" class="text-xs font-semibold text-[#E4262A] hover:underline">View All Attendance &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-4 sm:px-6 py-3.5 text-left align-middle whitespace-nowrap">Date</th>
                        <th class="px-4 sm:px-6 py-3.5 text-left align-middle whitespace-nowrap">Shift</th>
                        <th class="px-4 sm:px-6 py-3.5 text-left align-middle whitespace-nowrap">Check-In</th>
                        <th class="px-4 sm:px-6 py-3.5 text-left align-middle whitespace-nowrap">Check-Out</th>
                        <th class="px-4 sm:px-6 py-3.5 text-center align-middle whitespace-nowrap">Work Hours</th>
                        <th class="px-4 sm:px-6 py-3.5 text-center align-middle whitespace-nowrap">Overtime</th>
                        <th class="px-4 sm:px-6 py-3.5 text-center align-middle whitespace-nowrap">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentAttendances as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 sm:px-6 py-3.5 font-mono font-medium text-slate-900 align-middle">{{ $att->attendance_date->format('M d, Y') }}</td>
                            <td class="px-4 sm:px-6 py-3.5 align-middle">{{ $att->shift->name ?? 'N/A' }}</td>
                            <td class="px-4 sm:px-6 py-3.5 font-mono align-middle">
                                {{ $att->formatted_check_in ?? '—' }}
                                @if($att->late_minutes > 0)
                                    <span class="text-[10px] text-amber-600 block">+{{ $att->late_minutes }}m late</span>
                                @endif
                            </td>
                            <td class="px-4 sm:px-6 py-3.5 font-mono align-middle">{{ $att->formatted_check_out ?? ($att->check_in ? 'In progress' : '—') }}</td>
                            <td class="px-4 sm:px-6 py-3.5 font-mono text-center align-middle">{{ $att->formatted_duration }}</td>
                            <td class="px-4 sm:px-6 py-3.5 font-mono text-center align-middle">{{ $att->overtime_hours > 0 ? '+' . $att->overtime_hours . 'h' : '—' }}</td>
                            <td class="px-4 sm:px-6 py-3.5 text-center align-middle">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap shrink-0 {{ $badge['color'] }}">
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
    <div class="bg-white rounded-3xl border border-slate-200 p-4 sm:p-6 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4">Shift Assignment History & Rotation Timeline</h3>
        <div class="space-y-3">
            @forelse($employee->shiftHistory as $sh)
                <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-50 border border-slate-100 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 sm:gap-4">
                    <div class="flex items-center gap-3">
                        <span class="text-xl">{{ $sh->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                        <div>
                            <p class="text-xs font-bold text-slate-900">{{ $sh->shift->name }}</p>
                            <p class="text-[11px] text-slate-500 font-mono">{{ $sh->shift->formatted_start_time }} to {{ $sh->shift->formatted_end_time }}</p>
                        </div>
                    </div>
                    <div class="text-left sm:text-right">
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
