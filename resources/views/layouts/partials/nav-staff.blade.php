<!-- STAFF OBSERVATIONAL SIDEBAR NAVIGATION (Light, Teal Accent #0F766E, Exact Order) -->
<div class="space-y-1">

    <!-- Section: MAIN -->
    <x-nav-section-label label="MAIN" />

    <!-- 1. Monitoring Console -->
    <x-nav-link 
        :href="route('staff.dashboard')" 
        :active="request()->routeIs('staff.dashboard')" 
        icon="layout-dashboard" 
        label="Monitoring Console" 
    />

    <!-- 2. View Employees -->
    <x-nav-link 
        :href="route('staff.employees.index')" 
        :active="request()->routeIs('staff.employees.*')" 
        icon="users" 
        label="View Employees" 
    />

    <!-- Attendance Logs (Collapsible Group) -->
    @php
        $attActive = request()->routeIs('staff.attendance.*') || request()->routeIs('work-from-home.*') || request()->routeIs('staff.holidays.*');
    @endphp
    <x-nav-group label="Attendance Logs" icon="calendar-check" :active="$attActive">
        <a href="{{ route('staff.attendance.index') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.attendance.index') ? 'bg-[var(--accent-soft,#D9EFEC)] text-[var(--accent-ink,#0B5C55)] font-bold shadow-2xs' : 'text-[var(--muted,#50626B)] hover:text-[var(--ink,#12303A)] hover:bg-[var(--bg,#F1F5F6)]' }}">
            All Attendance
        </a>
        <a href="{{ route('work-from-home.index') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('work-from-home.*') ? 'bg-[var(--accent-soft,#D9EFEC)] text-[var(--accent-ink,#0B5C55)] font-bold shadow-2xs' : 'text-[var(--muted,#50626B)] hover:text-[var(--ink,#12303A)] hover:bg-[var(--bg,#F1F5F6)]' }}">
            Work From Home
        </a>
        <a href="{{ route('staff.attendance.dayShift') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.attendance.dayShift') ? 'bg-[var(--accent-soft,#D9EFEC)] text-[var(--accent-ink,#0B5C55)] font-bold shadow-2xs' : 'text-[var(--muted,#50626B)] hover:text-[var(--ink,#12303A)] hover:bg-[var(--bg,#F1F5F6)]' }}">
            Day Shift Logs
        </a>
        <a href="{{ route('staff.attendance.nightShift') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.attendance.nightShift') ? 'bg-[var(--accent-soft,#D9EFEC)] text-[var(--accent-ink,#0B5C55)] font-bold shadow-2xs' : 'text-[var(--muted,#50626B)] hover:text-[var(--ink,#12303A)] hover:bg-[var(--bg,#F1F5F6)]' }}">
            Night Shift Logs
        </a>
        <a href="{{ route('staff.holidays.index') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.holidays.*') ? 'bg-[var(--accent-soft,#D9EFEC)] text-[var(--accent-ink,#0B5C55)] font-bold shadow-2xs' : 'text-[var(--muted,#50626B)] hover:text-[var(--ink,#12303A)] hover:bg-[var(--bg,#F1F5F6)]' }}">
            Holiday Calendar
        </a>
    </x-nav-group>

    <!-- Section: OPERATIONS -->
    <x-nav-section-label label="OPERATIONS" />

    <!-- Workforce Activity (Group) -->
    @php
        $wfActive = request()->routeIs('staff.leave.*') || request()->routeIs('staff.overtime.*') || request()->routeIs('staff.extra-work.*');
    @endphp
    <x-nav-group label="Workforce Activity" icon="briefcase" :active="$wfActive">
        <a href="{{ route('staff.leave.index') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.leave.*') ? 'bg-[var(--accent-soft,#D9EFEC)] text-[var(--accent-ink,#0B5C55)] font-bold shadow-2xs' : 'text-[var(--muted,#50626B)] hover:text-[var(--ink,#12303A)] hover:bg-[var(--bg,#F1F5F6)]' }}">
            Leave Records
        </a>
        <a href="{{ route('staff.overtime.index') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.overtime.*') ? 'bg-[var(--accent-soft,#D9EFEC)] text-[var(--accent-ink,#0B5C55)] font-bold shadow-2xs' : 'text-[var(--muted,#50626B)] hover:text-[var(--ink,#12303A)] hover:bg-[var(--bg,#F1F5F6)]' }}">
            Overtime Ledger
        </a>
        <a href="{{ route('staff.extra-work.index') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.extra-work.*') ? 'bg-[var(--accent-soft,#D9EFEC)] text-[var(--accent-ink,#0B5C55)] font-bold shadow-2xs' : 'text-[var(--muted,#50626B)] hover:text-[var(--ink,#12303A)] hover:bg-[var(--bg,#F1F5F6)]' }}">
            Remote &amp; Extra Work
        </a>
    </x-nav-group>

    <!-- Reports (Group) -->
    @php
        $repActive = request()->routeIs('staff.reports.*');
    @endphp
    <x-nav-group label="Reports" icon="clipboard-list" :active="$repActive">
        <a href="{{ route('staff.reports.monthly') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.reports.monthly') ? 'bg-[var(--accent-soft,#D9EFEC)] text-[var(--accent-ink,#0B5C55)] font-bold shadow-2xs' : 'text-[var(--muted,#50626B)] hover:text-[var(--ink,#12303A)] hover:bg-[var(--bg,#F1F5F6)]' }}">
            Monthly Summary
        </a>
        <a href="{{ route('staff.reports.index') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.reports.index') ? 'bg-[var(--accent-soft,#D9EFEC)] text-[var(--accent-ink,#0B5C55)] font-bold shadow-2xs' : 'text-[var(--muted,#50626B)] hover:text-[var(--ink,#12303A)] hover:bg-[var(--bg,#F1F5F6)]' }}">
            Exportable Reports
        </a>
    </x-nav-group>

    <!-- Section: PROJECT MONITORING -->
    <x-nav-section-label label="PROJECT MONITORING" />

    <!-- Task Monitoring (Group) -->
    @php
        $taskActive = request()->routeIs('tasktracker.*');
    @endphp
    <x-nav-group label="Task Monitoring" icon="kanban" :active="$taskActive">
        <a href="{{ route('tasktracker.dashboard') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.dashboard') ? 'bg-[var(--accent-soft,#D9EFEC)] text-[var(--accent-ink,#0B5C55)] font-bold shadow-2xs' : 'text-[var(--muted,#50626B)] hover:text-[var(--ink,#12303A)] hover:bg-[var(--bg,#F1F5F6)]' }}">
            Task Dashboard
        </a>
        <a href="{{ route('tasktracker.projects.index') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.projects.*') ? 'bg-[var(--accent-soft,#D9EFEC)] text-[var(--accent-ink,#0B5C55)] font-bold shadow-2xs' : 'text-[var(--muted,#50626B)] hover:text-[var(--ink,#12303A)] hover:bg-[var(--bg,#F1F5F6)]' }}">
            Projects
        </a>
        <a href="{{ route('tasktracker.workload') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.workload') ? 'bg-[var(--accent-soft,#D9EFEC)] text-[var(--accent-ink,#0B5C55)] font-bold shadow-2xs' : 'text-[var(--muted,#50626B)] hover:text-[var(--ink,#12303A)] hover:bg-[var(--bg,#F1F5F6)]' }}">
            Team Workload
        </a>
    </x-nav-group>

</div>
