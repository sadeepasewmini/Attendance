<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Finance & Accounting' }} | INSCRIPT (PVT) LTD</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/inscript-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/inscript-favicon.png') }}">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    screens: {
                        '2xs': '360px',
                        'xs': '400px',
                    },
                    fontFamily: {
                        sans: ['"Inter"', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#fff1f2',
                            100: '#ffe4e6',
                            200: '#fecdd3',
                            500: '#f43f5e',
                            600: '#E4262A',
                            700: '#c71d21',
                            800: '#9f1619',
                        },
                        inscript: {
                            red: '#E4262A',
                            redDark: '#c71d21',
                            redLight: '#fee2e2',
                            redSoft: '#fff5f5',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Alpine.js & Collapse Plugin -->
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.14.3/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        body, button, input, select, textarea {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .font-mono, [class*="font-mono"] {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif !important;
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum";
            letter-spacing: -0.015em;
        }

        /* Touchpad & Touchscreen Instant Sensitivity & Tactile Spring Feedback */
        button,
        [role="button"],
        input[type="button"],
        input[type="submit"],
        input[type="reset"],
        a,
        select,
        summary,
        .cursor-pointer {
            touch-action: manipulation;
            -webkit-tap-highlight-color: rgba(228, 38, 42, 0.15);
            cursor: pointer;
        }

        button,
        [role="button"],
        input[type="button"],
        input[type="submit"],
        input[type="reset"],
        .cursor-pointer {
            user-select: none;
            -webkit-user-select: none;
            -webkit-touch-callout: none;
            transition: transform 0.08s cubic-bezier(0.4, 0, 0.2, 1),
                        background-color 0.12s ease-out,
                        border-color 0.12s ease-out,
                        box-shadow 0.12s ease-out,
                        opacity 0.12s ease-out;
            will-change: transform;
        }

        button:active:not(:disabled),
        [role="button"]:active:not([aria-disabled="true"]),
        input[type="button"]:active:not(:disabled),
        input[type="submit"]:active:not(:disabled),
        input[type="reset"]:active:not(:disabled),
        a.cursor-pointer:active,
        .cursor-pointer:active {
            transform: scale(0.96) !important;
            filter: brightness(0.97);
        }

        button svg,
        button i,
        [role="button"] svg,
        [role="button"] i,
        a.cursor-pointer svg {
            pointer-events: none;
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #F1F5F9; }
        ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 3px; }
        @media print {
            .no-print { display: none !important; }
            body, .h-full, .min-h-screen { background: #ffffff !important; color: #000000 !important; }
            main { padding: 0 !important; margin: 0 !important; width: 100% !important; max-width: 100% !important; }
        }
    </style>
    @stack('styles')
</head>
<body class="h-full antialiased text-slate-800 bg-[#F8FAFC] flex selection:bg-[#E4262A] selection:text-white"
      x-data="{
          sidebarOpen: false,
          sidebarCollapsed: localStorage.getItem('finance_sidebar_collapsed') === 'true',
          toggleSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('finance_sidebar_collapsed', this.sidebarCollapsed);
          },
          userDropdown: false
      }">

    <!-- Mobile Backdrop -->
    <div x-show="sidebarOpen"
         x-cloak
         @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm lg:hidden">
    </div>

    <!-- DEDICATED FINANCE SIDEBAR -->
    <aside :class="[
        sidebarOpen ? 'translate-x-0' : '-translate-x-full',
        sidebarCollapsed ? 'w-72 lg:w-20' : 'w-72'
    ]" class="fixed inset-y-0 left-0 z-40 lg:z-[45] bg-white text-slate-700 transition-all duration-300 ease-in-out lg:translate-x-0 lg:relative flex flex-col shadow-sm border-r border-slate-200 shrink-0 no-print">

        <!-- Protruding Toggle Button (Desktop) -->
        <button @click.stop="toggleSidebar()"
                type="button"
                class="hidden lg:flex absolute -right-3.5 top-12 w-7 h-7 bg-white hover:bg-slate-50 border border-slate-200 rounded-full shadow-md items-center justify-center text-slate-600 hover:text-slate-900 transition-all z-[60] cursor-pointer"
                :title="sidebarCollapsed ? 'Expand Sidebar' : 'Collapse Sidebar'">
            <svg class="w-3.5 h-3.5 transition-transform duration-300"
                 :class="sidebarCollapsed ? 'rotate-180' : ''"
                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="m15 18-6-6 6-6"/>
            </svg>
        </button>

        <!-- Sidebar Header -->
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <a href="{{ route('finance.dashboard') }}" class="flex items-center gap-2.5 overflow-hidden">
                <div class="w-9 h-9 rounded-xl bg-[#E4262A] text-white flex items-center justify-center font-black text-lg shrink-0 shadow-sm shadow-red-200">
                    FP
                </div>
                <div x-show="!sidebarCollapsed" class="truncate">
                    <div class="text-sm font-extrabold tracking-tight text-slate-900">FINANCE PORTAL</div>
                    <div class="text-[10px] font-semibold tracking-wider uppercase text-slate-600">Inscript (Pvt) Ltd</div>
                </div>
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-600 p-1">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Navigation Links (6 Structured Sections) -->
        <nav class="flex-1 overflow-y-auto p-3 space-y-6">

            <!-- 1. MAIN -->
            <div>
                <div x-show="!sidebarCollapsed" class="px-2 text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                    Main
                </div>
                <ul class="space-y-1">
                    <li>
                        <a href="{{ route('finance.dashboard') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.dashboard') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Finance Dashboard' : ''">
                            <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- 2. EMPLOYEE PAYROLL -->
            <div>
                <div x-show="!sidebarCollapsed" class="px-2 text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                    Employee Payroll
                </div>
                <ul class="space-y-1">
                    <li>
                        <a href="{{ route('finance.salaries.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.salaries.*') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Employee Salaries' : ''">
                            <i data-lucide="users" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Employee Salaries</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('finance.adjustments.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.adjustments.*') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Salary Adjustments' : ''">
                            <i data-lucide="sliders-horizontal" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Salary Adjustments</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('finance.payroll.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.payroll.*') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Monthly Payroll' : ''">
                            <i data-lucide="wallet" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Monthly Payroll</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- 3. ACCOUNTING -->
            <div>
                <div x-show="!sidebarCollapsed" class="px-2 text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                    Accounting
                </div>
                <ul class="space-y-1">
                    <li>
                        <a href="{{ route('finance.profit-loss.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.profit-loss.*') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Profit & Loss' : ''">
                            <i data-lucide="trending-up" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Profit & Loss (P&L)</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('finance.accounting.accounts') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.accounting.accounts') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Chart of Accounts' : ''">
                            <i data-lucide="folder-tree" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Chart of Accounts</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('finance.accounting.transactions') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.accounting.transactions') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Transactions' : ''">
                            <i data-lucide="arrow-left-right" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Transactions</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('finance.accounting.ledger') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.accounting.ledger') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'General Ledger' : ''">
                            <i data-lucide="book-open" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">General Ledger</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('finance.accounting.journal-entries') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.accounting.journal-entries') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Journal Entries' : ''">
                            <i data-lucide="scale" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Journal Entries</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- 4. TAX MANAGEMENT -->
            <div>
                <div x-show="!sidebarCollapsed" class="px-2 text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                    Tax Management
                </div>
                <ul class="space-y-1">
                    <li>
                        <a href="{{ route('finance.tax.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.tax.index') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Tax Overview' : ''">
                            <i data-lucide="receipt" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Tax & APIT</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('finance.tax.settings') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.tax.settings') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Tax Settings' : ''">
                            <i data-lucide="settings-2" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Tax Rules & Slabs</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- 5. REPORTS -->
            <div>
                <div x-show="!sidebarCollapsed" class="px-2 text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                    Reports
                </div>
                <ul class="space-y-1">
                    <li>
                        <a href="{{ route('finance.reports.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.reports.index') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Reports Hub' : ''">
                            <i data-lucide="bar-chart-3" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Financial Reports</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('finance.reports.attendance-cost') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.reports.attendance-cost') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Attendance Costs' : ''">
                            <i data-lucide="calculator" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Attendance & OT Cost</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('finance.reports.cashflow') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.reports.cashflow') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Cash Flow' : ''">
                            <i data-lucide="coins" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Cash Flow Summary</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- 6. ADMINISTRATION -->
            <div>
                <div x-show="!sidebarCollapsed" class="px-2 text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                    Administration
                </div>
                <ul class="space-y-1">
                    <li>
                        <a href="{{ route('finance.admin.users') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.admin.users') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Finance Roles' : ''">
                            <i data-lucide="shield-check" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Finance User Roles</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('finance.admin.approvals') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.admin.approvals') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Approvals Inbox' : ''">
                            <i data-lucide="inbox" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Approval Inbox</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('finance.admin.audit-logs') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.admin.audit-logs') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Audit Logs' : ''">
                            <i data-lucide="history" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Audit Trail</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('finance.admin.settings') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ request()->routeIs('finance.admin.settings') ? 'bg-[#E4262A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                           :title="sidebarCollapsed ? 'Settings' : ''">
                            <i data-lucide="sliders" class="w-4 h-4 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Global Settings</span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Switch Back to Main Application -->
        <div class="p-3 border-t border-slate-100">
            <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : (auth()->user()->isStaff() ? route('staff.dashboard') : route('employee.dashboard')) }}"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4 shrink-0"></i>
                <span x-show="!sidebarCollapsed" class="truncate font-semibold">Exit to Main App</span>
            </a>
        </div>
    </aside>

    <!-- MAIN WRAPPER -->
    <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">

        <!-- TOPBAR -->
        <header class="bg-white border-b border-slate-200 h-16 shrink-0 flex items-center justify-between px-4 sm:px-6 z-30 sticky top-0 no-print">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" class="lg:hidden text-slate-600 hover:text-slate-900 p-2 rounded-lg">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-red-100 text-[#E4262A]">
                        FINANCE
                    </span>
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 truncate">
                        {{ $headerTitle ?? 'Portal' }}
                    </h1>
                </div>
            </div>

            <!-- Topbar Right Profile & Info -->
            <div class="flex items-center gap-3">
                <div class="hidden sm:flex flex-col text-right">
                    <span class="text-xs font-bold text-slate-900 leading-tight">{{ auth()->user()->name }}</span>
                    <span class="text-[10px] text-slate-500 uppercase tracking-wide">
                        @if(auth()->user()->isSuperAdmin())
                            Super Administrator (Full Access)
                        @elseif(auth()->user()->isAdmin())
                            Administrator
                        @elseif(auth()->user()->isFinanceManager())
                            Finance Manager
                        @elseif(auth()->user()->isAccountant())
                            Accountant
                        @else
                            {{ auth()->user()->role }}
                        @endif
                    </span>
                </div>

                <!-- User Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="flex items-center gap-2 p-1 rounded-full hover:bg-slate-100 transition">
                        <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-xs ring-2 ring-slate-100">
                            {{ substr(auth()->user()->name, 0, 2) }}
                        </div>
                    </button>
                    <div x-show="open"
                         @click.away="open = false"
                         x-cloak
                         class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-slate-200 py-1 text-xs z-50">
                        <div class="px-4 py-2 border-b border-slate-100">
                            <p class="font-bold text-slate-900">{{ auth()->user()->name }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email }}</p>
                        </div>
                        <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('employee.dashboard') }}"
                           class="block px-4 py-2 text-slate-700 hover:bg-slate-50">
                            Back to Main System
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 text-red-600 hover:bg-red-50">
                                Sign Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- FLASH NOTIFICATIONS -->
        <div class="p-4 sm:px-6 lg:px-8 pb-0 max-w-7xl w-full mx-auto no-print">
            @if(session('success'))
                <div class="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center gap-2 text-xs font-medium">
                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl flex items-center gap-2 text-xs font-medium">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-3.5 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-xs font-medium">
                    <div class="flex items-center gap-2 mb-1">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0"></i>
                        <span class="font-bold">Please correct the following errors:</span>
                    </div>
                    <ul class="list-disc list-inside ml-6 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <!-- MAIN CONTENT AREA -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            @yield('content')
            {{ $slot ?? '' }}
        </main>

        <!-- FOOTER -->
        <footer class="mt-auto py-4 px-6 border-t border-slate-200 text-center text-xs text-slate-400 no-print">
            &copy; {{ date('Y') }} INSCRIPT (PVT) LTD — Secure Finance & Accounting Enterprise Portal
        </footer>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.lucide) {
                lucide.createIcons();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>

