@php
    $waitingLeaveCount = \App\Models\LeaveRequest::where('status', 'pending')->count();
    $waitingExtraWorkCount = \App\Models\ExtraWork::where('status', 'pending')->count();
    $totalWaitingCount = $waitingLeaveCount + $waitingExtraWorkCount;
@endphp

<!-- SUPER ADMIN SUMMARY-ONLY SIDEBAR NAVIGATION (Navy #032E42, Red #C71D21 Active Item) -->
<div class="space-y-4">

    <!-- 1. MAIN -->
    <div class="space-y-1">
        <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-[#D3E1E8]/60 mb-1.5 select-none">
            Main
        </p>
        <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-[#D3E1E8]/75 text-center my-1 select-none" x-cloak>MAIN</p>

        <!-- Dashboard Summary -->
        @php $isDash = request()->routeIs('super_admin.dashboard'); @endphp
        <div class="relative group">
            <a href="{{ route('super_admin.dashboard') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isDash ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <x-icon name="layout-dashboard" class="w-4 h-4 shrink-0 {{ $isDash ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                    <span>Summary Dashboard</span>
                </div>
            </div>
        </div>

        <!-- Attendance Summary -->
        @php $isAttSum = request()->routeIs('super_admin.attendance.summary'); @endphp
        <div class="relative group">
            <a href="{{ route('super_admin.attendance.summary') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isAttSum ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <x-icon name="calendar-check" class="w-4 h-4 shrink-0 {{ $isAttSum ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                <span x-show="!sidebarCollapsed" class="truncate">Attendance Summary</span>
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                    <span>Attendance Summary</span>
                </div>
            </div>
        </div>

        <!-- Workforce Summary -->
        @php $isWfSum = request()->routeIs('super_admin.workforce.summary'); @endphp
        <div class="relative group">
            <a href="{{ route('super_admin.workforce.summary') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isWfSum ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <x-icon name="users" class="w-4 h-4 shrink-0 {{ $isWfSum ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                <span x-show="!sidebarCollapsed" class="truncate">Workforce Summary</span>
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                    <span>Workforce Summary</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. OPERATIONS -->
    <div class="space-y-1">
        <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-[#D3E1E8]/60 mb-1.5 select-none">
            Operations
        </p>
        <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-[#D3E1E8]/75 text-center my-1 select-none" x-cloak>OPS</p>

        <!-- Leaves & Extra Work Summary -->
        @php $isLeavesSum = request()->routeIs('super_admin.leaves_extra_work.summary'); @endphp
        <div class="relative group">
            <a href="{{ route('super_admin.leaves_extra_work.summary') }}"
               class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isLeavesSum ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <div class="flex items-center gap-3 min-w-0">
                    <x-icon name="calendar-days" class="w-4 h-4 shrink-0 {{ $isLeavesSum ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                    <span x-show="!sidebarCollapsed" class="truncate">Leaves &amp; Extra Work</span>
                </div>
                @if($totalWaitingCount > 0)
                    <span x-show="!sidebarCollapsed" class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-400/30">
                        {{ $totalWaitingCount }}
                    </span>
                @endif
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                    <span>Leaves &amp; Extra Work Summary ({{ $totalWaitingCount }} pending)</span>
                </div>
            </div>
        </div>

        <!-- Work From Home (Read-Only) -->
        @php $isWfhSum = request()->routeIs('work-from-home.*'); @endphp
        <div class="relative group">
            <a href="{{ route('work-from-home.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isWfhSum ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <x-icon name="house" class="w-4 h-4 shrink-0 {{ $isWfhSum ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                <span x-show="!sidebarCollapsed" class="truncate">Work From Home</span>
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                    <span>Work From Home (View Only)</span>
                </div>
            </div>
        </div>

        <!-- Holiday Management (Read-Only) -->
        @php $isHolidaysSum = request()->routeIs('super_admin.holidays.*'); @endphp
        <div class="relative group">
            <a href="{{ route('super_admin.holidays.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isHolidaysSum ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <x-icon name="calendar-range" class="w-4 h-4 shrink-0 {{ $isHolidaysSum ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                <span x-show="!sidebarCollapsed" class="truncate">Holiday Calendar</span>
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                    <span>Holiday Calendar (View Only)</span>
                </div>
            </div>
        </div>

        <!-- Audits & Reports Summary -->
        @php $isAuditsSum = request()->routeIs('super_admin.audits_reports.summary'); @endphp
        <div class="relative group">
            <a href="{{ route('super_admin.audits_reports.summary') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isAuditsSum ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <x-icon name="file-spreadsheet" class="w-4 h-4 shrink-0 {{ $isAuditsSum ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                <span x-show="!sidebarCollapsed" class="truncate">Audits &amp; Reports</span>
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                    <span>Audits &amp; Reports Summary</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. PROJECTS & TASKS -->
    <div class="space-y-1">
        <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-[#D3E1E8]/60 mb-1.5 select-none">
            Projects &amp; Tasks
        </p>
        <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-[#D3E1E8]/75 text-center my-1 select-none" x-cloak>TASKS</p>

        <!-- Task Tracker Summary -->
        @php $isTasksSum = request()->routeIs('super_admin.tasks.summary'); @endphp
        <div class="relative group">
            <a href="{{ route('super_admin.tasks.summary') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isTasksSum ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <x-icon name="check-square" class="w-4 h-4 shrink-0 {{ $isTasksSum ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                <span x-show="!sidebarCollapsed" class="truncate">Task Tracker Summary</span>
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                    <span>Task Tracker Summary</span>
                </div>
            </div>
        </div>

        <!-- Project Progress Summary -->
        @php $isProjectsSum = request()->routeIs('super_admin.projects.summary'); @endphp
        <div class="relative group">
            <a href="{{ route('super_admin.projects.summary') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isProjectsSum ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <x-icon name="folder-kanban" class="w-4 h-4 shrink-0 {{ $isProjectsSum ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                <span x-show="!sidebarCollapsed" class="truncate">Project Progress</span>
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                    <span>Project Progress Summary</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. SETTINGS -->
    <div class="space-y-1">
        <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-[#D3E1E8]/60 mb-1.5 select-none">
            Settings
        </p>
        <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-[#D3E1E8]/75 text-center my-1 select-none" x-cloak>SET</p>

        <!-- System Settings Overview -->
        @php $isSettingsOverview = request()->routeIs('super_admin.settings.overview'); @endphp
        <div class="relative group">
            <a href="{{ route('super_admin.settings.overview') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isSettingsOverview ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <x-icon name="sliders" class="w-4 h-4 shrink-0 {{ $isSettingsOverview ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                <span x-show="!sidebarCollapsed" class="truncate">System Overview</span>
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                    <span>System Settings Overview</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 5. FINANCE PORTAL (Super Admin Exclusive Gateway) -->
    <div class="pt-3 border-t border-white/10 space-y-1">
        <div x-show="!sidebarCollapsed" class="px-3 flex items-center justify-between mb-1.5 select-none">
            <span class="text-[10px] font-black uppercase tracking-wider text-[#F2B84B]">Finance Portal</span>
            <span class="text-[8px] font-black border border-[#F2B84B]/40 text-[#F2B84B] px-1 rounded uppercase">FULL ACCESS</span>
        </div>
        <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-[#F2B84B] text-center my-1 select-none" x-cloak>FIN</p>

        <div class="relative group">
            <a href="{{ route('admin.finance.dashboard') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold transition-all duration-150 bg-[#F2B84B]/15 hover:bg-[#F2B84B]/25 text-[#F2B84B] border border-[#F2B84B]/30 shadow-xs"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <x-icon name="landmark" class="w-4 h-4 shrink-0 text-[#F2B84B]" />
                <span x-show="!sidebarCollapsed" class="truncate font-black">Open Finance Portal</span>
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#F2B84B]/40 text-[#F2B84B]">
                    <span>Finance Portal (Full Access)</span>
                </div>
            </div>
        </div>
    </div>

</div>
