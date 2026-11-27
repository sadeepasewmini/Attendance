<!-- EMPLOYEE NAVIGATION (Exact Labels, Order & Warm Paper Styling) -->
<div class="space-y-1">

    <!-- Section: MAIN -->
    <x-nav-section-label label="MAIN" />

    <!-- 1. My Dashboard -->
    <x-nav-link 
        :href="route('employee.dashboard')" 
        :active="request()->routeIs('employee.dashboard')" 
        icon="layout-dashboard" 
        label="My Dashboard" 
    />

    <!-- 2. Attendance & Work (Collapsible Group) -->
    @php
        $attActive = request()->routeIs('employee.attendance.*') || request()->routeIs('work-from-home.*') || request()->routeIs('employee.extra-work.*') || request()->routeIs('employee.holidays.*');
    @endphp
    <x-nav-group label="Attendance & Work" icon="calendar-check" :active="$attActive">
        <a href="{{ route('employee.attendance.index') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.attendance.index') ? 'bg-[var(--accent-soft,#FDE8E8)] text-[var(--accent-ink,#9F1619)] font-bold shadow-2xs' : 'text-[var(--muted,#55626B)] hover:text-[var(--ink,#1F2A33)] hover:bg-[var(--bg,#FBF8F5)]' }}">
            Attendance
        </a>
        <a href="{{ route('work-from-home.index') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('work-from-home.*') ? 'bg-[var(--accent-soft,#FDE8E8)] text-[var(--accent-ink,#9F1619)] font-bold shadow-2xs' : 'text-[var(--muted,#55626B)] hover:text-[var(--ink,#1F2A33)] hover:bg-[var(--bg,#FBF8F5)]' }}">
            Work From Home
        </a>
        <a href="{{ route('employee.extra-work.index') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.extra-work.*') ? 'bg-[var(--accent-soft,#FDE8E8)] text-[var(--accent-ink,#9F1619)] font-bold shadow-2xs' : 'text-[var(--muted,#55626B)] hover:text-[var(--ink,#1F2A33)] hover:bg-[var(--bg,#FBF8F5)]' }}">
            Extra Work
        </a>
        <a href="{{ route('employee.leave.index') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.leave.*') ? 'bg-[var(--accent-soft,#FDE8E8)] text-[var(--accent-ink,#9F1619)] font-bold shadow-2xs' : 'text-[var(--muted,#55626B)] hover:text-[var(--ink,#1F2A33)] hover:bg-[var(--bg,#FBF8F5)]' }}">
            Leave Management
        </a>
        <a href="{{ route('employee.holidays.index') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.holidays.*') ? 'bg-[var(--accent-soft,#FDE8E8)] text-[var(--accent-ink,#9F1619)] font-bold shadow-2xs' : 'text-[var(--muted,#55626B)] hover:text-[var(--ink,#1F2A33)] hover:bg-[var(--bg,#FBF8F5)]' }}">
            Holiday Management
        </a>
        <a href="{{ route('employee.attendance.monthlySummary') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.attendance.monthlySummary*') ? 'bg-[var(--accent-soft,#FDE8E8)] text-[var(--accent-ink,#9F1619)] font-bold shadow-2xs' : 'text-[var(--muted,#55626B)] hover:text-[var(--ink,#1F2A33)] hover:bg-[var(--bg,#FBF8F5)]' }}">
            Monthly Work Summary
        </a>
    </x-nav-group>

    <!-- Section: LEAVES & QUOTAS -->
    <x-nav-section-label label="LEAVES & QUOTAS" />

    <!-- 3. My Leaves & Quotas -->
    <x-nav-link 
        :href="route('employee.leave.index')" 
        :active="request()->routeIs('employee.leave.*')" 
        icon="calendar-days" 
        label="My Leaves & Quotas" 
    />

    <!-- Section: TASKS & PROJECTS -->
    <x-nav-section-label label="TASKS & PROJECTS" />

    <!-- 4. Tasks & Board (Group) -->
    @php
        $taskActive = request()->routeIs('tasktracker.*');
    @endphp
    <x-nav-group label="Tasks & Board" icon="kanban" :active="$taskActive">
        <a href="{{ route('tasktracker.dashboard') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.dashboard') ? 'bg-[var(--accent-soft,#FDE8E8)] text-[var(--accent-ink,#9F1619)] font-bold shadow-2xs' : 'text-[var(--muted,#55626B)] hover:text-[var(--ink,#1F2A33)] hover:bg-[var(--bg,#FBF8F5)]' }}">
            Task Overview
        </a>
        <a href="{{ route('tasktracker.my-tasks') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.my-tasks*') ? 'bg-[var(--accent-soft,#FDE8E8)] text-[var(--accent-ink,#9F1619)] font-bold shadow-2xs' : 'text-[var(--muted,#55626B)] hover:text-[var(--ink,#1F2A33)] hover:bg-[var(--bg,#FBF8F5)]' }}">
            My Tasks &amp; Board
        </a>
        <a href="{{ route('tasktracker.my-projects') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.my-projects*') ? 'bg-[var(--accent-soft,#FDE8E8)] text-[var(--accent-ink,#9F1619)] font-bold shadow-2xs' : 'text-[var(--muted,#55626B)] hover:text-[var(--ink,#1F2A33)] hover:bg-[var(--bg,#FBF8F5)]' }}">
            My Projects
        </a>
        <a href="{{ route('tasktracker.reports') }}" 
           class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.reports*') ? 'bg-[var(--accent-soft,#FDE8E8)] text-[var(--accent-ink,#9F1619)] font-bold shadow-2xs' : 'text-[var(--muted,#55626B)] hover:text-[var(--ink,#1F2A33)] hover:bg-[var(--bg,#FBF8F5)]' }}">
            Task Reports
        </a>
    </x-nav-group>

    <!-- Section: SETTINGS -->
    <x-nav-section-label label="SETTINGS" />

    <!-- 5. My Profile -->
    <x-nav-link 
        :href="route('employee.profile.index')" 
        :active="request()->routeIs('employee.profile.*')" 
        icon="user" 
        label="My Profile" 
    />

</div>
