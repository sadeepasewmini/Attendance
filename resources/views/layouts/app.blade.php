<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@hasSection('title')@yield('title')@elseif(isset($title)){{ $title }} | INSCRIPT (PVT) LTD@elseif(isset($header)){{ strip_tags($header) }} | INSCRIPT (PVT) LTD@else Attendance Management | INSCRIPT (PVT) LTD @endif</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/inscript-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/inscript-favicon.png') }}">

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
                    screens: {
                        '2xs': '360px',
                        'xs': '400px',
                    },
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

    <!-- Alpine.js & Collapse Plugin -->
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.14.3/dist/cdn.min.js"></script>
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
        html, body {
            overflow-x: hidden;
            max-width: 100vw;
        }
    </style>
</head>
<body class="h-full antialiased text-slate-800 bg-[#F8FAFC] flex selection:bg-[#E4262A] selection:text-white overflow-x-hidden max-w-full" 
      x-data="{ 
          sidebarOpen: false, 
          sidebarCollapsed: localStorage.getItem('sidebar_collapsed') === 'true',
          toggleSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('sidebar_collapsed', this.sidebarCollapsed);
          },
          userDropdown: false, 
          notifDropdown: false 
      }">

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

    <!-- SIDEBAR (Modern Collapsible Floating Card Style Matching User Screenshot) -->
    <aside :class="[
        sidebarOpen ? 'translate-x-0' : '-translate-x-full',
        sidebarCollapsed ? 'w-72 lg:w-20' : 'w-72'
    ]" class="fixed inset-y-0 left-0 z-40 lg:z-[45] bg-white text-slate-700 transition-all duration-300 ease-in-out lg:translate-x-0 lg:relative flex flex-col shadow-sm border-r border-slate-200/90 shrink-0 overflow-hidden lg:overflow-visible">

        <!-- Protruding Toggle Button on Right Edge (Desktop Only) -->
        <button @click.stop="toggleSidebar()" 
                type="button"
                class="hidden lg:flex absolute -right-3.5 top-[3.25rem] w-7 h-7 bg-white hover:bg-slate-50 border border-slate-200/90 rounded-full shadow-md shadow-slate-300/40 items-center justify-center text-slate-600 hover:text-slate-900 hover:scale-110 active:scale-95 transition-all z-[60] cursor-pointer"
                :title="sidebarCollapsed ? 'Expand Sidebar' : 'Collapse Sidebar'"
                :aria-label="sidebarCollapsed ? 'Expand Sidebar' : 'Collapse Sidebar'">
            <svg class="w-3.5 h-3.5 transition-transform duration-300 shrink-0 pointer-events-none"
                 :class="sidebarCollapsed ? 'rotate-180' : ''"
                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="m15 18-6-6 6-6"/>
            </svg>
        </button>

        <!-- Top Header & Mobile Close -->
        <div class="pt-4 pb-2 flex items-center shrink-0 transition-all"
             :class="sidebarCollapsed ? 'px-2 justify-center' : 'px-5 justify-between'">
            <!-- Expanded Logo -->
            <a href="{{ auth()->check() ? auth()->user()->dashboardRoute() : '#' }}" class="flex items-center group" x-show="!sidebarCollapsed">
                <img src="{{ asset('images/inscript-logo-official.png') }}" alt="INSCRIPT" class="h-6 sm:h-7 w-auto object-contain group-hover:scale-102 transition-transform">
            </a>

            <!-- Collapsed Logo Mark -->
            <div class="relative group" x-show="sidebarCollapsed" x-cloak>
                <a href="{{ auth()->check() ? auth()->user()->dashboardRoute() : '#' }}" 
                   class="flex items-center justify-center p-1 rounded-xl hover:bg-slate-100/80 transition-all">
                    <img src="{{ asset('images/inscript-mark.png') }}" alt="INSCRIPT" class="h-7 w-auto max-w-[42px] rounded-sm object-contain group-hover:scale-110 transition-transform">
                </a>
                <div class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none">
                    <div class="relative bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xl whitespace-nowrap flex items-center gap-1.5">
                        <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
                        <span>INSCRIPT (PVT) LTD</span>
                    </div>
                </div>
            </div>

            <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-700 p-1.5 rounded-xl hover:bg-slate-100 transition-colors" title="Close Sidebar" aria-label="Close Sidebar" x-show="!sidebarCollapsed">
                <x-icon name="x" class="w-5 h-5" />
            </button>
        </div>

        <!-- User Profile Card (Exactly Matching User Screenshot) -->
        <div class="flex items-center gap-3 transition-all shrink-0 relative group"
             :class="sidebarCollapsed ? 'p-1.5 mx-auto bg-transparent border-0 justify-center' : 'px-3.5 py-3 mx-3 my-1 rounded-2xl bg-slate-50/80 border border-slate-100/90'">
            <div class="relative shrink-0 mx-auto lg:mx-0">
                <!-- Circular Avatar with Soft Rose/Coral Halo Ring like Screenshot -->
                <div class="p-0.5 rounded-full bg-rose-100 ring-2 ring-rose-200/80 shadow-2xs">
                    <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-9 h-9 rounded-full object-cover">
                </div>
                <span class="w-2.5 h-2.5 rounded-full absolute bottom-0 right-0 bg-emerald-500 ring-2 ring-white"></span>
            </div>
            
            <div class="min-w-0 flex-1" x-show="!sidebarCollapsed" x-transition>
                <p class="text-xs font-black text-slate-900 truncate tracking-tight">
                    {{ auth()->user()->name }}
                </p>
            </div>

            <!-- Profile Tooltip when Collapsed -->
            <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                <div class="relative bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xl whitespace-nowrap flex flex-col">
                    <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
                    <span class="text-xs font-bold text-white">{{ auth()->user()->name }}</span>
                </div>
            </div>
        </div>

        <!-- Navigation Scrollable Area -->
        <div class="flex-1 px-3 py-3 space-y-4" :class="sidebarCollapsed ? 'overflow-visible' : 'overflow-y-auto'">
            @php $role = auth()->user()->role; @endphp

            @if(in_array($role, ['super_admin', 'admin'], true))
                <!-- ADMIN: MAIN SECTION -->
                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 mb-1.5">
                        MAIN
                    </p>
                    <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-slate-500 text-center my-2 select-none" x-cloak>MAIN</p>

                    <!-- Dashboard -->
                    <div class="relative group">
                        <a href="{{ route('admin.dashboard') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('admin.dashboard') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}"
                           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                            <x-icon name="layout-dashboard" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.dashboard') ? 'text-slate-900' : 'text-slate-400 group-hover:text-slate-800' }}" />
                            <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                            <div class="relative bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xl whitespace-nowrap flex items-center gap-1.5">
                                <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
                                <span>Executive Dashboard</span>
                            </div>
                        </div>
                    </div>

                    <!-- Attendance Tree Group -->
                    @php $attActive = request()->routeIs('admin.attendance.*') || request()->routeIs('admin.shifts.*'); @endphp
                    <div x-data="{ open: {{ $attActive ? 'true' : 'false' }} }" class="relative group">
                        <button @click="open = !open" 
                                x-show="!sidebarCollapsed"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $attActive ? 'text-slate-900 font-bold bg-slate-100/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-icon name="calendar-check" class="w-4 h-4 shrink-0 {{ $attActive ? 'text-slate-900' : 'text-slate-400' }}" />
                                <span class="truncate">Attendance</span>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 text-slate-700' : 'text-slate-400'" 
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-slate-200/90">
                            <a href="{{ route('admin.attendance.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.attendance.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Attendance Ledger
                            </a>
                            <a href="{{ route('admin.shifts.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.shifts.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Day & Night Shifts
                            </a>
                        </div>
                        <a href="{{ route('admin.attendance.index') }}" x-show="sidebarCollapsed" title="Attendance Ledger" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $attActive ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:bg-slate-100/80 hover:text-slate-900' }}" x-cloak>
                            <x-icon name="calendar-check" class="w-4 h-4 shrink-0" />
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                            <div class="relative bg-white text-slate-800 text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-slate-200/90">
                                <div class="absolute -left-1 top-4 w-2 h-2 bg-white rotate-45 border-l border-b border-slate-200/90"></div>
                                <p class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider border-b border-slate-100">Attendance</p>
                                <a href="{{ route('admin.attendance.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.attendance.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Attendance Ledger
                                </a>
                                <a href="{{ route('admin.shifts.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.shifts.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Day & Night Shifts
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Workforce Tree Group -->
                    @php $wfActive = request()->routeIs('admin.employees.*') || request()->routeIs('admin.staff.*') || request()->routeIs('admin.users.*') || request()->routeIs('admin.invitations.*'); @endphp
                    <div x-data="{ open: {{ $wfActive ? 'true' : 'false' }} }" class="relative group">
                        <button @click="open = !open" 
                                x-show="!sidebarCollapsed"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $wfActive ? 'text-slate-900 font-bold bg-slate-100/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-icon name="users" class="w-4 h-4 shrink-0 {{ $wfActive ? 'text-slate-900' : 'text-slate-400' }}" />
                                <span class="truncate">Workforce</span>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 text-slate-700' : 'text-slate-400'" 
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-slate-200/90">
                            <a href="{{ route('admin.employees.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.employees.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Employees
                            </a>
                            <a href="{{ route('admin.staff.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.staff.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Staff Supervisors
                            </a>
                            <a href="{{ route('admin.users.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.users.*') || request()->routeIs('admin.invitations.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                User Management
                            </a>
                        </div>
                        <a href="{{ route('admin.employees.index') }}" x-show="sidebarCollapsed" title="Employees" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $wfActive ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:bg-slate-100/80 hover:text-slate-900' }}" x-cloak>
                            <x-icon name="users" class="w-4 h-4 shrink-0" />
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                            <div class="relative bg-white text-slate-800 text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-slate-200/90">
                                <div class="absolute -left-1 top-4 w-2 h-2 bg-white rotate-45 border-l border-b border-slate-200/90"></div>
                                <p class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider border-b border-slate-100">Workforce</p>
                                <a href="{{ route('admin.employees.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.employees.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Employees
                                </a>
                                <a href="{{ route('admin.staff.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.staff.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Staff Supervisors
                                </a>
                                <a href="{{ route('admin.users.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.users.*') || request()->routeIs('admin.invitations.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    User Management
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ADMIN: OPERATIONS SECTION -->
                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 mt-4 mb-1.5">
                        OPERATIONS
                    </p>
                    <div x-show="sidebarCollapsed" class="w-6 h-px bg-slate-800 mx-auto my-2" x-cloak></div>

                    <!-- Leaves & Overtime Tree Group -->
                    @php 
                        $opsActive = request()->routeIs('admin.leave.*') || request()->routeIs('admin.overtime.*') || request()->routeIs('admin.extra-work.*');
                        $pendingExtraCount = \App\Models\ExtraWork::where('status', 'pending')->count();
                    @endphp
                    <div x-data="{ open: {{ $opsActive ? 'true' : 'false' }} }" class="relative group">
                        <button @click="open = !open" 
                                x-show="!sidebarCollapsed"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $opsActive ? 'text-slate-900 font-bold bg-slate-100/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-icon name="calendar-days" class="w-4 h-4 shrink-0 {{ $opsActive ? 'text-slate-900' : 'text-slate-400' }}" />
                                <span class="truncate">Leaves & Extra Work</span>
                                @if($pendingExtraCount > 0)
                                    <span class="w-2 h-2 rounded-full bg-[#E4262A]"></span>
                                @endif
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 text-slate-700' : 'text-slate-400'" 
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-slate-200/90">
                            <a href="{{ route('admin.leave.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.leave.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Leave Requests
                            </a>
                            <a href="{{ route('admin.overtime.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.overtime.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Overtime Tracker
                            </a>
                            <a href="{{ route('admin.extra-work.index') }}" class="flex items-center justify-between px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.extra-work.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                <span>Remote & Extra Work</span>
                                @if($pendingExtraCount > 0)
                                    <span class="px-1.5 py-0.2 text-[9px] font-black rounded-full bg-red-100 text-[#E4262A]">{{ $pendingExtraCount }}</span>
                                @endif
                            </a>
                        </div>
                        <a href="{{ route('admin.leave.index') }}" x-show="sidebarCollapsed" title="Leaves & Extra Work" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 relative cursor-pointer {{ $opsActive ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:bg-slate-100/80 hover:text-slate-900' }}" x-cloak>
                            <x-icon name="calendar-days" class="w-4 h-4 shrink-0" />
                            @if($pendingExtraCount > 0)
                                <span class="w-2 h-2 rounded-full bg-[#E4262A] absolute top-2 right-2 ring-1 ring-white"></span>
                            @endif
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                            <div class="relative bg-white text-slate-800 text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-slate-200/90">
                                <div class="absolute -left-1 top-4 w-2 h-2 bg-white rotate-45 border-l border-b border-slate-200/90"></div>
                                <p class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider border-b border-slate-100">Leaves & Activity</p>
                                <a href="{{ route('admin.leave.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.leave.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Leave Requests
                                </a>
                                <a href="{{ route('admin.overtime.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.overtime.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Overtime Tracker
                                </a>
                                <a href="{{ route('admin.extra-work.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.extra-work.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    <span>Remote & Extra Work</span>
                                    @if($pendingExtraCount > 0)
                                        <span class="px-1.5 py-0.2 text-[9px] font-black rounded-full bg-red-500 text-white">{{ $pendingExtraCount }}</span>
                                    @endif
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Reports & Audits Tree Group -->
                    @php $repActive = request()->routeIs('admin.reports.*'); @endphp
                    <div x-data="{ open: {{ $repActive ? 'true' : 'false' }} }" class="relative group">
                        <button @click="open = !open" 
                                x-show="!sidebarCollapsed"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $repActive ? 'text-slate-900 font-bold bg-slate-100/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-icon name="clipboard-list" class="w-4 h-4 shrink-0 {{ $repActive ? 'text-slate-900' : 'text-slate-400' }}" />
                                <span class="truncate">Audits & Reports</span>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 text-slate-700' : 'text-slate-400'" 
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-slate-200/90">
                            <a href="{{ route('admin.reports.monthly') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.reports.monthly*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Monthly Work Summary
                            </a>
                            <a href="{{ route('admin.reports.analytics') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.reports.analytics*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Attendance Analytics
                            </a>
                            <a href="{{ route('admin.reports.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.reports.index') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Reports & Exports
                            </a>
                        </div>
                        <a href="{{ route('admin.reports.monthly') }}" x-show="sidebarCollapsed" title="Monthly Summary" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $repActive ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:bg-slate-100/80 hover:text-slate-900' }}" x-cloak>
                            <x-icon name="clipboard-list" class="w-4 h-4 shrink-0" />
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                            <div class="relative bg-white text-slate-800 text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-slate-200/90">
                                <div class="absolute -left-1 top-4 w-2 h-2 bg-white rotate-45 border-l border-b border-slate-200/90"></div>
                                <p class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider border-b border-slate-100">Audits & Reports</p>
                                <a href="{{ route('admin.reports.monthly') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.reports.monthly*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Monthly Work Summary
                                </a>
                                <a href="{{ route('admin.reports.analytics') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.reports.analytics*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Attendance Analytics
                                </a>
                                <a href="{{ route('admin.reports.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.reports.index') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Reports & Exports
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ADMIN: TASKS & PROJECTS SECTION -->
                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 mt-4 mb-1.5">
                        PROJECTS & TASKS
                    </p>
                    <div x-show="sidebarCollapsed" class="w-6 h-px bg-slate-800 mx-auto my-2" x-cloak></div>

                    @php $taskActive = request()->routeIs('tasktracker.*'); @endphp
                    <div x-data="{ open: {{ $taskActive ? 'true' : 'false' }} }" class="relative group">
                        <button @click="open = !open" 
                                x-show="!sidebarCollapsed"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $taskActive ? 'text-slate-900 font-bold bg-slate-100/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-icon name="kanban" class="w-4 h-4 shrink-0 {{ $taskActive ? 'text-slate-900' : 'text-slate-400' }}" />
                                <span class="truncate">Task Tracker</span>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 text-slate-700' : 'text-slate-400'" 
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-slate-200/90">
                            <a href="{{ route('tasktracker.dashboard') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.dashboard') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Task Dashboard
                            </a>
                            <a href="{{ route('tasktracker.projects.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.projects.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Projects
                            </a>
                            <a href="{{ route('tasktracker.tasks.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.tasks.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                All Tasks
                            </a>
                            <a href="{{ route('tasktracker.workload') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.workload') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Team Workload
                            </a>
                            <a href="{{ route('tasktracker.reports') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.reports') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Task Reports
                            </a>
                            <a href="{{ route('tasktracker.reports.monthly-summary') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.reports.monthly-summary*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Project Summary
                            </a>
                        </div>
                        <a href="{{ route('tasktracker.dashboard') }}" x-show="sidebarCollapsed" title="Task Dashboard" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $taskActive ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:bg-slate-100/80 hover:text-slate-900' }}" x-cloak>
                            <x-icon name="kanban" class="w-4 h-4 shrink-0" />
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                            <div class="relative bg-white text-slate-800 text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-slate-200/90">
                                <div class="absolute -left-1 top-4 w-2 h-2 bg-white rotate-45 border-l border-b border-slate-200/90"></div>
                                <p class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider border-b border-slate-100">Task Tracker</p>
                                <a href="{{ route('tasktracker.dashboard') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.dashboard') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Task Dashboard
                                </a>
                                <a href="{{ route('tasktracker.projects.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.projects.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Projects
                                </a>
                                <a href="{{ route('tasktracker.tasks.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.tasks.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    All Tasks
                                </a>
                                <a href="{{ route('tasktracker.workload') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.workload') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Team Workload
                                </a>
                                <a href="{{ route('tasktracker.reports') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.reports') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Task Reports
                                </a>
                                <a href="{{ route('tasktracker.reports.monthly-summary') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.reports.monthly-summary*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Project Summary
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ADMIN: SETTINGS SECTION -->
                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 mt-4 mb-1.5">
                        SETTINGS
                    </p>
                    <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-slate-500 text-center my-2 select-none" x-cloak>SET</p>

                    <div class="relative group">
                        <a href="{{ route('admin.settings.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('admin.settings.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}"
                           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                            <x-icon name="settings" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.settings.*') ? 'text-slate-900' : 'text-slate-400 group-hover:text-slate-800' }}" />
                            <span x-show="!sidebarCollapsed" class="truncate">System Settings</span>
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                            <div class="relative bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xl whitespace-nowrap flex items-center gap-1.5">
                                <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
                                <span>System Settings</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- FINANCE PORTAL: EXCLUSIVELY FOR SUPER ADMIN --}}
                @if(auth()->user()->isSuperAdmin())
                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-rose-500 mt-4 mb-1.5 flex items-center justify-between">
                        <span>FINANCE & ACCOUNTS</span>
                        <span class="px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider bg-rose-50 text-rose-600 rounded border border-rose-200">SUPER ADMIN</span>
                    </p>
                    <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-rose-500 text-center my-2 select-none" x-cloak>FIN</p>

                    @php $finActive = request()->routeIs('admin.finance.*'); @endphp
                    <div x-data="{ open: {{ $finActive ? 'true' : 'false' }} }" class="relative group">
                        <button @click="open = !open" 
                                x-show="!sidebarCollapsed"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $finActive ? 'text-slate-900 font-bold bg-slate-100/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-icon name="wallet" class="w-4 h-4 shrink-0 {{ $finActive ? 'text-[#E4262A]' : 'text-slate-400' }}" />
                                <span class="truncate">Finance Portal</span>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 text-slate-700' : 'text-slate-400'" 
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-rose-200">
                            <!-- 1. Dashboard -->
                            <a href="{{ route('admin.finance.dashboard') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.finance.dashboard') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                                Finance Dashboard
                            </a>
                            <!-- 2. Salaries -->
                            <a href="{{ route('admin.finance.salaries.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.finance.salaries.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                                Employee Salaries
                            </a>
                            <!-- 3. Adjustments -->
                            <a href="{{ route('admin.finance.adjustments.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.finance.adjustments.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                                Salary Adjustments
                            </a>
                            <!-- 4. Payroll -->
                            <a href="{{ route('admin.finance.payroll.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.finance.payroll.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                                Monthly Payroll
                            </a>
                            <!-- 5. EPF Management (Employee EPF Only) -->
                            <a href="{{ route('admin.finance.epf.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.finance.epf.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                                EPF Management
                            </a>
                            <!-- 6. Profit & Loss -->
                            <a href="{{ route('admin.finance.pnl.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.finance.pnl.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                                Profit & Loss (P&L)
                            </a>
                            <!-- 7. Income -->
                            <a href="{{ route('admin.finance.income.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.finance.income.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                                Income Management
                            </a>
                            <!-- 8. Expenses -->
                            <a href="{{ route('admin.finance.expenses.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.finance.expenses.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                                Expense Management
                            </a>
                            <!-- 9. Categories -->
                            <a href="{{ route('admin.finance.categories.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.finance.categories.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                                Finance Categories
                            </a>
                            <!-- 9. Tax -->
                            <a href="{{ route('admin.finance.tax.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.finance.tax.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                                Tax Management
                            </a>
                            <!-- 10. Reports -->
                            <a href="{{ route('admin.finance.reports.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.finance.reports.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                                Financial Reports
                            </a>
                            <!-- 11. Settings -->
                            <a href="{{ route('admin.finance.settings.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.finance.settings.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                                Finance Settings
                            </a>
                            <!-- 12. Audit Logs -->
                            <a href="{{ route('admin.finance.audit-logs.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.finance.audit-logs.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                                Finance Audit Logs
                            </a>
                        </div>
                        <a href="{{ route('admin.finance.dashboard') }}" x-show="sidebarCollapsed" title="Finance Portal" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $finActive ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:bg-slate-100/80 hover:text-slate-900' }}" x-cloak>
                            <x-icon name="wallet" class="w-4 h-4 shrink-0 {{ $finActive ? 'text-[#E4262A]' : 'text-slate-400' }}" />
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                            <div class="relative bg-white text-slate-800 text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-slate-200/90 max-h-[85vh] overflow-y-auto">
                                <div class="absolute -left-1 top-4 w-2 h-2 bg-white rotate-45 border-l border-b border-slate-200/90"></div>
                                <p class="px-2.5 py-1 text-[10px] font-black uppercase text-rose-500 tracking-wider border-b border-slate-100">Finance Portal (Super Admin)</p>
                                <a href="{{ route('admin.finance.dashboard') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.dashboard') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">Finance Dashboard</a>
                                <a href="{{ route('admin.finance.salaries.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.salaries.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">Employee Salaries</a>
                                <a href="{{ route('admin.finance.adjustments.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.adjustments.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">Salary Adjustments</a>
                                <a href="{{ route('admin.finance.payroll.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.payroll.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">Monthly Payroll</a>
                                <a href="{{ route('admin.finance.epf.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.epf.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">EPF Management</a>
                                <a href="{{ route('admin.finance.pnl.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.pnl.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">Profit & Loss (P&L)</a>
                                <a href="{{ route('admin.finance.income.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.income.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">Income Management</a>
                                <a href="{{ route('admin.finance.expenses.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.expenses.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">Expense Management</a>
                                <a href="{{ route('admin.finance.tax.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.tax.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">Tax Management</a>
                                <a href="{{ route('admin.finance.reports.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.reports.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">Financial Reports</a>
                                <a href="{{ route('admin.finance.settings.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.settings.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">Finance Settings</a>
                                <a href="{{ route('admin.finance.audit-logs.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('admin.finance.audit-logs.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">Finance Audit Logs</a>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
                </div>

            @elseif($role === 'staff')
                <!-- STAFF NAVIGATION -->
                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 mb-1.5">
                        MAIN
                    </p>
                    <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-slate-500 text-center my-2 select-none" x-cloak>MAIN</p>

                    <!-- Monitoring Console -->
                    <div class="relative group">
                        <a href="{{ route('staff.dashboard') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('staff.dashboard') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}"
                           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                            <x-icon name="layout-dashboard" class="w-4 h-4 shrink-0 {{ request()->routeIs('staff.dashboard') ? 'text-slate-900' : 'text-slate-400 group-hover:text-slate-800' }}" />
                            <span x-show="!sidebarCollapsed" class="truncate">Monitoring Console</span>
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                            <div class="relative bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xl whitespace-nowrap flex items-center gap-1.5">
                                <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
                                <span>Monitoring Console</span>
                            </div>
                        </div>
                    </div>

                    <!-- View Employees -->
                    <div class="relative group">
                        <a href="{{ route('staff.employees.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('staff.employees.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}"
                           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                            <x-icon name="users" class="w-4 h-4 shrink-0 {{ request()->routeIs('staff.employees.*') ? 'text-slate-900' : 'text-slate-400 group-hover:text-slate-800' }}" />
                            <span x-show="!sidebarCollapsed" class="truncate">View Employees</span>
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                            <div class="relative bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xl whitespace-nowrap flex items-center gap-1.5">
                                <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
                                <span>View Employees</span>
                            </div>
                        </div>
                    </div>

                    <!-- Attendance Logs Tree -->
                    @php $staffAttActive = request()->routeIs('staff.attendance.*'); @endphp
                    <div x-data="{ open: {{ $staffAttActive ? 'true' : 'false' }} }" class="relative group">
                        <button @click="open = !open" 
                                x-show="!sidebarCollapsed"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $staffAttActive ? 'text-slate-900 font-bold bg-slate-100/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-icon name="calendar-check" class="w-4 h-4 shrink-0 {{ $staffAttActive ? 'text-slate-900' : 'text-slate-400' }}" />
                                <span class="truncate">Attendance Logs</span>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 text-slate-700' : 'text-slate-400'" 
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-slate-200/90">
                            <a href="{{ route('staff.attendance.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.attendance.index') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                All Attendance
                            </a>
                            <a href="{{ route('staff.attendance.dayShift') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.attendance.dayShift') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Day Shift Logs
                            </a>
                            <a href="{{ route('staff.attendance.nightShift') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.attendance.nightShift') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Night Shift Logs
                            </a>
                        </div>
                        <a href="{{ route('staff.attendance.index') }}" x-show="sidebarCollapsed" title="All Attendance" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $staffAttActive ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:bg-slate-100/80 hover:text-slate-900' }}" x-cloak>
                            <x-icon name="calendar-check" class="w-4 h-4 shrink-0" />
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                            <div class="relative bg-white text-slate-800 text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-slate-200/90">
                                <div class="absolute -left-1 top-4 w-2 h-2 bg-white rotate-45 border-l border-b border-slate-200/90"></div>
                                <p class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider border-b border-slate-100">Attendance Logs</p>
                                <a href="{{ route('staff.attendance.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('staff.attendance.index') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    All Attendance
                                </a>
                                <a href="{{ route('staff.attendance.dayShift') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('staff.attendance.dayShift') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Day Shift Logs
                                </a>
                                <a href="{{ route('staff.attendance.nightShift') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('staff.attendance.nightShift') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Night Shift Logs
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STAFF: OPERATIONS SECTION -->
                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 mt-4 mb-1.5">
                        OPERATIONS
                    </p>
                    <div x-show="sidebarCollapsed" class="w-6 h-px bg-slate-800 mx-auto my-2" x-cloak></div>

                    <!-- Workforce Activity Tree -->
                    @php $staffOpsActive = request()->routeIs('staff.leave.*') || request()->routeIs('staff.overtime.*') || request()->routeIs('staff.extra-work.*'); @endphp
                    <div x-data="{ open: {{ $staffOpsActive ? 'true' : 'false' }} }" class="relative group">
                        <button @click="open = !open" 
                                x-show="!sidebarCollapsed"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $staffOpsActive ? 'text-slate-900 font-bold bg-slate-100/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-icon name="calendar-days" class="w-4 h-4 shrink-0 {{ $staffOpsActive ? 'text-slate-900' : 'text-slate-400' }}" />
                                <span class="truncate">Workforce Activity</span>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 text-slate-700' : 'text-slate-400'" 
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-slate-200/90">
                            <a href="{{ route('staff.leave.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.leave.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Leave Records
                            </a>
                            <a href="{{ route('staff.overtime.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.overtime.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Overtime Ledger
                            </a>
                            <a href="{{ route('staff.extra-work.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.extra-work.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Remote & Extra Work
                            </a>
                        </div>
                        <a href="{{ route('staff.leave.index') }}" x-show="sidebarCollapsed" title="Leave Records" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $staffOpsActive ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:bg-slate-100/80 hover:text-slate-900' }}" x-cloak>
                            <x-icon name="calendar-days" class="w-4 h-4 shrink-0" />
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                            <div class="relative bg-white text-slate-800 text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-slate-200/90">
                                <div class="absolute -left-1 top-4 w-2 h-2 bg-white rotate-45 border-l border-b border-slate-200/90"></div>
                                <p class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider border-b border-slate-100">Activity Logs</p>
                                <a href="{{ route('staff.leave.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('staff.leave.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Leave Records
                                </a>
                                <a href="{{ route('staff.overtime.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('staff.overtime.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Overtime Ledger
                                </a>
                                <a href="{{ route('staff.extra-work.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('staff.extra-work.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Remote & Extra Work
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Staff Reports Tree -->
                    @php $staffRepActive = request()->routeIs('staff.reports.*'); @endphp
                    <div x-data="{ open: {{ $staffRepActive ? 'true' : 'false' }} }" class="relative group">
                        <button @click="open = !open" 
                                x-show="!sidebarCollapsed"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $staffRepActive ? 'text-slate-900 font-bold bg-slate-100/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-icon name="clipboard-list" class="w-4 h-4 shrink-0 {{ $staffRepActive ? 'text-slate-900' : 'text-slate-400' }}" />
                                <span class="truncate">Reports</span>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 text-slate-700' : 'text-slate-400'" 
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-slate-200/90">
                            <a href="{{ route('staff.reports.monthly') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.reports.monthly*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Monthly Summary
                            </a>
                            <a href="{{ route('staff.reports.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('staff.reports.index') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Exportable Reports
                            </a>
                        </div>
                        <a href="{{ route('staff.reports.monthly') }}" x-show="sidebarCollapsed" title="Monthly Summary" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $staffRepActive ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:bg-slate-100/80 hover:text-slate-900' }}" x-cloak>
                            <x-icon name="clipboard-list" class="w-4 h-4 shrink-0" />
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                            <div class="relative bg-white text-slate-800 text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-slate-200/90">
                                <div class="absolute -left-1 top-4 w-2 h-2 bg-white rotate-45 border-l border-b border-slate-200/90"></div>
                                <p class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider border-b border-slate-100">Reports</p>
                                <a href="{{ route('staff.reports.monthly') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('staff.reports.monthly*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Monthly Summary
                                </a>
                                <a href="{{ route('staff.reports.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('staff.reports.index') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Exportable Reports
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STAFF: TASKS & MONITORING SECTION -->
                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 mt-4 mb-1.5">
                        PROJECT MONITORING
                    </p>
                    <div x-show="sidebarCollapsed" class="w-6 h-px bg-slate-800 mx-auto my-2" x-cloak></div>

                    @php $staffTaskActive = request()->routeIs('tasktracker.*'); @endphp
                    <div x-data="{ open: {{ $staffTaskActive ? 'true' : 'false' }} }" class="relative group">
                        <button @click="open = !open" 
                                x-show="!sidebarCollapsed"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $staffTaskActive ? 'text-slate-900 font-bold bg-slate-100/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-icon name="kanban" class="w-4 h-4 shrink-0 {{ $staffTaskActive ? 'text-slate-900' : 'text-slate-400' }}" />
                                <span class="truncate">Task Monitoring</span>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 text-slate-700' : 'text-slate-400'" 
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-slate-200/90">
                            <a href="{{ route('tasktracker.dashboard') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.dashboard') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Task Dashboard
                            </a>
                            <a href="{{ route('tasktracker.projects.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.projects.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Projects
                            </a>
                            <a href="{{ route('tasktracker.workload') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.workload') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Team Workload
                            </a>
                        </div>
                        <a href="{{ route('tasktracker.dashboard') }}" x-show="sidebarCollapsed" title="Task Dashboard" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $staffTaskActive ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:bg-slate-100/80 hover:text-slate-900' }}" x-cloak>
                            <x-icon name="kanban" class="w-4 h-4 shrink-0" />
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                            <div class="relative bg-white text-slate-800 text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-slate-200/90">
                                <div class="absolute -left-1 top-4 w-2 h-2 bg-white rotate-45 border-l border-b border-slate-200/90"></div>
                                <p class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider border-b border-slate-100">Task Monitoring</p>
                                <a href="{{ route('tasktracker.dashboard') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.dashboard') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Task Dashboard
                                </a>
                                <a href="{{ route('tasktracker.projects.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.projects.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Projects
                                </a>
                                <a href="{{ route('tasktracker.workload') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.workload') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Team Workload
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            @else
                <!-- EMPLOYEE NAVIGATION -->
                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 mb-1.5">
                        MAIN
                    </p>
                    <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-slate-500 text-center my-2 select-none" x-cloak>MAIN</p>

                    <!-- My Dashboard -->
                    <div class="relative group">
                        <a href="{{ route('employee.dashboard') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('employee.dashboard') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}"
                           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                            <x-icon name="layout-dashboard" class="w-4 h-4 shrink-0 {{ request()->routeIs('employee.dashboard') ? 'text-slate-900' : 'text-slate-400 group-hover:text-slate-800' }}" />
                            <span x-show="!sidebarCollapsed" class="truncate">My Dashboard</span>
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                            <div class="relative bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xl whitespace-nowrap flex items-center gap-1.5">
                                <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
                                <span>My Dashboard</span>
                            </div>
                        </div>
                    </div>

                    <!-- Attendance & Work Tree -->
                    @php $empAttActive = request()->routeIs('employee.attendance.*') || request()->routeIs('employee.extra-work.*'); @endphp
                    <div x-data="{ open: {{ $empAttActive ? 'true' : 'false' }} }" class="relative group">
                        <button @click="open = !open" 
                                x-show="!sidebarCollapsed"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $empAttActive ? 'text-slate-900 font-bold bg-slate-100/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-icon name="calendar-check" class="w-4 h-4 shrink-0 {{ $empAttActive ? 'text-slate-900' : 'text-slate-400' }}" />
                                <span class="truncate">Attendance & Work</span>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 text-slate-700' : 'text-slate-400'" 
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-slate-200/90">
                            <a href="{{ route('employee.attendance.monthlySummary') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.attendance.monthlySummary*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Monthly Summary
                            </a>
                            <a href="{{ route('employee.attendance.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.attendance.index') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Attendance History
                            </a>
                            <a href="{{ route('employee.extra-work.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('employee.extra-work.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Remote & Extra Work
                            </a>
                        </div>
                        <a href="{{ route('employee.attendance.monthlySummary') }}" x-show="sidebarCollapsed" title="Monthly Summary" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $empAttActive ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:bg-slate-100/80 hover:text-slate-900' }}" x-cloak>
                            <x-icon name="calendar-check" class="w-4 h-4 shrink-0" />
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                            <div class="relative bg-white text-slate-800 text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-slate-200/90">
                                <div class="absolute -left-1 top-4 w-2 h-2 bg-white rotate-45 border-l border-b border-slate-200/90"></div>
                                <p class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider border-b border-slate-100">Attendance & Work</p>
                                <a href="{{ route('employee.attendance.monthlySummary') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('employee.attendance.monthlySummary*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Monthly Summary
                                </a>
                                <a href="{{ route('employee.attendance.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('employee.attendance.index') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Attendance History
                                </a>
                                <a href="{{ route('employee.extra-work.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('employee.extra-work.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Remote & Extra Work
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- EMPLOYEE: LEAVES & QUOTAS -->
                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 mt-4 mb-1.5">
                        LEAVES & QUOTAS
                    </p>
                    <div x-show="sidebarCollapsed" class="w-6 h-px bg-slate-800 mx-auto my-2" x-cloak></div>

                    <div class="relative group">
                        <a href="{{ route('employee.leave.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('employee.leave.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}"
                           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                            <x-icon name="calendar-days" class="w-4 h-4 shrink-0 {{ request()->routeIs('employee.leave.*') ? 'text-slate-900' : 'text-slate-400 group-hover:text-slate-800' }}" />
                            <span x-show="!sidebarCollapsed" class="truncate">My Leaves & Quotas</span>
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                            <div class="relative bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xl whitespace-nowrap flex items-center gap-1.5">
                                <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
                                <span>My Leaves & Quotas</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- EMPLOYEE: TASKS & PROJECTS -->
                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 mt-4 mb-1.5">
                        TASKS & PROJECTS
                    </p>
                    <div x-show="sidebarCollapsed" class="w-6 h-px bg-slate-800 mx-auto my-2" x-cloak></div>

                    @php $empTaskActive = request()->routeIs('tasktracker.*'); @endphp
                    <div x-data="{ open: {{ $empTaskActive ? 'true' : 'false' }} }" class="relative group">
                        <button @click="open = !open" 
                                x-show="!sidebarCollapsed"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer {{ $empTaskActive ? 'text-slate-900 font-bold bg-slate-100/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-icon name="kanban" class="w-4 h-4 shrink-0 {{ $empTaskActive ? 'text-slate-900' : 'text-slate-400' }}" />
                                <span class="truncate">Tasks & Board</span>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 text-slate-700' : 'text-slate-400'" 
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse class="relative ml-5 pl-3.5 my-1 space-y-1 border-l-2 border-slate-200/90">
                            <a href="{{ route('tasktracker.dashboard') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.dashboard') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Task Overview
                            </a>
                            <a href="{{ route('tasktracker.my-tasks') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.my-tasks*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                My Tasks & Board
                            </a>
                            <a href="{{ route('tasktracker.my-projects') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.my-projects*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                My Projects
                            </a>
                            @if(auth()->user()->isProjectLeader())
                                <a href="{{ route('tasktracker.workload') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.workload') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                    Team Workload
                                </a>
                                <a href="{{ route('tasktracker.tasks.index') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.tasks.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                    Project Tasks
                                </a>
                            @endif
                            <a href="{{ route('tasktracker.reports') }}" class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('tasktracker.reports*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-all duration-150' }}">
                                Task Reports
                            </a>
                        </div>
                        <a href="{{ route('tasktracker.dashboard') }}" x-show="sidebarCollapsed" title="Task Overview" class="w-10 h-10 mx-auto rounded-xl flex items-center justify-center transition-all duration-150 cursor-pointer {{ $empTaskActive ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:bg-slate-100/80 hover:text-slate-900' }}" x-cloak>
                            <x-icon name="kanban" class="w-4 h-4 shrink-0" />
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-0 pl-2.5 hidden group-hover:block z-50 min-w-[200px] pointer-events-auto" x-cloak>
                            <div class="relative bg-white text-slate-800 text-xs rounded-2xl shadow-2xl p-2 space-y-1 border border-slate-200/90">
                                <div class="absolute -left-1 top-4 w-2 h-2 bg-white rotate-45 border-l border-b border-slate-200/90"></div>
                                <p class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider border-b border-slate-100">Tasks & Projects</p>
                                <a href="{{ route('tasktracker.dashboard') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.dashboard') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Task Overview
                                </a>
                                <a href="{{ route('tasktracker.my-tasks') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.my-tasks*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    My Tasks & Board
                                </a>
                                <a href="{{ route('tasktracker.my-projects') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.my-projects*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    My Projects
                                </a>
                                @if(auth()->user()->isProjectLeader())
                                    <a href="{{ route('tasktracker.workload') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.workload') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                        Team Workload
                                    </a>
                                    <a href="{{ route('tasktracker.tasks.index') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.tasks.*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                        Project Tasks
                                    </a>
                                @endif
                                <a href="{{ route('tasktracker.reports') }}" class="block px-2.5 py-1.5 rounded-lg text-xs {{ request()->routeIs('tasktracker.reports*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }} transition-colors">
                                    Task Reports
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- EMPLOYEE: SETTINGS SECTION -->
                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 mt-4 mb-1.5">
                        SETTINGS
                    </p>
                    <p x-show="sidebarCollapsed" class="text-[8px] font-black uppercase tracking-widest text-slate-500 text-center my-2 select-none" x-cloak>SET</p>

                    <div class="relative group">
                        <a href="{{ route('employee.profile.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('employee.profile.*') ? 'bg-slate-100 text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50/80 transition-all duration-150' }}"
                           :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''">
                            <x-icon name="user-round" class="w-4 h-4 shrink-0 {{ request()->routeIs('employee.profile.*') ? 'text-slate-900' : 'text-slate-400 group-hover:text-slate-800' }}" />
                            <span x-show="!sidebarCollapsed" class="truncate">My Profile</span>
                        </a>
                        <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                            <div class="relative bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xl whitespace-nowrap flex items-center gap-1.5">
                                <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
                                <span>My Profile</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Sidebar Bottom Settings & Sign Out -->
        <div class="p-3 border-t border-slate-100 bg-slate-50/50 space-y-1 shrink-0">
            <!-- Settings / Account Link -->
            <div class="relative group">
                <a href="{{ route('profile.edit') }}" 
                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 text-slate-500 hover:bg-slate-100/80 hover:text-slate-900"
                   :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''"
                   title="Account & Profile">
                    <x-icon name="user-round" class="w-4 h-4 shrink-0 text-slate-400 group-hover:text-slate-700" />
                    <span x-show="!sidebarCollapsed" class="truncate">Account Profile</span>
                </a>
                <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                    <div class="relative bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xl whitespace-nowrap flex items-center gap-1.5">
                        <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
                        <span>Account Profile</span>
                    </div>
                </div>
            </div>

            <!-- Sign Out -->
            <div class="relative group">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" 
                            class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 hover:text-rose-700 transition-all duration-150 cursor-pointer"
                            :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''"
                            title="Sign Out">
                        <x-icon name="log-out" class="w-4 h-4 shrink-0 text-rose-500" />
                        <span x-show="!sidebarCollapsed" class="truncate font-bold">Sign Out</span>
                    </button>
                </form>
                <div x-show="sidebarCollapsed" class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none" x-cloak>
                    <div class="relative bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xl whitespace-nowrap flex items-center gap-1.5">
                        <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
                        <span>Sign Out</span>
                    </div>
                </div>
            </div>

            <!-- Inscript branding line (Expanded only) -->
            <div x-show="!sidebarCollapsed" class="pt-2 px-3 border-t border-slate-200/60 flex items-center justify-between text-[10px] text-slate-400">
                <span class="font-bold text-slate-600">INSCRIPT (PVT) LTD</span>
                <a href="https://inscript.lk" target="_blank" class="hover:text-[#E4262A] transition-colors font-mono">
                    inscript.lk &nearr;
                </a>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT WRAPPER -->
    <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden">
        
        <!-- MODERN TOPBAR (Full Width with Red Brand Accent) -->
        <header class="h-16 sm:h-20 lg:h-24 shrink-0 bg-white border-b border-slate-200 sticky top-0 z-40 px-3.5 sm:px-4 md:px-5 lg:px-8 xl:px-10 flex items-center transition-all duration-200 w-full max-w-full">
            <div class="w-full flex items-center justify-between gap-2 sm:gap-3 md:gap-4">
                
                <!-- Left Title & Mobile Menu -->
                <div class="flex items-center gap-1.5 sm:gap-2.5 md:gap-3 min-w-0 flex-1">
                    <button @click="sidebarOpen = true" class="lg:hidden p-1.5 sm:p-2 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-xl transition-colors shrink-0" title="Open Navigation Menu" aria-label="Open Navigation Menu">
                        <x-icon name="menu" class="w-5 h-5 sm:w-6 sm:h-6" />
                    </button>
                    <a href="{{ auth()->check() ? auth()->user()->dashboardRoute() : '#' }}" class="lg:hidden flex items-center shrink-0">
                        <img src="{{ asset('images/inscript-mark.png') }}" alt="INSCRIPT" class="h-6 sm:h-6.5 w-auto object-contain block sm:hidden">
                        <img src="{{ asset('images/inscript-logo-official.png') }}" alt="INSCRIPT" class="h-5.5 sm:h-6 md:h-6.5 lg:h-7 w-auto object-contain hidden sm:block">
                    </a>
                    <div class="flex items-center gap-1.5 sm:gap-2.5 md:gap-3 min-w-0">
                        <span class="w-1 h-5 md:h-6 lg:h-8 rounded-full bg-[#E4262A] shadow-xs shrink-0 hidden sm:inline-block"></span>
                        <div class="min-w-0">
                            <h1 class="text-[13px] sm:text-base md:text-[18px] lg:text-[20px] xl:text-2xl font-black text-slate-900 tracking-tight leading-tight flex items-center gap-1.5 sm:gap-2 font-display">
                                <span class="truncate">@if(isset($header) && filled((string)$header)){!! $header !!}@elseif(isset($title) && filled((string)$title)){{ $title }}@elseif(View::hasSection('header'))@yield('header')@elseif(View::hasSection('title'))@yield('title')@else Dashboard @endif</span>
                            </h1>
                            <p class="text-xs sm:text-sm text-slate-500 hidden xl:flex items-center gap-2 mt-0.5 min-w-0">
                                <span class="font-medium text-slate-600 truncate">INSCRIPT (PVT) LTD &bull; Attendance Command</span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="font-mono text-slate-500 font-semibold shrink-0">{{ \Carbon\Carbon::now()->format('l, M d, Y') }}</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Topbar Right Actions -->
                <div class="flex items-center gap-1.5 sm:gap-2.5 md:gap-3 lg:gap-4 shrink-0">
                    
                    <!-- Live Clock Pill -->
                    <div class="hidden xl:flex items-center gap-2 px-3.5 py-1.5 rounded-2xl bg-slate-50 hover:bg-white border border-slate-200 text-xs text-slate-700 font-mono shadow-2xs transition-colors">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span id="topbarLiveClock" class="font-bold text-slate-900">{{ \Carbon\Carbon::now()->format('h:i A') }}</span>
                        <span class="text-[10px] text-slate-400 uppercase font-sans font-bold hidden 2xl:inline">SLST (UTC+5:30)</span>
                    </div>

                    @php
                        $unreadNotifs = \App\Models\SystemNotification::where(function($q) {
                            $q->where('user_id', auth()->id())->orWhereNull('user_id');
                        })->where('is_read', false)->get();
                    @endphp

                    <!-- Notifications Dropdown -->
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                        <button @click.stop="open = !open" type="button" class="relative p-2 sm:p-3 text-slate-500 hover:text-slate-900 hover:bg-slate-100 rounded-2xl transition-all duration-150 cursor-pointer select-none" title="Notifications" aria-label="Notifications" :aria-expanded="open.toString()">
                            <x-icon name="bell" class="w-5 h-5 pointer-events-none" />
                            @if($unreadNotifs->count() > 0)
                                <span class="absolute top-1.5 right-1.5 sm:top-2 sm:right-2 w-4 h-4 bg-[#E4262A] text-white text-[10px] font-black rounded-full flex items-center justify-center ring-2 ring-white animate-pulse pointer-events-none">
                                    {{ $unreadNotifs->count() }}
                                </span>
                            @endif
                        </button>

                        <div x-show="open" 
                             x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 top-full mt-2 w-[calc(100vw-2rem)] max-w-sm sm:w-96 bg-white rounded-3xl shadow-2xl border border-slate-200 z-[100] overflow-hidden divide-y divide-slate-100 text-slate-800">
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

                    <!-- User Profile Dropdown Menu -->
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                        <button @click.stop="open = !open" type="button" class="flex items-center gap-1 sm:gap-2.5 p-1 sm:p-1.5 rounded-2xl hover:bg-slate-100 transition-all duration-150 border border-transparent hover:border-slate-200 cursor-pointer select-none" title="User Menu" aria-label="User Menu" :aria-expanded="open.toString()">
                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl object-cover ring-2 ring-red-100 shadow-xs pointer-events-none">
                            <div class="hidden lg:block text-left pointer-events-none">
                                <span class="block text-xs font-extrabold text-slate-900 tracking-tight leading-tight">{{ auth()->user()->name }}</span>
                                <span class="block text-[10px] text-slate-500 font-semibold">{{ auth()->user()->role_label }}</span>
                            </div>
                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-slate-400 transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 text-slate-700' : ''" 
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>

                        <div x-show="open" 
                             x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 top-full mt-2 w-56 max-w-[calc(100vw-1.5rem)] bg-white rounded-2xl shadow-2xl border border-slate-200 py-2 z-[100] divide-y divide-slate-100 text-slate-700">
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
                                    <button type="submit" class="w-full text-left px-4 py-2 text-xs text-[#E4262A] hover:bg-red-50 font-bold flex items-center gap-2.5 transition-colors cursor-pointer">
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
        <div class="flex-1 min-w-0 overflow-y-auto overflow-x-hidden">
            <!-- FLASH NOTIFICATIONS -->
            @if(session('success') || session('error') || $errors->any())
                <div class="px-4 sm:px-10 pt-4 sm:pt-6">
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
            @endif

            <!-- MAIN PAGE CONTENT -->
            <main class="flex-1 min-w-0 max-w-full px-3.5 sm:px-6 lg:px-8 xl:px-10 py-4 sm:py-6 lg:py-8">
                <div class="w-full max-w-full min-w-0 space-y-6">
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