<x-app-layout>
    <x-slot name="header">My Attendance History</x-slot>

    <!-- Top Action Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Personal Attendance Log</h2>
            <p class="text-xs text-slate-500">Review your past check-in, check-out, working hours, and status records</p>
        </div>
        <div class="flex items-center gap-4 text-xs font-mono">
            <span class="text-slate-600 font-bold">Total Work: <strong class="text-slate-900 font-sans">{{ number_format($stats['total_hours'], 1) }} hrs</strong></span>
        </div>
    </div>

    <!-- Stats Summary -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-emerald-200">
            <span class="text-[11px] font-bold uppercase text-emerald-800">Days Present</span>
            <p class="text-2xl font-black text-emerald-700 mt-1">{{ $stats['present'] }}</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-amber-200">
            <span class="text-[11px] font-bold uppercase text-amber-800">Days Late</span>
            <p class="text-2xl font-black text-amber-700 mt-1">{{ $stats['late'] }}</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-rose-200">
            <span class="text-[11px] font-bold uppercase text-rose-800">Absences</span>
            <p class="text-2xl font-black text-rose-700 mt-1">{{ $stats['absent'] }}</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">Total Work Hours</span>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['total_hours'], 1) }}h</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200 mb-6 shadow-sm">
        <form action="{{ route('employee.attendance.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Filter by Month</label>
                <input type="month" name="month" value="{{ request('month') }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Status</label>
                <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                    <option value="">All Statuses</option>
                    <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>🟢 Present</option>
                    <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>🟠 Late</option>
                    <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>🔴 Absent</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold transition-colors">Apply Filter</button>
                @if(request()->hasAny(['month', 'status']))
                    <a href="{{ route('employee.attendance.index') }}" class="py-2 px-3 bg-slate-100 text-slate-600 rounded-xl text-xs font-semibold">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Shift Date</th>
                        <th class="px-6 py-4 text-left align-middle">Shift Name</th>
                        <th class="px-6 py-4 text-left align-middle">Check-In</th>
                        <th class="px-6 py-4 text-left align-middle">Check-Out</th>
                        <th class="px-6 py-4 text-center align-middle">Hours Logged</th>
                        <th class="px-6 py-4 text-center align-middle">Overtime</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($attendances as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">{{ $att->attendance_date->format('M d, Y') }} ({{ $att->attendance_date->format('D') }})</td>
                            <td class="px-6 py-4 align-middle">
                                <span class="font-medium text-slate-800">{{ $att->shift->name ?? 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4 font-mono align-middle">
                                {{ $att->formatted_check_in ?? '—' }}
                                @if($att->late_minutes > 0)
                                    <span class="text-[10px] text-amber-600 block font-bold">+{{ $att->late_minutes }}m late</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-mono align-middle">
                                {{ $att->formatted_check_out ?? ($att->check_in ? 'In progress' : '—') }}
                            </td>
                            <td class="px-6 py-4 font-mono font-bold text-slate-800 text-center align-middle">{{ $att->formatted_duration }}</td>
                            <td class="px-6 py-4 font-mono font-bold text-purple-700 text-center align-middle">{{ $att->overtime_hours > 0 ? '+' . $att->overtime_hours . 'h' : '—' }}</td>
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badge['color'] }}">
                                    <span>{{ $badge['icon'] }}</span>
                                    <span>{{ $badge['label'] }}</span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">No attendance records found.</td>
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
