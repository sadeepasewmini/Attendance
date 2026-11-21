<x-app-layout>
    <x-slot name="header">Workforce Summary &bull; INSCRIPT</x-slot>

<div class="space-y-6 w-full max-w-full overflow-hidden min-w-0">

    <!-- 1. HEADER & SEARCH -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#032E42] text-white">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                    <span>Workforce Directory &bull; Read-Only</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                    <x-icon name="eye" class="w-3 h-3 text-slate-500" />
                    <span>Non-Confidential Summary View</span>
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-[#16232B] tracking-tight font-display">
                Workforce &amp; Staffing Overview
            </h1>
            <p class="text-xs text-[#4B5C66] mt-0.5">
                Headcount distribution, department staffing allocations, availability status, and employee registry.
            </p>
        </div>

        <!-- Filter Form -->
        <form method="GET" action="{{ route('super_admin.workforce.summary') }}" class="flex flex-wrap items-center gap-2.5 shrink-0">
            <select name="job_position" 
                    onchange="this.form.submit()" 
                    class="bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl px-3 py-2 text-xs font-bold text-[#16232B] focus:outline-hidden focus:ring-0 cursor-pointer">
                <option value="">All Roles &amp; Positions</option>
                @foreach($departments as $pos)
                    <option value="{{ $pos }}" {{ request('job_position') === $pos ? 'selected' : '' }}>{{ $pos }}</option>
                @endforeach
            </select>

            <select name="status" 
                    onchange="this.form.submit()" 
                    class="bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl px-3 py-2 text-xs font-bold text-[#16232B] focus:outline-hidden focus:ring-0 cursor-pointer">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="on_leave" {{ request('status') === 'on_leave' ? 'selected' : '' }}>On Leave</option>
            </select>

            <div class="relative">
                <input type="text" 
                       name="search" 
                       value="{{ request('search') }}" 
                       placeholder="Search name, code, role..." 
                       class="bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl pl-8 pr-3 py-2 text-xs font-bold text-[#16232B] placeholder:text-[#4B5C66]/60 focus:bg-white focus:outline-hidden">
                <x-icon name="search" class="w-3.5 h-3.5 text-[#4B5C66] absolute left-2.5 top-1/2 -translate-y-1/2" />
            </div>

            @if(request()->hasAny(['job_position', 'status', 'search']))
                <a href="{{ route('super_admin.workforce.summary') }}" 
                   class="px-2.5 py-2 rounded-xl text-xs font-bold text-[#C71D21] hover:bg-rose-50 border border-rose-200 transition-colors">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- 2. HEADCOUNT & AVAILABILITY KPIS -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 sm:gap-4">
        
        <!-- Active Employees -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Active Employees</span>
            <div class="text-2xl font-black text-emerald-600 mt-1">{{ $totalActiveEmployees }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Active workforce</div>
        </div>

        <!-- Inactive Employees -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Inactive / Resigned</span>
            <div class="text-2xl font-black text-slate-600 mt-1">{{ $totalInactiveEmployees }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Archived personnel</div>
        </div>

        <!-- Total Staff -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Supervising Staff</span>
            <div class="text-2xl font-black text-indigo-600 mt-1">{{ $totalStaff }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Operational leaders</div>
        </div>

        <!-- Present Today -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Present Today</span>
            <div class="text-2xl font-black text-emerald-600 mt-1">{{ $presentToday }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Available on duty</div>
        </div>

        <!-- On Leave Today -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">On Leave Today</span>
            <div class="text-2xl font-black text-amber-600 mt-1">{{ $onLeaveToday }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Scheduled absence</div>
        </div>

        <!-- Absent Today -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Absent Today</span>
            <div class="text-2xl font-black text-[#C71D21] mt-1">{{ $absentToday }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Unexcused today</div>
        </div>

    </div>

    <!-- 3. WORKFORCE DISTRIBUTION BREAKDOWNS -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Department Distribution -->
        <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-[#032E42]/10 text-[#032E42]">
                        <x-icon name="building-2" class="w-4 h-4" />
                    </span>
                    <h2 class="text-sm font-black text-[#16232B]">Role &amp; Staffing Breakdown</h2>
                </div>
                <span class="text-xs text-slate-400">{{ $departmentDistribution->count() }} active roles</span>
            </div>

            @if($departmentDistribution->isEmpty())
                <p class="text-xs text-slate-400 py-4 text-center">No role allocation data available.</p>
            @else
                <div class="space-y-3">
                    @foreach($departmentDistribution as $item)
                        @php
                            $pct = $totalActiveEmployees > 0 ? round(($item->count / $totalActiveEmployees) * 100, 1) : 0;
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-bold text-[#16232B]">{{ $item->job_position }}</span>
                                <span class="font-black text-slate-600">{{ $item->count }} ({{ $pct }}%)</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-[#032E42]" style="width: {{ $pct }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Shift Distribution -->
        <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-indigo-50 text-indigo-600">
                        <x-icon name="clock" class="w-4 h-4" />
                    </span>
                    <h2 class="text-sm font-black text-[#16232B]">Shift Schedule Allocation</h2>
                </div>
                <span class="text-xs text-slate-400">Assigned shift rules</span>
            </div>

            @if($shiftDistribution->isEmpty())
                <p class="text-xs text-slate-400 py-4 text-center">No shift assignment data available.</p>
            @else
                <div class="space-y-3">
                    @foreach($shiftDistribution as $shiftItem)
                        @php
                            $sPct = $totalActiveEmployees > 0 ? round(($shiftItem->count / $totalActiveEmployees) * 100, 1) : 0;
                            $shiftName = $shiftItem->shift?->name ?? 'Standard Shift';
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-bold text-[#16232B]">{{ $shiftName }}</span>
                                <span class="font-black text-indigo-700">{{ $shiftItem->count }} ({{ $sPct }}%)</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-indigo-600" style="width: {{ $sPct }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>

    <!-- 4. READ-ONLY EMPLOYEE ROSTER -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-xs overflow-hidden">
        
        <div class="px-5 py-3.5 bg-[#F4F6F8]/70 border-b border-[#DDE4E9] flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#032E42]"></span>
                <span class="text-xs font-bold text-[#16232B]">
                    Personnel Directory &bull; {{ $employees->total() }} Employees Listed
                </span>
            </div>
            <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider bg-slate-100 px-2 py-0.5 rounded">
                Read-Only Overview
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F8FAFC] border-b border-[#DDE4E9] text-[10px] font-black uppercase text-[#4B5C66] tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Employee</th>
                        <th class="py-3 px-3">Role / Designation</th>
                        <th class="py-3 px-3">Assigned Shift</th>
                        <th class="py-3 px-3">Joining Date</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($employees as $emp)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            
                            <!-- Employee Info -->
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full overflow-hidden bg-slate-100 shrink-0 ring-1 ring-slate-200">
                                        <img src="{{ $emp->photo_url ?? asset('images/avatar-default.png') }}" 
                                             alt="{{ $emp->full_name }}" 
                                             class="w-full h-full object-cover">
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#16232B] truncate">{{ $emp->full_name }}</p>
                                        <p class="text-[10px] text-[#4B5C66] font-mono">{{ $emp->employee_id }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- Job Position -->
                            <td class="py-3 px-3 font-semibold text-slate-700">
                                {{ $emp->job_position ?? 'Staff Member' }}
                            </td>

                            <!-- Shift -->
                            <td class="py-3 px-3 text-slate-600">
                                {{ $emp->shift?->name ?? 'Standard Schedule' }}
                            </td>

                            <!-- Joining Date -->
                            <td class="py-3 px-3 text-slate-500 font-mono text-[11px]">
                                {{ $emp->joining_date ? \Carbon\Carbon::parse($emp->joining_date)->format('M d, Y') : 'N/A' }}
                            </td>

                            <!-- Status -->
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $emp->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                    {{ ucfirst($emp->status) }}
                                </span>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 text-xs text-[#4B5C66]">
                                No employee records matching the search or filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->hasPages())
            <div class="p-4 border-t border-[#DDE4E9]">
                {{ $employees->links() }}
            </div>
        @endif

    </div>

</div>
</x-app-layout>
