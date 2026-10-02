<x-app-layout>
    <x-slot name="header">Reports & Analytics Export</x-slot>

    <!-- Header Actions -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Audit & Attendance Reports</h2>
            <p class="text-xs text-slate-500">Filter historical records, review late arrivals & absences, and export report files</p>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Print / Save PDF
            </button>
            <a href="{{ route('admin.reports.export', request()->query()) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-md shadow-emerald-500/20 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export CSV / Excel
            </a>
        </div>
    </div>

    <!-- REPORT TYPE TABS -->
    <div class="flex flex-wrap items-center gap-2 mb-6 border-b border-slate-200 pb-3">
        @php
            $tabs = [
                'attendance' => '📊 Full Attendance Report',
                'late' => '🟠 Late Arrival Report',
                'absence' => '🔴 Absence Report',
                'overtime' => '🟣 Overtime Report',
                'leave' => '🔵 Leave History Report',
            ];
        @endphp
        @foreach($tabs as $k => $label)
            <a href="{{ route('admin.reports.index', array_merge(request()->query(), ['type' => $k])) }}" 
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all {{ $type === $k ? 'bg-slate-900 text-white shadow-md' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- FILTER BAR -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200 mb-6 shadow-sm">
        <form action="{{ route('admin.reports.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
            <input type="hidden" name="type" value="{{ $type }}">

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Start Date</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">End Date</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Employee</label>
                <select name="employee_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                    <option value="">All Employees</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" {{ $employeeId == $e->id ? 'selected' : '' }}>{{ $e->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Shift</label>
                <select name="shift_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                    <option value="">All Shifts</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}" {{ $shiftId == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-brand-600 hover:bg-brand-500 text-white rounded-xl text-xs font-bold transition-colors">Generate</button>
                <a href="{{ route('admin.reports.index', ['type' => $type]) }}" class="py-2 px-3 bg-slate-100 text-slate-600 rounded-xl text-xs font-semibold">Reset</a>
            </div>
        </form>
    </div>

    <!-- REPORT TABLE VIEW -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="p-6 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ $tabs[$type] ?? 'Report' }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">Date Range: <strong class="text-slate-800">{{ $startDate }}</strong> to <strong class="text-slate-800">{{ $endDate }}</strong> &bull; Total records: {{ $data->total() }}</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            @if($type === 'late')
                <!-- LATE REPORT -->
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 text-left align-middle">Employee</th>
                            <th class="px-6 py-4 text-left align-middle">Date</th>
                            <th class="px-6 py-4 text-left align-middle">Shift</th>
                            <th class="px-6 py-4 text-left align-middle">Expected Start</th>
                            <th class="px-6 py-4 text-left align-middle">Actual Check-In</th>
                            <th class="px-6 py-4 text-center align-middle">Late Penalty</th>
                            <th class="px-6 py-4 text-left align-middle">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $r)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4 font-bold text-slate-900 align-middle">{{ $r->employee->full_name }} ({{ $r->employee->employee_id }})</td>
                                <td class="px-6 py-4 font-mono font-medium align-middle">{{ $r->attendance_date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 align-middle">{{ $r->shift->name }}</td>
                                <td class="px-6 py-4 font-mono text-slate-600 align-middle">{{ \Carbon\Carbon::parse($r->shift->start_time)->format('h:i A') }}</td>
                                <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">{{ $r->formatted_check_in }}</td>
                                <td class="px-6 py-4 font-mono font-bold text-amber-600 text-center align-middle">+{{ $r->late_minutes }} minutes</td>
                                <td class="px-6 py-4 text-slate-500 align-middle">{{ $r->notes ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-12 text-center text-slate-400">No late arrival records in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($type === 'absence')
                <!-- ABSENCE REPORT -->
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 text-left align-middle">Employee</th>
                            <th class="px-6 py-4 text-left align-middle">Date of Absence</th>
                            <th class="px-6 py-4 text-left align-middle">Assigned Shift</th>
                            <th class="px-6 py-4 text-center align-middle">Status</th>
                            <th class="px-6 py-4 text-left align-middle">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $r)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4 font-bold text-slate-900 align-middle">{{ $r->employee->full_name }} ({{ $r->employee->employee_id }})</td>
                                <td class="px-6 py-4 font-mono font-medium text-slate-800 align-middle">{{ $r->attendance_date->format('l, M d, Y') }}</td>
                                <td class="px-6 py-4 align-middle">{{ $r->shift->name }}</td>
                                <td class="px-6 py-4 text-center align-middle"><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">🔴 Absent</span></td>
                                <td class="px-6 py-4 text-slate-500 align-middle">{{ $r->notes ?? 'Unexcused' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-400">No absence records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($type === 'overtime')
                <!-- OVERTIME REPORT -->
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 text-left align-middle">Date</th>
                            <th class="px-6 py-4 text-left align-middle">Employee</th>
                            <th class="px-6 py-4 text-left align-middle">Shift</th>
                            <th class="px-6 py-4 text-center align-middle">Regular Hours</th>
                            <th class="px-6 py-4 text-center align-middle">Overtime Hours</th>
                            <th class="px-6 py-4 text-left align-middle">Reason</th>
                            <th class="px-6 py-4 text-center align-middle">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $r)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4 font-mono font-medium text-slate-900 align-middle">{{ $r->date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 font-bold text-slate-900 align-middle">{{ $r->employee->full_name }} ({{ $r->employee->employee_id }})</td>
                                <td class="px-6 py-4 align-middle">{{ $r->shift->name }}</td>
                                <td class="px-6 py-4 font-mono text-center align-middle">{{ $r->regular_hours }} hrs</td>
                                <td class="px-6 py-4 font-mono font-bold text-purple-700 text-center align-middle">+{{ $r->overtime_hours }} hrs</td>
                                <td class="px-6 py-4 text-slate-600 align-middle">{{ $r->reason }}</td>
                                <td class="px-6 py-4 text-center align-middle"><span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-purple-100 text-purple-800">{{ ucfirst($r->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-12 text-center text-slate-400">No overtime records logged.</td></tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($type === 'leave')
                <!-- LEAVE REPORT -->
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 text-left align-middle">Employee</th>
                            <th class="px-6 py-4 text-left align-middle">Leave Type</th>
                            <th class="px-6 py-4 text-left align-middle">Start Date</th>
                            <th class="px-6 py-4 text-left align-middle">End Date</th>
                            <th class="px-6 py-4 text-center align-middle">Duration</th>
                            <th class="px-6 py-4 text-left align-middle">Reason</th>
                            <th class="px-6 py-4 text-center align-middle">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $r)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4 font-bold text-slate-900 align-middle">{{ $r->employee->full_name }}</td>
                                <td class="px-6 py-4 font-semibold text-slate-800 align-middle">{{ $r->leaveType->name }}</td>
                                <td class="px-6 py-4 font-mono align-middle">{{ $r->start_date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 font-mono align-middle">{{ $r->end_date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 font-bold text-slate-900 text-center align-middle">{{ $r->days }} days</td>
                                <td class="px-6 py-4 text-slate-600 align-middle">{{ $r->reason }}</td>
                                <td class="px-6 py-4 text-center align-middle">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $r->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ ucfirst($r->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-12 text-center text-slate-400">No leave history found.</td></tr>
                        @endforelse
                    </tbody>
                </table>

            @else
                <!-- FULL ATTENDANCE REPORT -->
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 text-left align-middle">Date</th>
                            <th class="px-6 py-4 text-left align-middle">Employee</th>
                            <th class="px-6 py-4 text-left align-middle">Shift</th>
                            <th class="px-6 py-4 text-left align-middle">Check-In</th>
                            <th class="px-6 py-4 text-left align-middle">Check-Out</th>
                            <th class="px-6 py-4 text-center align-middle">Working Hours</th>
                            <th class="px-6 py-4 text-center align-middle">Overtime</th>
                            <th class="px-6 py-4 text-center align-middle">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $r)
                            @php $badge = $r->status_badge; @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">{{ $r->attendance_date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 font-bold text-slate-900 align-middle">{{ $r->employee->full_name }} ({{ $r->employee->employee_id }})</td>
                                <td class="px-6 py-4 align-middle">{{ $r->shift->name }}</td>
                                <td class="px-6 py-4 font-mono align-middle">{{ $r->formatted_check_in ?? '—' }}</td>
                                <td class="px-6 py-4 font-mono align-middle">{{ $r->formatted_check_out ?? '—' }}</td>
                                <td class="px-6 py-4 font-mono text-center align-middle">{{ $r->formatted_duration }}</td>
                                <td class="px-6 py-4 font-mono font-bold text-purple-700 text-center align-middle">{{ $r->overtime_hours > 0 ? '+' . $r->overtime_hours . 'h' : '—' }}</td>
                                <td class="px-6 py-4 text-center align-middle">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $badge['color'] }}">
                                        <span>{{ $badge['icon'] }}</span>
                                        <span>{{ $badge['label'] }}</span>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-12 text-center text-slate-400">No attendance records in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        @if($data->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $data->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
