@php
    $role = auth()->check() ? auth()->user()->role : 'employee';
    $isSuperAdmin = auth()->check() && (auth()->user()->is_super_admin || auth()->user()->role === 'super_admin');
    $isFinancePortal = request()->routeIs('admin.finance.*');
    $isAdminUser = in_array($role, ['super_admin', 'admin'], true) && ! $isFinancePortal;
    $isStaffUser = $role === 'staff';
    $isEmployeeUser = $role === 'employee';

    // Build the flat link array for the current role
    $mobileNavItems = [];

    if ($isFinancePortal && $isSuperAdmin) {
        $mobileNavItems = [
            ['route' => 'super_admin.dashboard', 'label' => 'Operations Summary', 'icon' => 'arrow-left', 'active' => false],
            ['route' => 'admin.finance.dashboard', 'label' => 'Finance Dashboard', 'icon' => 'layout-dashboard', 'active' => request()->routeIs('admin.finance.dashboard')],
            ['route' => 'admin.finance.salaries.index', 'label' => 'Employee Salaries', 'icon' => 'banknote', 'active' => request()->routeIs('admin.finance.salaries.*')],
            ['route' => 'admin.finance.adjustments.index', 'label' => 'Salary Adjustments', 'icon' => 'sliders-horizontal', 'active' => request()->routeIs('admin.finance.adjustments.*')],
            ['route' => 'admin.finance.payroll.index', 'label' => 'Monthly Payroll', 'icon' => 'receipt', 'active' => request()->routeIs('admin.finance.payroll.*')],
            ['route' => 'admin.finance.epf.index', 'label' => 'EPF and ETF', 'icon' => 'landmark', 'active' => request()->routeIs('admin.finance.epf.*')],
            ['route' => 'admin.finance.pnl.index', 'label' => 'Profit & Loss (P&L)', 'icon' => 'trending-up', 'active' => request()->routeIs('admin.finance.pnl.*')],
            ['route' => 'admin.finance.income.index', 'label' => 'Income Management', 'icon' => 'arrow-up-right', 'active' => request()->routeIs('admin.finance.income.*')],
            ['route' => 'admin.finance.expenses.index', 'label' => 'Expense Management', 'icon' => 'arrow-down-left', 'active' => request()->routeIs('admin.finance.expenses.*')],
            ['route' => 'admin.finance.categories.index', 'label' => 'Finance Categories', 'icon' => 'tags', 'active' => request()->routeIs('admin.finance.categories.*')],
            ['route' => 'admin.finance.tax.index', 'label' => 'Tax Management', 'icon' => 'file-percent', 'active' => request()->routeIs('admin.finance.tax.*')],
            ['route' => 'admin.finance.reports.index', 'label' => 'Financial Reports', 'icon' => 'file-text', 'active' => request()->routeIs('admin.finance.reports.*')],
            ['route' => 'admin.finance.settings.index', 'label' => 'Finance Settings', 'icon' => 'settings', 'active' => request()->routeIs('admin.finance.settings.*')],
            ['route' => 'admin.finance.audit-logs.index', 'label' => 'Finance Audit Logs', 'icon' => 'shield-alert', 'active' => request()->routeIs('admin.finance.audit-logs.*')],
        ];
    } elseif ($isSuperAdmin && ! $isFinancePortal) {
        $mobileNavItems = [
            ['route' => 'super_admin.dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'active' => request()->routeIs('super_admin.dashboard')],
            ['route' => 'super_admin.attendance.summary', 'label' => 'Attendance Summary', 'icon' => 'calendar-check', 'active' => request()->routeIs('super_admin.attendance.summary')],
            ['route' => 'super_admin.workforce.summary', 'label' => 'Workforce Summary', 'icon' => 'users', 'active' => request()->routeIs('super_admin.workforce.summary')],
            ['route' => 'super_admin.leaves_extra_work.summary', 'label' => 'Leaves & Extra Work', 'icon' => 'calendar-days', 'active' => request()->routeIs('super_admin.leaves_extra_work.summary')],
            ['route' => 'work-from-home.index', 'label' => 'Work From Home', 'icon' => 'house', 'active' => request()->routeIs('work-from-home.*')],
            ['route' => 'super_admin.holidays.index', 'label' => 'Holiday Calendar', 'icon' => 'calendar-range', 'active' => request()->routeIs('super_admin.holidays.*')],
            ['route' => 'super_admin.audits_reports.summary', 'label' => 'Audits & Reports', 'icon' => 'file-spreadsheet', 'active' => request()->routeIs('super_admin.audits_reports.summary')],
            ['route' => 'super_admin.tasks.summary', 'label' => 'Task Tracker', 'icon' => 'check-square', 'active' => request()->routeIs('super_admin.tasks.summary')],
            ['route' => 'super_admin.projects.summary', 'label' => 'Project Progress', 'icon' => 'folder-kanban', 'active' => request()->routeIs('super_admin.projects.summary')],
            ['route' => 'super_admin.settings.overview', 'label' => 'System Overview', 'icon' => 'sliders', 'active' => request()->routeIs('super_admin.settings.overview')],
            ['route' => 'admin.finance.dashboard', 'label' => 'Finance Portal', 'icon' => 'landmark', 'active' => false],
        ];
    } elseif ($isAdminUser) {
        $mobileNavItems = [
            ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'active' => request()->routeIs('admin.dashboard')],
            ['route' => 'admin.attendance.index', 'label' => 'Attendance Ledger', 'icon' => 'calendar-check', 'active' => request()->routeIs('admin.attendance.index')],
            ['route' => 'work-from-home.index', 'label' => 'Work From Home', 'icon' => 'house', 'active' => request()->routeIs('work-from-home.*')],
            ['route' => 'admin.shifts.index', 'label' => 'Day & Night Shifts', 'icon' => 'clock-4', 'active' => request()->routeIs('admin.shifts.*')],
            ['route' => 'admin.holidays.index', 'label' => 'Holiday Management', 'icon' => 'calendar-range', 'active' => request()->routeIs('admin.holidays.*')],
            ['route' => 'admin.employees.index', 'label' => 'Employees', 'icon' => 'users', 'active' => request()->routeIs('admin.employees.*')],
            ['route' => 'admin.staff.index', 'label' => 'Staff Supervisors', 'icon' => 'shield-user', 'active' => request()->routeIs('admin.staff.*')],
            ['route' => 'admin.users.index', 'label' => 'User Management', 'icon' => 'user-cog', 'active' => request()->routeIs('admin.users.*')],
            ['route' => 'admin.leave.index', 'label' => 'Leave Requests', 'icon' => 'calendar-days', 'active' => request()->routeIs('admin.leave.*')],
            ['route' => 'admin.overtime.index', 'label' => 'Overtime Tracker', 'icon' => 'history', 'active' => request()->routeIs('admin.overtime.*')],
            ['route' => 'admin.extra-work.index', 'label' => 'Remote & Extra Work', 'icon' => 'laptop', 'active' => request()->routeIs('admin.extra-work.*')],
            ['route' => 'admin.reports.monthly', 'label' => 'Monthly Work Summary', 'icon' => 'file-spreadsheet', 'active' => request()->routeIs('admin.reports.monthly')],
            ['route' => 'admin.reports.analytics', 'label' => 'Attendance Analytics', 'icon' => 'bar-chart-3', 'active' => request()->routeIs('admin.reports.analytics')],
            ['route' => 'admin.reports.index', 'label' => 'Reports & Exports', 'icon' => 'download', 'active' => request()->routeIs('admin.reports.index')],
            ['route' => 'tasktracker.dashboard', 'label' => 'Task Dashboard', 'icon' => 'check-square', 'active' => request()->routeIs('tasktracker.dashboard')],
            ['route' => 'tasktracker.projects.index', 'label' => 'Projects', 'icon' => 'folder-kanban', 'active' => request()->routeIs('tasktracker.projects.*')],
            ['route' => 'tasktracker.tasks.index', 'label' => 'All Tasks', 'icon' => 'list-checks', 'active' => request()->routeIs('tasktracker.tasks.*')],
            ['route' => 'tasktracker.workload', 'label' => 'Team Workload', 'icon' => 'users-round', 'active' => request()->routeIs('tasktracker.workload')],
            ['route' => 'tasktracker.reports', 'label' => 'Task Reports', 'icon' => 'file-bar-chart', 'active' => request()->routeIs('tasktracker.reports')],
            ['route' => 'tasktracker.reports.monthly-summary', 'label' => 'Project Summary', 'icon' => 'pie-chart', 'active' => request()->routeIs('tasktracker.reports.monthly-summary')],
            ['route' => 'admin.settings.index', 'label' => 'System Settings', 'icon' => 'sliders', 'active' => request()->routeIs('admin.settings.index')],
            ['route' => 'admin.settings.email-recipients', 'label' => 'Email Recipients', 'icon' => 'mail', 'active' => request()->routeIs('admin.settings.email-recipients*')],
        ];
        if ($isSuperAdmin) {
            $mobileNavItems[] = ['route' => 'admin.finance.dashboard', 'label' => 'Finance Portal (Super Admin)', 'icon' => 'coins', 'active' => request()->routeIs('admin.finance.*')];
        }
    } elseif ($isStaffUser) {
        $mobileNavItems = [
            ['route' => 'staff.dashboard', 'label' => 'Monitoring Console', 'icon' => 'monitor', 'active' => request()->routeIs('staff.dashboard')],
            ['route' => 'staff.employees.index', 'label' => 'View Employees', 'icon' => 'users', 'active' => request()->routeIs('staff.employees.*')],
            ['route' => 'staff.attendance.index', 'label' => 'All Attendance', 'icon' => 'calendar-check', 'active' => request()->routeIs('staff.attendance.index')],
            ['route' => 'work-from-home.index', 'label' => 'Work From Home', 'icon' => 'house', 'active' => request()->routeIs('work-from-home.*')],
            ['route' => 'staff.attendance.dayShift', 'label' => 'Day Shift Logs', 'icon' => 'sun', 'active' => request()->routeIs('staff.attendance.dayShift')],
            ['route' => 'staff.attendance.nightShift', 'label' => 'Night Shift Logs', 'icon' => 'moon', 'active' => request()->routeIs('staff.attendance.nightShift')],
            ['route' => 'staff.holidays.index', 'label' => 'Holiday Calendar', 'icon' => 'calendar-range', 'active' => request()->routeIs('staff.holidays.*')],
            ['route' => 'staff.leave.index', 'label' => 'Leave Records', 'icon' => 'calendar-days', 'active' => request()->routeIs('staff.leave.*')],
            ['route' => 'staff.overtime.index', 'label' => 'Overtime Ledger', 'icon' => 'clock', 'active' => request()->routeIs('staff.overtime.*')],
            ['route' => 'staff.extra-work.index', 'label' => 'Remote & Extra Work', 'icon' => 'laptop', 'active' => request()->routeIs('staff.extra-work.*')],
            ['route' => 'staff.reports.monthly', 'label' => 'Monthly Summary', 'icon' => 'file-text', 'active' => request()->routeIs('staff.reports.monthly')],
            ['route' => 'staff.reports.index', 'label' => 'Exportable Reports', 'icon' => 'download', 'active' => request()->routeIs('staff.reports.index')],
            ['route' => 'tasktracker.dashboard', 'label' => 'Task Dashboard', 'icon' => 'check-square', 'active' => request()->routeIs('tasktracker.dashboard')],
            ['route' => 'tasktracker.projects.index', 'label' => 'Projects', 'icon' => 'folder-kanban', 'active' => request()->routeIs('tasktracker.projects.*')],
            ['route' => 'tasktracker.workload', 'label' => 'Team Workload', 'icon' => 'users-round', 'active' => request()->routeIs('tasktracker.workload')],
            ['route' => 'profile.edit', 'label' => 'Account Profile', 'icon' => 'user', 'active' => request()->routeIs('profile.*')],
        ];
    } else {
        // Employee
        $mobileNavItems = [
            ['route' => 'employee.dashboard', 'label' => 'My Dashboard', 'icon' => 'layout-dashboard', 'active' => request()->routeIs('employee.dashboard')],
            ['route' => 'employee.attendance.monthlySummary', 'label' => 'Monthly Summary', 'icon' => 'calendar-days', 'active' => request()->routeIs('employee.attendance.monthlySummary')],
            ['route' => 'employee.attendance.index', 'label' => 'Attendance History', 'icon' => 'clock', 'active' => request()->routeIs('employee.attendance.index')],
            ['route' => 'work-from-home.index', 'label' => 'Work From Home', 'icon' => 'house', 'active' => request()->routeIs('work-from-home.*')],
            ['route' => 'employee.extra-work.index', 'label' => 'Remote & Extra Work', 'icon' => 'briefcase', 'active' => request()->routeIs('employee.extra-work.*')],
            ['route' => 'employee.holidays.index', 'label' => 'Holiday Calendar', 'icon' => 'calendar-range', 'active' => request()->routeIs('employee.holidays.*')],
            ['route' => 'employee.leave.index', 'label' => 'My Leaves & Quotas', 'icon' => 'calendar-off', 'active' => request()->routeIs('employee.leave.*')],
            ['route' => 'tasktracker.dashboard', 'label' => 'Task Overview', 'icon' => 'check-square', 'active' => request()->routeIs('tasktracker.dashboard')],
            ['route' => 'tasktracker.my-tasks', 'label' => 'My Tasks & Board', 'icon' => 'kanban', 'active' => request()->routeIs('tasktracker.my-tasks*')],
            ['route' => 'tasktracker.my-projects', 'label' => 'My Projects', 'icon' => 'folder-kanban', 'active' => request()->routeIs('tasktracker.my-projects*')],
            ['route' => 'tasktracker.reports', 'label' => 'Task Reports', 'icon' => 'file-bar-chart', 'active' => request()->routeIs('tasktracker.reports')],
            ['route' => 'employee.profile.index', 'label' => 'My Profile', 'icon' => 'user', 'active' => request()->routeIs('employee.profile.*') || request()->routeIs('profile.*')],
        ];
    }
@endphp

<!-- HORIZONTALLY SCROLLABLE TOP NAV BAR (MOBILE: <900px, <820px for employee) -->
<nav class="mobile-top-nav-bar w-full overflow-x-auto overscroll-x-contain py-2 px-3 sm:px-4 border-b flex items-center gap-1.5 shrink-0 z-30 shadow-xs {{ $isFinancePortal ? 'bg-[#091219] border-[#24404D]' : ($isAdminUser ? 'bg-[#032E42] border-white/10' : ($isStaffUser ? 'bg-white border-[#D5E0E3]' : 'bg-white border-[#EADFD8]')) }}"
     style="-webkit-overflow-scrolling: touch;">
    @foreach($mobileNavItems as $item)
        @php
            $active = $item['active'];
            if ($isFinancePortal) {
                $linkClass = $active 
                    ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-xs' 
                    : 'text-[#9DB1BB] hover:text-[#E8EEF1] hover:bg-[#14262F] font-bold';
            } elseif ($isAdminUser) {
                $linkClass = $active 
                    ? 'bg-[#E4262A] text-white font-black shadow-xs' 
                    : 'text-[#D3E1E8] hover:text-white hover:bg-white/10 font-bold';
            } elseif ($isStaffUser) {
                $linkClass = $active 
                    ? 'bg-[#0F766E] text-white font-black shadow-xs' 
                    : 'text-[#50626B] hover:text-[#12303A] hover:bg-[#F1F5F6] font-bold';
            } else {
                $linkClass = $active 
                    ? 'bg-[#C71D21] text-white font-black shadow-xs' 
                    : 'text-[#55626B] hover:text-[#1F2A33] hover:bg-[#FBF8F5] font-bold';
            }
        @endphp
        <a href="{{ route($item['route']) }}" 
           class="min-h-[44px] h-[44px] px-3.5 rounded-xl flex items-center gap-2 text-xs whitespace-nowrap shrink-0 transition-all duration-150 {{ $linkClass }}"
           title="{{ $item['label'] }}">
            <x-icon name="{{ $item['icon'] }}" class="w-4 h-4 shrink-0 pointer-events-none" />
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
