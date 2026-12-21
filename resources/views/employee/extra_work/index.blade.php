<x-app-layout>
    <x-slot name="header">My Remote & Extra Work</x-slot>

    <!-- Top Action Header -->
    <x-page-banner
        title="Remote Work & Overtime Records"
        subtitle="Work performed outside scheduled office hours (remote work from home or overtime) is logged separately."
        icon="house"
        badge="Dual Attendance • Remote & Overtime"
    >
        <x-slot:actions>
            <button onclick="document.getElementById('submitExtraWorkModal').classList.remove('hidden')" type="button" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer min-h-[42px]">
                <x-icon name="plus" class="w-3.5 h-3.5 text-[#E4262A]" stroke-width="2.5" />
                <span>Add Extra Work</span>
            </button>
        </x-slot:actions>
    </x-page-banner>

    <!-- KPI QUICK METRICS STRIP (4 Pillars) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 w-full max-w-full mb-6">
        <!-- 1. Pending Submissions -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow min-w-0">
            <div class="flex items-center justify-between text-[#7A4A00] gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-[#55626B] whitespace-nowrap">Pending Review</span>
                <span class="w-7 h-7 rounded-xl bg-[#FFF0D1] border border-[#FFE0A3] text-[#7A4A00] flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">
                    <x-icon name="clock" class="w-4 h-4 text-[#7A4A00]" />
                </span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-[#7A4A00] tabular-nums whitespace-nowrap">{{ $stats['pending_count'] }}</p>
                <span class="block text-[10px] sm:text-[11px] text-[#7A4A00] font-bold mt-0.5 truncate">Awaiting Admin Action</span>
            </div>
        </div>

        <!-- 2. Approved After-Hours Remote (AHR) + WR -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow min-w-0">
            <div class="flex items-center justify-between text-[#032E42] gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-[#55626B] whitespace-nowrap">AHR &amp; WR</span>
                <span class="w-7 h-7 rounded-xl bg-teal-50 border border-teal-200 text-teal-700 flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">
                    <x-icon name="laptop" class="w-4 h-4 text-teal-700" />
                </span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-teal-700 tabular-nums whitespace-nowrap">+{{ number_format(($stats['ahr_hours'] ?? 0) + ($stats['wr_hours'] ?? 0), 1) }}h</p>
                <span class="block text-[10px] sm:text-[11px] text-[#55626B] font-bold mt-0.5 truncate">AHR {{ number_format($stats['ahr_hours'] ?? 0, 1) }}h &bull; WR {{ number_format($stats['wr_hours'] ?? 0, 1) }}h</span>
            </div>
        </div>

        <!-- 3. Approved Office Extra (AHO + WO) -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow min-w-0">
            <div class="flex items-center justify-between text-[#1E4E8C] gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-[#55626B] whitespace-nowrap">OT &amp; WO</span>
                <span class="w-7 h-7 rounded-xl bg-orange-50 border border-orange-200 text-orange-700 flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">
                    <x-icon name="zap" class="w-4 h-4 text-orange-700" />
                </span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-orange-700 tabular-nums whitespace-nowrap">+{{ number_format(($stats['aho_hours'] ?? 0) + ($stats['wo_hours'] ?? 0), 1) }}h</p>
                <span class="block text-[10px] sm:text-[11px] text-orange-700 font-bold mt-0.5 truncate">OT {{ number_format($stats['aho_hours'] ?? 0, 1) }}h &bull; WO {{ number_format($stats['wo_hours'] ?? 0, 1) }}h</span>
            </div>
        </div>

        <!-- 4. Total Approved Extra Hours -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow min-w-0">
            <div class="flex items-center justify-between text-[#14683A] gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-[#55626B] whitespace-nowrap">Total Extra</span>
                <span class="w-7 h-7 rounded-xl bg-[#DDF3E6] border border-[#C3EAD2] text-[#14683A] flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">
                    <x-icon name="check-circle" class="w-4 h-4 text-[#14683A]" />
                </span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-[#14683A] tabular-nums whitespace-nowrap">{{ number_format($stats['total_approved_hours'], 1) }}h</p>
                <span class="block text-[10px] sm:text-[11px] text-[#14683A] font-bold mt-0.5 truncate">Approved All Categories</span>
            </div>
        </div>
    </div>

    <!-- MY WORK: TODAY'S COMPARISON CARD -->
    <div class="bg-white rounded-2xl border border-[#EADFD8] p-4 sm:p-6 md:p-7 shadow-xs mb-6 min-w-0">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 sm:pb-4 border-b border-[#EADFD8] gap-1.5 sm:gap-2 mb-4 sm:mb-5 min-w-0">
            <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                <span class="w-2.5 h-2.5 rounded-full bg-[#C71D21] shrink-0"></span>
                <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-[#1F2A33] font-display truncate">
                    My Work &bull; Today's Dual Status
                </h3>
            </div>
            <span class="font-mono text-xs text-[#55626B] font-semibold self-start sm:self-auto shrink-0">
                {{ \Carbon\Carbon::today()->format('l, M d, Y') }}
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 min-w-0">
            <!-- Normal Office Attendance Card -->
            <div class="p-4 sm:p-5 rounded-xl bg-[#FBF8F5] border border-[#EADFD8] flex flex-col justify-between space-y-3 min-w-0">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3 min-w-0">
                        <span class="flex items-center gap-1.5 text-xs font-black uppercase text-[#1F2A33] tracking-wide truncate">
                            <x-icon name="building" class="w-4 h-4 text-[#55626B] shrink-0" />
                            <span class="truncate">Office Attendance</span>
                        </span>
                        @if($todayAttendance)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-bold shrink-0 {{ $todayAttendance->status === 'present' ? 'bg-[#DDF3E6] text-[#14683A] border border-[#C3EAD2]' : 'bg-slate-200 text-slate-700' }}">
                                {{ ucfirst($todayAttendance->status) }}
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-bold bg-[#F1F5F6] text-[#55626B] border border-[#D5E0E3] shrink-0">
                                Not Clocked In
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-3 gap-2 sm:gap-3 text-center my-3 sm:my-4">
                        <div class="bg-white p-2 sm:p-3 rounded-xl border border-[#EADFD8] min-w-0">
                            <p class="text-[9px] sm:text-[10px] font-bold uppercase text-[#55626B] truncate">Office In</p>
                            <p class="font-mono font-black text-[#1F2A33] text-xs sm:text-sm mt-0.5 truncate tabular-nums">
                                {{ $todayAttendance && $todayAttendance->check_in ? \Carbon\Carbon::parse($todayAttendance->check_in)->format('h:i A') : '--:--' }}
                            </p>
                        </div>
                        <div class="bg-white p-2 sm:p-3 rounded-xl border border-[#EADFD8] min-w-0">
                            <p class="text-[9px] sm:text-[10px] font-bold uppercase text-[#55626B] truncate">Office Out</p>
                            <p class="font-mono font-black text-[#1F2A33] text-xs sm:text-sm mt-0.5 truncate tabular-nums">
                                {{ $todayAttendance && $todayAttendance->check_out ? \Carbon\Carbon::parse($todayAttendance->check_out)->format('h:i A') : '--:--' }}
                            </p>
                        </div>
                        <div class="bg-white p-2 sm:p-3 rounded-xl border border-[#EADFD8] min-w-0">
                            <p class="text-[9px] sm:text-[10px] font-bold uppercase text-[#55626B] truncate">Office Hours</p>
                            <p class="font-mono font-black text-[#C71D21] text-xs sm:text-sm mt-0.5 truncate tabular-nums">
                                {{ $todayAttendance ? number_format($todayAttendance->working_hours, 1).'h' : '0.0h' }}
                            </p>
                        </div>
                    </div>
                </div>
                <p class="text-[10px] sm:text-[11px] text-slate-400 italic leading-relaxed">
                    Normal scheduled physical office presence logged via biometric / admin ledger.
                </p>
            </div>

            <!-- Remote Work / Extra Work Card -->
            <div class="p-4 sm:p-5 rounded-2xl bg-red-50/30 border border-red-200/60 flex flex-col justify-between space-y-3 min-w-0">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3 min-w-0">
                        <span class="flex items-center gap-1.5 text-xs font-black uppercase text-slate-900 tracking-wide truncate">
                            <span class="text-base shrink-0">🏠</span>
                            <span class="truncate">Extra / Remote Work</span>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200 shrink-0 whitespace-nowrap">
                            {{ $stats['pending_count'] }} Pending Review
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 sm:gap-3 text-center my-3 sm:my-4">
                        <div class="bg-white p-2 sm:p-3 rounded-xl border border-red-100 min-w-0">
                            <p class="text-[9px] sm:text-[10px] font-bold uppercase text-slate-400 truncate">Remote Hours</p>
                            <p class="font-mono font-black text-sky-700 text-xs sm:text-sm mt-0.5 truncate tabular-nums">
                                {{ number_format($stats['approved_remote_hours'], 1) }}h
                            </p>
                        </div>
                        <div class="bg-white p-2 sm:p-3 rounded-xl border border-red-100 min-w-0">
                            <p class="text-[9px] sm:text-[10px] font-bold uppercase text-slate-400 truncate">Overtime</p>
                            <p class="font-mono font-black text-purple-700 text-xs sm:text-sm mt-0.5 truncate tabular-nums">
                                {{ number_format($stats['approved_overtime_hours'], 1) }}h
                            </p>
                        </div>
                        <div class="bg-white p-2 sm:p-3 rounded-xl border border-red-100 min-w-0">
                            <p class="text-[9px] sm:text-[10px] font-bold uppercase text-slate-400 truncate">Total Approved</p>
                            <p class="font-mono font-black text-emerald-700 text-xs sm:text-sm mt-0.5 truncate tabular-nums">
                                {{ number_format($stats['total_approved_hours'], 1) }}h
                            </p>
                        </div>
                    </div>
                </div>
                <p class="text-[10px] sm:text-[11px] text-slate-500 leading-relaxed">
                    Separate work-from-home or night shift hours submitted for administrator verification.
                </p>
            </div>
        </div>
    </div>

    <!-- SUBMITTED EXTRA WORK SECTION (With Responsive Cards & Table Switcher) -->
    <div x-data="{ viewMode: 'cards' }" class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8 min-w-0">
        
        <!-- Section Header -->
        <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
            <div class="min-w-0 flex-1">
                <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-900 font-display truncate">
                    Submitted Extra Work History
                </h3>
                <p class="text-xs text-slate-500 mt-0.5 truncate">
                    Track your past remote work and overtime submissions and review statuses
                </p>
            </div>

            <!-- View Mode Switcher & Entry Counter -->
            <div class="flex items-center justify-between sm:justify-end gap-2.5 w-full sm:w-auto shrink-0">
                <span class="text-xs font-mono font-bold text-slate-400 shrink-0">
                    Showing {{ $extraWorks->count() }} of {{ $extraWorks->total() }}
                </span>

                <div class="inline-flex items-center p-0.5 bg-slate-100 rounded-xl text-xs font-bold shrink-0">
                    <button type="button" 
                            @click="viewMode = 'cards'" 
                            :class="viewMode === 'cards' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            class="px-2.5 sm:px-3 py-1.5 rounded-lg transition-all duration-150 inline-flex items-center gap-1.5 cursor-pointer min-h-[32px]">
                        <x-icon name="layout-grid" class="w-3.5 h-3.5" />
                        <span>Cards</span>
                    </button>
                    <button type="button" 
                            @click="viewMode = 'table'" 
                            :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            class="px-2.5 sm:px-3 py-1.5 rounded-lg transition-all duration-150 inline-flex items-center gap-1.5 cursor-pointer min-h-[32px]">
                        <x-icon name="table" class="w-3.5 h-3.5" />
                        <span>Table</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- 1. RESPONSIVE CARDS VIEW (Optimized for Mobile & Touchscreens) -->
        <div x-show="viewMode === 'cards'" class="p-3 sm:p-4 md:p-6 grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
            @forelse($extraWorks as $work)
                @php
                    $typeBadge = $work->type_badge;
                    $statusBadge = $work->status_badge;
                    $locationBadge = $work->location_badge;
                @endphp
                <div class="p-3.5 sm:p-4 md:p-5 rounded-xl sm:rounded-2xl border border-slate-200/90 bg-white hover:border-slate-300 shadow-2xs space-y-3 transition-all min-w-0">
                    
                    <!-- Card Top: Date & Badges -->
                    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100 min-w-0">
                        <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
                            <span class="w-2 h-2 rounded-full bg-slate-400 shrink-0"></span>
                            <div class="min-w-0">
                                <span class="font-bold text-slate-900 font-mono text-xs sm:text-sm block truncate">
                                    {{ $work->work_date->format('M d, Y') }}
                                </span>
                                <span class="text-[10px] text-slate-400 font-sans block truncate">
                                    {{ $work->work_date->format('l') }}
                                </span>
                            </div>
                        </div>

                        <!-- Status Badge -->
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] font-bold border shrink-0 whitespace-nowrap {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} {{ $statusBadge['border'] }}">
                            <span>{{ $statusBadge['icon'] }}</span>
                            <span>{{ $statusBadge['label'] }}</span>
                        </span>
                    </div>

                    <!-- Work Type & Location Pills -->
                    <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold border shrink-0 {{ $typeBadge['bg'] }} {{ $typeBadge['text'] }} {{ $typeBadge['border'] }}">
                            <span>{{ $typeBadge['icon'] }}</span>
                            <span>{{ $typeBadge['label'] }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold border shrink-0 {{ $locationBadge['class'] }}">
                            <span>{{ $locationBadge['icon'] }}</span>
                            <span>{{ $locationBadge['label'] }}</span>
                        </span>
                    </div>

                    <!-- Metrics Grid (Time Window & Duration) -->
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="p-2 sm:p-2.5 rounded-xl bg-slate-50 border border-slate-100 min-w-0">
                            <span class="text-[9px] sm:text-[10px] text-slate-400 uppercase font-black block truncate">Time Window</span>
                            <span class="font-mono font-bold text-slate-800 text-xs block truncate tabular-nums mt-0.5">
                                {{ \Carbon\Carbon::parse($work->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($work->end_time)->format('h:i A') }}
                            </span>
                        </div>
                        <div class="p-2 sm:p-2.5 rounded-xl bg-slate-50 border border-slate-100 min-w-0">
                            <span class="text-[9px] sm:text-[10px] text-slate-400 uppercase font-black block truncate">Duration</span>
                            <span class="font-mono font-black text-slate-900 text-xs block truncate tabular-nums mt-0.5">
                                {{ $work->formatted_duration }}
                            </span>
                        </div>
                    </div>

                    <!-- Reason / Description Box -->
                    <div class="p-2.5 sm:p-3 rounded-xl bg-slate-50/90 border border-slate-100 text-xs leading-relaxed space-y-1 min-w-0">
                        <span class="text-[9px] sm:text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Reason / Description</span>
                        <p class="text-slate-700 break-words font-medium text-xs">
                            {{ $work->reason }}
                        </p>
                    </div>

                    <!-- Admin Remarks (if reviewed) -->
                    @if($work->admin_notes)
                        <div class="p-2.5 sm:p-3 rounded-xl bg-amber-50/70 border border-amber-200/80 text-xs leading-relaxed space-y-1 min-w-0">
                            <span class="text-[9px] sm:text-[10px] uppercase font-bold text-amber-800 block tracking-wider">Admin Remarks</span>
                            <p class="text-amber-900 break-words italic text-xs">
                                {{ $work->admin_notes }}
                            </p>
                        </div>
                    @endif

                </div>
            @empty
                <div class="col-span-full px-4 py-12 text-center text-slate-400 bg-white rounded-2xl border border-dashed border-slate-200">
                    <div class="flex flex-col items-center justify-center max-w-xs mx-auto">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3 text-xl">
                            📋
                        </div>
                        <p class="font-bold text-slate-700 text-sm">No extra work records submitted yet</p>
                        <p class="text-xs text-slate-400 mt-1">Click "+ Add Extra Work" above to submit remote work or overtime for review.</p>
                    </div>
                </div>
            @endforelse
        </div>

        <!-- 2. FULL DATA TABLE VIEW (Contained Horizontal Scroll) -->
        <div x-show="viewMode === 'table'" class="w-full">
            <!-- Tablet/Mobile Swipe Hint Banner -->
            <div class="lg:hidden px-4 py-2 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between text-[11px] text-slate-500">
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <x-icon name="arrow-left-right" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                    <span>Swipe table horizontally to inspect all details</span>
                </span>
                <span class="font-mono text-[10px] text-slate-400 uppercase tracking-wider font-bold">7 Columns</span>
            </div>

            <div class="overflow-x-auto w-full overscroll-x-contain">
                <table class="w-full text-left text-xs min-w-[850px] border-collapse">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="w-[130px] min-w-[130px] px-4 sm:px-6 py-3.5 text-left align-middle whitespace-nowrap">Date</th>
                            <th class="w-[140px] min-w-[140px] px-4 sm:px-6 py-3.5 text-left align-middle whitespace-nowrap">Work Type</th>
                            <th class="w-[160px] min-w-[160px] px-4 sm:px-6 py-3.5 text-left align-middle whitespace-nowrap">Time Window</th>
                            <th class="w-[110px] min-w-[110px] px-4 sm:px-6 py-3.5 text-center align-middle whitespace-nowrap">Duration</th>
                            <th class="min-w-[200px] px-4 sm:px-6 py-3.5 text-left align-middle">Reason / Description</th>
                            <th class="w-[140px] min-w-[140px] px-4 sm:px-6 py-3.5 text-center align-middle whitespace-nowrap">Approval Status</th>
                            <th class="min-w-[150px] px-4 sm:px-6 py-3.5 text-left align-middle">Admin Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($extraWorks as $work)
                            @php
                                $typeBadge = $work->type_badge;
                                $statusBadge = $work->status_badge;
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="px-4 sm:px-6 py-3.5 font-mono font-bold text-slate-900 align-middle whitespace-nowrap">
                                    {{ $work->work_date->format('M d, Y') }}
                                    <p class="text-[10px] text-slate-400 font-sans font-normal">{{ $work->work_date->format('l') }}</p>
                                </td>

                                <td class="px-4 sm:px-6 py-3.5 align-middle whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold {{ $typeBadge['bg'] }} {{ $typeBadge['text'] }} border {{ $typeBadge['border'] }}">
                                        <span>{{ $typeBadge['icon'] }}</span>
                                        <span>{{ $typeBadge['label'] }}</span>
                                    </span>
                                </td>

                                <td class="px-4 sm:px-6 py-3.5 align-middle whitespace-nowrap font-mono text-slate-700 tabular-nums">
                                    {{ \Carbon\Carbon::parse($work->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($work->end_time)->format('h:i A') }}
                                </td>

                                <td class="px-4 sm:px-6 py-3.5 text-center align-middle whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-1 rounded-xl bg-slate-100 font-mono font-black text-slate-900 text-xs tabular-nums">
                                        {{ $work->formatted_duration }}
                                    </span>
                                </td>

                                <td class="px-4 sm:px-6 py-3.5 align-middle text-slate-700 leading-relaxed max-w-xs break-words">
                                    <p class="line-clamp-2" title="{{ $work->reason }}">{{ $work->reason }}</p>
                                </td>

                                <td class="px-4 sm:px-6 py-3.5 text-center align-middle whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }}">
                                        <span>{{ $statusBadge['icon'] }}</span>
                                        <span>{{ $statusBadge['label'] }}</span>
                                    </span>
                                </td>

                                <td class="px-4 sm:px-6 py-3.5 align-middle text-slate-500 italic max-w-xs break-words">
                                    {{ $work->admin_notes ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center max-w-xs mx-auto">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3 text-xl">
                                            📋
                                        </div>
                                        <p class="font-bold text-slate-700 text-sm">No extra work records submitted yet</p>
                                        <p class="text-xs text-slate-400 mt-1">Click "+ Add Extra Work" above to submit remote work or overtime for review.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($extraWorks->hasPages())
            <div class="p-3 sm:p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $extraWorks->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL: SUBMIT EXTRA WORK (Touch-friendly, Vertically Stacked on Mobile) -->
    <div id="submitExtraWorkModal" class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end md:items-center justify-center p-0 md:p-6 overflow-y-auto">
        <div class="bg-white rounded-t-2xl md:rounded-3xl p-4 pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))] sm:p-6 md:p-8 md:max-w-lg w-full shadow-2xl border border-slate-200 animate-in fade-in zoom-in duration-200 md:my-auto max-h-[90dvh] overflow-y-auto flex flex-col">
            
            <!-- Modal Header -->
            <div class="flex items-start justify-between pb-3 sm:pb-4 border-b border-slate-100 shrink-0 gap-2">
                <div class="min-w-0 flex-1">
                    <h3 class="text-base sm:text-lg font-black text-slate-900 tracking-tight font-display truncate">
                        Submit Extra Work
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5 break-words">
                        Submit hours completed from home or outside normal shift hours
                    </p>
                </div>
                <button type="button" 
                        onclick="document.getElementById('submitExtraWorkModal').classList.add('hidden')" 
                        class="text-slate-400 hover:text-slate-700 p-2 rounded-xl hover:bg-slate-100 transition-colors shrink-0 cursor-pointer min-h-[36px] min-w-[36px] flex items-center justify-center"
                        title="Close Modal" aria-label="Close Modal">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Workflow Visualizer -->
            <div class="my-3 sm:my-4 p-2.5 sm:p-3 rounded-xl sm:rounded-2xl bg-amber-50/80 border border-amber-200/80 flex flex-wrap items-center justify-between gap-1.5 text-[10px] sm:text-[11px] text-amber-900 font-bold shrink-0">
                <span class="flex items-center gap-1.5 shrink-0">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    1. Pending
                </span>
                <span class="text-amber-400 shrink-0">&rarr;</span>
                <span class="shrink-0">2. Admin Review</span>
                <span class="text-amber-400 shrink-0">&rarr;</span>
                <span class="text-emerald-700 font-black shrink-0">3. Approved</span>
            </div>

            <!-- Form Content (Scrollable Container) -->
            <form action="{{ route('employee.extra-work.store') }}" method="POST" class="overflow-y-auto px-1.5 -mx-1.5 pr-3 flex-1 space-y-4">
                @csrf

                <!-- Validation Alerts Box (Shown if any error exists) -->
                @if($errors->any())
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium space-y-1">
                        <div class="font-bold flex items-center gap-1.5 text-rose-900">
                            <x-icon name="alert-circle" class="w-4 h-4 text-rose-600 shrink-0" />
                            <span>Please review and correct the errors below:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-0.5 text-[11px] text-rose-700">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Field 1: Work Location (Stacked Vertically on Mobile) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Work Location <span class="text-[#E4262A]">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
                        <label class="flex items-center gap-3 p-3 sm:p-3.5 rounded-xl sm:rounded-2xl border border-slate-200 cursor-pointer hover:border-red-300 has-checked:border-[#E4262A] has-checked:bg-red-50/30 transition-all min-h-[50px]">
                            <input type="radio" name="work_location" value="remote" {{ old('work_location', 'remote') === 'remote' ? 'checked' : '' }} class="text-[#E4262A] focus:ring-[#E4262A] w-4 h-4 shrink-0">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">🏠 Remote / Home</p>
                                <p class="text-[10px] text-slate-500 truncate">Work performed from home</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-3 sm:p-3.5 rounded-xl sm:rounded-2xl border border-slate-200 cursor-pointer hover:border-red-300 has-checked:border-[#E4262A] has-checked:bg-red-50/30 transition-all min-h-[50px]">
                            <input type="radio" name="work_location" value="office" {{ old('work_location') === 'office' ? 'checked' : '' }} class="text-[#E4262A] focus:ring-[#E4262A] w-4 h-4 shrink-0">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">🏢 Physical Office</p>
                                <p class="text-[10px] text-slate-500 truncate">Work at office premises</p>
                            </div>
                        </label>
                    </div>
                    @error('work_location')
                        <p class="mt-1.5 text-xs text-rose-600 font-semibold flex items-center gap-1">
                            <x-icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- Field 2: Work Classification (Stacked Vertically on Mobile) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Work Classification <span class="text-[#E4262A]">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <label class="flex items-center gap-2.5 p-3 rounded-xl sm:rounded-2xl border border-slate-200 cursor-pointer hover:border-teal-300 has-checked:border-teal-600 has-checked:bg-teal-50/40 transition-all min-h-[50px]">
                            <input type="radio" name="work_type" value="after_hours_remote" {{ old('work_type', 'after_hours_remote') === 'after_hours_remote' ? 'checked' : '' }} class="text-teal-600 focus:ring-teal-600 w-4 h-4 shrink-0">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">After-Hours Remote (AHR)</p>
                                <p class="text-[10px] text-slate-500 truncate">Home after office hours</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl sm:rounded-2xl border border-slate-200 cursor-pointer hover:border-orange-300 has-checked:border-orange-600 has-checked:bg-orange-50/40 transition-all min-h-[50px]">
                            <input type="radio" name="work_type" value="overtime" {{ old('work_type') === 'overtime' ? 'checked' : '' }} class="text-orange-600 focus:ring-orange-600 w-4 h-4 shrink-0">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">Overtime (OT)</p>
                                <p class="text-[10px] text-slate-500 truncate">Office after 5:00 PM</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl sm:rounded-2xl border border-slate-200 cursor-pointer hover:border-amber-300 has-checked:border-amber-600 has-checked:bg-amber-50/40 transition-all min-h-[50px]">
                            <input type="radio" name="work_type" value="weekend_remote" {{ old('work_type') === 'weekend_remote' ? 'checked' : '' }} class="text-amber-600 focus:ring-amber-600 w-4 h-4 shrink-0">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">Weekend Remote (WR)</p>
                                <p class="text-[10px] text-slate-500 truncate">Sat/Sun from home</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl sm:rounded-2xl border border-slate-200 cursor-pointer hover:border-orange-400 has-checked:border-orange-700 has-checked:bg-orange-50/50 transition-all min-h-[50px]">
                            <input type="radio" name="work_type" value="weekend_office" {{ old('work_type') === 'weekend_office' ? 'checked' : '' }} class="text-orange-700 focus:ring-orange-700 w-4 h-4 shrink-0">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">Weekend Office (WO)</p>
                                <p class="text-[10px] text-slate-500 truncate">Sat/Sun at office</p>
                            </div>
                        </label>
                    </div>
                    @error('work_type')
                        <p class="mt-1.5 text-xs text-rose-600 font-semibold flex items-center gap-1">
                            <x-icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- Field 3: Date (Touchscreen-friendly) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Work Date <span class="text-[#E4262A]">*</span>
                    </label>
                    <input type="date" 
                           name="work_date" 
                           value="{{ old('work_date', date('Y-m-d')) }}" 
                           max="{{ date('Y-m-d') }}" 
                           required 
                           class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm sm:text-xs font-mono font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] transition-all">
                    @error('work_date')
                        <p class="mt-1.5 text-xs text-rose-600 font-semibold flex items-center gap-1">
                            <x-icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- Field 4: Start & End Time (Stacked Vertically on Mobile) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Start Time <span class="text-[#E4262A]">*</span>
                        </label>
                        <input type="time" 
                               name="start_time" 
                               value="{{ old('start_time', '20:00') }}" 
                               required 
                               class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm sm:text-xs font-mono font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] transition-all">
                        @error('start_time')
                            <p class="mt-1.5 text-xs text-rose-600 font-semibold flex items-center gap-1">
                                <x-icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            End Time <span class="text-[#E4262A]">*</span>
                        </label>
                        <input type="time" 
                               name="end_time" 
                               value="{{ old('end_time', '22:00') }}" 
                               required 
                               class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm sm:text-xs font-mono font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] transition-all">
                        @error('end_time')
                            <p class="mt-1.5 text-xs text-rose-600 font-semibold flex items-center gap-1">
                                <x-icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>
                </div>

                <!-- Field 5: Reason / Description -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Reason / Description of Work <span class="text-[#E4262A]">*</span>
                    </label>
                    <textarea name="reason" 
                              rows="3" 
                              required 
                              placeholder="e.g. Completed client project documentation and overnight deployment support" 
                              class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm sm:text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[96px] leading-relaxed transition-all">{{ old('reason') }}</textarea>
                    @error('reason')
                        <p class="mt-1.5 text-xs text-rose-600 font-semibold flex items-center gap-1">
                            <x-icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- Modal Actions (Stacked on Mobile, Accessible Tap Targets) -->
                <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2.5 sm:gap-3 border-t border-slate-100 shrink-0">
                    <button type="button" 
                            onclick="document.getElementById('submitExtraWorkModal').classList.add('hidden')" 
                            class="w-full sm:w-auto px-4 py-3 sm:py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 text-xs font-bold cursor-pointer transition-colors text-center min-h-[44px]">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="w-full sm:w-auto px-5 py-3 sm:py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-black shadow-md shadow-red-500/20 cursor-pointer transition-all text-center min-h-[44px]">
                        Submit for Review
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
