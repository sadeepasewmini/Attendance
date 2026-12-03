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
            <button onclick="window.print()" type="button" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-[#F1F5F6] text-[#0F766E] text-xs font-bold shadow-xs transition-all border border-white/80 cursor-pointer min-h-[42px]">
                <x-icon name="printer" class="w-3.5 h-3.5 text-[#0F766E]" />
                <span>Print Report</span>
            </button>
        </x-slot:actions>
    </x-page-banner>

    <!-- TABS (Smooth Horizontal Scrollable on Mobile) -->
    <div class="flex items-center gap-2 mb-6 border-b border-[#D5E0E3] pb-3 overflow-x-auto scrollbar-none -mx-4 px-4 sm:mx-0 sm:px-0">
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
               class="whitespace-nowrap shrink-0 px-3.5 py-2 rounded-xl text-xs font-bold transition-all min-h-[38px] inline-flex items-center justify-center {{ $type === $k ? 'bg-[#0F766E] text-white shadow-xs' : 'bg-white text-[#50626B] hover:bg-[#D9EFEC] hover:text-[#0F766E] border border-[#D5E0E3]' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#D5E0E3] mb-6 shadow-xs">
        <form action="{{ route('staff.reports.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <input type="hidden" name="type" value="{{ $type }}">

            <div>
                <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Start Date</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-3.5 py-2.5 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs font-mono min-h-[42px] focus:ring-2 focus:ring-[#0F766E] focus:bg-white transition-all text-[#12303A]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">End Date</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-3.5 py-2.5 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs font-mono min-h-[42px] focus:ring-2 focus:ring-[#0F766E] focus:bg-white transition-all text-[#12303A]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Employee</label>
                <select name="employee_id" class="w-full px-3.5 py-2.5 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs min-h-[42px] focus:ring-2 focus:ring-[#0F766E] focus:bg-white transition-all text-[#12303A]">
                    <option value="">All Employees</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" {{ $employeeId == $e->id ? 'selected' : '' }}>{{ $e->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2.5 px-4 bg-[#0F766E] hover:bg-[#0B5C55] text-white rounded-xl text-xs font-bold shadow-xs transition-all min-h-[42px] flex items-center justify-center cursor-pointer">Generate</button>
                <a href="{{ route('staff.reports.index', ['type' => $type]) }}" class="py-2.5 px-3.5 bg-[#F1F5F6] hover:bg-[#D9EFEC] text-[#50626B] rounded-xl text-xs font-bold transition-all min-h-[42px] flex items-center justify-center">Reset</a>
            </div>
        </form>
    </div>

    <!-- REPORT PANEL (Cards vs Table Switcher) -->
    <div x-data="{ viewMode: 'cards' }" class="bg-white rounded-2xl border border-[#D5E0E3] shadow-xs overflow-hidden mb-8">
        
        <!-- Header with View Toggle -->
        <div class="p-4 sm:p-5 border-b border-[#D5E0E3] flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0F766E] shrink-0"></span>
                    <h3 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-[#12303A] font-display truncate">
                        {{ $tabs[$type] ?? 'Report' }} (View Only)
                    </h3>
                </div>
                <p class="text-xs text-[#50626B] mt-1 truncate">
                    Showing records from {{ $startDate }} to {{ $endDate }} &bull; Total: {{ $data->total() }}
                </p>
            </div>

            <!-- View Switcher -->
            <div class="flex items-center gap-1 bg-[#F1F5F6] p-1 rounded-xl self-start sm:self-auto shrink-0 border border-[#D5E0E3]">
                <button @click="viewMode = 'cards'" 
                        type="button" 
                        :class="viewMode === 'cards' ? 'bg-white text-[#12303A] shadow-2xs font-bold' : 'text-[#50626B] hover:text-[#12303A] font-semibold'"
                        class="px-2.5 sm:px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                    <x-icon name="layout-grid" class="w-3.5 h-3.5 shrink-0" />
                    <span>Cards</span>
                </button>
                <button @click="viewMode = 'table'" 
                        type="button" 
                        :class="viewMode === 'table' ? 'bg-white text-[#12303A] shadow-2xs font-bold' : 'text-[#50626B] hover:text-[#12303A] font-semibold'"
                        class="px-2.5 sm:px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                    <x-icon name="table" class="w-3.5 h-3.5 shrink-0" />
                    <span>Table</span>
                </button>
            </div>
        </div>

        <!-- 1. MOBILE RESPONSIVE CARDS VIEW -->
        <div x-show="viewMode === 'cards'" class="p-3.5 sm:p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                @forelse($data as $r)
                    <div class="bg-white p-4 sm:p-5 rounded-xl border border-[#D5E0E3] shadow-2xs hover:border-[#0F766E]/50 transition-all flex flex-col justify-between gap-3 min-w-0">
                        <div class="flex items-start justify-between gap-2 min-w-0">
                            <div class="min-w-0">
                                <h4 class="font-bold text-xs sm:text-sm text-[#12303A] truncate">
                                    {{ $r->employee?->full_name ?? 'Former Employee' }}
                                </h4>
                                <span class="text-[11px] text-[#50626B] font-mono">
                                    {{ $r->employee?->employee_id ?? 'N/A' }}
                                </span>
                            </div>
                            @if($type === 'absence')
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FDE3E3] text-[#9F1619] border border-[#FAC7C7]">🔴 Absent</span>
                            @elseif($type === 'late')
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FFF0D1] text-[#7A4A00] border border-[#FFE0A3] font-mono">
                                    +{{ $r->late_minutes }}m late
                                </span>
                            @elseif($type === 'leave')
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $r->status === 'approved' ? 'bg-[#DDF3E6] text-[#14683A] border-[#C3EAD2]' : 'bg-[#FFF0D1] text-[#7A4A00] border-[#FFE0A3]' }}">
                                    {{ ucfirst($r->status) }}
                                </span>
                            @elseif($type === 'overtime')
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#D9EFEC] text-[#0F766E] border border-[#B2DDD8] font-mono">
                                    +{{ $r->overtime_hours }} hrs
                                </span>
                            @else
                                <x-status-chip :status="$r->status" />
                            @endif
                        </div>

                        <!-- Data Grid Details -->
                        <div class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-[#D5E0E3] bg-[#F1F5F6]/60 p-2.5 rounded-lg">
                            @if($type === 'late')
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#50626B]">Date</span>
                                    <span class="font-mono font-medium text-[#12303A]">{{ $r->attendance_date->format('M d, Y') }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#50626B]">Actual In</span>
                                    <span class="font-mono font-bold text-[#12303A]">{{ $r->formatted_check_in }}</span>
                                </div>
                            @elseif($type === 'absence')
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#50626B]">Date</span>
                                    <span class="font-mono font-medium text-[#12303A]">{{ $r->attendance_date->format('M d, Y') }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#50626B]">Shift</span>
                                    <span class="text-[#12303A]">{{ $r->shift?->name ?? 'Standard Shift' }}</span>
                                </div>
                            @elseif($type === 'overtime')
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#50626B]">Date</span>
                                    <span class="font-mono font-medium text-[#12303A]">{{ $r->date->format('M d, Y') }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#50626B]">Shift</span>
                                    <span class="text-[#12303A]">{{ $r->shift?->name ?? 'Standard Shift' }}</span>
                                </div>
                            @elseif($type === 'leave')
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#50626B]">Dates</span>
                                    <span class="font-mono text-[#12303A]">{{ $r->start_date->format('M d') }} - {{ $r->end_date->format('M d, Y') }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#50626B]">Duration</span>
                                    <span class="font-bold text-[#12303A]">{{ $r->days }} days</span>
                                </div>
                            @else
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#50626B]">Date</span>
                                    <span class="font-mono font-medium text-[#12303A]">{{ $r->attendance_date->format('M d, Y') }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#50626B]">Duration</span>
                                    <span class="font-mono font-bold text-[#12303A]">{{ $r->formatted_duration }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#50626B]">Check In</span>
                                    <span class="font-mono text-[#12303A]">{{ $r->formatted_check_in ?? '—' }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#50626B]">Check Out</span>
                                    <span class="font-mono text-[#12303A]">{{ $r->formatted_check_out ?? '—' }}</span>
                                </div>
                            @endif
                        </div>

                    </div>
                @empty
                    <div class="col-span-full py-12 text-center text-[#50626B]">
                        <x-icon name="clipboard-list" class="w-10 h-10 mx-auto text-[#50626B]/50 mb-2" />
                        <p class="text-xs font-bold text-[#12303A]">No report records found for this period.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- 2. DESKTOP / TABLE VIEW (Contained Horizontal Scroll, 12px muted headers, 13px row padding, hairline dividers, no zebra) -->
        <div x-show="viewMode === 'table'" class="overflow-x-auto pb-2">
            <div class="md:hidden px-4 py-2 bg-[#F1F5F6] text-[11px] text-[#50626B] font-medium border-b border-[#D5E0E3]">
                👉 Swipe horizontally to view full report columns
            </div>
            @if($type === 'late')
                <table class="w-full text-left text-xs min-w-[700px] whitespace-nowrap">
                    <thead class="bg-[#F1F5F6]/80 text-[#50626B] border-b border-[#D5E0E3]">
                        <tr>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Employee</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Date</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Shift</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Actual Check-In</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Late Penalty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D5E0E3] bg-white">
                        @forelse($data as $r)
                            <tr class="hover:bg-[#F1F5F6]/60 transition-colors">
                                <td class="py-3.5 px-4 sm:px-6 font-bold text-[#12303A]">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="py-3.5 px-4 sm:px-6 font-mono text-[#12303A]">{{ $r->attendance_date->format('M d, Y') }}</td>
                                <td class="py-3.5 px-4 sm:px-6 text-[#12303A]">{{ $r->shift?->name ?? 'Standard Shift' }}</td>
                                <td class="py-3.5 px-4 sm:px-6 font-mono font-bold text-[#12303A]">{{ $r->formatted_check_in }}</td>
                                <td class="py-3.5 px-4 sm:px-6 font-mono font-bold text-amber-700">+{{ $r->late_minutes }} minutes</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-12 text-center text-[#50626B]">No late records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($type === 'absence')
                <table class="w-full text-left text-xs min-w-[650px] whitespace-nowrap">
                    <thead class="bg-[#F1F5F6]/80 text-[#50626B] border-b border-[#D5E0E3]">
                        <tr>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Employee</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Date</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Shift</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D5E0E3] bg-white">
                        @forelse($data as $r)
                            <tr class="hover:bg-[#F1F5F6]/60 transition-colors">
                                <td class="py-3.5 px-4 sm:px-6 font-bold text-[#12303A]">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="py-3.5 px-4 sm:px-6 font-mono text-[#12303A]">{{ $r->attendance_date->format('M d, Y') }}</td>
                                <td class="py-3.5 px-4 sm:px-6 text-[#12303A]">{{ $r->shift?->name ?? 'Standard Shift' }}</td>
                                <td class="py-3.5 px-4 sm:px-6"><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FDE3E3] text-[#9F1619] border border-[#FAC7C7]">🔴 Absent</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-12 text-center text-[#50626B]">No absence records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($type === 'overtime')
                <table class="w-full text-left text-xs min-w-[700px] whitespace-nowrap">
                    <thead class="bg-[#F1F5F6]/80 text-[#50626B] border-b border-[#D5E0E3]">
                        <tr>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Date</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Employee</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Shift</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Overtime Hours</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Reason</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D5E0E3] bg-white">
                        @forelse($data as $r)
                            <tr class="hover:bg-[#F1F5F6]/60 transition-colors">
                                <td class="py-3.5 px-4 sm:px-6 font-mono text-[#12303A]">{{ $r->date->format('M d, Y') }}</td>
                                <td class="py-3.5 px-4 sm:px-6 font-bold text-[#12303A]">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="py-3.5 px-4 sm:px-6 text-[#12303A]">{{ $r->shift?->name ?? 'Standard Shift' }}</td>
                                <td class="py-3.5 px-4 sm:px-6 font-mono font-bold text-[#0F766E]">+{{ $r->overtime_hours }} hrs</td>
                                <td class="py-3.5 px-4 sm:px-6 text-[#50626B]">{{ $r->reason }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-12 text-center text-[#50626B]">No overtime records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($type === 'leave')
                <table class="w-full text-left text-xs min-w-[700px] whitespace-nowrap">
                    <thead class="bg-[#F1F5F6]/80 text-[#50626B] border-b border-[#D5E0E3]">
                        <tr>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Employee</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Leave Type</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Dates</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Days</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D5E0E3] bg-white">
                        @forelse($data as $r)
                            <tr class="hover:bg-[#F1F5F6]/60 transition-colors">
                                <td class="py-3.5 px-4 sm:px-6 font-bold text-[#12303A]">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="py-3.5 px-4 sm:px-6 font-semibold text-[#12303A]">{{ $r->leaveType?->name ?? 'Leave' }}</td>
                                <td class="py-3.5 px-4 sm:px-6 font-mono text-[#12303A]">{{ $r->start_date->format('M d') }} - {{ $r->end_date->format('M d, Y') }}</td>
                                <td class="py-3.5 px-4 sm:px-6 font-bold text-[#12303A]">{{ $r->days }} days</td>
                                <td class="py-3.5 px-4 sm:px-6">
                                    <x-status-chip :status="$r->status" />
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-12 text-center text-[#50626B]">No leave records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <table class="w-full text-left text-xs min-w-[750px] whitespace-nowrap">
                    <thead class="bg-[#F1F5F6]/80 text-[#50626B] border-b border-[#D5E0E3]">
                        <tr>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Date</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Employee</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Shift</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Check-In</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Check-Out</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Duration</th>
                            <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D5E0E3] bg-white">
                        @forelse($data as $r)
                            <tr class="hover:bg-[#F1F5F6]/60 transition-colors">
                                <td class="py-3.5 px-4 sm:px-6 font-mono font-medium text-[#12303A]">{{ $r->attendance_date->format('M d, Y') }}</td>
                                <td class="py-3.5 px-4 sm:px-6 font-bold text-[#12303A]">{{ $r->employee?->full_name ?? 'Former Employee' }} @if($r->employee)({{ $r->employee->employee_id }})@endif</td>
                                <td class="py-3.5 px-4 sm:px-6 text-[#12303A]">{{ $r->shift?->name ?? 'Standard Shift' }}</td>
                                <td class="py-3.5 px-4 sm:px-6 font-mono text-[#12303A]">{{ $r->formatted_check_in ?? '—' }}</td>
                                <td class="py-3.5 px-4 sm:px-6 font-mono text-[#12303A]">{{ $r->formatted_check_out ?? '—' }}</td>
                                <td class="py-3.5 px-4 sm:px-6 font-mono text-[#12303A]">{{ $r->formatted_duration }}</td>
                                <td class="py-3.5 px-4 sm:px-6">
                                    <x-status-chip :status="$r->status" />
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-12 text-center text-[#50626B]">No attendance records in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        @if($data->hasPages())
            <div class="p-4 border-t border-[#D5E0E3] bg-[#F1F5F6]/40">
                {{ $data->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
