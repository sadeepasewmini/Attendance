<x-app-layout>
    <x-slot name="header">My Remote & Extra Work</x-slot>

    <!-- PRINT-ONLY EMPLOYEE TIME STATEMENT -->
    <div class="print-only mb-6 p-6 border-b-2 border-slate-900 bg-white">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/inscript-logo.svg') }}" alt="Inscript Logo" class="h-10 w-auto">
                <div>
                    <h1 class="text-xl font-black text-slate-950 uppercase tracking-tight">INSCRIPT (PRIVATE) LIMITED</h1>
                    <p class="text-xs text-slate-600 font-semibold tracking-wide">Hudson Road, Waratanna, Halloluwa, Kandy &bull; +94 70 7000 101 &bull; inscript.lk</p>
                    <p class="text-[11px] text-slate-500 font-medium mt-0.5">Personal Monthly Extra Work & Attendance Statement</p>
                </div>
            </div>
            <div class="text-right">
                <span class="text-base font-black font-mono text-slate-900">{{ $monthlyStats['month_label'] }}</span>
                <span class="block text-[10px] text-slate-500 font-mono mt-0.5">Generated: {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}</span>
            </div>
        </div>
        <div class="grid grid-cols-4 gap-4 mt-6 pt-4 border-t border-slate-200 text-xs">
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Employee</span>
                <span class="font-black text-slate-900">{{ $employee->full_name }} ({{ $employee->employee_id }})</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Office Attendance</span>
                <span class="font-black font-mono text-slate-900">{{ number_format($monthlyStats['office_hours'], 1) }} hrs</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Approved Extra Work</span>
                <span class="font-black font-mono text-emerald-700">+{{ number_format($monthlyStats['total_extra_hours'], 1) }} hrs (Remote & OT)</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Total Verified Hours</span>
                <span class="font-black font-mono text-slate-900">{{ number_format($monthlyStats['combined_hours'], 1) }} hrs</span>
            </div>
        </div>
    </div>

    <!-- Top Action Header -->
    <div class="no-print mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Remote Work & Overtime Records</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-red-100 text-[#E4262A] border border-red-200">
                    Dual Attendance
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1 max-w-2xl">
                Work performed outside scheduled office hours (remote work from home or overtime) is logged separately and does not automatically alter normal office attendance until approved by management.
            </p>
        </div>
        <div class="flex items-center gap-2 sm:gap-3">
            <button onclick="window.print()" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-xs transition-all cursor-pointer">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Print Statement
            </button>
            <button onclick="document.getElementById('submitExtraWorkModal').classList.remove('hidden')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold shadow-md shadow-red-500/20 transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                + Add Extra Work
            </button>
        </div>
    </div>

    <!-- MONTHLY WORK SUMMARY SECTION -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-7 shadow-sm mb-6">
        <!-- Month Header & Controls -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-5 border-b border-slate-100 mb-5 gap-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-2xl bg-red-50 text-[#E4262A] border border-red-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 font-display">
                        My Monthly Work Summary &bull; {{ $monthlyStats['month_label'] }}
                    </h3>
                    <p class="text-xs text-slate-400">Total verified office attendance vs extra remote & overtime work</p>
                </div>
            </div>

            <!-- Month Stepper Form -->
            <div class="no-print flex items-center gap-2">
                <a href="{{ route('employee.extra-work.index', ['month' => $monthlyStats['prev_month']]) }}"
                   class="p-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 transition-colors" title="Previous Month">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </a>

                <form action="{{ route('employee.extra-work.index') }}" method="GET" class="inline-block">
                    <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()"
                           class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-700 focus:bg-white focus:ring-2 focus:ring-red-500/20">
                </form>

                <a href="{{ route('employee.extra-work.index', ['month' => $monthlyStats['next_month']]) }}"
                   class="p-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 transition-colors" title="Next Month">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>

                @if(!$monthlyStats['is_current_month'])
                    <a href="{{ route('employee.extra-work.index') }}" class="px-2.5 py-1.5 text-xs text-slate-500 hover:text-slate-800 font-semibold underline">Current</a>
                @endif
            </div>
        </div>

        <!-- Monthly Metrics Grid -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5 mb-5">
            <!-- 1. Office Attendance Hours -->
            <div class="bg-slate-50/70 p-4 rounded-2xl border border-slate-200">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">🏢 Office Attendance</span>
                <p class="text-xl font-black text-slate-900 mt-1 font-mono">{{ number_format($monthlyStats['office_hours'], 1) }} <span class="text-xs font-sans font-bold text-slate-400">hrs</span></p>
                <span class="text-[10px] text-slate-400 mt-0.5 block">{{ $monthlyStats['office_days'] }} days clocked</span>
            </div>

            <!-- 2. Approved Remote Hours -->
            <div class="bg-sky-50/40 p-4 rounded-2xl border border-sky-200/80">
                <span class="text-[10px] font-bold uppercase tracking-wider text-sky-700 block">🏠 Approved Remote</span>
                <p class="text-xl font-black text-sky-700 mt-1 font-mono">{{ number_format($monthlyStats['remote_hours'], 1) }} <span class="text-xs font-sans font-bold text-sky-500">hrs</span></p>
                <span class="text-[10px] text-sky-600/70 mt-0.5 block">{{ $monthlyStats['remote_days'] }} days approved</span>
            </div>

            <!-- 3. Approved Overtime Hours -->
            <div class="bg-purple-50/40 p-4 rounded-2xl border border-purple-200/80">
                <span class="text-[10px] font-bold uppercase tracking-wider text-purple-700 block">⚡ Approved Overtime</span>
                <p class="text-xl font-black text-purple-700 mt-1 font-mono">{{ number_format($monthlyStats['overtime_hours'], 1) }} <span class="text-xs font-sans font-bold text-purple-500">hrs</span></p>
                <span class="text-[10px] text-purple-600/70 mt-0.5 block">{{ $monthlyStats['overtime_days'] }} days approved</span>
            </div>

            <!-- 4. Total Verified Hours -->
            <div class="bg-emerald-50/30 p-4 rounded-2xl border-2 border-emerald-300">
                <span class="text-[10px] font-black uppercase tracking-wider text-emerald-800 block">⭐ Total Verified</span>
                <p class="text-xl font-black text-emerald-800 mt-1 font-mono">{{ number_format($monthlyStats['combined_hours'], 1) }} <span class="text-xs font-sans font-bold text-emerald-600">hrs</span></p>
                <span class="text-[10px] text-emerald-700 mt-0.5 block">Office + Verified Extra</span>
            </div>

            <!-- 5. Pending Review -->
            <div class="p-4 rounded-2xl border {{ $monthlyStats['pending_count'] > 0 ? 'border-amber-300 bg-amber-50/50' : 'border-slate-200 bg-slate-50/50' }} col-span-2 lg:col-span-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 block">⏳ Pending Review</span>
                <p class="text-xl font-black text-amber-700 mt-1 font-mono">{{ $monthlyStats['pending_count'] }} <span class="text-xs font-sans font-bold text-amber-500">requests</span></p>
                <span class="text-[10px] text-slate-500 mt-0.5 block">{{ number_format($monthlyStats['pending_hours'], 1) }} hrs awaiting review</span>
            </div>
        </div>

        <!-- Distribution Ratio Bar -->
        @php
            $empGrand = max(0.1, $monthlyStats['combined_hours']);
            $pctOff = round(($monthlyStats['office_hours'] / $empGrand) * 100);
            $pctRem = round(($monthlyStats['remote_hours'] / $empGrand) * 100);
            $pctOt = round(($monthlyStats['overtime_hours'] / $empGrand) * 100);
        @endphp
        <div class="bg-slate-50/60 p-4 rounded-2xl border border-slate-200/80">
            <div class="flex items-center justify-between text-xs mb-2">
                <span class="font-bold text-slate-700">Monthly Hours Composition ({{ $monthlyStats['month_label'] }})</span>
                <span class="font-mono font-bold text-slate-500">{{ number_format($monthlyStats['combined_hours'], 1) }} Total Verified Hours</span>
            </div>
            <div class="w-full h-2.5 rounded-full bg-slate-200/70 overflow-hidden flex">
                <div style="width: {{ $pctOff }}%" class="bg-slate-700" title="Office: {{ $pctOff }}%"></div>
                <div style="width: {{ $pctRem }}%" class="bg-sky-500" title="Remote: {{ $pctRem }}%"></div>
                <div style="width: {{ $pctOt }}%" class="bg-purple-500" title="Overtime: {{ $pctOt }}%"></div>
            </div>
            <div class="flex flex-wrap items-center gap-4 mt-2.5 text-[11px]">
                <span class="flex items-center gap-1.5 text-slate-600"><span class="w-2 h-2 rounded-full bg-slate-700"></span> Office Presence: <strong class="text-slate-900 font-mono">{{ $pctOff }}%</strong></span>
                <span class="flex items-center gap-1.5 text-slate-600"><span class="w-2 h-2 rounded-full bg-sky-500"></span> Remote Work: <strong class="text-sky-700 font-mono">{{ $pctRem }}%</strong></span>
                <span class="flex items-center gap-1.5 text-slate-600"><span class="w-2 h-2 rounded-full bg-purple-500"></span> Overtime: <strong class="text-purple-700 font-mono">{{ $pctOt }}%</strong></span>
            </div>
        </div>
    </div>

    <!-- TODAY'S DUAL STATUS COMPARISON CARD -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-7 shadow-sm mb-6">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A]"></span>
                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 font-display">Today's Live Dual Status</h3>
            </div>
            <span class="font-mono text-xs text-slate-400 font-semibold">{{ \Carbon\Carbon::today()->format('l, M d, Y') }}</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <!-- Normal Office Attendance Card -->
            <div class="p-5 rounded-2xl bg-slate-50/80 border border-slate-200 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="flex items-center gap-1.5 text-xs font-black uppercase text-slate-700 tracking-wide">
                            <span class="text-base">🏢</span> Office Attendance
                        </span>
                        @if($todayAttendance)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $todayAttendance->status === 'present' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                {{ ucfirst($todayAttendance->status) }}
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-200 text-slate-600">
                                Not Clocked In
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center my-4">
                        <div class="bg-white p-3 rounded-xl border border-slate-200/80">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Office In</p>
                            <p class="font-mono font-black text-slate-900 text-xs sm:text-sm mt-0.5">
                                {{ $todayAttendance && $todayAttendance->check_in ? \Carbon\Carbon::parse($todayAttendance->check_in)->format('h:i A') : '--:--' }}
                            </p>
                        </div>
                        <div class="bg-white p-3 rounded-xl border border-slate-200/80">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Office Out</p>
                            <p class="font-mono font-black text-slate-900 text-xs sm:text-sm mt-0.5">
                                {{ $todayAttendance && $todayAttendance->check_out ? \Carbon\Carbon::parse($todayAttendance->check_out)->format('h:i A') : '--:--' }}
                            </p>
                        </div>
                        <div class="bg-white p-3 rounded-xl border border-slate-200/80">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Office Hours</p>
                            <p class="font-mono font-black text-[#E4262A] text-xs sm:text-sm mt-0.5">
                                {{ $todayAttendance ? number_format($todayAttendance->working_hours, 1).'h' : '0.0h' }}
                            </p>
                        </div>
                    </div>
                </div>
                <p class="text-[11px] text-slate-400 italic">
                    Normal scheduled physical office presence logged via biometric / admin ledger.
                </p>
            </div>

            <!-- Remote Work / Extra Work Card -->
            <div class="p-5 rounded-2xl bg-red-50/30 border border-red-200/60 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="flex items-center gap-1.5 text-xs font-black uppercase text-slate-900 tracking-wide">
                            <span class="text-base">🏠</span> Extra / Remote Work
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                            {{ $stats['pending_count'] }} Pending Review
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center my-4">
                        <div class="bg-white p-3 rounded-xl border border-red-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Remote Hours</p>
                            <p class="font-mono font-black text-sky-700 text-xs sm:text-sm mt-0.5">
                                {{ number_format($stats['approved_remote_hours'], 1) }}h
                            </p>
                        </div>
                        <div class="bg-white p-3 rounded-xl border border-red-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Overtime</p>
                            <p class="font-mono font-black text-purple-700 text-xs sm:text-sm mt-0.5">
                                {{ number_format($stats['approved_overtime_hours'], 1) }}h
                            </p>
                        </div>
                        <div class="bg-white p-3 rounded-xl border border-red-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Total Approved</p>
                            <p class="font-mono font-black text-emerald-700 text-xs sm:text-sm mt-0.5">
                                {{ number_format($stats['total_approved_hours'], 1) }}h
                            </p>
                        </div>
                    </div>
                </div>
                <p class="text-[11px] text-slate-500">
                    Separate work-from-home or night shift hours submitted for administrator verification.
                </p>
            </div>
        </div>
    </div>

    <!-- SUBMITTED EXTRA WORK TABLE -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="p-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">Submitted Extra Work History</h3>
                <p class="text-xs text-slate-500 mt-0.5">Track your past remote work and overtime submissions and review statuses</p>
            </div>
            <div class="flex items-center gap-2">
                @if(request('filter_month'))
                    <a href="{{ route('employee.extra-work.index', ['month' => $selectedMonth]) }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
                        Show All Entries
                    </a>
                @else
                    <a href="{{ route('employee.extra-work.index', ['month' => $selectedMonth, 'filter_month' => 1]) }}" class="px-3 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all">
                        Filter by {{ $monthlyStats['month_label'] }}
                    </a>
                @endif
                <span class="text-xs font-mono font-bold text-slate-400 bg-slate-50 px-3 py-1.5 rounded-xl border border-slate-100">
                    {{ $extraWorks->total() }} Entries
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Date</th>
                        <th class="px-6 py-4 text-left align-middle">Work Type</th>
                        <th class="px-6 py-4 text-left align-middle">Time Window</th>
                        <th class="px-6 py-4 text-center align-middle">Duration</th>
                        <th class="px-6 py-4 text-left align-middle">Reason / Description</th>
                        <th class="px-6 py-4 text-center align-middle">Approval Status</th>
                        <th class="px-6 py-4 text-left align-middle">Admin Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($extraWorks as $work)
                        @php
                            $typeBadge = $work->type_badge;
                            $statusBadge = $work->status_badge;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle whitespace-nowrap">
                                {{ $work->work_date->format('M d, Y') }}
                                <p class="text-[10px] text-slate-400 font-sans font-normal">{{ $work->work_date->format('l') }}</p>
                            </td>

                            <td class="px-6 py-4 align-middle whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold {{ $typeBadge['bg'] }} {{ $typeBadge['text'] }} border {{ $typeBadge['border'] }}">
                                    <span>{{ $typeBadge['icon'] }}</span>
                                    <span>{{ $typeBadge['label'] }}</span>
                                </span>
                            </td>

                            <td class="px-6 py-4 align-middle whitespace-nowrap font-mono text-slate-700">
                                {{ \Carbon\Carbon::parse($work->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($work->end_time)->format('h:i A') }}
                            </td>

                            <td class="px-6 py-4 text-center align-middle whitespace-nowrap">
                                <span class="inline-block px-2.5 py-1 rounded-xl bg-slate-100 font-mono font-black text-slate-900 text-xs">
                                    {{ $work->formatted_duration }}
                                </span>
                            </td>

                            <td class="px-6 py-4 align-middle max-w-xs text-slate-700 leading-relaxed truncate" title="{{ $work->reason }}">
                                {{ $work->reason }}
                            </td>

                            <td class="px-6 py-4 text-center align-middle whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }}">
                                    <span>{{ $statusBadge['icon'] }}</span>
                                    <span>{{ $statusBadge['label'] }}</span>
                                </span>
                            </td>

                            <td class="px-6 py-4 align-middle text-slate-500 italic">
                                {{ $work->admin_notes ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    </div>
                                    <p class="font-bold text-slate-700">No extra work records submitted yet</p>
                                    <p class="text-xs text-slate-400 mt-1">Click "+ Add Extra Work" above to submit remote work or overtime for review.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($extraWorks->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $extraWorks->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL: SUBMIT EXTRA WORK -->
    <div id="submitExtraWorkModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200 animate-in fade-in zoom-in duration-200">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-lg font-black text-slate-900 tracking-tight">Submit Extra Work</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Submit hours completed from home or outside normal shift hours</p>
                </div>
                <button type="button" onclick="document.getElementById('submitExtraWorkModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-xl hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Workflow Visualizer -->
            <div class="my-4 p-3 rounded-2xl bg-amber-50/70 border border-amber-200/80 flex items-center justify-between text-[11px] text-amber-900 font-bold">
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    Pending Submission
                </span>
                <span class="text-amber-400">&rarr;</span>
                <span>Admin Review</span>
                <span class="text-amber-400">&rarr;</span>
                <span class="text-emerald-700">Approved</span>
            </div>

            <form action="{{ route('employee.extra-work.store') }}" method="POST" class="space-y-4">
                @csrf

                <!-- Work Type (Radio selection) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Work Type *</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-3 p-3.5 rounded-2xl border border-slate-200 cursor-pointer hover:border-red-300 has-checked:border-[#E4262A] has-checked:bg-red-50/30 transition-all">
                            <input type="radio" name="work_type" value="remote_work" checked class="text-[#E4262A] focus:ring-[#E4262A]">
                            <div>
                                <p class="text-xs font-bold text-slate-900">🏠 Remote Work</p>
                                <p class="text-[10px] text-slate-400">Work from home / outside office</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-3.5 rounded-2xl border border-slate-200 cursor-pointer hover:border-red-300 has-checked:border-[#E4262A] has-checked:bg-red-50/30 transition-all">
                            <input type="radio" name="work_type" value="overtime" class="text-[#E4262A] focus:ring-[#E4262A]">
                            <div>
                                <p class="text-xs font-bold text-slate-900">⚡ Overtime</p>
                                <p class="text-[10px] text-slate-400">Additional shift extension</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Date -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Work Date *</label>
                    <input type="date" name="work_date" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:bg-white focus:ring-2 focus:ring-red-500/20">
                </div>

                <!-- Start & End Time -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Start Time *</label>
                        <input type="time" name="start_time" value="20:00" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">End Time *</label>
                        <input type="time" name="end_time" value="22:00" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    </div>
                </div>

                <!-- Reason -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Reason / Description of Work *</label>
                    <textarea name="reason" rows="3" required placeholder="e.g. Completed project documentation and night deployment support" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-red-500/20"></textarea>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('submitExtraWorkModal').classList.add('hidden')" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold shadow-md shadow-red-500/20 cursor-pointer">
                        Submit for Review
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
