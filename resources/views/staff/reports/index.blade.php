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
            <button onclick="window.print()" type="button" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer min-h-[42px]">
                <x-icon name="printer" class="w-3.5 h-3.5 text-[#E4262A]" />
                <span>Print Report</span>
            </button>
        </x-slot:actions>
    </x-page-banner>

    <!-- TABS (Smooth Horizontal Scrollable on Mobile) -->
    <div class="flex items-center gap-2 mb-6 border-b border-slate-200 pb-3 overflow-x-auto scrollbar-none -mx-4 px-4 sm:mx-0 sm:px-0">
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
               class="whitespace-nowrap shrink-0 px-3.5 py-2 rounded-xl text-xs font-bold transition-all min-h-[38px] inline-flex items-center justify-center {{ $type === $k ? 'bg-[#E4262A] text-white shadow-md shadow-[#E4262A]/20' : 'bg-white text-slate-600 hover:bg-red-50 hover:text-[#E4262A] border border-slate-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/90 mb-6 shadow-sm">
        <form action="{{ route('staff.reports.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <input type="hidden" name="type" value="{{ $type }}">

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Start Date</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono min-h-[42px] focus:ring-2 focus:ring-[#E4262A] focus:bg-white transition-all">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">End Date</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono min-h-[42px] focus:ring-2 focus:ring-[#E4262A] focus:bg-white transition-all">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Employee</label>
                <select name="employee_id" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs min-h-[42px] focus:ring-2 focus:ring-[#E4262A] focus:bg-white transition-all">
                    <option value="">All Employees</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" {{ $employeeId == $e->id ? 'selected' : '' }}>{{ $e->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2.5 px-4 bg-[#E4262A] hover:bg-[#c91f23] text-white rounded-xl text-xs font-black shadow-sm shadow-[#E4262A]/20 transition-all min-h-[42px] flex items-center justify-center cursor-pointer">Generate</button>
                <a href="{{ route('staff.reports.index', ['type' => $type]) }}" class="py-2.5 px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition-all min-h-[42px] flex items-center justify-center">Reset</a>
            </div>
        </form>
    </div>

    <!-- REPORT PANEL (Cards vs Table Switcher) -->
    <div x-data="{ viewMode: 'cards' }" class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden mb-8">
        
        <!-- Header with View Toggle -->
        <div class="p-4 sm:p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A] shrink-0"></span>
                    <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-900 font-display truncate">
                        {{ $tabs[$type] ?? 'Report' }} (View Only)
                    </h3>
                </div>
                <p class="text-xs text-slate-500 mt-1 truncate">
                    Showing records from {{ $startDate }} to {{ $endDate }} &bull; Total: {{ $data->total() }}
                </p>
            </div>

            <!-- View Switcher -->
            <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl self-start sm:self-auto shrink-0 border border-slate-200/70">
                <button @click="viewMode = 'cards'" 
                        type="button" 
                        :class="viewMode === 'cards' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-2.5 sm:px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                    <x-icon name="layout-grid" class="w-3.5 h-3.5 shrink-0" />
                    <span>Cards</span>
                </button>
                <button @click="viewMode = 'table'" 
                        type="button" 
                        :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-2.5 sm:px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                    <x-icon name="table" class="w-3.5 h-3.5 shrink-0" />
                    <span>Table</span>
                </button>
            </div>
        </div>

        <!-- 1. RESPONSIVE CARDS VIEW -->
        <div x-show="viewMode === 'cards'" class="p-3.5 sm:p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                @forelse($data as $r)
                    <div class="bg-white p-4 sm:p-5 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-3 min-w-0">
                        
                        <!-- Top Info: Employee & Shift -->
                        <div class="flex items-start justify-between gap-2 min-w-0">
                            <div class="min-w-0 flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 font-black text-xs flex items-center justify-center shrink-0 border border-slate-200">
                                    {{ strtoupper(substr($r->employee?->full_name ?? 'U', 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <h4 class="text-xs sm:text-sm font-black text-slate-900 truncate">
                                        {{ $r->employee?->full_name ?? 'Former Employee' }}
                                    </h4>
                                    <p class="text-[11px] text-slate-500 font-mono truncate">
                                        {{ $r->employee?->employee_id ?? 'N/A' }} &bull; {{ $r->shift?->name ?? 'Standard Shift' }}
                                    </p>
                                </div>
                            </div>

                            @if($type === 'late')
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200 shrink-0">
                                    +{{ $r->late_minutes }}m
                                </span>
                            @elseif($type === 'absence')
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200 shrink-0">
                                    🔴 Absent
                                </span>
                            @elseif($type === 'overtime')
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-800 border border-purple-200 shrink-0">
                                    +{{ $r->overtime_hours }} hrs
                                </span>
                            @elseif($type === 'leave')
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $r->status === 'approved' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }} shrink-0">
                                    {{ ucfirst($r->status) }}
                                </span>
                            @else
                                @php $badge = $r->status_badge; @endphp
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border whitespace-nowrap shrink-0 {{ $badge['color'] }}">
                                    <span>{{ $badge['icon'] }}</span>
                                    <span>{{ $badge['label'] }}</span>
                                </span>
                            @endif
                        </div>

                        <!-- Content Details -->
                        <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50/80 p-3 rounded-xl border border-slate-100">
                            @if($type === 'late')
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Date</span>
                                    <span class="font-mono font-bold text-slate-800">{{ $r->attendance_date->format('M d, Y') }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Actual Check-In</span>
                                    <span class="font-mono font-bold text-amber-700">{{ $r->formatted_check_in }}</span>
                                </div>
                            @elseif($type === 'absence')
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Date</span>
                                    <span class="font-mono font-bold text-slate-800">{{ $r->attendance_date->format('M d, Y') }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Status</span>
                                    <span class="font-bold text-rose-600">Unexcused Absence</span>
                                </div>
                            @elseif($type === 'overtime')
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Date</span>
                                    <span class="font-mono font-bold text-slate-800">{{ $r->date->format('M d, Y') }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Duration</span>
                                    <span class="font-mono font-bold text-purple-700">{{ $r->overtime_hours }} Hours</span>
                                </div>
                                @if($r->reason)
                                    <div class="col-span-2 pt-1 border-t border-slate-200/60 mt-1">
                                        <span class="block text-[10px] font-bold uppercase text-slate-400">Reason</span>
                                        <span class="text-slate-600 text-[11px]">{{ $r->reason }}</span>
                                    </div>
                                @endif
                            @elseif($type === 'leave')
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Leave Type</span>
                                    <span class="font-bold text-slate-800">{{ $r->leaveType?->name ?? 'Leave' }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Duration</span>
                                    <span class="font-mono font-bold text-indigo-700">{{ $r->days }} Days</span>
                                </div>
                                <div class="col-span-2 pt-1 border-t border-slate-200/60 mt-1">
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Dates</span>
                                    <span class="font-mono text-slate-700 text-xs">{{ $r->start_date->format('M d') }} - {{ $r->end_date->format('M d, Y') }}</span>
                                </div>
                            @else
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Date</span>
                                    <span class="font-mono font-bold text-slate-800">{{ $r->attendance_date->format('M d, Y') }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Duration</span>
                                    <span class="font-mono font-bold text-slate-800">{{ $r->formatted_duration }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Check In</span>
                                    <span class="font-mono text-slate-700">{{ $r->formatted_check_in ?? '—' }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Check Out</span>
                                    <span class="font-mono text-slate-700">{{ $r->formatted_check_out ?? '—' }}</span>
                                </div>
                            @endif
                        </div>

                    </div>
                @empty
                    <div class="col-span-full py-12 text-center text-slate-400">
                        <x-icon name="document" class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                        <p class="text-xs font-bold text-slate-500">No report records found for this period.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- 2. DESKTOP / TABLE VIEW (Contained Horizontal Scroll) -->
        <div x-show="viewMode === 'table'" class="overflow-x-auto pb-2 scrollbar-thin">
            <div class="md:hidden px-4 py-2 bg-slate-50 text-[11px] text-slate-400 font-medium border-b border-slate-200">
                👉 Swipe horizontally to view full report columns
            </div>
            @if($type === 'late')
                <table class="w-full text-left text-xs min-w-[700px]">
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
                <table class="w-full text-left text-xs min-w-[650px]">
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
                <table class="w-full text-left text-xs min-w-[700px]">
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
                <table class="w-full text-left text-xs min-w-[700px]">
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
                <table class="w-full text-left text-xs min-w-[750px]">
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
