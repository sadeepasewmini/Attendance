@php
    $unreadNotifs = auth()->check() 
        ? \App\Models\SystemNotification::where(function($q) {
            $q->where('user_id', auth()->id())->orWhereNull('user_id');
        })->where('is_read', false)->latest()->take(5)->get() 
        : collect();
    $unreadNotifsCount = auth()->check() 
        ? \App\Models\SystemNotification::where(function($q) {
            $q->where('user_id', auth()->id())->orWhereNull('user_id');
        })->where('is_read', false)->count() 
        : 0;
@endphp

<!-- EMPLOYEE WORKDAY TOP NAVIGATION BAR -->
<header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-[#EADFD8] shadow-xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="h-16 sm:h-18 flex items-center justify-between gap-4">
            
            <!-- Left: Logo & Portal Tag -->
            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('employee.dashboard') }}" class="flex items-center gap-2.5 group">
                    <x-inscript-mark class="h-7 w-auto block sm:hidden" />
                    <x-inscript-logo class="h-6 sm:h-7 w-auto hidden sm:block text-[#010101] dark:text-white" />
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-[#FDE8E8] text-[#9F1619] border border-[#EADFD8]">
                        Workday <span class="sr-only">Employee Portal</span>
                    </span>
                </a>
            </div>

            <!-- Center: Desktop Pill Navigation -->
            @include('layouts.partials.nav-employee')

            <!-- Right: Clock, Notifications & User Dropdown -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                
                <!-- Live Date/Clock Pill (Desktop) -->
                <div class="hidden xl:flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#FBF8F5] border border-[#EADFD8] text-xs text-[#55626B] font-mono shadow-2xs"
                     x-data="{ time: new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true }) }"
                     x-init="setInterval(() => time = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true }), 1000)">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#C71D21] animate-pulse"></span>
                    <span class="font-sans font-bold text-[#1F2A33]">{{ \Carbon\Carbon::now()->format('D, M d') }}</span>
                    <span class="text-[#EADFD8]">&bull;</span>
                    <span class="font-bold tabular-nums" x-text="time"></span>
                </div>

                <!-- Notifications Dropdown -->
                @php
                    $empNotifsPayload = $unreadNotifs->map(fn ($n) => [
                        'id' => $n->id,
                        'title' => $n->title,
                        'message' => $n->message,
                        'created_at_human' => $n->created_at?->diffForHumans() ?? 'Just now',
                    ])->values();
                @endphp
                <div class="relative"
                     x-data="{
                        notifOpen: false,
                        count: {{ $unreadNotifsCount }},
                        items: @js($empNotifsPayload),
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
                     @click.outside="notifOpen = false"
                     @keydown.escape.window="notifOpen = false">
                    <button @click="notifOpen = !notifOpen; if (notifOpen) refresh();" 
                            type="button" 
                            class="relative p-2 text-[#55626B] hover:text-[#1F2A33] hover:bg-[#F1F5F6] rounded-full transition-colors cursor-pointer" 
                            title="Notifications" 
                            aria-label="Notifications" 
                            :aria-expanded="notifOpen.toString()">
                        <x-icon name="bell" class="w-5 h-5" />
                        <template x-if="count > 0">
                            <span class="absolute top-1 right-1 flex h-4 w-4">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#E4262A] opacity-75"></span>
                                <span x-text="count > 9 ? '9+' : count" class="relative inline-flex items-center justify-center rounded-full h-4 w-4 bg-[#E4262A] text-white text-[9px] font-black tabular-nums"></span>
                            </span>
                        </template>
                    </button>

                    <!-- Notifications Panel -->
                    <div x-show="notifOpen" 
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         class="absolute right-0 top-full mt-2 w-80 sm:w-96 max-w-[calc(100vw-1.5rem)] bg-white rounded-2xl shadow-xl border border-[#EADFD8] py-2 z-50 divide-y divide-slate-100">
                        <div class="px-4 py-2.5 flex items-center justify-between">
                            <span class="text-xs font-black uppercase tracking-wider text-[#1F2A33]">Notifications</span>
                            <template x-if="count > 0">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FDE8E8] text-[#9F1619] border border-[#EADFD8]">
                                    <span x-text="count"></span> unread
                                </span>
                            </template>
                        </div>
                        <div class="max-h-72 overflow-y-auto divide-y divide-slate-50 text-xs">
                            <template x-for="notif in items" :key="notif.id">
                                <div class="p-3.5 hover:bg-[#FBF8F5] transition-colors flex items-start gap-3">
                                    <div class="w-7 h-7 rounded-lg bg-[#FDE8E8] text-[#C71D21] flex items-center justify-center shrink-0 mt-0.5 border border-[#EADFD8]">
                                        <x-icon name="bell" class="w-3.5 h-3.5" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-bold text-[#1F2A33] truncate" x-text="notif.title"></p>
                                        <p class="text-[#55626B] text-[11px] line-clamp-2 mt-0.5" x-text="notif.message"></p>
                                        <span class="text-[10px] text-slate-400 font-mono mt-1 block" x-text="notif.created_at_human"></span>
                                    </div>
                                </div>
                            </template>
                            <template x-if="items.length === 0">
                                <div class="p-6 text-center text-[#55626B]">
                                    <p class="font-bold text-xs text-[#1F2A33]">All caught up!</p>
                                    <p class="text-[11px] text-[#55626B] mt-0.5">No new notifications right now.</p>
                                </div>
                            </template>
                        </div>
                        <div class="p-2.5 bg-[#FBF8F5] text-center">
                            <a href="{{ route('notifications.index') }}" class="text-xs font-bold text-[#C71D21] hover:underline">
                                View all notifications &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                <!-- User Dropdown Menu -->
                <div class="relative" x-data="{ userMenuOpen: false }" @click.outside="userMenuOpen = false" @keydown.escape.window="userMenuOpen = false">
                    <button @click="userMenuOpen = !userMenuOpen" 
                            type="button" 
                            class="flex items-center gap-2 p-1 sm:p-1.5 rounded-full hover:bg-[#F1F5F6] transition-colors border border-transparent hover:border-[#EADFD8] cursor-pointer" 
                            title="User Menu" 
                            aria-label="User Menu" 
                            :aria-expanded="userMenuOpen.toString()">
                        <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-8 h-8 rounded-full object-cover ring-2 ring-[#EADFD8] shadow-xs">
                        <span class="hidden lg:inline text-xs font-bold text-[#1F2A33] max-w-[120px] truncate">{{ auth()->user()->name }}</span>
                        <x-icon name="chevron-down" class="w-3.5 h-3.5 text-[#55626B] hidden sm:block transition-transform duration-200" ::class="userMenuOpen ? 'rotate-180' : ''" />
                    </button>

                    <div x-show="userMenuOpen" 
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         class="absolute right-0 top-full mt-2 w-56 bg-white rounded-2xl shadow-xl border border-[#EADFD8] py-2 z-50 divide-y divide-slate-100 text-[#1F2A33]">
                        <div class="px-4 py-2.5">
                            <p class="text-xs font-black text-[#1F2A33] truncate">{{ auth()->user()->name }}</p>
                            <p class="text-[11px] text-[#55626B] font-mono truncate">{{ auth()->user()->email }}</p>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-[#FDE8E8] text-[#9F1619]">Employee</span>
                        </div>
                        <div class="py-1 text-xs">
                            <a href="{{ route('employee.profile.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-[#1F2A33] hover:bg-[#FBF8F5] hover:text-[#C71D21] font-semibold transition-colors">
                                <x-icon name="user" class="w-4 h-4 text-[#55626B]" />
                                <span>My Profile</span>
                            </a>
                            <a href="{{ route('employee.attendance.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-[#1F2A33] hover:bg-[#FBF8F5] hover:text-[#C71D21] font-semibold transition-colors">
                                <x-icon name="calendar-check" class="w-4 h-4 text-[#55626B]" />
                                <span>Attendance History</span>
                            </a>
                            <a href="{{ route('employee.leave.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-[#1F2A33] hover:bg-[#FBF8F5] hover:text-[#C71D21] font-semibold transition-colors">
                                <x-icon name="calendar-days" class="w-4 h-4 text-[#55626B]" />
                                <span>Leave Balance</span>
                            </a>
                        </div>
                        <div class="pt-1 text-xs">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-[#C71D21] hover:bg-[#FDE8E8] font-bold flex items-center gap-2.5 transition-colors cursor-pointer">
                                    <x-icon name="log-out" class="w-4 h-4 text-[#C71D21]" />
                                    <span>Sign Out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Mobile Navigation Toggle Button -->
                <button @click="mobileNavOpen = !mobileNavOpen" 
                        type="button" 
                        class="md:hidden p-2 text-[#55626B] hover:text-[#1F2A33] hover:bg-[#F1F5F6] rounded-xl transition-colors shrink-0" 
                        title="Toggle Navigation Menu" 
                        aria-label="Toggle Navigation Menu">
                    <x-icon name="menu" class="w-5 h-5" x-show="!mobileNavOpen" />
                    <x-icon name="x" class="w-5 h-5" x-show="mobileNavOpen" x-cloak />
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Drawer Navigation -->
    <div x-show="mobileNavOpen" 
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="md:hidden border-t border-[#EADFD8] bg-white px-4 py-3 space-y-1 shadow-lg">
        @php
            $mobileNav = [
                ['label' => 'Home', 'route' => 'employee.dashboard', 'active' => request()->routeIs('employee.dashboard'), 'icon' => 'home'],
                ['label' => 'Attendance History', 'route' => 'employee.attendance.*', 'active' => request()->routeIs('employee.attendance.*'), 'icon' => 'calendar-check', 'url' => route('employee.attendance.index')],
                ['label' => 'Shift & Rotation', 'route' => 'employee.shift.*', 'active' => request()->routeIs('employee.shift.*'), 'icon' => 'clock', 'url' => route('employee.shift.index')],
                ['label' => 'Leave Requests', 'route' => 'employee.leave.*', 'active' => request()->routeIs('employee.leave.*'), 'icon' => 'calendar-days', 'url' => route('employee.leave.index')],
                ['label' => 'Overtime Records', 'route' => 'employee.overtime.*', 'active' => request()->routeIs('employee.overtime.*'), 'icon' => 'clock-arrow-up', 'url' => route('employee.overtime.index')],
                ['label' => 'Extra & Remote Work', 'route' => 'employee.extra-work.*', 'active' => request()->routeIs('employee.extra-work.*'), 'icon' => 'house', 'url' => route('employee.extra-work.index')],
                ['label' => 'My Profile & Security', 'route' => 'employee.profile.*', 'active' => request()->routeIs('employee.profile.*'), 'icon' => 'user', 'url' => route('employee.profile.index')],
            ];
        @endphp
        @foreach($mobileNav as $mItem)
            @php
                $mHref = $mItem['url'] ?? route($mItem['route']);
                $mActive = $mItem['active'];
            @endphp
            <a href="{{ $mHref }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-colors {{ $mActive ? 'bg-[#032E42] text-white shadow-xs' : 'text-[#1F2A33] hover:bg-[#F1F5F6]' }}">
                <x-icon :name="$mItem['icon']" class="w-4 h-4 {{ $mActive ? 'text-white' : 'text-[#55626B]' }}" />
                <span>{{ $mItem['label'] }}</span>
            </a>
        @endforeach
    </div>
</header>

<!-- MOBILE BOTTOM TAB BAR (Thumb-friendly for quick access) -->
<nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-lg border-t border-[#EADFD8] px-3 py-1.5 flex items-center justify-around shadow-lg">
    <a href="{{ route('employee.dashboard') }}" class="flex flex-col items-center gap-0.5 py-1 px-2.5 rounded-xl text-[10px] font-bold {{ request()->routeIs('employee.dashboard') ? 'text-[#C71D21]' : 'text-[#55626B]' }}">
        <x-icon name="home" class="w-5 h-5 {{ request()->routeIs('employee.dashboard') ? 'text-[#C71D21]' : 'text-[#55626B]' }}" />
        <span>Home</span>
    </a>
    <a href="{{ route('employee.attendance.index') }}" class="flex flex-col items-center gap-0.5 py-1 px-2.5 rounded-xl text-[10px] font-bold {{ request()->routeIs('employee.attendance.*') ? 'text-[#C71D21]' : 'text-[#55626B]' }}">
        <x-icon name="calendar-check" class="w-5 h-5 {{ request()->routeIs('employee.attendance.*') ? 'text-[#C71D21]' : 'text-[#55626B]' }}" />
        <span>Attendance</span>
    </a>
    <a href="{{ route('employee.leave.index') }}" class="flex flex-col items-center gap-0.5 py-1 px-2.5 rounded-xl text-[10px] font-bold {{ request()->routeIs('employee.leave.*') ? 'text-[#C71D21]' : 'text-[#55626B]' }}">
        <x-icon name="calendar-days" class="w-5 h-5 {{ request()->routeIs('employee.leave.*') ? 'text-[#C71D21]' : 'text-[#55626B]' }}" />
        <span>Leave</span>
    </a>
    <a href="{{ route('employee.extra-work.index') }}" class="flex flex-col items-center gap-0.5 py-1 px-2.5 rounded-xl text-[10px] font-bold {{ request()->routeIs('employee.extra-work.*') ? 'text-[#C71D21]' : 'text-[#55626B]' }}">
        <x-icon name="house" class="w-5 h-5 {{ request()->routeIs('employee.extra-work.*') ? 'text-[#C71D21]' : 'text-[#55626B]' }}" />
        <span>Extra</span>
    </a>
    <a href="{{ route('employee.profile.index') }}" class="flex flex-col items-center gap-0.5 py-1 px-2.5 rounded-xl text-[10px] font-bold {{ request()->routeIs('employee.profile.*') ? 'text-[#C71D21]' : 'text-[#55626B]' }}">
        <x-icon name="user" class="w-5 h-5 {{ request()->routeIs('employee.profile.*') ? 'text-[#C71D21]' : 'text-[#55626B]' }}" />
        <span>Profile</span>
    </a>
</nav>
