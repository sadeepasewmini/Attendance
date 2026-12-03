<x-app-layout>
    <x-slot name="header">Employee Attendance Analytics</x-slot>

<div class="space-y-6 sm:space-y-8 pb-12 w-full max-w-full overflow-hidden" x-data="employeeAnalyticsApp()">

    <!-- 1. TOP HEADER & EXECUTIVE ACTION BAR -->
    <x-page-banner
        title="Employee Attendance Analytics"
        subtitle="Deep-dive monthly breakdown of regular office work, overtime, remote work, leave, late arrivals, and night work."
        icon="chart-no-axes-combined"
        badge="Executive Analytics • Strict Work Time Classification"
        class="no-print"
    >
        <x-slot:actions>
            <a href="{{ route('admin.reports.monthly', ['month' => $monthStr]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer">
                <x-icon name="chart-no-axes-combined" class="w-3.5 h-3.5 text-white" />
                <span>Workforce Sheet</span>
            </a>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-[#F4F6F8] text-[#C71D21] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                <x-icon name="printer" class="w-3.5 h-3.5 text-[#C71D21]" />
                <span>Print Report</span>
            </button>
        </x-slot:actions>
    </x-page-banner>

    <!-- PRINT STYLED HEADER -->
    <div class="hidden print:block mb-6 border-b-2 border-slate-900 pb-4">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-black text-slate-900 font-display">INSCRIPT (PVT) LTD</h1>
                <p class="text-xs text-slate-600 font-medium">Employee Attendance Analytics &amp; Monthly Breakdown</p>
            </div>
            <div class="text-right">
                <p class="text-sm font-bold text-slate-900">{{ $selectedEmployee?->full_name }} ({{ $selectedEmployee?->employee_id }})</p>
                <p class="text-xs text-slate-600">{{ $analytics['month_name'] ?? $monthStr }}</p>
            </div>
        </div>
    </div>

    <!-- 2. FILTER & SELECTION TOOLBAR (SECTION 1) -->
    <div class="no-print bg-white p-4 sm:p-6 rounded-2xl sm:rounded-2xl border border-[#DDE4E9] shadow-2xs space-y-4 w-full max-w-full overflow-hidden">
        <form method="GET" action="{{ route('admin.reports.analytics') }}" id="analyticsFilterForm" class="space-y-4">
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 sm:gap-4 items-end">
                
                <!-- 1. Search Employee -->
                <div class="lg:col-span-3 space-y-1.5">
                    <label for="search" class="text-xs font-black uppercase tracking-wider text-slate-600 block">
                        Search Employee
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <x-icon name="search" class="w-4 h-4" />
                        </span>
                        <input type="text" 
                               name="search" 
                               id="search" 
                               value="{{ $search }}" 
                               placeholder="Type name or ID..." 
                               class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-[#DDE4E9] text-xs font-medium focus:ring-2 focus:ring-[#C71D21] focus:border-[#C71D21] outline-hidden transition-all bg-[#F4F6F8]">
                    </div>
                </div>

                <!-- 2. Employee Dropdown -->
                <div class="lg:col-span-3 space-y-1.5">
                    <label for="employee_id" class="text-xs font-black uppercase tracking-wider text-slate-600 block">
                        Select Employee <span class="text-[#C71D21]">*</span>
                    </label>
                    <select name="employee_id" 
                            id="employee_id" 
                            onchange="document.getElementById('analyticsFilterForm').submit()"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#DDE4E9] text-xs font-bold text-slate-900 focus:ring-2 focus:ring-[#C71D21] focus:border-[#C71D21] outline-hidden transition-all bg-white">
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" {{ $selectedEmployee && $selectedEmployee->id === $emp->id ? 'selected' : '' }}>
                                {{ $emp->full_name }} ({{ $emp->employee_id }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- 3. Month Selector -->
                <div class="lg:col-span-2 space-y-1.5">
                    <label for="month" class="text-xs font-black uppercase tracking-wider text-slate-600 block">
                        Month
                    </label>
                    <select name="month" 
                            id="month" 
                            onchange="document.getElementById('analyticsFilterForm').submit()"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#DDE4E9] text-xs font-bold text-slate-900 focus:ring-2 focus:ring-[#C71D21] focus:border-[#C71D21] outline-hidden transition-all bg-white">
                        @foreach($availableMonths as $m)
                            <option value="{{ $m['value'] }}" {{ (int)$m['value'] === $monthNum ? 'selected' : '' }}>
                                {{ $m['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- 4. Year Selector -->
                <div class="lg:col-span-2 space-y-1.5">
                    <label for="year" class="text-xs font-black uppercase tracking-wider text-slate-600 block">
                        Year
                    </label>
                    <select name="year" 
                            id="year" 
                            onchange="document.getElementById('analyticsFilterForm').submit()"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#DDE4E9] text-xs font-bold text-slate-900 focus:ring-2 focus:ring-[#C71D21] focus:border-[#C71D21] outline-hidden transition-all bg-white">
                        @foreach($availableYears as $y)
                            <option value="{{ $y }}" {{ $y === $year ? 'selected' : '' }}>
                                {{ $y }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- 5. Actions: Apply & Reset -->
                <div class="lg:col-span-2 flex items-center gap-2">
                    <button type="submit" class="flex-1 py-2.5 px-3 rounded-xl bg-[#C71D21] hover:bg-[#C71D21] text-white font-bold text-xs transition-colors shadow-xs">
                        Filter
                    </button>
                    <a href="{{ route('admin.reports.analytics') }}" 
                       title="Reset Filters to Current Month" 
                       class="p-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 font-bold text-xs transition-colors"
                       aria-label="Reset Filters">
                        <x-icon name="rotate-ccw" class="w-4 h-4" />
                    </a>
                </div>

            </div>

            <!-- Quick Month Step Navigators -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 pt-3 border-t border-[#DDE4E9] text-xs min-w-0">
                <div class="flex flex-col xs:flex-row xs:items-center gap-2 min-w-0 w-full sm:w-auto">
                    <span class="text-slate-400 font-bold text-[11px] sm:text-xs shrink-0">Quick Month:</span>
                    <div class="grid grid-cols-2 xs:flex items-center gap-1.5 min-w-0 w-full xs:w-auto">
                        <a href="{{ route('admin.reports.analytics', ['employee_id' => $selectedEmployee?->id, 'month' => $analytics['prev_month'] ?? '']) }}" 
                           class="inline-flex items-center justify-center gap-1 px-3 py-2 xs:py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] sm:text-xs transition-colors whitespace-nowrap min-h-[36px] xs:min-h-0 text-center">
                            &larr; Prev Month
                        </a>
                        <a href="{{ route('admin.reports.analytics', ['employee_id' => $selectedEmployee?->id, 'month' => $analytics['next_month'] ?? '']) }}" 
                           class="inline-flex items-center justify-center gap-1 px-3 py-2 xs:py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] sm:text-xs transition-colors whitespace-nowrap min-h-[36px] xs:min-h-0 text-center">
                            Next Month &rarr;
                        </a>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 text-slate-500 font-medium text-[11px] sm:text-xs min-w-0">
                    <span class="truncate">Active Employees: <strong class="text-slate-900 font-bold tabular-nums">{{ $employees->count() }}</strong></span>
                </div>
            </div>

        </form>
    </div>

    @if($selectedEmployee && $analytics)

        <!-- 3. SELECTED EMPLOYEE PROFILE BANNER -->
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950 text-white p-4 sm:p-6 md:p-7 rounded-2xl sm:rounded-2xl border border-slate-800 shadow-xl relative overflow-hidden">
            <div class="absolute -right-8 -bottom-8 w-64 h-64 bg-[#C71D21]/15 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-5 sm:gap-6">
                
                <!-- Left Employee Info -->
                <div class="flex items-center gap-3.5 sm:gap-5 min-w-0">
                    <div class="relative shrink-0">
                        <img src="{{ $selectedEmployee->avatar_url }}" alt="{{ $selectedEmployee->full_name }}" class="w-14 h-14 sm:w-20 sm:h-20 rounded-2xl object-cover ring-2 sm:ring-4 ring-white/10 shadow-lg shrink-0">
                        <span class="absolute -bottom-1.5 -right-1.5 px-2 py-0.5 rounded-full text-[9px] sm:text-[10px] font-black uppercase tracking-wider whitespace-nowrap ring-2 ring-slate-900 shadow-md {{ $selectedEmployee->status === 'active' ? 'bg-emerald-600 text-white' : 'bg-slate-600 text-white' }}" data-theme-ignore>
                            {{ $selectedEmployee->status }}
                        </span>
                    </div>

                    <div class="space-y-1 min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                            <span class="px-2.5 py-0.5 rounded-md bg-white/15 text-white text-[11px] font-bold tabular-nums truncate max-w-[150px] sm:max-w-none">
                                {{ $selectedEmployee->employee_id }}
                            </span>
                            <span class="text-slate-400 text-xs font-semibold">&bull;</span>
                            <span class="text-slate-300 text-xs font-medium truncate">{{ $selectedEmployee->job_position }}</span>
                        </div>
                        <h2 class="text-lg sm:text-2xl font-black tracking-tight text-white font-display truncate" title="{{ $selectedEmployee->full_name }}">
                            {{ $selectedEmployee->full_name }}
                        </h2>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-300 font-medium">
                            <span class="flex items-center gap-1.5">
                                <x-icon name="sun" class="w-3.5 h-3.5 text-amber-400 shrink-0" />
                                <span>Shift: <strong class="text-white">{{ $selectedEmployee->shift?->name ?? 'Default Office' }}</strong> <span class="text-slate-400">({{ $selectedEmployee->shift?->formatted_start_time ?? '09:00 AM' }} - {{ $selectedEmployee->shift?->formatted_end_time ?? '05:00 PM' }})</span></span>
                            </span>
                            <span class="text-slate-500 hidden sm:inline">&bull;</span>
                            <span class="text-slate-400">Target Month: <strong class="text-white font-bold">{{ $analytics['month_name'] }}</strong></span>
                        </div>
                    </div>
                </div>

                <!-- Right Attendance Percentage Pulse (Section 11) -->
                <div class="bg-white/10 backdrop-blur-md px-4 py-3.5 sm:px-6 sm:py-5 rounded-2xl border border-white/15 flex items-center justify-between sm:justify-start gap-4 sm:gap-6 w-full md:w-auto shrink-0">
                    <div class="text-left md:text-right">
                        <span class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-300">
                            Overall Attendance
                        </span>
                        <div class="flex items-baseline md:justify-end gap-1 mt-0.5">
                            <span class="text-2xl sm:text-4xl font-extrabold tracking-tight tabular-nums text-white">
                                {{ number_format($analytics['attendance_percentage'], 2) }}%
                            </span>
                        </div>
                        <span class="block text-[11px] text-slate-300 font-medium mt-0.5 tabular-nums">
                            {{ number_format($analytics['regular_office']['hours'], 1) }}h / {{ number_format($analytics['expected_regular_hours'], 1) }}h expected
                        </span>
                    </div>

                    <!-- Circular / Radial Progress Badge -->
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl flex items-center justify-center font-extrabold text-lg tabular-nums border-2 shrink-0 {{ $analytics['attendance_percentage'] >= 90 ? 'bg-emerald-500/20 text-emerald-300 border-emerald-400' : ($analytics['attendance_percentage'] >= 75 ? 'bg-amber-500/20 text-amber-300 border-amber-400' : 'bg-rose-500/20 text-rose-300 border-rose-400') }}">
                        {{ round($analytics['attendance_percentage']) }}%
                    </div>
                </div>

            </div>
        </div>

        <!-- 4. SIX KPI CARDS (SECTION 10) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-4 w-full max-w-full">
            
            <!-- Card 1 — Regular Office -->
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-[#DDE4E9] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between relative overflow-hidden group min-w-0 w-full max-w-full">
                <div class="absolute top-0 inset-x-0 h-1 bg-slate-900"></div>
                <div class="flex items-center justify-between gap-1 mb-1.5 min-w-0">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-700 truncate" title="Regular Office">Regular Office</span>
                    <x-icon name="briefcase-business" class="w-4 h-4 text-slate-700 shrink-0" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight tabular-nums block truncate">
                        {{ $analytics['regular_office']['days'] }} <span class="text-xs font-bold font-sans text-slate-500">{{ $analytics['regular_office']['days'] === 1 ? 'Day' : 'Days' }}</span>
                    </span>
                    <div class="flex items-center justify-between text-xs font-bold mt-1 text-slate-700">
                        <span class="tabular-nums font-bold">{{ number_format($analytics['regular_office']['hours'], 1) }}h</span>
                        <span class="px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-900 text-[10px] font-bold tabular-nums shrink-0">{{ $analytics['regular_office']['percentage'] }}%</span>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-t border-[#DDE4E9] text-[10px] text-slate-400 font-medium truncate" title="9:00 AM – 5:00 PM Office Only">
                    9 AM – 5 PM Office
                </div>
            </div>

            <!-- Card 2 — Overtime -->
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-purple-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between relative overflow-hidden group min-w-0 w-full max-w-full">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-purple-600 to-indigo-600"></div>
                <div class="flex items-center justify-between gap-1 mb-1.5 min-w-0">
                    <span class="text-[10px] font-black uppercase tracking-wider text-purple-900 truncate" title="Overtime">Overtime</span>
                    <x-icon name="clock" class="w-4 h-4 text-purple-600 shrink-0" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-extrabold text-purple-700 tracking-tight tabular-nums block truncate">
                        {{ $analytics['overtime']['days'] }} <span class="text-xs font-bold font-sans text-purple-500">{{ $analytics['overtime']['days'] === 1 ? 'Day' : 'Days' }}</span>
                    </span>
                    <div class="flex items-center justify-between text-xs font-bold mt-1 text-purple-800">
                        <span class="tabular-nums font-bold">{{ number_format($analytics['overtime']['hours'], 1) }}h</span>
                        <span class="px-1.5 py-0.5 rounded-md bg-purple-100 text-purple-900 text-[10px] font-bold tabular-nums shrink-0">{{ $analytics['overtime']['percentage'] }}%</span>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-t border-purple-100 text-[10px] text-purple-600/80 font-medium truncate" title="5:00 PM – 7:00 PM Office Only">
                    Office After 5 PM
                </div>
            </div>

            <!-- Card 3 — Remote Work -->
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-sky-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between relative overflow-hidden group min-w-0 w-full max-w-full">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-sky-500 to-blue-500"></div>
                <div class="flex items-center justify-between gap-1 mb-1.5 min-w-0">
                    <span class="text-[10px] font-black uppercase tracking-wider text-sky-900 dark:text-sky-200 truncate" title="Remote Work">Remote Work</span>
                    <x-icon name="house" class="w-4 h-4 text-sky-600 dark:text-sky-400 shrink-0" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-extrabold text-sky-700 dark:text-sky-300 tracking-tight tabular-nums block truncate">
                        {{ $analytics['remote_work']['days'] }} <span class="text-xs font-bold font-sans text-sky-500 dark:text-sky-300">{{ $analytics['remote_work']['days'] === 1 ? 'Day' : 'Days' }}</span>
                    </span>
                    <div class="flex items-center justify-between text-xs font-bold mt-1 text-sky-800 dark:text-sky-200">
                        <span class="tabular-nums font-bold">{{ number_format($analytics['remote_work']['hours'], 1) }}h</span>
                        <span class="px-1.5 py-0.5 rounded-md bg-sky-100 text-sky-900 dark:bg-sky-500/20 dark:text-sky-200 text-[10px] font-bold tabular-nums shrink-0">{{ $analytics['remote_work']['percentage'] }}%</span>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-t border-sky-100 dark:border-sky-500/20 text-[10px] text-sky-600/80 dark:text-sky-300 font-medium truncate" title="Home/Remote after 5 PM">
                    Home / Remote Work
                </div>
            </div>

            <!-- Card 4 — Leave -->
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-blue-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between relative overflow-hidden group min-w-0 w-full max-w-full">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-blue-500 to-indigo-500"></div>
                <div class="flex items-center justify-between gap-1 mb-1.5 min-w-0">
                    <span class="text-[10px] font-black uppercase tracking-wider text-blue-900 truncate" title="Approved Leave">Leave</span>
                    <x-icon name="calendar-days" class="w-4 h-4 text-blue-600 shrink-0" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-extrabold text-blue-700 tracking-tight tabular-nums block truncate">
                        {{ $analytics['leave']['days'] }} <span class="text-xs font-bold font-sans text-blue-500">{{ $analytics['leave']['days'] === 1 ? 'Day' : 'Days' }}</span>
                    </span>
                    <div class="flex items-center justify-between text-xs font-bold mt-1 text-blue-800">
                        <span class="text-slate-400">&mdash;</span>
                        <span class="px-1.5 py-0.5 rounded-md bg-blue-100 text-blue-900 text-[10px] font-bold tabular-nums shrink-0">{{ $analytics['leave']['percentage'] }}%</span>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-t border-blue-100 text-[10px] text-blue-600/80 font-medium truncate" title="Approved Leaves Excluded from Absent">
                    Approved Absence
                </div>
            </div>

            <!-- Card 5 — Late Attendance -->
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-amber-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between relative overflow-hidden group min-w-0 w-full max-w-full">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
                <div class="flex items-center justify-between gap-1 mb-1.5 min-w-0">
                    <span class="text-[10px] font-black uppercase tracking-wider text-amber-900 truncate" title="Late Attendance">Late</span>
                    <x-icon name="clock-alert" class="w-4 h-4 text-amber-600 shrink-0" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-extrabold text-amber-700 tracking-tight tabular-nums block truncate">
                        {{ $analytics['late']['days'] }} <span class="text-xs font-bold font-sans text-amber-500">{{ $analytics['late']['days'] === 1 ? 'Day' : 'Days' }}</span>
                    </span>
                    <div class="flex items-center justify-between text-xs font-bold mt-1 text-amber-800">
                        <span class="tabular-nums font-bold text-[11px]">{{ $analytics['late']['total_minutes'] }} mins</span>
                        <span class="px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-900 text-[10px] font-bold tabular-nums shrink-0">{{ number_format($analytics['late']['percentage'], 2) }}%</span>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-t border-amber-100 text-[10px] text-amber-600/80 font-medium truncate" title="Status flag only - Does not shift 5 PM window">
                    Flag only &bull; No OT shift
                </div>
            </div>

            <!-- Card 6 — Night Work (Section 4 & 10: Days ONLY, NEVER Hours!) -->
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-indigo-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between relative overflow-hidden group min-w-0 w-full max-w-full">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-indigo-600 to-purple-800"></div>
                <div class="flex items-center justify-between gap-1 mb-1.5 min-w-0">
                    <span class="text-[10px] font-black uppercase tracking-wider text-indigo-900 truncate" title="Night Work Days">Night Work</span>
                    <x-icon name="moon" class="w-4 h-4 text-indigo-600 shrink-0" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-extrabold text-indigo-700 tracking-tight tabular-nums block truncate">
                        {{ $analytics['night_work']['days'] }} <span class="text-xs font-bold font-sans text-indigo-500">{{ $analytics['night_work']['days'] === 1 ? 'Day' : 'Days' }}</span>
                    </span>
                    <div class="flex items-center justify-between text-xs font-bold mt-1 text-indigo-800">
                        <span class="text-[11px] text-slate-400 font-medium italic">Hours: N/A</span>
                        <span class="px-1.5 py-0.5 rounded-md bg-indigo-100 text-indigo-900 text-[10px] font-bold shrink-0">Days only</span>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-t border-indigo-100 text-[10px] text-indigo-600/80 font-medium truncate" title="Office after 7:00 PM • Max 1 Night Work Day per date">
                    Office After 7 PM
                </div>
            </div>

        </div>

        <!-- 5. MONTHLY WORK & ATTENDANCE BREAKDOWN (SECTION 8, 9, 10, 15) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start w-full max-w-full">
            
            <!-- Left Chart & Table Card (8 Cols) -->
            <div class="lg:col-span-7 bg-white p-4 sm:p-7 rounded-2xl sm:rounded-2xl border border-[#DDE4E9] shadow-2xs space-y-5 sm:space-y-6 w-full max-w-full overflow-hidden">
                
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-3 sm:pb-4 border-b border-[#DDE4E9] min-w-0">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#C71D21] shrink-0"></span>
                            <h3 class="text-base sm:text-lg font-black text-slate-900 tracking-tight font-display break-words">
                                Monthly Work &amp; Attendance Breakdown
                            </h3>
                        </div>
                        <p class="text-xs text-slate-500 font-medium mt-0.5 break-words">
                            Mutually exclusive proportions: Regular Office + Overtime + Remote Work + Leave
                        </p>
                    </div>
                    <span class="self-start sm:self-center px-2.5 sm:px-3 py-1 rounded-xl bg-slate-100 text-slate-800 font-bold text-xs shrink-0">
                        {{ $analytics['month_name'] }}
                    </span>
                </div>

                <!-- Interactive Donut / Pie Chart with Center Stats -->
                <div class="flex flex-col xl:flex-row items-center justify-center gap-6 sm:gap-8 py-2 w-full max-w-full">
                    
                    <div class="relative w-48 h-48 sm:w-56 sm:h-56 xl:w-60 xl:h-60 shrink-0 max-w-full">
                        <!-- Center Cutout Label (z-0 behind canvas so Chart.js tooltip renders cleanly above it) -->
                        <div class="absolute inset-0 z-0 flex flex-col items-center justify-center pointer-events-none text-center">
                            <span class="text-[9px] sm:text-[10px] font-black uppercase tracking-wider text-slate-400">Total Accounted</span>
                            <span class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight tabular-nums">
                                {{ number_format($analytics['total_accounted_units'], 1) }}h
                            </span>
                            <span class="text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-300 mt-0.5 tabular-nums">
                                {{ $analytics['working_days'] }} Workdays
                            </span>
                        </div>

                        <canvas id="monthlyBreakdownChart" class="relative z-10"></canvas>
                    </div>

                    <!-- Side Chart Summary Mini Pills -->
                    <div class="space-y-2 sm:space-y-2.5 w-full max-w-xs mx-auto xl:mx-0 xl:w-auto xl:min-w-[190px] text-xs font-semibold min-w-0">
                        <div class="flex items-center justify-between gap-3 sm:gap-4 p-2 sm:p-2.5 rounded-xl bg-[#F4F6F8] border border-[#DDE4E9]">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-3 h-3 rounded-md bg-slate-900 dark:bg-slate-400 shrink-0"></span>
                                <span class="text-slate-800 dark:text-slate-100 font-bold truncate">Regular Office</span>
                            </div>
                            <span class="font-extrabold text-slate-900 dark:text-white tabular-nums shrink-0">{{ $analytics['regular_office']['percentage'] }}%</span>
                        </div>

                        <div class="flex items-center justify-between gap-3 sm:gap-4 p-2 sm:p-2.5 rounded-xl bg-purple-50/60 border border-purple-100">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-3 h-3 rounded-md bg-purple-600 shrink-0"></span>
                                <span class="text-purple-900 dark:text-purple-200 font-bold truncate">Overtime</span>
                            </div>
                            <span class="font-extrabold text-purple-700 dark:text-purple-300 tabular-nums shrink-0">{{ $analytics['overtime']['percentage'] }}%</span>
                        </div>

                        <div class="flex items-center justify-between gap-3 sm:gap-4 p-2 sm:p-2.5 rounded-xl bg-sky-50/60 border border-sky-100">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-3 h-3 rounded-md bg-sky-600 dark:bg-sky-400 shrink-0"></span>
                                <span class="text-sky-900 dark:text-sky-200 font-bold truncate">Remote Work</span>
                            </div>
                            <span class="font-extrabold text-sky-700 dark:text-sky-300 tabular-nums shrink-0">{{ $analytics['remote_work']['percentage'] }}%</span>
                        </div>

                        <div class="flex items-center justify-between gap-3 sm:gap-4 p-2 sm:p-2.5 rounded-xl bg-blue-50/60 border border-blue-100">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-3 h-3 rounded-md bg-blue-600 dark:bg-blue-400 shrink-0"></span>
                                <span class="text-blue-900 dark:text-blue-200 font-bold truncate">Leave</span>
                            </div>
                            <span class="font-extrabold text-blue-700 dark:text-blue-300 tabular-nums shrink-0">{{ $analytics['leave']['percentage'] }}%</span>
                        </div>
                    </div>

                </div>

                <!-- SECTION 8 BREAKDOWN TABLE (EXACT SECTION 8 TABLE LAYOUT) -->
                <div class="w-full max-w-full overflow-x-auto rounded-xl sm:rounded-2xl border border-[#DDE4E9]" style="scrollbar-width: thin;">
                    <table class="w-full text-left text-sm font-medium text-[#16232B] border-collapse">
                        <thead class="bg-[#F4F6F8] text-slate-700 font-black uppercase tracking-wider border-b border-[#DDE4E9] text-[10px] sm:text-xs">
                            <tr>
                                <th class="px-2 sm:px-4 py-2 sm:py-3 text-left">Category</th>
                                <th class="px-1.5 sm:px-4 py-2 sm:py-3 text-center">Days</th>
                                <th class="px-1.5 sm:px-4 py-2 sm:py-3 text-center">Hours</th>
                                <th class="px-1.5 sm:px-4 py-2 sm:py-3 text-center">
                                    <span class="hidden xs:inline">Percentage</span>
                                    <span class="xs:hidden">%</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DDE4E9] font-medium text-[11px] sm:text-xs">
                            <tr class="hover:bg-[#F4F6F8] transition-colors">
                                <td class="px-2 sm:px-4 py-2 sm:py-3 font-bold text-slate-900 dark:text-white flex items-center gap-1.5 sm:gap-2 min-w-0">
                                    <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-slate-900 dark:bg-slate-400 shrink-0"></span>
                                    <span class="truncate">Regular Office</span>
                                </td>
                                <td class="px-1.5 sm:px-4 py-2 sm:py-3 text-center font-bold text-slate-700 dark:text-slate-200 tabular-nums">{{ $analytics['regular_office']['days'] }}</td>
                                <td class="px-1.5 sm:px-4 py-2 sm:py-3 text-center font-bold text-slate-900 dark:text-white tabular-nums">{{ number_format($analytics['regular_office']['hours'], 1) }}h</td>
                                <td class="px-1.5 sm:px-4 py-2 sm:py-3 text-center font-extrabold text-slate-900 dark:text-white tabular-nums">
                                    <span class="px-1.5 sm:px-2 py-0.5 rounded-md bg-slate-100 text-[10px] sm:text-xs">{{ $analytics['regular_office']['percentage'] }}%</span>
                                </td>
                            </tr>
                            <tr class="hover:bg-purple-50/30 transition-colors">
                                <td class="px-2 sm:px-4 py-2 sm:py-3 font-bold text-purple-950 dark:text-purple-200 flex items-center gap-1.5 sm:gap-2 min-w-0">
                                    <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-purple-600 dark:bg-purple-400 shrink-0"></span>
                                    <span class="truncate">Overtime</span>
                                </td>
                                <td class="px-1.5 sm:px-4 py-2 sm:py-3 text-center font-bold text-purple-800 dark:text-purple-200 tabular-nums">{{ $analytics['overtime']['days'] }}</td>
                                <td class="px-1.5 sm:px-4 py-2 sm:py-3 text-center font-bold text-purple-900 dark:text-purple-200 tabular-nums">{{ number_format($analytics['overtime']['hours'], 1) }}h</td>
                                <td class="px-1.5 sm:px-4 py-2 sm:py-3 text-center font-extrabold text-purple-900 dark:text-purple-200 tabular-nums">
                                    <span class="px-1.5 sm:px-2 py-0.5 rounded-md bg-purple-100 text-purple-900 dark:bg-purple-500/20 dark:text-purple-200 text-[10px] sm:text-xs">{{ $analytics['overtime']['percentage'] }}%</span>
                                </td>
                            </tr>
                            <tr class="hover:bg-sky-50/30 transition-colors">
                                <td class="px-2 sm:px-4 py-2 sm:py-3 font-bold text-sky-950 dark:text-sky-200 flex items-center gap-1.5 sm:gap-2 min-w-0">
                                    <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-sky-600 dark:bg-sky-400 shrink-0"></span>
                                    <span class="truncate">Remote Work</span>
                                </td>
                                <td class="px-1.5 sm:px-4 py-2 sm:py-3 text-center font-bold text-sky-800 dark:text-sky-300 tabular-nums">{{ $analytics['remote_work']['days'] }}</td>
                                <td class="px-1.5 sm:px-4 py-2 sm:py-3 text-center font-bold text-sky-900 dark:text-sky-200 tabular-nums">{{ number_format($analytics['remote_work']['hours'], 1) }}h</td>
                                <td class="px-1.5 sm:px-4 py-2 sm:py-3 text-center font-extrabold text-sky-900 dark:text-sky-200 tabular-nums">
                                    <span class="px-1.5 sm:px-2 py-0.5 rounded-md bg-sky-100 text-sky-900 dark:bg-sky-500/20 dark:text-sky-200 text-[10px] sm:text-xs">{{ $analytics['remote_work']['percentage'] }}%</span>
                                </td>
                            </tr>
                            <tr class="hover:bg-blue-50/30 transition-colors">
                                <td class="px-2 sm:px-4 py-2 sm:py-3 font-bold text-blue-950 flex items-center gap-1.5 sm:gap-2 min-w-0">
                                    <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-blue-600 shrink-0"></span>
                                    <span class="truncate">Leave</span>
                                </td>
                                <td class="px-1.5 sm:px-4 py-2 sm:py-3 text-center font-bold text-blue-800 tabular-nums">{{ $analytics['leave']['days'] }}</td>
                                <td class="px-1.5 sm:px-4 py-2 sm:py-3 text-center text-slate-400 tabular-nums">&mdash;</td>
                                <td class="px-1.5 sm:px-4 py-2 sm:py-3 text-center font-extrabold text-blue-900 tabular-nums">
                                    <span class="px-1.5 sm:px-2 py-0.5 rounded-md bg-blue-100 text-blue-900 text-[10px] sm:text-xs">{{ $analytics['leave']['percentage'] }}%</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>

            <!-- Right Supplementary Insights & Invariant Callouts (5 Cols) -->
            <div class="lg:col-span-5 space-y-4 sm:space-y-5 w-full max-w-full">
                
                <!-- SECTION 9 SEPARATE KPI METRICS CALLOUTS -->
                <div class="bg-white p-4 sm:p-6 rounded-2xl sm:rounded-2xl border border-[#DDE4E9] shadow-2xs space-y-3.5 sm:space-y-4 w-full max-w-full overflow-hidden">
                    <h4 class="text-xs font-black uppercase tracking-wider text-slate-400 flex items-center gap-2">
                        <span>Distinct Metric Callouts</span>
                        <span class="h-px bg-slate-200 flex-1"></span>
                    </h4>

                    <!-- Late Days Card -->
                    <div class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-amber-50/70 border border-amber-200 flex items-center justify-between gap-3 sm:gap-4 min-w-0">
                        <div class="space-y-0.5 min-w-0 flex-1">
                            <span class="text-xs font-black uppercase tracking-wider text-amber-900 flex items-center gap-1.5 truncate">
                                <span>⏰</span>
                                <span>Late Attendance</span>
                            </span>
                            <p class="text-[11px] text-amber-800 font-medium break-words">
                                {{ $analytics['late']['days'] }} late days out of {{ $analytics['working_days'] }} scheduled workdays.
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-xl sm:text-2xl font-extrabold text-amber-800 tabular-nums">{{ $analytics['late']['days'] }}</span>
                            <span class="block text-[10px] font-bold text-amber-700 tabular-nums">{{ number_format($analytics['late']['percentage'], 2) }}%</span>
                        </div>
                    </div>

                    <!-- Night Work Days Card (CRITICAL: NEVER DISPLAY HOURS) -->
                    <div class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-indigo-50/70 border border-indigo-200 flex items-center justify-between gap-3 sm:gap-4 min-w-0">
                        <div class="space-y-0.5 min-w-0 flex-1">
                            <span class="text-xs font-black uppercase tracking-wider text-indigo-900 flex items-center gap-1.5 truncate">
                                <span>🌙</span>
                                <span>Night Work Days</span>
                            </span>
                            <p class="text-[11px] text-indigo-800 font-medium break-words">
                                Work at office after 7:00 PM (max 1 night day per shift date).
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-xl sm:text-2xl font-extrabold text-indigo-800 tabular-nums">{{ $analytics['night_work']['days'] }}</span>
                            <span class="block text-[10px] font-semibold text-indigo-600">Hours: N/A</span>
                        </div>
                    </div>

                    <!-- Absent Days Card -->
                    <div class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-rose-50/70 border border-rose-200 flex items-center justify-between gap-3 sm:gap-4 min-w-0">
                        <div class="space-y-0.5 min-w-0 flex-1">
                            <span class="text-xs font-black uppercase tracking-wider text-rose-900 flex items-center gap-1.5 truncate">
                                <span>🔴</span>
                                <span>Absent Days</span>
                            </span>
                            <p class="text-[11px] text-rose-800 font-medium break-words">
                                Unexcused workday misses (approved leaves excluded).
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-xl sm:text-2xl font-extrabold text-rose-800 tabular-nums">{{ $analytics['absent_days'] }}</span>
                            <span class="block text-[10px] font-bold text-rose-600">Unexcused</span>
                        </div>
                    </div>
                </div>

                <!-- WORK TIME CLASSIFICATION RULES AUDIT BOX -->
                <div class="bg-slate-900 text-white p-4 sm:p-6 rounded-2xl sm:rounded-2xl border border-slate-800 shadow-xl space-y-3.5 sm:space-y-4 w-full max-w-full overflow-hidden">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800 gap-2 min-w-0">
                        <h4 class="text-xs font-black uppercase tracking-wider text-amber-400 flex items-center gap-2 truncate">
                            <x-icon name="shield-check" class="w-4 h-4 text-amber-400 shrink-0" />
                            <span class="truncate">Enforced System Rules</span>
                        </h4>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold tabular-nums bg-emerald-950 text-emerald-400 border border-emerald-800 shrink-0">
                            Zero Double-Counting
                        </span>
                    </div>

                    <div class="space-y-2.5 text-xs text-slate-300">
                        <div class="flex items-start gap-2.5">
                            <span class="text-emerald-400 shrink-0 font-bold">&check;</span>
                            <span><strong>9:00 AM &ndash; 5:00 PM:</strong> Exclusively Regular Office Work. Overtime &amp; remote work never inflate regular hours.</span>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="text-emerald-400 shrink-0 font-bold">&check;</span>
                            <span><strong>Late arrival:</strong> Flagged as late, does NOT shift 5:00 PM regular end time to compensate.</span>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="text-emerald-400 shrink-0 font-bold">&check;</span>
                            <span><strong>Office after 5 PM:</strong> Separated into Overtime (5-7 PM) and Night Work (after 7 PM).</span>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="text-emerald-400 shrink-0 font-bold">&check;</span>
                            <span><strong>Home after 5 PM:</strong> Strictly Remote Work. Home work after 7 PM is Remote Work, never Night Work.</span>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="text-emerald-400 shrink-0 font-bold">&check;</span>
                            <span><strong>Night Work:</strong> Counted strictly as <strong>Days</strong>, never as hours. Max 1 day per date.</span>
                        </div>
                    </div>

                    @if($analytics['pending_extra']['count'] > 0)
                        <div class="pt-3 border-t border-slate-800 flex items-center justify-between text-xs">
                            <span class="text-amber-400 font-bold">Pending Review:</span>
                            <a href="{{ route('admin.extra-work.index') }}" class="px-2.5 py-1 rounded-lg bg-amber-400/20 text-amber-300 hover:bg-amber-400/30 font-bold transition-colors">
                                ⏳ {{ $analytics['pending_extra']['count'] }} Request(s) Awaiting Approval &rarr;
                            </a>
                        </div>
                    @endif
                </div>

            </div>

        </div>

        <!-- 6. DAY-BY-DAY ATTENDANCE LEDGER / AUDIT MATRIX -->
        <div class="bg-white p-4 sm:p-7 rounded-2xl sm:rounded-2xl border border-[#DDE4E9] shadow-2xs space-y-4 w-full max-w-full overflow-hidden">
            
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#DDE4E9] min-w-0">
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-black text-slate-900 tracking-tight font-display flex flex-wrap items-center gap-1.5 sm:gap-2">
                        <span>Daily Attendance &amp; Classification Ledger</span>
                        <span class="text-xs font-bold tabular-nums text-slate-400">({{ count($analytics['daily_records']) }} Days)</span>
                    </h3>
                    <p class="text-xs text-slate-500 font-medium mt-0.5 break-words">
                        Audit each date's punch times, classification window, overtime, night work flag, and remote hours.
                    </p>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2 text-xs overflow-x-auto no-scrollbar max-w-full py-0.5" style="scrollbar-width: none; -ms-overflow-style: none;">
                    <span class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 font-bold border border-emerald-200" style="white-space: nowrap !important;">
                        Present
                    </span>
                    <span class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 font-bold border border-amber-200" style="white-space: nowrap !important;">
                        Late
                    </span>
                    <span class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-800 font-bold border border-indigo-200" style="white-space: nowrap !important;">
                        🌙&nbsp;Night&nbsp;Work&nbsp;Day
                    </span>
                    <span class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-800 font-bold border border-blue-200" style="white-space: nowrap !important;">
                        Leave
                    </span>
                </div>
            </div>

            <div class="w-full max-w-full overflow-x-auto max-h-[600px] rounded-xl sm:rounded-2xl border border-[#DDE4E9] relative isolate" style="scrollbar-width: thin;">
                <table class="w-full text-left text-sm font-medium text-[#16232B] border-collapse">
                    <thead class="sticky top-0 z-10 bg-[#F4F6F8]/70 text-[#4B5C66] text-xs font-semibold uppercase tracking-wider border-b border-[#DDE4E9] text-slate-700 font-black uppercase tracking-wider border-b border-[#DDE4E9] shadow-2xs">
                        <tr>
                            <th class="px-4 py-3.5 text-center min-w-[60px]">Day</th>
                            <th class="px-4 py-3.5 min-w-[130px]">Date</th>
                            <th class="px-4 py-3.5 text-center min-w-[110px] whitespace-nowrap">Status</th>
                            <th class="px-4 py-3.5 text-center min-w-[100px]">Check-In</th>
                            <th class="px-4 py-3.5 text-center min-w-[100px]">Check-Out</th>
                            <th class="px-4 py-3.5 text-center min-w-[100px] bg-slate-200/50">Regular Office</th>
                            <th class="px-4 py-3.5 text-center min-w-[90px] bg-purple-50/80 text-purple-950">Overtime</th>
                            <th class="px-4 py-3.5 text-center min-w-[120px] bg-indigo-50/80 text-indigo-950">Night Work Day</th>
                            <th class="px-4 py-3.5 text-center min-w-[90px] bg-sky-50/80 text-sky-950">Remote</th>
                            <th class="px-4 py-3.5 text-center min-w-[90px] bg-slate-900 text-white">Total</th>
                            <th class="px-4 py-3.5 min-w-[160px]">Notes / Flags</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DDE4E9] font-medium">
                        @foreach($analytics['daily_records'] as $day)
                            <tr class="hover:bg-red-50/20 transition-colors {{ $day['is_weekend'] ? 'bg-[#F4F6F8] text-slate-400' : '' }}">
                                
                                <!-- Day Num -->
                                <td class="px-4 py-3 text-center font-bold tabular-nums text-slate-600">
                                    {{ sprintf('%02d', $day['day']) }}
                                </td>

                                <!-- Date & Day Name -->
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $day['full_date'] }}</div>
                                    <div class="text-[10px] text-slate-400 font-semibold">{{ $day['day_name'] }}</div>
                                </td>

                                <!-- Status Badge -->
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    @if($day['status'] === 'present')
                                        <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            Present
                                        </span>
                                    @elseif($day['status'] === 'late')
                                        <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-200">
                                            Late ({{ $day['late_minutes'] }}m)
                                        </span>
                                    @elseif($day['status'] === 'half_day')
                                        <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-100 text-orange-900 border border-orange-200">
                                            Half Day
                                        </span>
                                    @elseif($day['status'] === 'leave')
                                        <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800 border border-blue-200">
                                            Leave
                                        </span>
                                    @elseif($day['status'] === 'holiday')
                                        <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-purple-100 text-purple-800 border border-purple-200">
                                            🎉 Holiday
                                        </span>
                                    @elseif($day['status'] === 'off_day')
                                        <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-500 border border-[#DDE4E9]">
                                            Off Day
                                        </span>
                                    @elseif($day['status'] === 'absent')
                                        <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-200">
                                            Absent
                                        </span>
                                    @else
                                        <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-400 border border-[#DDE4E9]">
                                            Scheduled
                                        </span>
                                    @endif
                                </td>

                                <!-- Check In -->
                                <td class="px-4 py-3 text-center tabular-nums font-semibold text-slate-700">
                                    {{ $day['check_in'] ?? '—' }}
                                </td>

                                <!-- Check Out -->
                                <td class="px-4 py-3 text-center tabular-nums font-semibold text-slate-700">
                                    {{ $day['check_out'] ?? '—' }}
                                </td>

                                <!-- Regular Office Hours -->
                                <td class="px-4 py-3 text-center font-bold tabular-nums bg-slate-100/40 text-slate-900">
                                    {{ $day['regular_hours'] > 0 ? number_format($day['regular_hours'], 2).'h' : '—' }}
                                </td>

                                <!-- Overtime Hours -->
                                <td class="px-4 py-3 text-center font-bold tabular-nums bg-purple-50/40 text-purple-900">
                                    {{ $day['overtime_hours'] > 0 ? '+'.number_format($day['overtime_hours'], 2).'h' : '—' }}
                                </td>

                                <!-- Night Work Flag (SECTION 4: 1 NIGHT WORK DAY FLAG, NO HOURS) -->
                                <td class="px-4 py-3 text-center tabular-nums bg-indigo-50/40">
                                    @if($day['is_night_work_day'])
                                        <span class="px-2.5 py-1 rounded-xl bg-indigo-600 text-white text-[11px] font-black inline-flex items-center gap-1 shadow-2xs">
                                            <span>🌙</span>
                                            <span>1 Night Day</span>
                                        </span>
                                    @else
                                        <span class="text-slate-300">&mdash;</span>
                                    @endif
                                </td>

                                <!-- Remote Hours -->
                                <td class="px-4 py-3 text-center font-bold tabular-nums bg-sky-50/40 text-sky-900">
                                    {{ $day['remote_hours'] > 0 ? '+'.number_format($day['remote_hours'], 2).'h' : '—' }}
                                </td>

                                <!-- Total Day Hours -->
                                <td class="px-4 py-3 text-center font-extrabold tabular-nums bg-slate-900 text-white">
                                    {{ $day['total_hours'] > 0 ? number_format($day['total_hours'], 2).'h' : '—' }}
                                </td>

                                <!-- Notes -->
                                <td class="px-4 py-3 text-slate-500 text-[11px]">
                                    <div class="truncate max-w-[200px]" title="{{ $day['notes'] ?? '' }}">
                                        {{ $day['notes'] ?? '—' }}
                                    </div>
                                </td>

                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        </div>

    @else
        <!-- EMPTY STATE -->
        <div class="bg-white p-12 rounded-2xl border border-[#DDE4E9] text-center max-w-md mx-auto space-y-3">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-2xl">
                👤
            </div>
            <h3 class="text-lg font-black text-slate-800 font-display">No Employee Selected</h3>
            <p class="text-xs text-slate-500">
                Please select an active employee and month from the toolbar above to view their comprehensive attendance analytics.
            </p>
        </div>
    @endif

</div>

<!-- CHART.JS INITIALIZATION & ALPINE APP -->
<script>
    function employeeAnalyticsApp() {
        return {
            chartInstance: null,
            init() {
                @if($selectedEmployee && $analytics)
                    this.initChart();
                @endif
            },
            initChart() {
                const ctx = document.getElementById('monthlyBreakdownChart');
                if (!ctx) return;

                const chartConfigData = @json($analytics['chart'] ?? null);
                if (!chartConfigData) return;

                if (this.chartInstance) {
                    this.chartInstance.destroy();
                }

                const isDark = document.documentElement.classList.contains('dark');
                const isAllZero = !chartConfigData.data || chartConfigData.data.every(v => Number(v) === 0);
                const chartData = isAllZero ? [1] : chartConfigData.data;
                const chartColors = isAllZero ? [isDark ? '#24414D' : '#e2e8f0'] : chartConfigData.colors;
                const chartHoverColors = isAllZero ? [isDark ? '#2E5261' : '#cbd5e1'] : chartConfigData.hover_colors;

                this.chartInstance = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: isAllZero ? ['No Accounted Hours'] : chartConfigData.labels,
                        datasets: [{
                            data: chartData,
                            backgroundColor: chartColors,
                            hoverBackgroundColor: chartHoverColors,
                            borderColor: isDark ? '#142832' : '#ffffff',
                            borderWidth: 3,
                            hoverOffset: isAllZero ? 0 : 6,
                            cutout: '72%',
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: {
                            animateRotate: true,
                            animateScale: true,
                            duration: 1000,
                            easing: 'easeOutQuart'
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                enabled: !isAllZero,
                                backgroundColor: isDark ? '#0B1920' : '#0f172a',
                                borderColor: isDark ? '#24414D' : 'transparent',
                                borderWidth: isDark ? 1 : 0,
                                titleFont: { size: 13, weight: '600', family: "'Inter', sans-serif" },
                                bodyFont: { size: 12, weight: '500', family: "'Inter', sans-serif" },
                                padding: 12,
                                cornerRadius: 12,
                                displayColors: true,
                                callbacks: {
                                    label: function(context) {
                                        const idx = context.dataIndex;
                                        const category = chartConfigData.labels[idx];
                                        const days = chartConfigData.days[idx];
                                        const hours = chartConfigData.hours_display[idx];
                                        const pct = chartConfigData.percentages[idx];

                                        return [
                                            `Category: ${category}`,
                                            `Days: ${days}`,
                                            `Hours: ${hours}`,
                                            `Percentage: ${pct}%`
                                        ];
                                    }
                                }
                            }
                        }
                    }
                });

                window.addEventListener('inscript:theme-changed', () => {
                    if (!this.chartInstance) return;
                    const darkNow = document.documentElement.classList.contains('dark');
                    const ds = this.chartInstance.data.datasets[0];
                    if (isAllZero) {
                        ds.backgroundColor = [darkNow ? '#24414D' : '#e2e8f0'];
                        ds.hoverBackgroundColor = [darkNow ? '#2E5261' : '#cbd5e1'];
                    }
                    ds.borderColor = darkNow ? '#142832' : '#ffffff';
                    this.chartInstance.options.plugins.tooltip.backgroundColor = darkNow ? '#0B1920' : '#0f172a';
                    this.chartInstance.options.plugins.tooltip.borderColor = darkNow ? '#24414D' : 'transparent';
                    this.chartInstance.options.plugins.tooltip.borderWidth = darkNow ? 1 : 0;
                    this.chartInstance.update('none');
                });
            }
        };
    }
</script>
</x-app-layout>
