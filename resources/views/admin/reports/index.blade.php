<x-app-layout>
    <x-slot name="header">Reports & Analytics Export</x-slot>

    <!-- Header Actions -->
    <x-page-banner
        title="Audit & Attendance Reports"
        subtitle="Filter historical records, review late arrivals & absences, and export report files"
        icon="clipboard-list"
        badge="Reporting & Audits"
    >
        <x-slot:actions>
            <button onclick="window.print()" type="button" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer">
                <x-icon name="printer" class="w-3.5 h-3.5 text-white" />
                <span>Print / Save PDF</span>
            </button>
            <a href="{{ route('admin.reports.export', request()->query()) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-[#F4F6F8] text-[#C71D21] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                <x-icon name="download" class="w-3.5 h-3.5 text-[#C71D21]" />
                <span>Export CSV / Excel</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <!-- REPORT TYPE TABS -->
    <div class="flex flex-wrap items-center gap-2 mb-6 border-b border-[#DDE4E9] pb-3">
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
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all {{ $type === $k ? 'bg-[#C71D21] text-white shadow-sm' : 'bg-white text-slate-700 hover:text-slate-900 hover:bg-[#F4F6F8] border border-[#DDE4E9] shadow-2xs' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- FILTER BAR -->
    <div class="bg-white p-5 rounded-2xl border border-[#DDE4E9] mb-6 shadow-sm">
        <form action="{{ route('admin.reports.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
            <input type="hidden" name="type" value="{{ $type }}">

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider">Start Date</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider">End Date</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider">Employee</label>
                <select name="employee_id" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                    <option value="">All Employees</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" {{ $employeeId == $e->id ? 'selected' : '' }}>{{ $e->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider">Shift</label>
                <select name="shift_id" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                    <option value="">All Shifts</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}" {{ $shiftId == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-[#C71D21] hover:bg-[#9F1619] text-white rounded-xl text-xs font-bold shadow-xs transition-all cursor-pointer">Generate</button>
                <a href="{{ route('admin.reports.index', ['type' => $type]) }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold border border-[#DDE4E9] transition-colors">Reset</a>
            </div>
        </form>
    </div>

    <!-- REPORT TABLE VIEW -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-sm overflow-hidden mb-8">
        <div class="p-6 border-b border-[#DDE4E9] bg-white flex items-center justify-between">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">{{ $tabs[$type] ?? 'Report' }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">Date Range: <strong class="text-slate-800">{{ $startDate }}</strong> to <strong class="text-slate-800">{{ $endDate }}</strong> &bull; Total records: {{ $data->total() }}</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            @if($type === 'late')
                <!-- LATE REPORT -->
                <table class="w-full text-left text-sm font-medium text-[#16232B]">
                    <thead class="bg-[#F4F6F8] text-slate-600 font-extrabold uppercase tracking-wider border-b border-[#DDE4E9]">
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
                    <tbody class="divide-y divide-[#DDE4E9]">
                        @forelse($data as $r)
                            <tr class="hover:bg-red-50/20 transition-colors group">
                                <td class="px-6 py-4 font-black text-slate-900 align-middle">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">{{ $r->attendance_date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 align-middle text-slate-700">{{ $r->shift?->name ?? 'Standard Shift' }}</td>
                                <td class="px-6 py-4 font-mono text-slate-500 align-middle">{{ $r->shift ? \Carbon\Carbon::parse($r->shift->start_time)->format('h:i A') : '—' }}</td>
                                <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">{{ $r->formatted_check_in }}</td>
                                <td class="px-6 py-4 font-mono font-black text-amber-700 bg-amber-50 text-center align-middle">+{{ $r->late_minutes }} minutes</td>
                                <td class="px-6 py-4 text-slate-500 align-middle">{{ $r->notes ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-12 text-center text-slate-500">No late arrival records in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($type === 'absence')
                <!-- ABSENCE REPORT -->
                <table class="w-full text-left text-sm font-medium text-[#16232B]">
                    <thead class="bg-[#F4F6F8] text-slate-600 font-extrabold uppercase tracking-wider border-b border-[#DDE4E9]">
                        <tr>
                            <th class="px-6 py-4 text-left align-middle">Employee</th>
                            <th class="px-6 py-4 text-left align-middle">Date of Absence</th>
                            <th class="px-6 py-4 text-left align-middle">Assigned Shift</th>
                            <th class="px-6 py-4 text-center align-middle">Status</th>
                            <th class="px-6 py-4 text-left align-middle">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DDE4E9]">
                        @forelse($data as $r)
                            <tr class="hover:bg-red-50/20 transition-colors group">
                                <td class="px-6 py-4 font-black text-slate-900 align-middle">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="px-6 py-4 font-mono font-medium text-slate-900 align-middle">{{ $r->attendance_date->format('l, M d, Y') }}</td>
                                <td class="px-6 py-4 align-middle text-slate-700">{{ $r->shift?->name ?? 'Standard Shift' }}</td>
                                <td class="px-6 py-4 text-center align-middle"><span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-rose-50 text-rose-700 border border-rose-200">🔴 Absent</span></td>
                                <td class="px-6 py-4 text-slate-500 align-middle">{{ $r->notes ?? 'Unexcused' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500">No absence records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($type === 'overtime')
                <!-- OVERTIME REPORT -->
                <table class="w-full text-left text-sm font-medium text-[#16232B]">
                    <thead class="bg-[#F4F6F8] text-slate-600 font-extrabold uppercase tracking-wider border-b border-[#DDE4E9]">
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
                    <tbody class="divide-y divide-[#DDE4E9]">
                        @forelse($data as $r)
                            <tr class="hover:bg-red-50/20 transition-colors group">
                                <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">{{ $r->date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 font-black text-slate-900 align-middle">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="px-6 py-4 align-middle text-slate-700">{{ $r->shift?->name ?? 'Standard Shift' }}</td>
                                <td class="px-6 py-4 font-mono text-center text-slate-700 align-middle">{{ $r->regular_hours }} hrs</td>
                                <td class="px-6 py-4 font-mono font-black text-purple-700 text-center align-middle">+{{ $r->overtime_hours }} hrs</td>
                                <td class="px-6 py-4 text-slate-500 align-middle">{{ $r->reason }}</td>
                                <td class="px-6 py-4 text-center align-middle"><span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-purple-50 text-purple-700 border border-purple-200">{{ ucfirst($r->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-12 text-center text-slate-500">No overtime records logged.</td></tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($type === 'leave')
                <!-- LEAVE REPORT -->
                <table class="w-full text-left text-sm font-medium text-[#16232B]">
                    <thead class="bg-[#F4F6F8] text-slate-600 font-extrabold uppercase tracking-wider border-b border-[#DDE4E9]">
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
                    <tbody class="divide-y divide-[#DDE4E9]">
                        @forelse($data as $r)
                            <tr class="hover:bg-red-50/20 transition-colors group">
                                <td class="px-6 py-4 font-black text-slate-900 align-middle">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="px-6 py-4 font-bold text-slate-800 align-middle">{{ $r->leaveType?->name ?? 'Leave' }}</td>
                                <td class="px-6 py-4 font-mono text-slate-700 align-middle">{{ $r->start_date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 font-mono text-slate-700 align-middle">{{ $r->end_date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 font-black text-slate-900 text-center align-middle">{{ $r->days }} days</td>
                                <td class="px-6 py-4 text-slate-500 align-middle">{{ $r->reason }}</td>
                                <td class="px-6 py-4 text-center align-middle">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black {{ $r->status === 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        {{ ucfirst($r->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-12 text-center text-slate-500">No leave history found.</td></tr>
                        @endforelse
                    </tbody>
                </table>

            @else
                <!-- FULL ATTENDANCE REPORT -->
                <table class="w-full text-left text-sm font-medium text-[#16232B]">
                    <thead class="bg-[#F4F6F8] text-slate-600 font-extrabold uppercase tracking-wider border-b border-[#DDE4E9]">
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
                    <tbody class="divide-y divide-[#DDE4E9]">
                        @forelse($data as $r)
                            @php $badge = $r->status_badge; @endphp
                            <tr class="hover:bg-red-50/20 transition-colors group">
                                <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">{{ $r->attendance_date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 font-black text-slate-900 align-middle">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="px-6 py-4 align-middle text-slate-700">{{ $r->shift?->name ?? 'Standard Shift' }}</td>
                                <td class="px-6 py-4 font-mono text-slate-900 align-middle">{{ $r->formatted_check_in ?? '—' }}</td>
                                <td class="px-6 py-4 font-mono text-slate-900 align-middle">{{ $r->formatted_check_out ?? '—' }}</td>
                                <td class="px-6 py-4 font-mono text-center text-slate-900 align-middle">{{ $r->formatted_duration }}</td>
                                <td class="px-6 py-4 font-mono font-black text-purple-700 text-center align-middle">{{ $r->overtime_hours > 0 ? '+' . $r->overtime_hours . 'h' : '—' }}</td>
                                <td class="px-6 py-4 text-center align-middle">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs whitespace-nowrap shrink-0 {{ $badge['color'] }}" style="white-space: nowrap !important;">
                                        <span class="shrink-0">{{ $badge['icon'] }}</span>
                                        <span class="whitespace-nowrap" style="white-space: nowrap !important;">{!! str_replace(' ', '&nbsp;', $badge['label']) !!}</span>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-12 text-center text-slate-500">No attendance records in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        @if($data->hasPages())
            <div class="p-4 border-t border-[#DDE4E9] bg-[#F4F6F8]">
                {{ $data->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
