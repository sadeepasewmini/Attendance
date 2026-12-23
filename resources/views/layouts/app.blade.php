@php
    $isFinancePortal = request()->routeIs('admin.finance.*');
    $activeRole = auth()->check() ? auth()->user()->role : 'employee';
    if ($isFinancePortal) {
        $activeRole = 'super_admin';
    } elseif (auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isSuperAdmin())) {
        $activeRole = 'admin';
    }
    $isEmployeeUser = auth()->check() && auth()->user()->isEmployee();
    $isStaffUser = auth()->check() && auth()->user()->isStaff();
    $isAdminUser = auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isSuperAdmin()) && ! $isFinancePortal;
    $themeService = app(\App\Services\ThemeService::class);
    $initialThemePreference = auth()->check() ? $themeService->getUserPreference(auth()->user()) : 'system';
    $hasExplicitTheme = auth()->check() && $themeService->hasExplicitPreference(auth()->user());
    $brandCompanyName = $isFinancePortal
        ? \App\Models\Finance\FinanceSetting::get('tax_company_name', \App\Models\Setting::get('company_name', 'INSCRIPT (PVT) LTD'))
        : \App\Models\Setting::get('company_name', 'INSCRIPT (PVT) LTD');
    $brandWebsiteUrl = \App\Models\Setting::get('company_website', 'https://inscript.lk') ?: 'https://inscript.lk';
    $brandWebsiteLabel = parse_url($brandWebsiteUrl, PHP_URL_HOST) ?: $brandWebsiteUrl;
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full" data-role="{{ $activeRole }}" data-theme-pref="{{ $initialThemePreference }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title')@elseif(isset($title)){{ $title }} | {{ $brandCompanyName }}@elseif(isset($header)){{ strip_tags($header) }} | {{ $brandCompanyName }}@else Attendance Management | {{ $brandCompanyName }} @endif</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/inscript-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/inscript-favicon.png') }}">

    <!-- Global Duration Formatting Helpers (Xh YYm) -->
    <script>
        window.formatMinutesHm = function (minutes, signed = false) {
            let totalMinutes = Math.round(Number(minutes || 0));
            let sign = '';
            if (totalMinutes < 0) {
                sign = '-';
                totalMinutes = Math.abs(totalMinutes);
            } else if (signed && totalMinutes > 0) {
                sign = '+';
            }
            const h = Math.floor(totalMinutes / 60);
            const m = totalMinutes % 60;
            return sign + h + 'h ' + String(m).padStart(2, '0') + 'm';
        };
        window.formatHoursHm = function (hours, signed = false) {
            return window.formatMinutesHm(Math.round(Number(hours || 0) * 60), signed);
        };
    </script>

    <!-- Pre-Render Theme Initialization (Prevents FOUC) -->
    <script>
        (function () {
            const isAuth = @json(auth()->check());
            const authUserId = @json(auth()->id());
            const STORAGE_KEY = isAuth && authUserId ? 'inscript_theme_preference_user_' + authUserId : 'inscript_theme_preference';
            const VALID = ['light', 'dark'];
            const hasExplicit = @json($hasExplicitTheme);
            const serverPref = @json($initialThemePreference);
            const saveUrl = @json(auth()->check() ? route('theme.update') : null);
            const mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

            let pref = 'light';
            let shouldSyncGuestToServer = false;

            if (isAuth) {
                if (hasExplicit && VALID.includes(serverPref)) {
                    pref = serverPref;
                    try { localStorage.setItem(STORAGE_KEY, pref); } catch (e) {}
                } else {
                    let localPref = null;
                    try { localPref = localStorage.getItem(STORAGE_KEY); } catch (e) {}
                    if (VALID.includes(localPref)) {
                        pref = localPref;
                        shouldSyncGuestToServer = true;
                    } else {
                        pref = VALID.includes(serverPref) ? serverPref : ((mq && mq.matches) ? 'dark' : 'light');
                    }
                }
            } else {
                let localPref = null;
                try { localPref = localStorage.getItem(STORAGE_KEY); } catch (e) {}
                pref = VALID.includes(localPref) ? localPref : ((mq && mq.matches) ? 'dark' : 'light');
            }

            function applyTheme(mode) {
                const resolved = mode === 'dark' ? 'dark' : 'light';
                const root = document.documentElement;
                root.dataset.themePref = resolved;
                root.dataset.theme = resolved;
                root.style.colorScheme = resolved;
                root.classList.toggle('dark', resolved === 'dark');
                window.dispatchEvent(new CustomEvent('inscript:theme-changed', {
                    detail: { preference: resolved, resolved: resolved }
                }));
            }

            applyTheme(pref);

            function persistToServer(mode) {
                if (!isAuth || !saveUrl) return;
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                fetch(saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ theme: mode })
                }).catch(function () {});
            }

            if (shouldSyncGuestToServer) {
                document.addEventListener('DOMContentLoaded', function () {
                    persistToServer(pref);
                });
            }

            let transitionTimer = null;

            window.InscriptTheme = {
                getPreference: function () {
                    return document.documentElement.dataset.themePref || pref;
                },
                getResolved: function () {
                    return document.documentElement.dataset.theme || (this.getPreference() === 'dark' ? 'dark' : 'light');
                },
                setPreference: function (mode) {
                    const next = mode === 'dark' ? 'dark' : 'light';
                    const root = document.documentElement;
                    pref = next;
                    try { localStorage.setItem(STORAGE_KEY, next); } catch (e) {}
                    root.classList.add('theme-transitioning');
                    clearTimeout(transitionTimer);
                    transitionTimer = setTimeout(function () {
                        root.classList.remove('theme-transitioning');
                    }, 220);
                    applyTheme(next);
                    persistToServer(next);
                }
            };
        })();
    </script>

    <!-- Role Design Tokens & Chip Styles -->
    @include('layouts.partials.theme-tokens')

    <!-- Preconnect critical origins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if($isFinancePortal)
        <link id="inscript-gfont-ibm-plex" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet" media="print">
        <script>
            (function () {
                var l = document.getElementById('inscript-gfont-ibm-plex');
                if (!l) return;
                if (l.sheet) { l.media = 'all'; return; }
                l.addEventListener('load', function () { l.media = 'all'; });
            })();
        </script>
        <noscript><link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet"></noscript>
    @endif
    <link id="inscript-gfont-inter" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet" media="print">
    <script>
        (function () {
            var l = document.getElementById('inscript-gfont-inter');
            if (!l) return;
            if (l.sheet) { l.media = 'all'; return; }
            l.addEventListener('load', function () { l.media = 'all'; });
        })();
    </script>
    <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"></noscript>

    <!-- Precompiled Tailwind CSS (Vite) -->
    @vite(['resources/css/app.css'])

    <!-- Lucide Icons (deferred to avoid render-blocking) -->
    <script defer src="{{ asset('js/lucide.min.js') }}"></script>

    <!-- Alpine.js & Collapse Plugin (self-hosted for zero external CDN latency) -->
    <script defer src="{{ asset('js/alpine-collapse.min.js') }}"></script>
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>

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

        /* Custom Scrollbar for sleek Inscript clean theme (light & dark) */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.45);
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: var(--accent, #E4262A);
        }
        html.dark ::-webkit-scrollbar-thumb,
        [data-theme="dark"] ::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.28);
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
            body, .h-full, .h-dvh, .min-h-screen {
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
            overflow-x: clip;
            max-width: 100vw;
        }
        body {
            height: 100vh;
            height: 100dvh;
        }
        @media (min-width: 1024px) {
            .desktop-sidebar {
                height: 100%;
            }
        }
        /* Global touchpad, trackpad, touch & pointer interaction normalization */
        a, button, summary, [role="button"], input[type="button"], input[type="submit"], input[type="reset"], select, label[for] {
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }
        button svg, a svg, button i[data-lucide], a i[data-lucide], [role="button"] svg, [role="button"] i[data-lucide] {
            pointer-events: none;
        }
        @media (hover: none), (pointer: coarse) {
            button:hover, a:hover, [role="button"]:hover {
                transform: none !important;
            }
        }
    </style>
</head>
<body class="{{ $isFinancePortal ? 'finance-portal ' : '' }}h-dvh antialiased text-[var(--ink,#1F2A33)] bg-[var(--bg,#FBF8F5)] flex selection:bg-[var(--accent,#C71D21)] selection:text-white overflow-x-hidden max-w-full" 
      x-data="{ 
          mobileNavOpen: false,
          sidebarOpen: false, 
          sidebarCollapsed: window.innerWidth >= 1024 && localStorage.getItem('sidebar_collapsed') === 'true',
          toggleSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              if (window.innerWidth >= 1024) {
                  localStorage.setItem('sidebar_collapsed', this.sidebarCollapsed);
              }
          },
          openDrawer() {
              this.sidebarOpen = true;
              this.$nextTick(() => {
                  const closeBtn = this.$refs.sidebarDrawer?.querySelector('button, a');
                  if (closeBtn) closeBtn.focus();
              });
          },
          closeDrawer() {
              this.sidebarOpen = false;
              this.$nextTick(() => this.$refs.mobileMenuBtn?.focus());
          },
          trapDrawerFocus(e) {
              if (!this.sidebarOpen || window.innerWidth >= 1024 || !this.$refs.sidebarDrawer) return;
              const focusables = Array.from(this.$refs.sidebarDrawer.querySelectorAll('a[href], button:not([disabled]), input, select, [tabindex]:not([tabindex=-1])'))
                  .filter(el => el.offsetParent !== null);
              if (!focusables.length) return;
              const first = focusables[0];
              const last = focusables[focusables.length - 1];
              if (e.shiftKey && document.activeElement === first) {
                  e.preventDefault();
                  last.focus();
              } else if (!e.shiftKey && document.activeElement === last) {
                  e.preventDefault();
                  first.focus();
              }
          },
          userDropdown: false, 
          notifDropdown: false 
      }"
      @keydown.escape.window="if (sidebarOpen) closeDrawer()"
      x-effect="if (window.innerWidth < 1024) { document.body.classList.toggle('overflow-hidden', sidebarOpen); }">

    <!-- Mobile Sidebar Backdrop -->
    <div x-show="sidebarOpen" 
         x-cloak
         @click="closeDrawer()" 
         x-transition:enter="transition-opacity ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="mobile-sidebar-backdrop fixed inset-0 z-[65] bg-slate-900/50 backdrop-blur-sm lg:hidden">
    </div>

    <!-- SIDEBAR (Modern Collapsible Floating Card Style Matching User Screenshot) -->
    <aside x-ref="sidebarDrawer"
           @keydown.tab="trapDrawerFocus($event)"
           :aria-modal="(sidebarOpen && window.innerWidth < 1024) ? 'true' : null"
           :class="[
        sidebarOpen ? 'translate-x-0' : '-translate-x-full',
        sidebarCollapsed ? 'w-72 max-w-[85vw] lg:w-20' : '{{ $isFinancePortal ? 'w-[240px] max-w-[85vw] lg:w-[240px]' : ($isStaffUser ? 'w-[230px] max-w-[85vw] lg:w-[230px]' : ($isAdminUser ? 'w-[250px] max-w-[85vw] lg:w-[250px]' : 'w-72 max-w-[85vw]')) }}'
    ]" class="desktop-sidebar fixed inset-y-0 left-0 z-[70] lg:z-[45] {{ $isFinancePortal ? 'bg-[#091219] text-[#E8EEF1] border-r border-[#24404D]' : ($isAdminUser ? 'bg-[#032E42] text-white border-r border-[#032E42]' : ($isEmployeeUser ? 'bg-[#032E42] text-white border-r border-[#032E42]' : 'bg-white text-slate-700 border-r border-slate-200/90')) }} transition-all duration-300 ease-in-out lg:translate-x-0 lg:relative flex flex-col shadow-sm shrink-0 overflow-hidden lg:overflow-visible">

        <!-- Protruding Toggle Button on Right Edge (Desktop Only) -->
        <button @click.stop="toggleSidebar()" 
                type="button"
                class="hidden lg:flex absolute -right-3.5 top-[3.25rem] w-7 h-7 {{ $isFinancePortal ? 'bg-[#091219] hover:bg-[#14262F] border border-[#24404D] text-[#F2B84B] shadow-md shadow-black/50' : ($isAdminUser ? 'bg-[#032E42] hover:bg-[#043850] border border-white/20 text-[#D3E1E8] shadow-md shadow-black/30' : ($isEmployeeUser ? 'bg-[#032E42] hover:bg-[#043850] border border-white/20 text-[#D3E1E8] shadow-md shadow-black/30' : 'bg-white hover:bg-slate-50 border border-slate-200/90 text-slate-600 shadow-slate-300/40')) }} rounded-full shadow-md items-center justify-center hover:scale-110 active:scale-95 transition-all z-[60] cursor-pointer"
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
            <!-- Expanded Logo (Transparent background, adaptive Day & Night wordmark with preserved IN mark) -->
            <a href="{{ auth()->check() ? auth()->user()->dashboardRoute() : '#' }}" class="flex items-center group" x-show="!sidebarCollapsed">
                <div class="flex flex-col">
                    <x-inscript-logo class="h-6 sm:h-7 w-auto group-hover:scale-102 transition-transform {{ ($isFinancePortal || $isAdminUser || $isEmployeeUser) ? 'text-white' : 'text-[#010101] dark:text-white' }}" />
                    @if($isFinancePortal)
                        <span class="text-[10px] font-bold text-[#F2B84B] uppercase tracking-wider mt-1">Finance portal, Super Admin</span>
                    @endif
                </div>
            </a>

            <!-- Collapsed Logo Mark -->
            <div class="relative group" x-show="sidebarCollapsed" x-cloak>
                <a href="{{ auth()->check() ? auth()->user()->dashboardRoute() : '#' }}"
                   class="flex items-center justify-center p-1 rounded-xl transition-all">
                    <x-inscript-mark class="h-7 w-auto max-w-[42px] group-hover:scale-110 transition-transform" />
                </a>
                <div class="absolute left-full top-1/2 -translate-y-1/2 pl-2.5 hidden group-hover:flex items-center z-50 pointer-events-none">
                    <div class="relative bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xl whitespace-nowrap flex items-center gap-1.5">
                        <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
                        <span>{{ $brandCompanyName }}</span>
                    </div>
                </div>
            </div>

            <button type="button" @click="closeDrawer()" class="lg:hidden min-w-[44px] min-h-[44px] flex items-center justify-center {{ $isFinancePortal ? 'text-[#9DB1BB] hover:text-white hover:bg-[#14262F]' : ($isAdminUser || $isEmployeeUser ? 'text-white/70 hover:text-white hover:bg-white/10' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-100') }} p-1.5 rounded-xl transition-colors" title="Close Sidebar" aria-label="Close Sidebar" x-show="!sidebarCollapsed">
                <x-icon name="x" class="w-5 h-5" />
            </button>
        </div>

        <!-- User Profile Card (Exactly Matching User Screenshot) -->
        <div class="flex items-center gap-3 transition-all shrink-0 relative group"
             :class="sidebarCollapsed ? 'p-1.5 mx-auto bg-transparent border-0 justify-center' : '{{ $isFinancePortal ? 'px-3.5 py-3 mx-3 my-1 rounded-2xl bg-[#14262F] border border-[#24404D]' : ($isAdminUser || $isEmployeeUser ? 'px-3.5 py-3 mx-3 my-1 rounded-2xl bg-white/10 border border-white/10' : 'px-3.5 py-3 mx-3 my-1 rounded-2xl bg-slate-50/80 border border-slate-100/90') }}'">
            <div class="relative shrink-0 mx-auto lg:mx-0">
                <!-- Circular Avatar with Soft Halo Ring -->
                <div class="p-0.5 rounded-full {{ $isFinancePortal ? 'bg-[#F2B84B]/20 ring-2 ring-[#F2B84B]/40' : ($isAdminUser || $isEmployeeUser ? 'bg-white/20 ring-2 ring-white/30' : 'bg-rose-100 ring-2 ring-rose-200/80') }} shadow-2xs">
                    <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-9 h-9 rounded-full object-cover">
                </div>
                <span class="w-2.5 h-2.5 rounded-full absolute bottom-0 right-0 bg-emerald-500 shadow-xs"></span>
            </div>
            
            <div class="min-w-0 flex-1" x-show="!sidebarCollapsed" x-transition>
                <p class="text-xs font-black {{ $isFinancePortal ? 'text-[#E8EEF1]' : ($isAdminUser || $isEmployeeUser ? 'text-white' : 'text-slate-900') }} truncate tracking-tight">
                    {{ auth()->user()->name }}
                </p>
                @if($isFinancePortal)
                    <span class="text-[10px] text-[#F2B84B] font-semibold block truncate">Super Admin &bull; Finance</span>
                @elseif($isAdminUser)
                    <span class="text-[10px] text-[#D3E1E8]/80 block truncate">System Admin</span>
                @elseif($isStaffUser)
                    <span class="text-[10px] text-[#0F766E] font-semibold block truncate">Staff Monitor</span>
                @else
                    <span class="text-[10px] text-[#C8BEB8] font-semibold block truncate">Employee</span>
                @endif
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
            @if($isFinancePortal)
                @include('layouts.partials.nav-finance')
            @elseif(auth()->user()->isSuperAdmin())
                @include('layouts.partials.nav-superadmin')
            @elseif(auth()->user()->isAdmin())
                @include('layouts.partials.nav-admin')
            @elseif(auth()->user()->isStaff())
                @include('layouts.partials.nav-staff')
            @else
                @include('layouts.partials.nav-employee')
            @endif
        </div>

        <!-- Sidebar Bottom Settings & Sign Out -->
        <div class="p-3 border-t space-y-1 shrink-0 {{ $isFinancePortal ? 'border-[#24404D] bg-[#091219]' : ($isAdminUser ? 'border-white/10 bg-[#032E42]' : ($isEmployeeUser ? 'border-white/10 bg-[#032E42]' : 'border-slate-100 bg-slate-50/50')) }}">
            <!-- Settings / Account Link -->
            <div class="relative group">
                <a href="{{ route('profile.edit') }}" 
                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isFinancePortal ? 'text-[#9DB1BB] hover:text-white hover:bg-white/10' : ($isAdminUser ? 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' : ($isEmployeeUser ? 'text-[#D3E1E8]/80 hover:text-white hover:bg-white/10' : 'text-slate-500 hover:bg-slate-100/80 hover:text-slate-900')) }}"
                   :class="sidebarCollapsed ? 'justify-center px-0 h-10 w-10 mx-auto' : ''"
                   title="Account & Profile">
                    <x-icon name="user-round" class="w-4 h-4 shrink-0 {{ $isFinancePortal || $isAdminUser || $isEmployeeUser ? 'text-[#D3E1E8]/70 group-hover:text-white' : 'text-slate-400 group-hover:text-slate-700' }}" />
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
                            class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold {{ $isFinancePortal || $isAdminUser || $isEmployeeUser ? 'text-rose-400 hover:bg-white/10 hover:text-rose-300' : 'text-rose-600 hover:bg-rose-50 hover:text-rose-700' }} transition-all duration-150 cursor-pointer"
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

            <!-- Company branding line (Expanded only) -->
            <div x-show="!sidebarCollapsed" class="pt-2 px-3 {{ $isFinancePortal ? 'border-t border-[#24404D] text-[#9DB1BB]' : ($isAdminUser ? 'border-t border-white/10 text-[#D3E1E8]/60' : ($isEmployeeUser ? 'border-t border-white/10 text-[#D3E1E8]/60' : 'border-t border-slate-200/60 text-slate-400')) }} flex items-center justify-between text-[10px]">
                <span class="font-bold truncate {{ $isFinancePortal ? 'text-[#E8EEF1]' : ($isAdminUser || $isEmployeeUser ? 'text-white' : 'text-slate-600') }}">{{ $brandCompanyName }}</span>
                <a href="{{ $brandWebsiteUrl }}" target="_blank" rel="noopener noreferrer" class="{{ $isFinancePortal ? 'hover:text-[#F2B84B]' : ($isAdminUser || $isEmployeeUser ? 'hover:text-white' : 'hover:text-[#E4262A]') }} transition-colors font-mono shrink-0">
                    {{ $brandWebsiteLabel }} &nearr;
                </a>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT WRAPPER -->
    <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden {{ $isFinancePortal ? 'bg-[#0D1B24]' : '' }}">
        
        <!-- MODERN TOPBAR -->
        <header class="h-16 sm:h-[68px] lg:h-[74px] shrink-0 {{ $isFinancePortal ? 'bg-[#091219] border-b border-[#24404D] text-[#E8EEF1]' : 'bg-white border-b border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)]' }} sticky top-0 z-40 px-3.5 sm:px-5 lg:px-8 flex items-center transition-all duration-200 w-full max-w-full">
            <div class="w-full flex items-center justify-between gap-2 sm:gap-3 md:gap-4">
                
                <!-- Left Title & Mobile Menu -->
                <div class="flex items-center gap-1.5 sm:gap-2.5 md:gap-3 min-w-0 flex-1">
                    <button x-ref="mobileMenuBtn" type="button" @click="openDrawer()" :aria-expanded="sidebarOpen.toString()" class="mobile-menu-toggle lg:hidden min-w-[44px] min-h-[44px] flex items-center justify-center p-1.5 sm:p-2 {{ $isFinancePortal ? 'text-[#9DB1BB] hover:text-white hover:bg-[#14262F]' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-100' }} rounded-xl transition-colors shrink-0" title="Open Navigation Menu" aria-label="Open Navigation Menu">
                        <x-icon name="menu" class="w-5 h-5 sm:w-6 sm:h-6" />
                    </button>
                    <a href="{{ auth()->check() ? auth()->user()->dashboardRoute() : '#' }}" class="lg:hidden flex items-center shrink-0">
                        <x-inscript-mark class="h-6 sm:h-6.5 w-auto block sm:hidden" />
                        <x-inscript-logo class="h-5.5 sm:h-6 md:h-6.5 lg:h-7 w-auto hidden sm:block {{ $isFinancePortal ? 'text-white' : 'text-[#010101] dark:text-white' }}" />
                    </a>
                    <div class="flex items-center gap-1.5 sm:gap-2.5 md:gap-3 min-w-0">
                        <span class="w-1 h-5 md:h-6 lg:h-8 rounded-full {{ $isFinancePortal ? 'bg-[#F2B84B]' : ($isStaffUser ? 'bg-[#0F766E]' : 'bg-[#E4262A]') }} shadow-xs shrink-0 hidden sm:inline-block"></span>
                        <div class="min-w-0">
                            <h1 class="text-[13px] sm:text-base md:text-[18px] lg:text-[20px] xl:text-2xl font-black {{ $isFinancePortal ? 'text-[#E8EEF1]' : 'text-slate-900' }} tracking-tight leading-tight flex items-center gap-1.5 sm:gap-2 font-display">
                                <span class="truncate">@if(isset($header) && filled((string)$header)){!! $header !!}@elseif(isset($title) && filled((string)$title)){{ $title }}@elseif(View::hasSection('header'))@yield('header')@elseif(View::hasSection('title'))@yield('title')@else Dashboard @endif</span>
                                @if($isFinancePortal)
                                    <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#F2B84B]/15 text-[#F2B84B] border border-[#F2B84B]/30 shadow-2xs shrink-0 select-none">
                                        <x-icon name="shield-check" class="w-3.5 h-3.5 text-[#F2B84B] shrink-0" />
                                        <span>Super Admin Finance</span>
                                    </span>
                                @elseif($isStaffUser)
                                    <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#D9EFEC] text-[#0B5C55] border border-[#B2DDD8] shadow-2xs shrink-0 select-none">
                                        <x-icon name="eye" class="w-3.5 h-3.5 text-[#0F766E] shrink-0" />
                                        <span>Read-only view</span>
                                    </span>
                                @endif
                            </h1>
                            @if($isStaffUser)
                                <p class="text-xs text-[#50626B] font-medium mt-0.5 truncate hidden sm:block">You can view and export everything here. Admins make any changes.</p>
                            @else
                                <p class="text-xs sm:text-sm {{ $isFinancePortal ? 'text-[#9DB1BB]' : 'text-slate-500' }} hidden xl:flex items-center gap-2 mt-0.5 min-w-0">
                                    <span class="font-medium {{ $isFinancePortal ? 'text-[#E8EEF1]' : 'text-slate-600' }} truncate">{{ $brandCompanyName }} &bull; {{ $isFinancePortal ? 'Finance' : 'Attendance' }}</span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="font-mono {{ $isFinancePortal ? 'text-[#9DB1BB]' : 'text-slate-500' }} font-semibold shrink-0">{{ \Carbon\Carbon::now()->format('l, M d, Y') }}</span>
                                </p>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Topbar Right Actions -->
                <div class="flex items-center gap-1.5 sm:gap-2.5 md:gap-3 lg:gap-4 shrink-0">
                    
                    <!-- Live Clock Pill -->
                    <div class="hidden xl:flex items-center gap-2 px-3.5 py-1.5 rounded-2xl {{ $isFinancePortal ? 'bg-[#14262F] border border-[#24404D] text-[#E8EEF1]' : 'bg-slate-50 hover:bg-white border border-slate-200 text-slate-700' }} font-mono shadow-2xs transition-colors">
                        <span class="w-2 h-2 rounded-full bg-[#F2B84B]"></span>
                        <span id="topbarLiveClock" class="font-bold {{ $isFinancePortal ? 'text-[#F2B84B]' : 'text-slate-900' }}">{{ \Carbon\Carbon::now()->format('h:i A') }}</span>
                        <span class="text-[10px] {{ $isFinancePortal ? 'text-[#9DB1BB]' : 'text-slate-400' }} uppercase font-sans font-bold hidden 2xl:inline">SLST (UTC+5:30)</span>
                    </div>

                    @php
                        $unreadNotifs = \App\Models\SystemNotification::where(function($q) {
                            $q->where('user_id', auth()->id())->orWhereNull('user_id');
                        })->where('is_read', false)->get();
                    @endphp

                    <!-- Compact Theme Switcher (Tablet & Mobile <lg) -->
                    <div class="lg:hidden" x-data="{
                        pref: window.InscriptTheme ? window.InscriptTheme.getResolved() : 'light',
                        init() {
                            if (window.InscriptTheme) {
                                this.pref = window.InscriptTheme.getResolved();
                                window.addEventListener('inscript:theme-changed', (e) => { this.pref = e.detail.resolved; });
                            }
                        },
                        toggle() {
                            if (window.InscriptTheme) {
                                window.InscriptTheme.setPreference(this.pref === 'dark' ? 'light' : 'dark');
                            }
                        }
                    }">
                        <button type="button" @click="toggle()" class="min-w-[44px] min-h-[44px] flex items-center justify-center rounded-2xl {{ $isFinancePortal ? 'text-[#9DB1BB] hover:text-[#F2B84B] hover:bg-[#14262F]' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }} transition-colors cursor-pointer" :title="pref === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode'" aria-label="Toggle Theme">
                            <svg x-show="pref === 'dark'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
                            <svg x-show="pref !== 'dark'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                        </button>
                    </div>

                    <!-- Notifications Dropdown -->
                    @php
                        $initialNotifsPayload = $unreadNotifs->map(fn ($n) => [
                            'id' => $n->id,
                            'title' => $n->title,
                            'message' => $n->message,
                            'created_at_human' => $n->created_at?->diffForHumans() ?? 'Just now',
                            'read_url' => route('notifications.read', $n),
                        ])->values();
                    @endphp
                    <div class="relative"
                         x-data="{
                            open: false,
                            count: {{ $unreadNotifs->count() }},
                            items: @js($initialNotifsPayload),
                            csrf: @js(csrf_token()),
                            syncUrl: @js(route('notifications.summary')),
                            async refresh() {
                                try {
                                    const res = await fetch(this.syncUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                                    if (!res.ok) return;
                                    const payload = await res.json();
                                    this.count = Number(payload.count ?? 0);
                                    this.items = Array.isArray(payload.notifications) ? payload.notifications : [];
                                } catch (_) {}
                            },
                            init() {
                                window.addEventListener('focus', () => this.refresh());
                                window.addEventListener('inscript:notifications-refresh', () => this.refresh());
                                setInterval(() => { if (!document.hidden) this.refresh(); }, 30000);
                            }
                         }"
                         @click.outside="open = false"
                         @keydown.escape.window="open = false">
                        <button @click="open = !open; if (open) refresh();" type="button" class="relative max-lg:min-w-[44px] max-lg:min-h-[44px] flex items-center justify-center p-2 sm:p-3 {{ $isFinancePortal ? 'text-[#9DB1BB] hover:text-[#F2B84B] hover:bg-[#14262F]' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }} rounded-2xl transition-all duration-150 cursor-pointer select-none" title="Notifications" aria-label="Notifications" :aria-expanded="open.toString()">
                            <x-icon name="bell" class="w-5 h-5 pointer-events-none" />
                            <template x-if="count > 0">
                                <span x-text="count" class="absolute top-1.5 right-1.5 sm:top-2 sm:right-2 w-4 h-4 {{ $isFinancePortal ? 'bg-[#F2B84B] text-[#1A1200]' : 'bg-[#E4262A] text-white' }} text-[10px] font-black rounded-full flex items-center justify-center animate-pulse pointer-events-none"></span>
                            </template>
                        </button>

                        <div x-show="open" 
                             x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 top-full mt-2 w-[calc(100vw-2rem)] max-w-sm sm:w-96 {{ $isFinancePortal ? 'bg-[#14262F] text-[#E8EEF1] border-[#24404D] divide-[#24404D]' : 'bg-white text-slate-800 border-slate-200 divide-slate-100' }} rounded-3xl shadow-2xl border z-[100] overflow-hidden divide-y">
                            <div class="p-4 {{ $isFinancePortal ? 'bg-[#091219] border-b border-[#24404D]' : 'bg-slate-50 border-b border-slate-100' }} flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-black {{ $isFinancePortal ? 'text-[#E8EEF1]' : 'text-slate-900' }} tracking-tight">Notifications</h3>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isFinancePortal ? 'bg-[#F2B84B]/20 text-[#F2B84B] border border-[#F2B84B]/30' : 'bg-red-50 text-[#E4262A] border border-red-200' }}"><span x-text="count"></span> new</span>
                                </div>
                                <template x-if="count > 0">
                                    <form action="{{ route('notifications.readAll') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-xs {{ $isFinancePortal ? 'text-[#F2B84B]' : 'text-[#E4262A]' }} hover:underline font-bold">Mark all read</button>
                                    </form>
                                </template>
                            </div>
                            <div class="max-h-80 overflow-y-auto divide-y {{ $isFinancePortal ? 'divide-[#24404D]' : 'divide-slate-100' }}">
                                <template x-for="notif in items" :key="notif.id">
                                    <div class="p-4 {{ $isFinancePortal ? 'hover:bg-[#091219]/60' : 'hover:bg-slate-50' }} transition-colors flex items-start gap-3 group">
                                        <div class="w-8 h-8 rounded-xl {{ $isFinancePortal ? 'bg-[#F2B84B]/15 text-[#F2B84B] border border-[#F2B84B]/30' : 'bg-red-50 text-[#E4262A] border border-red-200' }} flex items-center justify-center shrink-0 mt-0.5 group-hover:scale-105 transition-transform">
                                            <x-icon name="bell" class="w-4 h-4" />
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-bold {{ $isFinancePortal ? 'text-[#E8EEF1]' : 'text-slate-900' }}" x-text="notif.title"></p>
                                            <p class="text-xs {{ $isFinancePortal ? 'text-[#9DB1BB]' : 'text-slate-600' }} mt-0.5 leading-relaxed" x-text="notif.message"></p>
                                            <div class="mt-2 flex items-center justify-between">
                                                <span class="text-[10px] {{ $isFinancePortal ? 'text-[#9DB1BB]' : 'text-slate-400' }} font-mono" x-text="notif.created_at_human"></span>
                                                <form :action="notif.read_url" method="POST">
                                                    <input type="hidden" name="_token" :value="csrf">
                                                    <button type="submit" class="text-[11px] {{ $isFinancePortal ? 'text-[#F2B84B]' : 'text-[#E4262A]' }} hover:underline font-semibold">Mark read</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="items.length === 0">
                                    <div class="p-8 text-center text-slate-400 text-xs">
                                        <div class="w-12 h-12 rounded-2xl {{ $isFinancePortal ? 'bg-[#091219] text-[#9DB1BB]' : 'bg-slate-100 text-slate-400' }} flex items-center justify-center mx-auto mb-2">
                                            <x-icon name="bell-off" class="w-6 h-6 {{ $isFinancePortal ? 'text-[#9DB1BB]' : 'text-slate-400' }}" />
                                        </div>
                                        <p class="font-bold {{ $isFinancePortal ? 'text-[#E8EEF1]' : 'text-slate-700' }}">No new notifications</p>
                                        <p class="{{ $isFinancePortal ? 'text-[#9DB1BB]' : 'text-slate-400' }} text-[11px] mt-0.5">You're all caught up with attendance and shift alerts!</p>
                                    </div>
                                </template>
                            </div>
                            <div class="p-3 {{ $isFinancePortal ? 'bg-[#091219] border-t border-[#24404D]' : 'bg-slate-50 border-t border-slate-100' }} text-center">
                                <a href="{{ route('notifications.index') }}" class="text-xs font-bold {{ $isFinancePortal ? 'text-[#F2B84B]' : 'text-[#E4262A]' }} hover:underline flex items-center justify-center gap-1">
                                    <span>View notification center</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- User Profile Dropdown Menu -->
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                        <button @click="open = !open" type="button" class="max-lg:min-w-[44px] max-lg:min-h-[44px] flex items-center justify-center gap-1 sm:gap-2.5 p-1 sm:p-1.5 rounded-2xl {{ $isFinancePortal ? 'hover:bg-[#14262F] border border-transparent hover:border-[#24404D]' : 'hover:bg-slate-100 border border-transparent hover:border-slate-200' }} transition-all duration-150 cursor-pointer select-none" title="User Menu" aria-label="User Menu" :aria-expanded="open.toString()">
                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl object-cover ring-2 {{ $isFinancePortal ? 'ring-[#F2B84B]/40' : 'ring-red-100' }} shadow-xs pointer-events-none">
                            <div class="hidden lg:block text-left pointer-events-none">
                                <span class="block text-xs font-extrabold {{ $isFinancePortal ? 'text-[#E8EEF1]' : 'text-slate-900' }} tracking-tight leading-tight">{{ auth()->user()->name }}</span>
                                <span class="block text-[10px] {{ $isFinancePortal ? 'text-[#F2B84B]' : 'text-slate-500' }} font-semibold">{{ $isFinancePortal ? 'Super Admin (Finance)' : auth()->user()->role_label }}</span>
                            </div>
                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 {{ $isFinancePortal ? 'text-[#9DB1BB]' : 'text-slate-400' }} transition-transform duration-200 shrink-0 pointer-events-none" 
                                 :class="open ? 'rotate-180 {{ $isFinancePortal ? 'text-[#F2B84B]' : 'text-slate-700' }}' : ''" 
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
                             class="absolute right-0 top-full mt-2 w-56 max-w-[calc(100vw-1.5rem)] {{ $isFinancePortal ? 'bg-[#14262F] text-[#E8EEF1] border-[#24404D] divide-[#24404D]' : 'bg-white text-slate-700 border-slate-200 divide-slate-100' }} rounded-2xl shadow-2xl border py-2 z-[100] divide-y">
                            <div class="px-4 py-2.5">
                                <p class="text-xs font-black {{ $isFinancePortal ? 'text-[#E8EEF1]' : 'text-slate-900' }}">{{ auth()->user()->name }}</p>
                                <p class="text-[11px] {{ $isFinancePortal ? 'text-[#9DB1BB]' : 'text-slate-500' }} font-mono truncate">{{ auth()->user()->email }}</p>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs {{ $isFinancePortal ? 'text-[#E8EEF1] hover:bg-[#091219] hover:text-[#F2B84B]' : 'text-slate-700 hover:bg-red-50 hover:text-[#E4262A]' }} font-semibold transition-colors">
                                    <x-icon name="user-round" class="w-4 h-4 {{ $isFinancePortal ? 'text-[#9DB1BB]' : 'text-slate-400' }}" />
                                    <span>My Profile & Settings</span>
                                </a>
                                @if(auth()->user()->isAdmin())
                                    <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs {{ $isFinancePortal ? 'text-[#E8EEF1] hover:bg-[#091219] hover:text-[#F2B84B]' : 'text-slate-700 hover:bg-red-50 hover:text-[#E4262A]' }} font-semibold transition-colors">
                                        <x-icon name="settings" class="w-4 h-4 {{ $isFinancePortal ? 'text-[#9DB1BB]' : 'text-slate-400' }}" />
                                        <span>System Settings</span>
                                    </a>
                                @endif
                            </div>
                            <div class="pt-1">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-2 text-xs {{ $isFinancePortal ? 'text-red-400 hover:bg-[#091219]' : 'text-[#E4262A] hover:bg-red-50' }} font-bold flex items-center gap-2.5 transition-colors cursor-pointer">
                                        <x-icon name="log-out" class="w-4 h-4 {{ $isFinancePortal ? 'text-red-400' : 'text-[#E4262A]' }}" />
                                        <span>Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </header>

        <!-- HORIZONTALLY SCROLLABLE TOP NAV FOR MOBILE (<900px, <820px for employee) -->
        @include('layouts.partials.mobile-top-nav')

        <!-- SCROLLABLE PAGE CONTENT AREA -->
        <div id="app-main-scroll" class="flex-1 min-w-0 overflow-y-auto overflow-x-hidden {{ $isFinancePortal ? 'bg-[#0D1B24] text-[#E8EEF1]' : 'bg-[#F8FAFC]' }}">
            <!-- FLASH NOTIFICATIONS -->
            @if(session('success') || session('error') || $errors->any())
                <div class="px-3.5 sm:px-6 lg:px-8 pt-3 sm:pt-4">
                    <div class="w-full space-y-2.5">
                        @if(session('success'))
                            <div x-data="{ show: true }"
                                 x-init="setTimeout(() => show = false, 5000)"
                                 x-show="show"
                                 x-transition.opacity.duration.300ms
                                 role="status"
                                 class="rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200 flex items-center justify-between gap-3 shadow-xs">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                                        <x-icon name="check" class="w-4 h-4 text-white" />
                                    </div>
                                    <span class="font-semibold text-emerald-900 dark:text-emerald-100 truncate">{{ session('success') }}</span>
                                </div>
                                <button type="button" @click="show = false" aria-label="Dismiss notification" class="text-emerald-500 hover:text-emerald-800 dark:hover:text-emerald-200 text-lg font-bold p-1 shrink-0">&times;</button>
                            </div>
                        @endif

                        @if(session('error'))
                            <div x-data="{ show: true }"
                                 x-init="setTimeout(() => show = false, 5000)"
                                 x-show="show"
                                 x-transition.opacity.duration.300ms
                                 role="alert"
                                 class="rounded-2xl bg-red-50 dark:bg-red-500/15 border border-red-200 dark:border-red-500/30 px-4 py-3 text-sm text-red-800 dark:text-red-200 flex items-center justify-between gap-3 shadow-xs">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-7 h-7 rounded-lg bg-[#E4262A] text-white flex items-center justify-center shrink-0 shadow-xs">
                                        <x-icon name="alert-circle" class="w-4 h-4 text-white" />
                                    </div>
                                    <span class="font-semibold text-red-900 dark:text-red-100 truncate">{{ session('error') }}</span>
                                </div>
                                <button type="button" @click="show = false" aria-label="Dismiss error" class="text-red-500 hover:text-red-800 dark:hover:text-red-200 text-lg font-bold p-1 shrink-0">&times;</button>
                            </div>
                        @endif

                        @if($errors->any())
                            <div role="alert" class="rounded-2xl bg-red-50 dark:bg-red-500/15 border border-red-200 dark:border-red-500/30 px-4 py-3.5 text-sm text-red-800 dark:text-red-200 shadow-xs">
                                <p class="font-bold flex items-center gap-2 mb-1.5 text-red-900 dark:text-red-100">
                                    <span class="w-5 h-5 rounded-md bg-[#E4262A] text-white inline-flex items-center justify-center text-xs font-bold shrink-0">
                                        <x-icon name="alert-triangle" class="w-3.5 h-3.5 text-white" />
                                    </span>
                                    Please address the following errors:
                                </p>
                                <ul class="list-disc list-inside text-xs space-y-1 ml-6 text-red-700 dark:text-red-200">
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
            <main class="flex-1 min-w-0 max-w-full px-3.5 sm:px-6 lg:px-8 py-4 sm:py-6">
                <div class="w-full max-w-full min-w-0 space-y-5">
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
                if (document.querySelector('i[data-lucide]')) {
                    window.lucide.createIcons();
                }
            }
        }
        document.addEventListener('DOMContentLoaded', renderLucideIcons);
        document.addEventListener('alpine:initialized', renderLucideIcons);
        if (window.MutationObserver) {
            let lucideDebounce;
            const lucideObserver = new MutationObserver(function (mutations) {
                let hasPendingIcons = false;
                for (let i = 0; i < mutations.length; i++) {
                    const added = mutations[i].addedNodes;
                    for (let j = 0; j < added.length; j++) {
                        const node = added[j];
                        if (node.nodeType !== 1) {
                            continue;
                        }
                        if ((node.matches && node.matches('i[data-lucide]')) || (node.querySelector && node.querySelector('i[data-lucide]'))) {
                            hasPendingIcons = true;
                            break;
                        }
                    }
                    if (hasPendingIcons) {
                        break;
                    }
                }
                if (!hasPendingIcons) {
                    return;
                }
                clearTimeout(lucideDebounce);
                lucideDebounce = setTimeout(renderLucideIcons, 25);
            });
            document.addEventListener('DOMContentLoaded', function () {
                if (document.body) {
                    lucideObserver.observe(document.body, { childList: true, subtree: true });
                }
            });
        }

        // Safe backdrop click & Escape dismissal for vanilla [id$="Modal"] overlays
        (function () {
            let activeBackdrop = null;
            document.addEventListener('pointerdown', function (e) {
                const target = e.target;
                if (target && target.matches && target.matches('[id$="Modal"].fixed.inset-0') && !target.classList.contains('hidden')) {
                    activeBackdrop = target;
                } else {
                    activeBackdrop = null;
                }
            });
            document.addEventListener('click', function (e) {
                if (activeBackdrop && e.target === activeBackdrop && !activeBackdrop.hasAttribute('x-show')) {
                    activeBackdrop.classList.add('hidden');
                }
                activeBackdrop = null;
            });
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Escape') {
                    return;
                }
                const modals = document.querySelectorAll('[id$="Modal"].fixed.inset-0:not(.hidden)');
                for (let i = modals.length - 1; i >= 0; i--) {
                    if (!modals[i].hasAttribute('x-show')) {
                        modals[i].classList.add('hidden');
                        break;
                    }
                }
            });
        })();
    </script>

    <!-- Reusable Action Confirmation Modal & Toast System -->
    <x-confirmation-modal />
    <x-confirm-modal />

    <!-- Floating Right-Center Theme Switcher -->
    <x-theme-switcher />

    <script>
        (function () {
            function syncChartsWithTheme(resolved) {
                if (!window.Chart) return;
                const isDark = resolved === 'dark';
                const textColor = isDark ? '#A9C4D5' : '#64748B';
                const gridColor = isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(226, 232, 240, 0.9)';
                const tooltipBg = isDark ? '#142832' : '#FFFFFF';
                const tooltipInk = isDark ? '#FFFFFF' : '#172B3A';
                const tooltipBorder = isDark ? '#24414D' : '#E2E8F0';

                Chart.defaults.color = textColor;
                Chart.defaults.borderColor = gridColor;

                if (Chart.instances) {
                    Object.values(Chart.instances).forEach(function (chart) {
                        if (!chart || !chart.options) return;
                        if (chart.config && (chart.config.type === 'doughnut' || chart.config.type === 'pie')) {
                            (chart.data.datasets || []).forEach(function (ds) {
                                if (typeof ds.borderColor === 'string' && ['#ffffff', '#fff', '#142832'].includes(ds.borderColor.toLowerCase())) {
                                    ds.borderColor = isDark ? '#142832' : '#FFFFFF';
                                }
                            });
                        }
                        if (chart.options.plugins && chart.options.plugins.legend && chart.options.plugins.legend.labels) {
                            chart.options.plugins.legend.labels.color = textColor;
                        }
                        if (chart.options.plugins && chart.options.plugins.tooltip) {
                            chart.options.plugins.tooltip.backgroundColor = tooltipBg;
                            chart.options.plugins.tooltip.titleColor = tooltipInk;
                            chart.options.plugins.tooltip.bodyColor = textColor;
                            chart.options.plugins.tooltip.borderColor = tooltipBorder;
                            chart.options.plugins.tooltip.borderWidth = 1;
                        }
                        if (chart.options.scales) {
                            Object.values(chart.options.scales).forEach(function (scale) {
                                if (scale.ticks) scale.ticks.color = textColor;
                                if (scale.grid) scale.grid.color = gridColor;
                                if (scale.title) scale.title.color = textColor;
                                if (scale.pointLabels) scale.pointLabels.color = textColor;
                            });
                        }
                        chart.update();
                    });
                }
            }

            document.addEventListener('DOMContentLoaded', function () {
                if (window.InscriptTheme) {
                    syncChartsWithTheme(window.InscriptTheme.getResolved());
                }
            });
            window.addEventListener('inscript:theme-changed', function (e) {
                syncChartsWithTheme(e.detail.resolved);
            });
        })();

        // Preserve scroll position across same-page form updates & refreshes
        (function () {
            const STORAGE_KEY = 'inscript_same_page_scroll';
            const getScrollEl = () => document.getElementById('app-main-scroll');

            window.inscriptSaveScrollState = function (targetPath) {
                try {
                    const el = getScrollEl();
                    sessionStorage.setItem(STORAGE_KEY, JSON.stringify({
                        path: targetPath || window.location.pathname,
                        scrollTop: el ? el.scrollTop : 0,
                        windowY: window.scrollY || 0,
                        ts: Date.now(),
                    }));
                } catch (e) {}
            };

            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-no-scroll-restore')) {
                    return;
                }
                const action = form.getAttribute('action') || window.location.href;
                let actionPath = window.location.pathname;
                try {
                    actionPath = new URL(action, window.location.origin).pathname;
                } catch (err) {}
                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method !== 'GET' || actionPath === window.location.pathname) {
                    window.inscriptSaveScrollState(window.location.pathname);
                }
            }, true);

            const restoreScroll = function () {
                try {
                    const raw = sessionStorage.getItem(STORAGE_KEY);
                    if (!raw) return;
                    const data = JSON.parse(raw);
                    if (!data || data.path !== window.location.pathname || (Date.now() - (data.ts || 0)) > 15000) {
                        return;
                    }
                    sessionStorage.removeItem(STORAGE_KEY);
                    const apply = () => {
                        const el = getScrollEl();
                        if (el && typeof data.scrollTop === 'number') {
                            el.scrollTop = data.scrollTop;
                        }
                        if (typeof data.windowY === 'number' && data.windowY > 0) {
                            window.scrollTo(0, data.windowY);
                        }
                    };
                    apply();
                    requestAnimationFrame(() => requestAnimationFrame(apply));
                } catch (e) {}
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', restoreScroll);
            } else {
                restoreScroll();
            }
        })();
    </script>

    @if(request()->routeIs([
        'admin.dashboard',
        'admin.finance.dashboard',
        'admin.reports.analytics',
        'admin.reports.monthly',
        'staff.dashboard',
        'staff.reports.monthly',
        'super_admin.dashboard',
        'tasktracker.dashboard',
        'tasktracker.workload',
        'tasktracker.reports',
    ]))
        <!-- Chart.js (self-hosted, loaded only on dashboard & analytics chart views) -->
        <script src="{{ asset('js/chart.umd.min.js') }}"></script>
        <script>
            if (window.Chart) {
                Chart.defaults.font.family = "{{ $isFinancePortal ? "'IBM Plex Sans', " : '' }}'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
                @if($isFinancePortal)
                Chart.defaults.font.weight = 500;
                @endif
            }
        </script>
    @endif

    @stack('scripts')
</body>
</html>