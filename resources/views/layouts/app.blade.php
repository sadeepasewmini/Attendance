<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Attendance Management' }} | INSCRIPT (PVT) LTD</title>
    <link rel="icon" href="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=">
    <link rel="shortcut icon" href="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=">

    <!-- Google Fonts: Plus Jakarta Sans & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN with full features -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        display: ['"Outfit"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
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

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        h1, h2, h3, .font-display { font-family: 'Outfit', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }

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
            <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-700 p-1.5 rounded-xl hover:bg-slate-100 transition-colors">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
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
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                        </div>
                        <span>Executive Dashboard</span>
                    </a>

                    <a href="{{ route('admin.attendance.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.attendance.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.attendance.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        </div>
                        <span>Attendance Ledger</span>
                    </a>

                    <a href="{{ route('admin.shifts.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.shifts.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.shifts.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        </div>
                        <span>Day & Night Shifts</span>
                    </a>

                    <a href="{{ route('admin.employees.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.employees.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.employees.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                        <span>Employees</span>
                    </a>

                    <a href="{{ route('admin.staff.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.staff.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.staff.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                        <span>Staff Supervisors</span>
                    </a>
                </div>

                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-2">
                        <span>Operations & Analytics</span>
                        <span class="h-px bg-slate-200 flex-1"></span>
                    </p>
                    
                    <a href="{{ route('admin.leave.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.leave.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.leave.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <span>Leave Requests</span>
                    </a>

                    <a href="{{ route('admin.overtime.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.overtime.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.overtime.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        </div>
                        <span>Overtime Tracker</span>
                    </a>

                    <a href="{{ route('admin.extra-work.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.extra-work.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.extra-work.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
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
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        </div>
                        <span>Monthly Work Summary</span>
                    </a>

                    <a href="{{ route('admin.reports.analytics') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.reports.analytics*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.reports.analytics*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                        </div>
                        <span>Attendance Analytics</span>
                    </a>

                    <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.reports.index') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.reports.index') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <span>Reports & Exports</span>
                    </a>

                    <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('admin.settings.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('admin.settings.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <span>System Settings</span>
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
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        </div>
                        <span>Monitoring Console</span>
                    </a>

                    <a href="{{ route('staff.employees.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.employees.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.employees.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        </div>
                        <span>View Employees</span>
                    </a>

                    <a href="{{ route('staff.attendance.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.attendance.index') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.attendance.index') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </div>
                        <span>All Attendance</span>
                    </a>

                    <a href="{{ route('staff.attendance.dayShift') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.attendance.dayShift') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.attendance.dayShift') ? 'bg-white/20 text-white' : 'bg-amber-50 text-amber-600' }}">
                            <span class="text-sm">🌞</span>
                        </div>
                        <span>Day Shift Logs</span>
                    </a>

                    <a href="{{ route('staff.attendance.nightShift') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.attendance.nightShift') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.attendance.nightShift') ? 'bg-white/20 text-white' : 'bg-indigo-50 text-indigo-600' }}">
                            <span class="text-sm">🌙</span>
                        </div>
                        <span>Night Shift Logs</span>
                    </a>

                    <a href="{{ route('staff.leave.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.leave.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.leave.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <span>Leave Records</span>
                    </a>

                    <a href="{{ route('staff.overtime.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.overtime.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.overtime.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <span>Overtime Ledger</span>
                    </a>

                    <a href="{{ route('staff.extra-work.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.extra-work.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.extra-work.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </div>
                        <span>Remote & Extra Work</span>
                    </a>

                    <a href="{{ route('staff.reports.monthly') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.reports.monthly*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.reports.monthly*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        </div>
                        <span>Monthly Summary</span>
                    </a>

                    <a href="{{ route('staff.reports.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('staff.reports.index') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('staff.reports.index') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <span>Exportable Reports</span>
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
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        </div>
                        <span>My Dashboard</span>
                    </a>

                    <a href="{{ route('employee.attendance.monthlySummary') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('employee.attendance.monthlySummary*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('employee.attendance.monthlySummary*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        </div>
                        <span>My Monthly Summary</span>
                    </a>

                    <a href="{{ route('employee.attendance.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('employee.attendance.index') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('employee.attendance.index') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        </div>
                        <span>My Attendance History</span>
                    </a>

                    <a href="{{ route('employee.leave.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('employee.leave.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('employee.leave.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <span>My Leaves & Quotas</span>
                    </a>

                    <a href="{{ route('employee.extra-work.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('employee.extra-work.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('employee.extra-work.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </div>
                        <span>Remote & Extra Work</span>
                    </a>

                    <a href="{{ route('employee.profile.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('employee.profile.*') ? 'bg-[#E4262A] text-white shadow-md shadow-red-500/25 font-bold' : 'text-slate-600 hover:bg-red-50/70 hover:text-[#E4262A] hover:translate-x-1' }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ request()->routeIs('employee.profile.*') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                        <span>My Profile</span>
                    </a>
                </div>
            @endif
        </div>

        <!-- User Profile Footer Widget in Sidebar -->
        <div class="p-4 border-t border-slate-200 bg-slate-50/80">
            <div class="flex items-center gap-3">
                <div class="relative shrink-0">
                    <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-10 h-10 rounded-xl object-cover ring-2 ring-slate-200 shadow-xs">
                    <span class="w-2.5 h-2.5 rounded-full absolute -bottom-0.5 -right-0.5 bg-emerald-500 ring-2 ring-white"></span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-bold text-slate-900 truncate">{{ auth()->user()->name }}</p>
                    <p class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email }}</p>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" title="Sign Out" class="p-2 text-slate-400 hover:text-[#E4262A] hover:bg-red-50 rounded-xl transition-all">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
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
            <div class="w-full flex items-center justify-between">
                
                <!-- Left Title & Mobile Menu -->
                <div class="flex items-center gap-3 sm:gap-5">
                    <button @click="sidebarOpen = true" class="lg:hidden p-2.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-2xl transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <a href="{{ auth()->check() ? route(auth()->user()->role . '.dashboard') : '#' }}" class="lg:hidden flex items-center">
                        <img src="{{ asset('images/inscript-logo-official.png') }}" alt="INSCRIPT" class="h-7 w-auto object-contain">
                    </a>
                    <div class="flex items-center gap-3">
                        <span class="w-1.5 h-10 rounded-full bg-[#E4262A] shadow-xs shrink-0 hidden sm:inline-block"></span>
                        <div>
                            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight leading-tight flex items-center gap-2 font-display">
                                <span>{{ $header ?? 'Dashboard' }}</span>
                            </h1>
                            <p class="text-xs sm:text-sm text-slate-500 hidden sm:flex items-center gap-2 mt-0.5">
                                <span class="font-medium text-slate-600">INSCRIPT (PVT) LTD &bull; Attendance Command</span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="font-mono text-slate-500 font-semibold">{{ \Carbon\Carbon::now()->format('l, M d, Y') }}</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Topbar Right Actions -->
                <div class="flex items-center gap-3 sm:gap-4">
                    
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
                        <button @click="open = !open" class="relative p-3 text-slate-500 hover:text-slate-900 hover:bg-slate-100 rounded-2xl transition-all duration-150">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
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
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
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
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2 text-xl">
                                            🔔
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
                        <button @click="open = !open" class="flex items-center gap-2.5 p-1.5 rounded-2xl hover:bg-slate-100 transition-all duration-150 border border-transparent hover:border-slate-200">
                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-9 h-9 rounded-xl object-cover ring-2 ring-red-100 shadow-xs">
                            <div class="hidden lg:block text-left">
                                <span class="block text-xs font-extrabold text-slate-900 tracking-tight leading-tight">{{ auth()->user()->name }}</span>
                                <span class="block text-[10px] text-slate-500 capitalize">{{ auth()->user()->role }}</span>
                            </div>
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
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
                                @if(auth()->user()->isEmployee())
                                    <a href="{{ route('employee.profile.index') }}" class="flex items-center gap-2 px-4 py-2 text-xs text-slate-700 hover:bg-red-50 hover:text-[#E4262A] font-semibold transition-colors">
                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        <span>My Profile</span>
                                    </a>
                                @elseif(auth()->user()->isAdmin())
                                    <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-2 px-4 py-2 text-xs text-slate-700 hover:bg-red-50 hover:text-[#E4262A] font-semibold transition-colors">
                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span>System Settings</span>
                                    </a>
                                @endif
                            </div>
                            <div class="pt-1">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-2 text-xs text-[#E4262A] hover:bg-red-50 font-bold flex items-center gap-2 transition-colors">
                                        <svg class="w-4 h-4 text-[#E4262A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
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
                                    ✓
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
                                    !
                                </div>
                                <span class="font-semibold text-red-900">{{ session('error') }}</span>
                            </div>
                            <button onclick="this.parentElement.remove()" class="text-red-500 hover:text-red-800 text-lg font-bold p-1">&times;</button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-4 rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-800 shadow-xs">
                            <p class="font-bold flex items-center gap-2 mb-2 text-red-900">
                                <span class="w-5 h-5 rounded-lg bg-[#E4262A] text-white inline-flex items-center justify-center text-xs font-bold">!</span>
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
                    {{ $slot }}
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

    @stack('scripts')
</body>
</html>
