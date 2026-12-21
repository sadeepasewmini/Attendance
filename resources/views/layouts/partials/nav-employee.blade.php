<!-- EMPLOYEE NAVIGATION (Navy #032E42 Sidebar, Brand Red #C71D21 Active Item) -->
<div class="space-y-4">

    <!-- Section: MAIN -->
    <div class="space-y-1">
        <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-[#D3E1E8]/60 mb-1.5 select-none">MAIN</p>
        <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-[#D3E1E8]/75 text-center my-1 select-none" x-cloak>MAIN</p>

        @php $isDash = request()->routeIs('employee.dashboard'); @endphp
        <a href="{{ route('employee.dashboard') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isDash ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''"
           title="My Dashboard">
            <x-icon name="layout-dashboard" class="w-4 h-4 shrink-0 {{ $isDash ? 'text-white' : 'text-[#D3E1E8]' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">My Dashboard</span>
        </a>

        @php
            $attActive = request()->routeIs('employee.attendance.*') || request()->routeIs('work-from-home.*') || request()->routeIs('employee.extra-work.*') || request()->routeIs('employee.late-arrival-requests.*') || request()->routeIs('employee.holidays.*');
        @endphp
        <div x-data="{ open: {{ $attActive ? 'true' : 'false' }} }" class="relative group">
            <button @click="open = !open"
                    x-show="!sidebarCollapsed"
                    type="button"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $attActive ? 'text-white font-bold bg-white/10' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <x-icon name="calendar-check" class="w-4 h-4 shrink-0 {{ $attActive ? 'text-[#C71D21]' : 'text-[#D3E1E8]' }}" />
                    <span class="truncate">Attendance &amp; Work</span>
                </div>
                <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none text-[#D3E1E8]" :class="open ? 'rotate-180 text-white' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-white/15">
                <a href="{{ route('employee.attendance.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.attendance.index') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Attendance</a>
                <a href="{{ route('work-from-home.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('work-from-home.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Work From Home</a>
                <a href="{{ route('employee.extra-work.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.extra-work.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Extra Work</a>
                <a href="{{ route('employee.late-arrival-requests.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.late-arrival-requests.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Late Arrival Requests</a>
                <a href="{{ route('employee.leave.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.leave.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Leave Management</a>
                <a href="{{ route('employee.holidays.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.holidays.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Holiday Management</a>
                <a href="{{ route('employee.attendance.monthlySummary') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.attendance.monthlySummary*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Monthly Work Summary</a>
            </div>
            <a href="{{ route('employee.attendance.index') }}" x-show="sidebarCollapsed" title="Attendance & Work" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all {{ $attActive ? 'bg-[#C71D21] text-white' : 'text-[#D3E1E8] hover:bg-white/10 hover:text-white' }}" x-cloak>
                <x-icon name="calendar-check" class="w-4 h-4 shrink-0" />
            </a>
        </div>
    </div>

    <!-- Section: LEAVES & QUOTAS -->
    <div class="space-y-1">
        <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-[#D3E1E8]/60 mb-1.5 select-none">LEAVES &amp; QUOTAS</p>
        @php $isLeave = request()->routeIs('employee.leave.*'); @endphp
        <a href="{{ route('employee.leave.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isLeave ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''"
           title="My Leaves & Quotas">
            <x-icon name="calendar-days" class="w-4 h-4 shrink-0 {{ $isLeave ? 'text-white' : 'text-[#D3E1E8]' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">My Leaves &amp; Quotas</span>
        </a>
    </div>

    <!-- Section: TASKS & PROJECTS -->
    <div class="space-y-1">
        <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-[#D3E1E8]/60 mb-1.5 select-none">TASKS &amp; PROJECTS</p>
        @php $taskActive = request()->routeIs('tasktracker.*'); @endphp
        <div x-data="{ open: {{ $taskActive ? 'true' : 'false' }} }" class="relative group">
            <button @click="open = !open"
                    x-show="!sidebarCollapsed"
                    type="button"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $taskActive ? 'text-white font-bold bg-white/10' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <x-icon name="kanban" class="w-4 h-4 shrink-0 {{ $taskActive ? 'text-[#C71D21]' : 'text-[#D3E1E8]' }}" />
                    <span class="truncate">Tasks &amp; Board</span>
                </div>
                <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none text-[#D3E1E8]" :class="open ? 'rotate-180 text-white' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-white/15">
                <a href="{{ route('tasktracker.dashboard') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.dashboard') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Task Overview</a>
                <a href="{{ route('tasktracker.my-tasks') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.my-tasks*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">My Tasks &amp; Board</a>
                <a href="{{ route('tasktracker.my-projects') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.my-projects*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">My Projects</a>
                <a href="{{ route('tasktracker.reports') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.reports*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Task Reports</a>
            </div>
            <a href="{{ route('tasktracker.dashboard') }}" x-show="sidebarCollapsed" title="Tasks & Board" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all {{ $taskActive ? 'bg-[#C71D21] text-white' : 'text-[#D3E1E8] hover:bg-white/10 hover:text-white' }}" x-cloak>
                <x-icon name="kanban" class="w-4 h-4 shrink-0" />
            </a>
        </div>
    </div>

    <!-- Section: SETTINGS -->
    <div class="space-y-1">
        <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-[#D3E1E8]/60 mb-1.5 select-none">SETTINGS</p>
        @php $isProfile = request()->routeIs('employee.profile.*'); @endphp
        <a href="{{ route('employee.profile.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isProfile ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''"
           title="My Profile">
            <x-icon name="user" class="w-4 h-4 shrink-0 {{ $isProfile ? 'text-white' : 'text-[#D3E1E8]' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">My Profile</span>
        </a>
    </div>

</div>
