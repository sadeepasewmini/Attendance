<!-- SUPER ADMIN FINANCE PORTAL SIDEBAR NAVIGATION -->
<div class="space-y-1">

    <!-- Subtitle under logo is in the sidebar header; items start here -->

    <!-- 1. Dashboard -->
    @php $isDash = request()->routeIs('admin.finance.dashboard'); @endphp
    <div class="relative group">
        <a href="{{ route('admin.finance.dashboard') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isDash ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-sm' : 'text-[#E8EEF1]/80 hover:text-white hover:bg-[#14262F]' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="layout-dashboard" class="w-4 h-4 shrink-0 {{ $isDash ? 'text-[#1A1200]' : 'text-[#F2B84B] group-hover:scale-110 transition-transform' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-[#F2B84B] text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>Finance Dashboard</span>
            </div>
        </div>
    </div>

    <!-- 2. Salaries -->
    @php $isSal = request()->routeIs('admin.finance.salaries.*'); @endphp
    <div class="relative group">
        <a href="{{ route('admin.finance.salaries.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isSal ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-sm' : 'text-[#E8EEF1]/80 hover:text-white hover:bg-[#14262F]' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="users" class="w-4 h-4 shrink-0 {{ $isSal ? 'text-[#1A1200]' : 'text-[#9DB1BB] group-hover:text-white' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">Salaries</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-[#F2B84B] text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>Employee Salaries</span>
            </div>
        </div>
    </div>

    <!-- 3. Adjustments -->
    @php $isAdj = request()->routeIs('admin.finance.adjustments.*'); @endphp
    <div class="relative group">
        <a href="{{ route('admin.finance.adjustments.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isAdj ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-sm' : 'text-[#E8EEF1]/80 hover:text-white hover:bg-[#14262F]' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="sliders" class="w-4 h-4 shrink-0 {{ $isAdj ? 'text-[#1A1200]' : 'text-[#9DB1BB] group-hover:text-white' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">Adjustments</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-[#F2B84B] text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>Salary Adjustments</span>
            </div>
        </div>
    </div>

    <!-- 4. Payroll -->
    @php $isPay = request()->routeIs('admin.finance.payroll.*'); @endphp
    <div class="relative group">
        <a href="{{ route('admin.finance.payroll.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isPay ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-sm' : 'text-[#E8EEF1]/80 hover:text-white hover:bg-[#14262F]' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="banknote" class="w-4 h-4 shrink-0 {{ $isPay ? 'text-[#1A1200]' : 'text-[#9DB1BB] group-hover:text-white' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">Payroll</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-[#F2B84B] text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>Monthly Payroll</span>
            </div>
        </div>
    </div>

    <!-- 5. EPF -->
    @php $isEpf = request()->routeIs('admin.finance.epf.*'); @endphp
    <div class="relative group">
        <a href="{{ route('admin.finance.epf.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isEpf ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-sm' : 'text-[#E8EEF1]/80 hover:text-white hover:bg-[#14262F]' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="shield-check" class="w-4 h-4 shrink-0 {{ $isEpf ? 'text-[#1A1200]' : 'text-[#9DB1BB] group-hover:text-white' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">EPF</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-[#F2B84B] text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>EPF Management (8%)</span>
            </div>
        </div>
    </div>

    <!-- 6. Profit and loss -->
    @php $isPnl = request()->routeIs('admin.finance.pnl.*'); @endphp
    <div class="relative group">
        <a href="{{ route('admin.finance.pnl.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isPnl ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-sm' : 'text-[#E8EEF1]/80 hover:text-white hover:bg-[#14262F]' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="trending-up" class="w-4 h-4 shrink-0 {{ $isPnl ? 'text-[#1A1200]' : 'text-[#9DB1BB] group-hover:text-white' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">Profit and loss</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-[#F2B84B] text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>Profit &amp; Loss (P&amp;L)</span>
            </div>
        </div>
    </div>

    <!-- 7. Income -->
    @php $isInc = request()->routeIs('admin.finance.income.*'); @endphp
    <div class="relative group">
        <a href="{{ route('admin.finance.income.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isInc ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-sm' : 'text-[#E8EEF1]/80 hover:text-white hover:bg-[#14262F]' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="arrow-down-left" class="w-4 h-4 shrink-0 {{ $isInc ? 'text-[#1A1200]' : 'text-[#9DB1BB] group-hover:text-white' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">Income</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-[#F2B84B] text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>Income Management</span>
            </div>
        </div>
    </div>

    <!-- 8. Expenses -->
    @php $isExp = request()->routeIs('admin.finance.expenses.*'); @endphp
    <div class="relative group">
        <a href="{{ route('admin.finance.expenses.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isExp ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-sm' : 'text-[#E8EEF1]/80 hover:text-white hover:bg-[#14262F]' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="arrow-up-right" class="w-4 h-4 shrink-0 {{ $isExp ? 'text-[#1A1200]' : 'text-[#9DB1BB] group-hover:text-white' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">Expenses</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-[#F2B84B] text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>Expense Management</span>
            </div>
        </div>
    </div>

    <!-- Categories -->
    @php $isCat = request()->routeIs('admin.finance.categories.*'); @endphp
    <div class="relative group">
        <a href="{{ route('admin.finance.categories.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isCat ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-sm' : 'text-[#E8EEF1]/80 hover:text-white hover:bg-[#14262F]' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="tag" class="w-4 h-4 shrink-0 {{ $isCat ? 'text-[#1A1200]' : 'text-[#9DB1BB] group-hover:text-white' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">Categories</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-[#F2B84B] text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>Finance Categories</span>
            </div>
        </div>
    </div>

    <!-- 9. Tax -->
    @php $isTax = request()->routeIs('admin.finance.tax.*'); @endphp
    <div class="relative group">
        <a href="{{ route('admin.finance.tax.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isTax ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-sm' : 'text-[#E8EEF1]/80 hover:text-white hover:bg-[#14262F]' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="percent" class="w-4 h-4 shrink-0 {{ $isTax ? 'text-[#1A1200]' : 'text-[#9DB1BB] group-hover:text-white' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">Tax</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-[#F2B84B] text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>Tax Management</span>
            </div>
        </div>
    </div>

    <!-- 10. Reports -->
    @php $isFinRep = request()->routeIs('admin.finance.reports.*'); @endphp
    <div class="relative group">
        <a href="{{ route('admin.finance.reports.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isFinRep ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-sm' : 'text-[#E8EEF1]/80 hover:text-white hover:bg-[#14262F]' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="file-text" class="w-4 h-4 shrink-0 {{ $isFinRep ? 'text-[#1A1200]' : 'text-[#9DB1BB] group-hover:text-white' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">Reports</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-[#F2B84B] text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>Financial Reports</span>
            </div>
        </div>
    </div>

    <!-- 11. Audit log -->
    @php $isAudit = request()->routeIs('admin.finance.audit-logs.*'); @endphp
    <div class="relative group">
        <a href="{{ route('admin.finance.audit-logs.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isAudit ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-sm' : 'text-[#E8EEF1]/80 hover:text-white hover:bg-[#14262F]' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="history" class="w-4 h-4 shrink-0 {{ $isAudit ? 'text-[#1A1200]' : 'text-[#9DB1BB] group-hover:text-white' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">Audit log</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-[#F2B84B] text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>Finance Audit Trail</span>
            </div>
        </div>
    </div>

    <!-- 12. Settings -->
    @php $isFinSet = request()->routeIs('admin.finance.settings.*'); @endphp
    <div class="relative group">
        <a href="{{ route('admin.finance.settings.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isFinSet ? 'bg-[#F2B84B] text-[#1A1200] font-black shadow-sm' : 'text-[#E8EEF1]/80 hover:text-white hover:bg-[#14262F]' }}"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="settings" class="w-4 h-4 shrink-0 {{ $isFinSet ? 'text-[#1A1200]' : 'text-[#9DB1BB] group-hover:text-white' }}" />
            <span x-show="!sidebarCollapsed" class="truncate">Settings</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-[#F2B84B] text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>Finance Settings</span>
            </div>
        </div>
    </div>

    <!-- Divider -->
    <div class="pt-3 my-2 border-t border-[#24404D]"></div>

    <!-- 13. Back to admin / operations -->
    <div class="relative group">
        <a href="{{ auth()->check() && auth()->user()->isSuperAdmin() ? route('super_admin.dashboard') : route('admin.dashboard') }}"
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold text-[#9DB1BB] hover:text-white hover:bg-[#14262F] transition-all"
           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
            <x-icon name="arrow-left" class="w-4 h-4 shrink-0 text-[#9DB1BB] group-hover:text-white" />
            <span x-show="!sidebarCollapsed" class="truncate">{{ auth()->check() && auth()->user()->isSuperAdmin() ? 'Operations Summary' : 'Back to admin' }}</span>
        </a>
        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
            <div class="relative bg-[#091219] text-white text-xs font-bold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap border border-[#24404D]">
                <span>{{ auth()->check() && auth()->user()->isSuperAdmin() ? 'Operations Summary' : 'Back to Operations' }}</span>
            </div>
        </div>
    </div>

</div>
