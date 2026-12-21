@php
    $waitingLeaveCount = $pendingLeaves ?? \App\Models\LeaveRequest::where('status', 'pending')->count();
    $waitingOvertimeCount = $pendingOvertimeCount ?? \App\Models\Overtime::where('status', 'pending')->count();
    $waitingWfhCount = \App\Models\ExtraWork::scheduledWfh()->where('status', 'pending')->count();
    $waitingLateArrivalCount = \App\Models\LateArrivalRequest::where('status', 'pending')->count();
    $waitingExtraWorkCount = \App\Models\ExtraWork::additionalWork()->where('status', 'pending')->count();
    $totalWaitingCount = $waitingLeaveCount + $waitingOvertimeCount + $waitingExtraWorkCount;
    $isSuperAdmin = auth()->check() && auth()->user()->isSuperAdmin();
@endphp

<!-- ADMIN OPERATIONS SIDEBAR NAVIGATION (Navy #032E42, Red #C71D21 Active Item) -->
<div class="space-y-4">

    <!-- 1. MAIN -->
    <div class="space-y-1">
        <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-[#D3E1E8]/60 mb-1.5 select-none">
            Main
        </p>
        <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-[#D3E1E8]/75 text-center my-1 select-none" x-cloak>MAIN</p>

        <!-- Dashboard -->
        @php $isDash = request()->routeIs('admin.dashboard'); @endphp
        <div class="relative group">
            <a href="{{ route('admin.dashboard') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isDash ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <x-icon name="layout-dashboard" class="w-4 h-4 shrink-0 {{ $isDash ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                    <span>Operations Dashboard</span>
                </div>
            </div>
        </div>

        <!-- Attendance & Work (Group) -->
        @php
            $attGroupActive = request()->routeIs('admin.attendance.*') || request()->routeIs('work-from-home.*') || request()->routeIs('admin.late-arrival-requests.*') || request()->routeIs('admin.shifts.*') || request()->routeIs('admin.holidays.*');
            $attWaitingCount = $waitingWfhCount + $waitingLateArrivalCount;
        @endphp
        <div x-data="{ open: {{ $attGroupActive ? 'true' : 'false' }} }" class="relative group">
            <button @click="open = !open" 
                    x-show="!sidebarCollapsed"
                    type="button"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $attGroupActive ? 'text-white font-bold bg-white/10' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="relative">
                        <x-icon name="calendar-check" class="w-4 h-4 shrink-0 {{ $attGroupActive ? 'text-[#C71D21]' : 'text-[#D3E1E8]/70' }}" />
                        @if($attWaitingCount > 0)
                            <span class="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-[#C71D21]"></span>
                        @endif
                    </div>
                    <span class="truncate">Attendance &amp; Work</span>
                </div>
                <div class="flex items-center gap-1.5">
                    @if($attWaitingCount > 0)
                        <span class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-[#C71D21] text-white">{{ $attWaitingCount }}</span>
                    @endif
                    <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none text-[#D3E1E8]/60" 
                         :class="open ? 'rotate-180 text-white' : ''" 
                         viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m6 9 6 6 6-6"/>
                    </svg>
                </div>
            </button>
            <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-white/15">
                <a href="{{ route('admin.attendance.index') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.attendance.*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    Attendance Ledger
                </a>
                <a href="{{ route('work-from-home.index') }}" 
                   class="flex items-center justify-between px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('work-from-home.*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    <span>Work From Home</span>
                    @if($waitingWfhCount > 0)
                        <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold {{ request()->routeIs('work-from-home.*') ? 'bg-white/25 text-white' : 'bg-[#C71D21] text-white' }}">{{ $waitingWfhCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.late-arrival-requests.index') }}" 
                   class="flex items-center justify-between px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.late-arrival-requests.*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    <span>Late Arrival Requests</span>
                    @if($waitingLateArrivalCount > 0)
                        <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold {{ request()->routeIs('admin.late-arrival-requests.*') ? 'bg-white/25 text-white' : 'bg-[#C71D21] text-white' }}">{{ $waitingLateArrivalCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.shifts.index') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.shifts.*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    Day &amp; Night Shifts
                </a>
                <a href="{{ route('admin.holidays.index') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.holidays.*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    Holiday Management
                </a>
            </div>
            <!-- Collapsed Trigger Button -->
            <a href="{{ route('admin.attendance.index') }}" x-show="sidebarCollapsed" title="Attendance & Work" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer relative {{ $attGroupActive ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/70 hover:bg-white/10 hover:text-white' }}" x-cloak>
                <x-icon name="calendar-check" class="w-4 h-4 shrink-0" />
                @if($attWaitingCount > 0)
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[#C71D21]"></span>
                @endif
            </a>
            <!-- Collapsed Flyout Popover -->
            <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-white/10">
                    <div class="absolute -left-1 top-4 w-2 h-2 bg-[#091219] rotate-45 border-l border-b border-white/10"></div>
                    <p class="px-2.5 py-1 text-[10px] font-black uppercase text-[#D3E1E8]/75 tracking-wider border-b border-white/10">Attendance &amp; Work</p>
                    <a href="{{ route('admin.attendance.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.attendance.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        Attendance Ledger
                    </a>
                    <a href="{{ route('work-from-home.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('work-from-home.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        <span>Work From Home</span>
                        @if($waitingWfhCount > 0)
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-[#C71D21] text-white">{{ $waitingWfhCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.late-arrival-requests.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.late-arrival-requests.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        <span>Late Arrival Requests</span>
                        @if($waitingLateArrivalCount > 0)
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-[#C71D21] text-white">{{ $waitingLateArrivalCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.shifts.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.shifts.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        Day &amp; Night Shifts
                    </a>
                    <a href="{{ route('admin.holidays.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.holidays.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        Holiday Management
                    </a>
                </div>
            </div>
        </div>

        <!-- Workforce (Group) -->
        @php
            $wfGroupActive = request()->routeIs('admin.employees.*') || request()->routeIs('admin.staff.*') || request()->routeIs('admin.users.*');
        @endphp
        <div x-data="{ open: {{ $wfGroupActive ? 'true' : 'false' }} }" class="relative group">
            <button @click="open = !open" 
                    x-show="!sidebarCollapsed"
                    type="button"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $wfGroupActive ? 'text-white font-bold bg-white/10' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <x-icon name="users" class="w-4 h-4 shrink-0 {{ $wfGroupActive ? 'text-[#C71D21]' : 'text-[#D3E1E8]/70' }}" />
                    <span class="truncate">Workforce</span>
                </div>
                <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none text-[#D3E1E8]/60" 
                     :class="open ? 'rotate-180 text-white' : ''" 
                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m6 9 6 6 6-6"/>
                </svg>
            </button>
            <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-white/15">
                <a href="{{ route('admin.employees.index') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.employees.*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    Employees
                </a>
                <a href="{{ route('admin.staff.index') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.staff.*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    Staff Supervisors
                </a>
                <a href="{{ route('admin.users.index') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.users.*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    User Management
                </a>
            </div>
            <!-- Collapsed Trigger Button -->
            <a href="{{ route('admin.employees.index') }}" x-show="sidebarCollapsed" title="Workforce Management" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $wfGroupActive ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/70 hover:bg-white/10 hover:text-white' }}" x-cloak>
                <x-icon name="users" class="w-4 h-4 shrink-0" />
            </a>
            <!-- Collapsed Flyout Popover -->
            <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-white/10">
                    <div class="absolute -left-1 top-4 w-2 h-2 bg-[#091219] rotate-45 border-l border-b border-white/10"></div>
                    <p class="px-2.5 py-1 text-[10px] font-black uppercase text-[#D3E1E8]/75 tracking-wider border-b border-white/10">Workforce</p>
                    <a href="{{ route('admin.employees.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.employees.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        Employees
                    </a>
                    <a href="{{ route('admin.staff.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.staff.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        Staff Supervisors
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.users.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        User Management
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. OPERATIONS GROUP -->
    <div class="space-y-1 pt-2 border-t border-white/10">
        <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-[#D3E1E8]/60 mb-1.5 select-none flex items-center justify-between">
            <span>Operations</span>
            @if($totalWaitingCount > 0)
                <span class="inline-flex items-center gap-1 text-[9px] font-bold text-white bg-[#C71D21] px-1.5 py-0.2 rounded-full">
                    {{ $totalWaitingCount }} waiting
                </span>
            @endif
        </p>
        <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-[#D3E1E8]/75 text-center my-1 select-none" x-cloak>OPS</p>

        <!-- Leaves & Extra Work (Group with Red Dot when items are waiting) -->
        @php
            $reqGroupActive = request()->routeIs('admin.leave.*') || request()->routeIs('admin.overtime.*') || request()->routeIs('admin.extra-work.*');
        @endphp
        <div x-data="{ open: {{ $reqGroupActive ? 'true' : 'false' }} }" class="relative group">
            <button @click="open = !open" 
                    x-show="!sidebarCollapsed"
                    type="button"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $reqGroupActive ? 'text-white font-bold bg-white/10' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="relative">
                        <x-icon name="file-text" class="w-4 h-4 shrink-0 {{ $reqGroupActive ? 'text-[#C71D21]' : 'text-[#D3E1E8]/70' }}" />
                        @if($totalWaitingCount > 0)
                            <span class="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-[#C71D21]"></span>
                        @endif
                    </div>
                    <span class="truncate">Leaves &amp; Extra Work</span>
                </div>
                <div class="flex items-center gap-1.5">
                    @if($totalWaitingCount > 0)
                        <span class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-[#C71D21] text-white">{{ $totalWaitingCount }}</span>
                    @endif
                    <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none text-[#D3E1E8]/60" 
                         :class="open ? 'rotate-180 text-white' : ''" 
                         viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m6 9 6 6 6-6"/>
                    </svg>
                </div>
            </button>
            <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-white/15">
                <a href="{{ route('admin.leave.index') }}" 
                   class="flex items-center justify-between px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.leave.*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    <span>Leave Requests</span>
                    @if($waitingLeaveCount > 0)
                        <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-[#C71D21] text-white">{{ $waitingLeaveCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.overtime.index') }}" 
                   class="flex items-center justify-between px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.overtime.*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    <span>Overtime Tracker</span>
                    @if($waitingOvertimeCount > 0)
                        <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-[#C71D21] text-white">{{ $waitingOvertimeCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.extra-work.index') }}" 
                   class="flex items-center justify-between px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.extra-work.*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    <span>Remote &amp; Extra Work</span>
                    @if($waitingExtraWorkCount > 0)
                        <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-[#C71D21] text-white">{{ $waitingExtraWorkCount }}</span>
                    @endif
                </a>
            </div>
            <!-- Collapsed Trigger Button -->
            <a href="{{ route('admin.leave.index') }}" x-show="sidebarCollapsed" title="Leaves & Extra Work" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer relative {{ $reqGroupActive ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/70 hover:bg-white/10 hover:text-white' }}" x-cloak>
                <x-icon name="file-text" class="w-4 h-4 shrink-0" />
                @if($totalWaitingCount > 0)
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[#C71D21]"></span>
                @endif
            </a>
            <!-- Collapsed Flyout Popover -->
            <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[210px] pointer-events-auto" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-white/10">
                    <div class="absolute -left-1 top-4 w-2 h-2 bg-[#091219] rotate-45 border-l border-b border-white/10"></div>
                    <p class="px-2.5 py-1 text-[10px] font-black uppercase text-[#D3E1E8]/75 tracking-wider border-b border-white/10">Leaves &amp; Extra Work</p>
                    <a href="{{ route('admin.leave.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.leave.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        <span>Leave Requests</span>
                        @if($waitingLeaveCount > 0)
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-[#C71D21] text-white">{{ $waitingLeaveCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.overtime.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.overtime.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        <span>Overtime Tracker</span>
                        @if($waitingOvertimeCount > 0)
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-[#C71D21] text-white">{{ $waitingOvertimeCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.extra-work.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.extra-work.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        <span>Remote &amp; Extra Work</span>
                        @if($waitingExtraWorkCount > 0)
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-[#C71D21] text-white">{{ $waitingExtraWorkCount }}</span>
                        @endif
                    </a>
                </div>
            </div>
        </div>

        <!-- Audits & Reports (Group) -->
        @php
            $repGroupActive = request()->routeIs('admin.reports.*');
        @endphp
        <div x-data="{ open: {{ $repGroupActive ? 'true' : 'false' }} }" class="relative group">
            <button @click="open = !open" 
                    x-show="!sidebarCollapsed"
                    type="button"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $repGroupActive ? 'text-white font-bold bg-white/10' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <x-icon name="clipboard-list" class="w-4 h-4 shrink-0 {{ $repGroupActive ? 'text-[#C71D21]' : 'text-[#D3E1E8]/70' }}" />
                    <span class="truncate">Audits &amp; Reports</span>
                </div>
                <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none text-[#D3E1E8]/60" 
                     :class="open ? 'rotate-180 text-white' : ''" 
                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m6 9 6 6 6-6"/>
                </svg>
            </button>
            <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-white/15">
                <a href="{{ route('admin.reports.monthly') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.reports.monthly') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    Monthly Work Summary
                </a>
                <a href="{{ route('admin.reports.analytics') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.reports.analytics') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    Attendance Analytics
                </a>
                <a href="{{ route('admin.reports.index') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.reports.index') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    Reports &amp; Exports
                </a>
            </div>
            <!-- Collapsed Trigger Button -->
            <a href="{{ route('admin.reports.monthly') }}" x-show="sidebarCollapsed" title="Audits & Reports" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $repGroupActive ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/70 hover:bg-white/10 hover:text-white' }}" x-cloak>
                <x-icon name="clipboard-list" class="w-4 h-4 shrink-0" />
            </a>
            <!-- Collapsed Flyout Popover -->
            <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-white/10">
                    <div class="absolute -left-1 top-4 w-2 h-2 bg-[#091219] rotate-45 border-l border-b border-white/10"></div>
                    <p class="px-2.5 py-1 text-[10px] font-black uppercase text-[#D3E1E8]/75 tracking-wider border-b border-white/10">Audits &amp; Reports</p>
                    <a href="{{ route('admin.reports.monthly') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.reports.monthly') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        Monthly Work Summary
                    </a>
                    <a href="{{ route('admin.reports.analytics') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.reports.analytics') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        Attendance Analytics
                    </a>
                    <a href="{{ route('admin.reports.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.reports.index') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        Reports &amp; Exports
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. PROJECTS & TASKS GROUP -->
    <div class="space-y-1 pt-2 border-t border-white/10">
        <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-[#D3E1E8]/60 mb-1.5 select-none">
            Projects &amp; Tasks
        </p>
        <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-[#D3E1E8]/75 text-center my-1 select-none" x-cloak>TASKS</p>

        <!-- Task Tracker (Group) -->
        @php
            $taskGroupActive = request()->routeIs('tasktracker.*');
        @endphp
        <div x-data="{ open: {{ $taskGroupActive ? 'true' : 'false' }} }" class="relative group">
            <button @click="open = !open" 
                    x-show="!sidebarCollapsed"
                    type="button"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $taskGroupActive ? 'text-white font-bold bg-white/10' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <x-icon name="kanban" class="w-4 h-4 shrink-0 {{ $taskGroupActive ? 'text-[#C71D21]' : 'text-[#D3E1E8]/70' }}" />
                    <span class="truncate">Task Tracker</span>
                </div>
                <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none text-[#D3E1E8]/60" 
                     :class="open ? 'rotate-180 text-white' : ''" 
                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m6 9 6 6 6-6"/>
                </svg>
            </button>
            <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-white/15">
                <a href="{{ route('tasktracker.dashboard') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.dashboard') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    Task Dashboard
                </a>
                <a href="{{ route('tasktracker.projects.index') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.projects.*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    Projects
                </a>
                <a href="{{ route('tasktracker.tasks.index') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.tasks.*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    All Tasks
                </a>
                <a href="{{ route('tasktracker.workload') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.workload') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    Team Workload
                </a>
                <a href="{{ route('tasktracker.reports') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.reports') && !request()->routeIs('tasktracker.reports.monthly-summary*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    Task Reports
                </a>
                <a href="{{ route('tasktracker.reports.monthly-summary') }}" 
                   class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.reports.monthly-summary*') ? 'bg-[#C71D21] text-white font-bold shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                    Project Summary
                </a>
            </div>
            <!-- Collapsed Trigger Button -->
            <a href="{{ route('tasktracker.dashboard') }}" x-show="sidebarCollapsed" title="Task Tracker" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $taskGroupActive ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/70 hover:bg-white/10 hover:text-white' }}" x-cloak>
                <x-icon name="kanban" class="w-4 h-4 shrink-0" />
            </a>
            <!-- Collapsed Flyout Popover -->
            <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-white/10">
                    <div class="absolute -left-1 top-4 w-2 h-2 bg-[#091219] rotate-45 border-l border-b border-white/10"></div>
                    <p class="px-2.5 py-1 text-[10px] font-black uppercase text-[#D3E1E8]/75 tracking-wider border-b border-white/10">Task Tracker</p>
                    <a href="{{ route('tasktracker.dashboard') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.dashboard') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        Task Dashboard
                    </a>
                    <a href="{{ route('tasktracker.projects.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.projects.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        Projects
                    </a>
                    <a href="{{ route('tasktracker.tasks.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.tasks.*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        All Tasks
                    </a>
                    <a href="{{ route('tasktracker.workload') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.workload') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        Team Workload
                    </a>
                    <a href="{{ route('tasktracker.reports') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.reports') && !request()->routeIs('tasktracker.reports.monthly-summary*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        Task Reports
                    </a>
                    <a href="{{ route('tasktracker.reports.monthly-summary') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.reports.monthly-summary*') ? 'bg-[#C71D21] text-white font-bold' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                        Project Summary
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. SETTINGS GROUP -->
    <div class="space-y-1 pt-2 border-t border-white/10">
        <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-[#D3E1E8]/60 mb-1.5 select-none">
            Settings
        </p>
        <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-[#D3E1E8]/75 text-center my-1 select-none" x-cloak>SET</p>

        <!-- System Settings -->
        @php $isSettings = request()->routeIs('admin.settings.index'); @endphp
        <div class="relative group">
            <a href="{{ route('admin.settings.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isSettings ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <x-icon name="settings" class="w-4 h-4 shrink-0 {{ $isSettings ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                <span x-show="!sidebarCollapsed" class="truncate">System Settings</span>
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                    <span>System Settings</span>
                </div>
            </div>
        </div>

        <!-- Email Recipients Settings -->
        @php $isEmailRecipients = request()->routeIs('admin.settings.email-recipients*'); @endphp
        <div class="relative group">
            <a href="{{ route('admin.settings.email-recipients') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isEmailRecipients ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
               :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                <x-icon name="mail" class="w-4 h-4 shrink-0 {{ $isEmailRecipients ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                <span x-show="!sidebarCollapsed" class="truncate">Email Recipients</span>
            </a>
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                    <span>Email Recipients Settings</span>
                </div>
            </div>
        </div>

        @if(auth()->user()?->role === 'admin')
            <!-- Monthly Report Email -->
            @php $isMonthlyReportEmail = request()->routeIs('admin.settings.monthly-report-email*'); @endphp
            <div class="relative group">
                <a href="{{ route('admin.settings.monthly-report-email') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isMonthlyReportEmail ? 'bg-[#C71D21] text-white font-bold shadow-sm' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}"
                   :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                    <x-icon name="calendar" class="w-4 h-4 shrink-0 {{ $isMonthlyReportEmail ? 'text-white' : 'text-[#D3E1E8]/70 group-hover:text-white' }}" />
                    <span x-show="!sidebarCollapsed" class="truncate">Monthly Report Email</span>
                </a>
                <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                    <div class="relative bg-[#091219] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-white/10">
                        <span>Monthly Report Email</span>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- 5. FINANCE & ACCOUNTS (SUPER ADMIN ONLY) --}}
    @if($isSuperAdmin)
        @php
            $isFinanceRoute = request()->routeIs('admin.finance.*');
        @endphp
        <div class="space-y-1 pt-2 border-t border-white/10">
            <!-- Section Label in Red with Outlined SUPER ADMIN Badge -->
            <div x-show="!sidebarCollapsed" class="px-3 mb-2 flex items-center justify-between gap-1 select-none">
                <span class="text-[10px] font-black uppercase tracking-wider text-[#C71D21]">
                    Finance &amp; Accounts
                </span>
                <span class="px-1.5 py-0.5 rounded border border-[#C71D21] text-[#C71D21] text-[9px] font-black tracking-wider uppercase">
                    SUPER ADMIN
                </span>
            </div>
            <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-[#C71D21] text-center my-1 select-none" x-cloak>FIN</p>

            <!-- Finance Portal (Group, Open) -->
            <div x-data="{ open: true }" class="relative group">
                <button @click="open = !open" 
                        x-show="!sidebarCollapsed"
                        type="button"
                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $isFinanceRoute ? ($isFinanceRoute ? 'text-white font-bold bg-white/10' : 'text-white font-bold bg-white/10') : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <x-icon name="landmark" class="w-4 h-4 shrink-0 {{ $isFinanceRoute ? 'text-[#F2B84B]' : 'text-[#D3E1E8]/70' }}" />
                        <span class="truncate">Finance Portal</span>
                    </div>
                    <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none text-[#D3E1E8]/60" 
                         :class="open ? 'rotate-180 text-white' : ''" 
                         viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m6 9 6 6 6-6"/>
                    </svg>
                </button>
                <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 {{ $isFinanceRoute ? 'border-[#F2B84B]/40' : 'border-white/15' }}">
                    <!-- 1. Finance Dashboard -->
                    @php $isFinDash = request()->routeIs('admin.finance.dashboard'); @endphp
                    <a href="{{ route('admin.finance.dashboard') }}" 
                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $isFinDash ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                        Finance Dashboard
                    </a>

                    <!-- 2. Employee Salaries -->
                    @php $isFinSal = request()->routeIs('admin.finance.salaries.*'); @endphp
                    <a href="{{ route('admin.finance.salaries.index') }}" 
                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $isFinSal ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                        Employee Salaries
                    </a>

                    <!-- 3. Salary Adjustments -->
                    @php $isFinAdj = request()->routeIs('admin.finance.adjustments.*'); @endphp
                    <a href="{{ route('admin.finance.adjustments.index') }}" 
                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $isFinAdj ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                        Salary Adjustments
                    </a>

                    <!-- 4. Monthly Payroll -->
                    @php $isFinPay = request()->routeIs('admin.finance.payroll.*'); @endphp
                    <a href="{{ route('admin.finance.payroll.index') }}" 
                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $isFinPay ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                        Monthly Payroll
                    </a>

                    <!-- 5. EPF and ETF -->
                    @php $isFinEpf = request()->routeIs('admin.finance.epf.*'); @endphp
                    <a href="{{ route('admin.finance.epf.index') }}" 
                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $isFinEpf ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                        EPF and ETF
                    </a>

                    <!-- 6. Profit & Loss (P&L) -->
                    @php $isFinPnl = request()->routeIs('admin.finance.pnl.*'); @endphp
                    <a href="{{ route('admin.finance.pnl.index') }}" 
                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $isFinPnl ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                        Profit &amp; Loss (P&amp;L)
                    </a>

                    <!-- 7. Income Management -->
                    @php $isFinInc = request()->routeIs('admin.finance.income.*'); @endphp
                    <a href="{{ route('admin.finance.income.index') }}" 
                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $isFinInc ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                        Income Management
                    </a>

                    <!-- 8. Expense Management -->
                    @php $isFinExp = request()->routeIs('admin.finance.expenses.*'); @endphp
                    <a href="{{ route('admin.finance.expenses.index') }}" 
                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $isFinExp ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                        Expense Management
                    </a>

                    <!-- 9. Finance Categories -->
                    @php $isFinCat = request()->routeIs('admin.finance.categories.*'); @endphp
                    <a href="{{ route('admin.finance.categories.index') }}" 
                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $isFinCat ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                        Finance Categories
                    </a>

                    <!-- 10. Tax Management -->
                    @php $isFinTax = request()->routeIs('admin.finance.tax.*'); @endphp
                    <a href="{{ route('admin.finance.tax.index') }}" 
                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $isFinTax ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                        Tax Management
                    </a>

                    <!-- 11. Financial Reports -->
                    @php $isFinRep = request()->routeIs('admin.finance.reports.*'); @endphp
                    <a href="{{ route('admin.finance.reports.index') }}" 
                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $isFinRep ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                        Financial Reports
                    </a>

                    <!-- 12. Finance Settings -->
                    @php $isFinSet = request()->routeIs('admin.finance.settings.*'); @endphp
                    <a href="{{ route('admin.finance.settings.index') }}" 
                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $isFinSet ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                        Finance Settings
                    </a>

                    <!-- 13. Finance Audit Logs -->
                    @php $isFinAudit = request()->routeIs('admin.finance.audit-logs.*'); @endphp
                    <a href="{{ route('admin.finance.audit-logs.index') }}" 
                       class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $isFinAudit ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-2xs' : 'text-[#D3E1E8]/70 hover:text-white hover:bg-white/10' }}">
                        Finance Audit Logs
                    </a>
                </div>

                <!-- Collapsed Trigger Button -->
                <a href="{{ route('admin.finance.dashboard') }}" x-show="sidebarCollapsed" title="Finance Portal" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $isFinanceRoute ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/70 hover:bg-white/10 hover:text-white' }}" x-cloak>
                    <x-icon name="landmark" class="w-4 h-4 shrink-0" />
                </a>

                <!-- Collapsed Flyout Popover -->
                <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[220px] pointer-events-auto" x-cloak>
                    <div class="relative bg-[#091219] text-white text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-white/10 max-h-[85vh] overflow-y-auto">
                        <div class="absolute -left-1 top-4 w-2 h-2 bg-[#091219] rotate-45 border-l border-b border-white/10"></div>
                        <div class="px-2.5 py-1 border-b border-white/10 flex items-center justify-between gap-1 select-none">
                            <span class="text-[10px] font-black uppercase text-[#F2B84B] tracking-wider">Finance Portal</span>
                            <span class="text-[8px] font-black border border-[#C71D21] text-[#C71D21] px-1 rounded uppercase">SUPER ADMIN</span>
                        </div>
                        <a href="{{ route('admin.finance.dashboard') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.dashboard') ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Finance Dashboard</a>
                        <a href="{{ route('admin.finance.salaries.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.salaries.*') ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Employee Salaries</a>
                        <a href="{{ route('admin.finance.adjustments.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.adjustments.*') ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Salary Adjustments</a>
                        <a href="{{ route('admin.finance.payroll.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.payroll.*') ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Monthly Payroll</a>
                        <a href="{{ route('admin.finance.epf.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.epf.*') ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">EPF and ETF</a>
                        <a href="{{ route('admin.finance.pnl.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.pnl.*') ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Profit &amp; Loss (P&amp;L)</a>
                        <a href="{{ route('admin.finance.income.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.income.*') ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Income Management</a>
                        <a href="{{ route('admin.finance.expenses.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.expenses.*') ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Expense Management</a>
                        <a href="{{ route('admin.finance.categories.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.categories.*') ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Finance Categories</a>
                        <a href="{{ route('admin.finance.tax.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.tax.*') ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Tax Management</a>
                        <a href="{{ route('admin.finance.reports.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.reports.*') ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Financial Reports</a>
                        <a href="{{ route('admin.finance.settings.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.settings.*') ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Finance Settings</a>
                        <a href="{{ route('admin.finance.audit-logs.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.audit-logs.*') ? 'bg-[#F2B84B] text-[#1A1200] font-black' : 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' }}">Finance Audit Logs</a>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
