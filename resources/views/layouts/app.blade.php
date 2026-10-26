<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Attendance Management' }} | INSCRIPT (PVT) LTD</title>
    <link rel="icon" href="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=">
    <link rel="shortcut icon" href="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN with full features -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Inter"', 'ui-sans-serif', 'system-ui', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'Helvetica', 'Arial', 'sans-serif'],
                        display: ['"Inter"', 'ui-sans-serif', 'system-ui', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'Helvetica', 'Arial', 'sans-serif'],
                        mono: ['"Inter"', 'ui-sans-serif', 'system-ui', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'Helvetica', 'Arial', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#fff1f2',
                            100: '#ffe4e6',
                            200: '#fecdd3',
                            300: '#fda4af',
                            400: '#fb7185',
                            500: '#f43f5e',
                            600: '#E4262A',
                            700: '#c71d21',
                            800: '#9f1619',
                            900: '#801518',
                            950: '#46080a',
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
    <script src="{{ asset('js/lucide.min.js') }}"></script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        if (window.Chart) {
            Chart.defaults.font.family = "'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
        }
    </script>

    <style>
        [x-cloak] { display: none !important; }
        body, button, input, select, textarea {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            text-rendering: optimizeLegibility;
        }
        h1, h2, h3, h4, h5, h6, .font-display {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            letter-spacing: -0.02em;
        }
        .font-mono, [class*="font-mono"] {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif !important;
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum";
            letter-spacing: -0.015em;
        }

        /* Custom Scrollbar for sleek Inscript clean Red & White theme */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #F1F5F9;
        }
        ::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #E4262A;
        }

        .glass-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        
        .glow-brand {
            box-shadow: 0 4px 20px -2px rgba(228, 38, 42, 0.25);
        }

        /* Print formatting for monthly reports and attendance statements */
        @media print {
            aside, header, .no-print, [x-cloak] {
                display: none !important;
            }
            body, .h-full, .min-h-screen {
                background: #ffffff !important;
                color: #000000 !important;
                height: auto !important;
                min-height: auto !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            .print-only {
                display: block !important;
            }
            .print-break-inside-avoid {
                break-inside: avoid !important;
            }
        }
        .print-only {
            display: none;
        }
    </style>
</head>
<body class="h-full antialiased text-slate-800 bg-[#F8FAFC] flex selection:bg-[#E4262A] selection:text-white" x-data="{ sidebarOpen: false, userDropdown: false, notifDropdown: false }">

    <!-- Mobile Sidebar Backdrop -->
    <div x-show="sidebarOpen" 
         x-cloak
         @click="sidebarOpen = false" 
         x-transition:enter="transition-opacity ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm lg:hidden">
    </div>

    <!-- SIDEBAR (Clean White & Red Theme) -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" 
           class="fixed inset-y-0 left-0 z-50 w-72 bg-white text-slate-700 transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-0 flex flex-col shadow-sm border-r border-slate-200 shrink-0">
        
        <!-- Logo & Brand Header -->
        <div class="h-24 shrink-0 flex items-center justify-between px-6 border-b border-slate-200 bg-white">
            <a href="{{ auth()->check() ? route(auth()->user()->role . '.dashboard') : '#' }}" class="flex flex-col justify-center gap-1.5 group">
                <img src="{{ asset('images/inscript-logo-official.png') }}" alt="INSCRIPT" class="h-9 sm:h-10 w-auto max-w-[195px] object-contain group-hover:scale-102 transition-transform duration-200">
                <div class="flex items-center gap-1.5 pl-0.5">
                    <span class="w-1.5 h-1.5 rounded-full {{ (auth()->user()->role ?? '') === 'admin' ? 'bg-[#E4262A]' : ((auth()->user()->role ?? '') === 'staff' ? 'bg-slate-700' : 'bg-emerald-500') }} animate-pulse"></span>
                    <span class="text-[9px] uppercase font-black tracking-widest px-2 py-0.5 rounded-full {{ (auth()->user()->role ?? '') === 'admin' ? 'bg-red-50 text-[#E4262A] border border-red-200' : ((auth()->user()->role ?? '') === 'staff' ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200') }}">
                        {{ strtoupper(auth()->user()->role ?? 'USER') }} PORTAL
                    </span>
                </div>
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-700 p-1.5 rounded-xl hover:bg-slate-100 transition-colors" title="Close Sidebar" aria-label="Close Sidebar">
                <x-icon name="x" class="w-6 h-6" />
            </button>
        </div>

        <!-- Navigation Links -->
        <div class="flex-1 overflow-y-auto px-4 py-6 space-y-6">
            @php $role = auth()->user()->role; @endphp

            @if($role === 'admin')
                <!-- ADMIN NAVIGATION -->
                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-2">
                        <span>Management Core</span>
                        <span class="h-px bg-slate-200 flex-1"></span>
                    </p>
                    
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.dashboard') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.dashboard') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="layout-dashboard" class="w-4 h-4" />
                        </div>
                        <span>Executive Dashboard</span>
                    </a>

                    <a href="{{ route('admin.attendance.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.attendance.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.attendance.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="calendar-check" class="w-4 h-4" />
                        </div>
                        <span>Attendance Ledger</span>
                    </a>

                    <a href="{{ route('admin.shifts.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.shifts.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.shifts.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="sun-moon" class="w-4 h-4" />
                        </div>
                        <span>Day & Night Shifts</span>
                    </a>

                    <a href="{{ route('admin.employees.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.employees.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.employees.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="users" class="w-4 h-4" />
                        </div>
                        <span>Employees</span>
                    </a>

                    <a href="{{ route('admin.staff.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.staff.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.staff.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="badge-check" class="w-4 h-4" />
                        </div>
                        <span>Staff Supervisors</span>
                    </a>

                    <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.users.*') || request()->routeIs('admin.invitations.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.users.*') || request()->routeIs('admin.invitations.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="user-cog" class="w-4 h-4" />
                        </div>
                        <span>User Management</span>
                    </a>
                </div>

                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-2">
                        <span>Operations & Analytics</span>
                        <span class="h-px bg-slate-200 flex-1"></span>
                    </p>
                    
                    <a href="{{ route('admin.leave.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.leave.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.leave.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="calendar-days" class="w-4 h-4" />
                        </div>
                        <span>Leave Requests</span>
                    </a>

                    <a href="{{ route('admin.overtime.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.overtime.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.overtime.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="clock" class="w-4 h-4" />
                        </div>
                        <span>Overtime Tracker</span>
                    </a>

                    <a href="{{ route('admin.extra-work.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.extra-work.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.extra-work.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                                <x-icon name="house" class="w-4 h-4" />
                            </div>
                            <span>Remote & Extra Work</span>
                        </div>
                        @php $pendingExtraCount = \App\Models\ExtraWork::where('status', 'pending')->count(); @endphp
                        @if($pendingExtraCount > 0)
                            <span class="px-2 py-0.5 text-[10px] font-black rounded-full {{ request()->routeIs('admin.extra-work.*') ? 'bg-white text-[#E4262A]' : 'bg-red-100 text-[#E4262A]' }}">
                                {{ $pendingExtraCount }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('admin.reports.monthly') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.reports.monthly*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.reports.monthly*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="clipboard-list" class="w-4 h-4" />
                        </div>
                        <span>Monthly Work Summary</span>
                    </a>

                    <a href="{{ route('admin.reports.analytics') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.reports.analytics*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.reports.analytics*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="chart-no-axes-combined" class="w-4 h-4" />
                        </div>
                        <span>Attendance Analytics</span>
                    </a>

                    <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.reports.index') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.reports.index') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="download" class="w-4 h-4" />
                        </div>
                        <span>Reports & Exports</span>
                    </a>

                    <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.settings.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.settings.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="settings" class="w-4 h-4" />
                        </div>
                        <span>System Settings</span>
                    </a>
                </div>

                <!-- ADMIN TASK TRACKER NAVIGATION -->
                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-2">
                        <span>Project & Tasks</span>
                        <span class="h-px bg-slate-200 flex-1"></span>
                    </p>

                    <a href="{{ route('tasktracker.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.dashboard') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.dashboard') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="kanban" class="w-4 h-4" />
                        </div>
                        <span>Task Dashboard</span>
                    </a>

                    <a href="{{ route('tasktracker.projects.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.projects.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.projects.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="folder-kanban" class="w-4 h-4" />
                        </div>
                        <span>Projects</span>
                    </a>

                    <a href="{{ route('tasktracker.tasks.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.tasks.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.tasks.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="check-square" class="w-4 h-4" />
                        </div>
                        <span>All Tasks</span>
                    </a>

                    <a href="{{ route('tasktracker.workload') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.workload') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.workload') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="user-check" class="w-4 h-4" />
                        </div>
                        <span>Team Workload</span>
                    </a>

                    <a href="{{ route('tasktracker.reports') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.reports') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.reports') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="chart-pie" class="w-4 h-4" />
                        </div>
                        <span>Task Reports</span>
                    </a>

                    <a href="{{ route('tasktracker.reports.monthly-summary') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.reports.monthly-summary*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.reports.monthly-summary*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="table-2" class="w-4 h-4" />
                        </div>
                        <span>Project Summary</span>
                    </a>
                </div>

            @elseif($role === 'staff')
                <!-- STAFF NAVIGATION -->
                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-2">
                        <span>Display Monitoring</span>
                        <span class="h-px bg-slate-200 flex-1"></span>
                    </p>

                    <a href="{{ route('staff.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.dashboard') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.dashboard') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="layout-dashboard" class="w-4 h-4" />
                        </div>
                        <span>Monitoring Console</span>
                    </a>

                    <a href="{{ route('staff.employees.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.employees.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.employees.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="users" class="w-4 h-4" />
                        </div>
                        <span>View Employees</span>
                    </a>

                    <a href="{{ route('staff.attendance.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.attendance.index') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.attendance.index') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="calendar-check" class="w-4 h-4" />
                        </div>
                        <span>All Attendance</span>
                    </a>

                    <a href="{{ route('staff.attendance.dayShift') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.attendance.dayShift') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.attendance.dayShift') ? 'bg-white/20 text-white' : 'bg-amber-50 text-amber-600' }}">
                            <x-icon name="sun" class="w-4 h-4" />
                        </div>
                        <span>Day Shift Logs</span>
                    </a>

                    <a href="{{ route('staff.attendance.nightShift') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.attendance.nightShift') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.attendance.nightShift') ? 'bg-white/20 text-white' : 'bg-indigo-50 text-indigo-600' }}">
                            <x-icon name="moon" class="w-4 h-4" />
                        </div>
                        <span>Night Shift Logs</span>
                    </a>

                    <a href="{{ route('staff.leave.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.leave.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.leave.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="calendar-days" class="w-4 h-4" />
                        </div>
                        <span>Leave Records</span>
                    </a>

                    <a href="{{ route('staff.overtime.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.overtime.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.overtime.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="clock" class="w-4 h-4" />
                        </div>
                        <span>Overtime Ledger</span>
                    </a>

                    <a href="{{ route('staff.extra-work.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.extra-work.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.extra-work.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="house" class="w-4 h-4" />
                        </div>
                        <span>Remote & Extra Work</span>
                    </a>

                    <a href="{{ route('staff.reports.monthly') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.reports.monthly*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.reports.monthly*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="clipboard-list" class="w-4 h-4" />
                        </div>
                        <span>Monthly Summary</span>
                    </a>

                    <a href="{{ route('staff.reports.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.reports.index') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.reports.index') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="download" class="w-4 h-4" />
                        </div>
                        <span>Exportable Reports</span>
                    </a>
                </div>

                <!-- STAFF TASK TRACKER MONITORING -->
                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-2">
                        <span>Project Monitoring</span>
                        <span class="h-px bg-slate-200 flex-1"></span>
                    </p>

                    <a href="{{ route('tasktracker.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.dashboard') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.dashboard') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="kanban" class="w-4 h-4" />
                        </div>
                        <span>Task Dashboard</span>
                    </a>

                    <a href="{{ route('tasktracker.projects.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.projects.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.projects.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="folder-kanban" class="w-4 h-4" />
                        </div>
                        <span>Projects</span>
                    </a>

                    <a href="{{ route('tasktracker.workload') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.workload') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.workload') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="user-check" class="w-4 h-4" />
                        </div>
                        <span>Team Workload</span>
                    </a>
                </div>

            @else
                <!-- EMPLOYEE NAVIGATION -->
                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-2">
                        <span>My Workspace</span>
                        <span class="h-px bg-slate-200 flex-1"></span>
                    </p>

                    <a href="{{ route('employee.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('employee.dashboard') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('employee.dashboard') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="layout-dashboard" class="w-4 h-4" />
                        </div>
                        <span>My Dashboard</span>
                    </a>

                    <a href="{{ route('employee.attendance.monthlySummary') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('employee.attendance.monthlySummary*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('employee.attendance.monthlySummary*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="clipboard-list" class="w-4 h-4" />
                        </div>
                        <span>My Monthly Summary</span>
                    </a>

                    <a href="{{ route('employee.attendance.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('employee.attendance.index') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('employee.attendance.index') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="calendar-check" class="w-4 h-4" />
                        </div>
                        <span>My Attendance History</span>
                    </a>

                    <a href="{{ route('employee.leave.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('employee.leave.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('employee.leave.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="calendar-days" class="w-4 h-4" />
                        </div>
                        <span>My Leaves & Quotas</span>
                    </a>

                    <a href="{{ route('employee.extra-work.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('employee.extra-work.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('employee.extra-work.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="house" class="w-4 h-4" />
                        </div>
                        <span>Remote & Extra Work</span>
                    </a>

                    <a href="{{ route('employee.profile.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('employee.profile.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('employee.profile.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="user-round" class="w-4 h-4" />
                        </div>
                        <span>My Profile</span>
                    </a>
                </div>

                <!-- EMPLOYEE TASK TRACKER NAVIGATION -->
                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-2">
                        <span>Tasks & Projects</span>
                        <span class="h-px bg-slate-200 flex-1"></span>
                    </p>

                    <a href="{{ route('tasktracker.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.dashboard') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.dashboard') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="kanban" class="w-4 h-4" />
                        </div>
                        <span>Task Overview</span>
                    </a>

                    <a href="{{ route('tasktracker.my-tasks') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.my-tasks*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.my-tasks*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="check-square" class="w-4 h-4" />
                        </div>
                        <span>My Tasks & Board</span>
                    </a>

                    <a href="{{ route('tasktracker.my-projects') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.my-projects*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.my-projects*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="folder-kanban" class="w-4 h-4" />
                        </div>
                        <span>My Projects</span>
                    </a>

                    @if(auth()->user()->isProjectLeader())
                        <a href="{{ route('tasktracker.workload') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.workload') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.workload') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                                <x-icon name="user-check" class="w-4 h-4" />
                            </div>
                            <span>Team Workload</span>
                        </a>

                        <a href="{{ route('tasktracker.tasks.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.tasks.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.tasks.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                                <x-icon name="list-todo" class="w-4 h-4" />
                            </div>
                            <span>Project Tasks</span>
                        </a>
                    @endif

                    <a href="{{ route('tasktracker.reports') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tasktracker.reports*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('tasktracker.reports*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <x-icon name="chart-pie" class="w-4 h-4" />
                        </div>
                        <span>Task Reports</span>
                    </a>
                </div>
            @endif
        </div>

        <!-- User Profile Footer Widget in Sidebar -->
        <div class="p-4 border-t border-slate-200 bg-slate-50/80">
            <div class="flex items-center gap-3">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 flex-1 min-w-0 group cursor-pointer" title="View Account Settings">
                    <div class="relative shrink-0">
                        <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-10 h-10 rounded-xl object-cover ring-2 ring-slate-200 group-hover:ring-[#E4262A] shadow-xs transition-all">
                        <span class="w-2.5 h-2.5 rounded-full absolute -bottom-0.5 -right-0.5 bg-emerald-500 ring-2 ring-white"></span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-bold text-slate-900 group-hover:text-[#E4262A] transition-colors truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email }}</p>
                    </div>
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" title="Sign Out" aria-label="Sign Out" class="p-2 text-slate-400 hover:text-[#E4262A] hover:bg-red-50 rounded-xl transition-all cursor-pointer">
                        <x-icon name="log-out" class="w-5 h-5" />
                    </button>
                </form>
            </div>
            
            <!-- Inscript Company Info Footer Badge -->
            <div class="mt-3 pt-3 border-t border-slate-200 flex items-center justify-between text-[10px] text-slate-400">
                <div class="flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#E4262A]"></span>
                    <span class="font-bold text-slate-700">INSCRIPT (PVT) LTD</span>
                </div>
                <a href="https://inscript.lk" target="_blank" class="text-slate-400 hover:text-[#E4262A] transition-colors flex items-center gap-0.5 font-mono">
                    inscript.lk &nearr;
                </a>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT WRAPPER -->
    <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden">
        
        <!-- MODERN TOPBAR (Full Width with Red Brand Accent) -->
        <header class="h-24 shrink-0 bg-white border-b border-slate-200 sticky top-0 z-30 px-6 sm:px-10 flex items-center transition-all duration-200">
            <div class="w-full flex items-center justify-between gap-4">
                
                <!-- Left Title & Mobile Menu -->
                <div class="flex items-center gap-3 sm:gap-5 min-w-0 flex-1">
                    <button @click="sidebarOpen = true" class="lg:hidden p-2.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-2xl transition-colors shrink-0" title="Open Navigation Menu" aria-label="Open Navigation Menu">
                        <x-icon name="menu" class="w-6 h-6" />
                    </button>
                    <a href="{{ auth()->check() ? route(auth()->user()->role . '.dashboard') : '#' }}" class="lg:hidden flex items-center shrink-0">
                        <img src="{{ asset('images/inscript-logo-official.png') }}" alt="INSCRIPT" class="h-7 w-auto object-contain">
                    </a>
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-1.5 h-10 rounded-full bg-[#E4262A] shadow-xs shrink-0 hidden sm:inline-block"></span>
                        <div class="min-w-0">
                            <h1 class="text-xl sm:text-2xl lg:text-[28px] font-black text-slate-900 tracking-tight leading-tight flex items-center gap-2 font-display whitespace-nowrap">
                                <span class="truncate">{{ $header ?? 'Dashboard' }}</span>
                            </h1>
                            <p class="text-xs sm:text-sm text-slate-500 hidden sm:flex items-center gap-2 mt-0.5 whitespace-nowrap">
                                <span class="font-medium text-slate-600">INSCRIPT (PVT) LTD &bull; Attendance Command</span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="font-mono text-slate-500 font-semibold">{{ \Carbon\Carbon::now()->format('l, M d, Y') }}</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Topbar Right Actions -->
                <div class="flex items-center gap-3 sm:gap-4 shrink-0">
                    
                    <!-- Live Clock Pill -->
                    <div class="hidden md:flex items-center gap-2.5 px-4 py-2 rounded-2xl bg-slate-50 hover:bg-white border border-slate-200 text-xs sm:text-sm text-slate-700 font-mono shadow-2xs transition-colors">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span id="topbarLiveClock" class="font-bold text-slate-900">{{ \Carbon\Carbon::now()->format('h:i A') }}</span>
                        <span class="text-[10px] text-slate-400 uppercase font-sans font-bold">SLST (UTC+5:30)</span>
                    </div>

                    @php
                        $unreadNotifs = \App\Models\SystemNotification::where(function($q) {
                            $q->where('user_id', auth()->id())->orWhereNull('user_id');
                        })->where('is_read', false)->get();
                    @endphp

                    <!-- Notifications Dropdown -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="relative p-3 text-slate-500 hover:text-slate-900 hover:bg-slate-100 rounded-2xl transition-all duration-150" title="Notifications" aria-label="Notifications">
                            <x-icon name="bell" class="w-5 h-5" />
                            @if($unreadNotifs->count() > 0)
                                <span class="absolute top-2 right-2 w-4 h-4 bg-[#E4262A] text-white text-[10px] font-black rounded-full flex items-center justify-center ring-2 ring-white animate-pulse">
                                    {{ $unreadNotifs->count() }}
                                </span>
                            @endif
                        </button>

                        <div x-show="open" 
                             x-cloak
                             @click.away="open = false" 
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 mt-3 w-80 sm:w-96 bg-white rounded-3xl shadow-2xl border border-slate-200 z-50 overflow-hidden divide-y divide-slate-100 text-slate-800">
                            <div class="p-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-black text-slate-900 tracking-tight">Notifications</h3>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-[#E4262A] border border-red-200">{{ $unreadNotifs->count() }} new</span>
                                </div>
                                @if($unreadNotifs->count() > 0)
                                    <form action="{{ route('notifications.readAll') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-xs text-[#E4262A] hover:underline font-bold">Mark all read</button>
                                    </form>
                                @endif
                            </div>
                            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                @forelse($unreadNotifs as $notif)
                                    <div class="p-4 hover:bg-slate-50 transition-colors flex items-start gap-3 group">
                                        <div class="w-8 h-8 rounded-xl bg-red-50 text-[#E4262A] flex items-center justify-center shrink-0 mt-0.5 border border-red-200 group-hover:scale-105 transition-transform">
                                            <x-icon name="bell" class="w-4 h-4" />
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-bold text-slate-900">{{ $notif->title }}</p>
                                            <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">{{ $notif->message }}</p>
                                            <div class="mt-2 flex items-center justify-between">
                                                <span class="text-[10px] text-slate-400 font-mono">{{ $notif->created_at->diffForHumans() }}</span>
                                                <form action="{{ route('notifications.read', $notif) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="text-[11px] text-[#E4262A] hover:underline font-semibold">Mark read</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="p-8 text-center text-slate-400 text-xs">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2">
                                            <x-icon name="bell-off" class="w-6 h-6 text-slate-400" />
                                        </div>
                                        <p class="font-bold text-slate-700">No new notifications</p>
                                        <p class="text-slate-400 text-[11px] mt-0.5">You're all caught up with attendance and shift alerts!</p>
                                    </div>
                                @endforelse
                            </div>
                            <div class="p-3 bg-slate-50 text-center border-t border-slate-100">
                                <a href="{{ route('notifications.index') }}" class="text-xs font-bold text-[#E4262A] hover:underline flex items-center justify-center gap-1">
                                    <span>View notification center</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Role Badge Pill -->
                    <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-bold {{ auth()->user()->role === 'admin' ? 'bg-red-50 text-[#E4262A] border border-red-200' : (auth()->user()->role === 'staff' ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200') }}">
                        <span class="w-2 h-2 rounded-full {{ auth()->user()->role === 'admin' ? 'bg-[#E4262A]' : (auth()->user()->role === 'staff' ? 'bg-slate-700' : 'bg-emerald-500') }} animate-pulse"></span>
                        <span class="tracking-wide uppercase text-[11px]">{{ ucfirst(auth()->user()->role) }} Console</span>
                    </div>

                    <!-- User Profile Dropdown Menu -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="flex items-center gap-2.5 p-1.5 rounded-2xl hover:bg-slate-100 transition-all duration-150 border border-transparent hover:border-slate-200" title="User Menu" aria-label="User Menu">
                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-9 h-9 rounded-xl object-cover ring-2 ring-red-100 shadow-xs">
                            <div class="hidden lg:block text-left">
                                <span class="block text-xs font-extrabold text-slate-900 tracking-tight leading-tight">{{ auth()->user()->name }}</span>
                                <span class="block text-[10px] text-slate-500 capitalize">{{ auth()->user()->role }}</span>
                            </div>
                            <x-icon name="chevron-down" class="w-4 h-4 text-slate-400" />
                        </button>

                        <div x-show="open" 
                             x-cloak
                             @click.away="open = false" 
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 mt-3 w-56 bg-white rounded-2xl shadow-xl border border-slate-200 py-2 z-50 divide-y divide-slate-100 text-slate-700">
                            <div class="px-4 py-2.5">
                                <p class="text-xs font-black text-slate-900">{{ auth()->user()->name }}</p>
                                <p class="text-[11px] text-slate-500 font-mono truncate">{{ auth()->user()->email }}</p>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 hover:bg-red-50 hover:text-[#E4262A] font-semibold transition-colors">
                                    <x-icon name="user-round" class="w-4 h-4 text-slate-400" />
                                    <span>My Profile & Settings</span>
                                </a>
                                @if(auth()->user()->isAdmin())
                                    <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 hover:bg-red-50 hover:text-[#E4262A] font-semibold transition-colors">
                                        <x-icon name="settings" class="w-4 h-4 text-slate-400" />
                                        <span>System Settings</span>
                                    </a>
                                @endif
                            </div>
                            <div class="pt-1">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-2 text-xs text-[#E4262A] hover:bg-red-50 font-bold flex items-center gap-2.5 transition-colors">
                                        <x-icon name="log-out" class="w-4 h-4 text-[#E4262A]" />
                                        <span>Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </header>

        <!-- SCROLLABLE PAGE CONTENT AREA -->
        <div class="flex-1 overflow-y-auto">
            <!-- FLASH NOTIFICATIONS -->
            <div class="px-6 sm:px-10 pt-6">
                <div class="w-full">
                    @if(session('success'))
                        <div class="mb-4 rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800 flex items-center justify-between shadow-xs">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-bold shadow-xs">
                                    <x-icon name="check" class="w-4 h-4 text-white" />
                                </div>
                                <span class="font-semibold text-emerald-900">{{ session('success') }}</span>
                            </div>
                            <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800 text-lg font-bold p-1">&times;</button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="mb-4 rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-800 flex items-center justify-between shadow-xs">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-[#E4262A] text-white flex items-center justify-center font-bold shadow-xs">
                                    <x-icon name="alert-circle" class="w-4 h-4 text-white" />
                                </div>
                                <span class="font-semibold text-red-900">{{ session('error') }}</span>
                            </div>
                            <button onclick="this.parentElement.remove()" class="text-red-500 hover:text-red-800 text-lg font-bold p-1">&times;</button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-4 rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-800 shadow-xs">
                            <p class="font-bold flex items-center gap-2 mb-2 text-red-900">
                                <span class="w-5 h-5 rounded-lg bg-[#E4262A] text-white inline-flex items-center justify-center text-xs font-bold">
                                    <x-icon name="alert-triangle" class="w-3.5 h-3.5 text-white" />
                                </span>
                                Please address the following errors:
                            </p>
                            <ul class="list-disc list-inside text-xs space-y-1 ml-5 text-red-700">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>

            <!-- MAIN PAGE CONTENT -->
            <main class="flex-1 px-6 sm:px-10 py-6 sm:py-8">
                <div class="w-full space-y-8">
                    @if(isset($slot) && !empty((string)$slot))
                        {{ $slot }}
                    @else
                        @yield('content')
                    @endif
                </div>
            </main>
        </div>
    </div>

    <!-- Script to update live clocks -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function updateTopbarClock() {
                const el = document.getElementById('topbarLiveClock');
                if (!el) return;
                const now = new Date();
                let hours = now.getHours();
                const minutes = String(now.getMinutes()).padStart(2, '0');
                const ampm = hours >= 12 ? 'PM' : 'AM';
                hours = hours % 12;
                hours = hours ? String(hours).padStart(2, '0') : '12';
                el.textContent = `${hours}:${minutes} ${ampm}`;
            }

            function updateHeroLiveClock() {
                const el = document.getElementById('liveClock');
                if (!el) return;
                const now = new Date();
                let hours = now.getHours();
                const minutes = String(now.getMinutes()).padStart(2, '0');
                const seconds = String(now.getSeconds()).padStart(2, '0');
                const ampm = hours >= 12 ? 'PM' : 'AM';
                hours = hours % 12;
                hours = hours ? String(hours).padStart(2, '0') : '12';
                el.textContent = `${hours}:${minutes}:${seconds} ${ampm}`;
            }

            setInterval(function () {
                updateTopbarClock();
                updateHeroLiveClock();
            }, 1000);
            updateTopbarClock();
            updateHeroLiveClock();
        });
    </script>

    <!-- Lucide Icons Auto-Renderer -->
    <script>
        function renderLucideIcons() {
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        }
        document.addEventListener('DOMContentLoaded', renderLucideIcons);
        document.addEventListener('alpine:initialized', renderLucideIcons);
        if (window.MutationObserver) {
            let lucideDebounce;
            const lucideObserver = new MutationObserver(function () {
                clearTimeout(lucideDebounce);
                lucideDebounce = setTimeout(renderLucideIcons, 25);
            });
            lucideObserver.observe(document.documentElement, { childList: true, subtree: true });
        }
    </script>

    @stack('scripts')
</body>
</html>
