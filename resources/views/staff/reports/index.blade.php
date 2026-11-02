<x-app-layout>
    <x-slot name="header">Staff &bull; Reports Monitoring</x-slot>

    <!-- Top Action Header -->
    <x-page-banner
        title="System Reports (Read-Only)"
        subtitle="Inspect attendance audits, late arrivals, absences, and overtime logs"
        icon="clipboard-list"
        badge="Reporting & Audits"
    >
        <x-slot:actions>
            <button onclick="window.print()" type="button" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                <x-icon name="printer" class="w-3.5 h-3.5 text-[#E4262A]" />
                <span>Print Report</span>
            </button>
        </x-slot:actions>
    </x-page-banner>

    <!-- TABS -->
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
            <a href="{{ route('staff.reports.index', array_merge(request()->query(), ['type' => $k])) }}" 
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all {{ $type === $k ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20' : 'bg-white text-slate-600 hover:bg-red-50 hover:text-[#E4262A] border border-slate-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200 mb-6 shadow-sm">
        <form action="{{ route('staff.reports.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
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

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-[#E4262A] hover:bg-[#c91f23] text-white rounded-xl text-xs font-bold shadow-sm shadow-[#E4262A]/20 transition-all">Generate</button>
                <a href="{{ route('staff.reports.index', ['type' => $type]) }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition-all">Reset</a>
            </div>
        </form>
    </div>

    <!-- REPORT TABLE -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="p-6 border-b border-slate-200">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ $tabs[$type] ?? 'Report' }} (View Only)</h3>
            <p class="text-xs text-slate-500 mt-0.5">Showing records from {{ $startDate }} to {{ $endDate }} &bull; Total: {{ $data->total() }}</p>
        </div>

        <div class="overflow-x-auto">
            @if($type === 'late')
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4">Employee</th>
                            <th class="px-6 py-4">Date</th>
                            <th class="px-6 py-4">Shift</th>
                            <th class="px-6 py-4">Actual Check-In</th>
                            <th class="px-6 py-4">Late Penalty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $r)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4 font-bold text-slate-900">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="px-6 py-4 font-mono">{{ $r->attendance_date->format('M d, Y') }}</td>
                                <td class="px-6 py-4">{{ $r->shift?->name ?? 'Standard Shift' }}</td>
                                <td class="px-6 py-4 font-mono font-bold">{{ $r->formatted_check_in }}</td>
                                <td class="px-6 py-4 font-mono font-bold text-amber-600">+{{ $r->late_minutes }} minutes</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-400">No late records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($type === 'absence')
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4">Employee</th>
                            <th class="px-6 py-4">Date</th>
                            <th class="px-6 py-4">Shift</th>
                            <th class="px-6 py-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $r)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4 font-bold text-slate-900">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="px-6 py-4 font-mono">{{ $r->attendance_date->format('M d, Y') }}</td>
                                <td class="px-6 py-4">{{ $r->shift?->name ?? 'Standard Shift' }}</td>
                                <td class="px-6 py-4"><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">🔴 Absent</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-12 text-center text-slate-400">No absence records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($type === 'overtime')
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4">Date</th>
                            <th class="px-6 py-4">Employee</th>
                            <th class="px-6 py-4">Shift</th>
                            <th class="px-6 py-4">Overtime Hours</th>
                            <th class="px-6 py-4">Reason</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $r)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4 font-mono">{{ $r->date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 font-bold text-slate-900">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="px-6 py-4">{{ $r->shift?->name ?? 'Standard Shift' }}</td>
                                <td class="px-6 py-4 font-mono font-bold text-purple-700">+{{ $r->overtime_hours }} hrs</td>
                                <td class="px-6 py-4 text-slate-600">{{ $r->reason }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-400">No overtime records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($type === 'leave')
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4">Employee</th>
                            <th class="px-6 py-4">Leave Type</th>
                            <th class="px-6 py-4">Dates</th>
                            <th class="px-6 py-4">Days</th>
                            <th class="px-6 py-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $r)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4 font-bold text-slate-900">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="px-6 py-4 font-semibold text-slate-800">{{ $r->leaveType?->name ?? 'Leave' }}</td>
                                <td class="px-6 py-4 font-mono">{{ $r->start_date->format('M d') }} - {{ $r->end_date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 font-bold text-slate-900">{{ $r->days }} days</td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $r->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ ucfirst($r->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-400">No leave records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4">Date</th>
                            <th class="px-6 py-4">Employee</th>
                            <th class="px-6 py-4">Shift</th>
                            <th class="px-6 py-4">Check-In</th>
                            <th class="px-6 py-4">Check-Out</th>
                            <th class="px-6 py-4">Duration</th>
                            <th class="px-6 py-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $r)
                            @php $badge = $r->status_badge; @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4 font-mono font-bold">{{ $r->attendance_date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 font-bold text-slate-900">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="px-6 py-4">{{ $r->shift?->name ?? 'Standard Shift' }}</td>
                                <td class="px-6 py-4 font-mono">{{ $r->formatted_check_in ?? '—' }}</td>
                                <td class="px-6 py-4 font-mono">{{ $r->formatted_check_out ?? '—' }}</td>
                                <td class="px-6 py-4 font-mono">{{ $r->formatted_duration }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap shrink-0 {{ $badge['color'] }}" style="white-space: nowrap !important;">
                                        <span class="shrink-0">{{ $badge['icon'] }}</span>
                                        <span class="whitespace-nowrap" style="white-space: nowrap !important;">{!! str_replace(' ', '&nbsp;', $badge['label']) !!}</span>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-12 text-center text-slate-400">No attendance records in this period.</td></tr>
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
