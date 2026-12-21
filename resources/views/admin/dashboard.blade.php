<x-app-layout>
    <x-slot name="header">Operations dashboard &bull; INSCRIPT</x-slot>

@php
    $pendingLeaveList = \App\Models\LeaveRequest::with('employee', 'leaveType')->where('status', 'pending')->latest()->take(5)->get();
    $pendingOvertimeList = \App\Models\Overtime::with('employee')->where('status', 'pending')->latest()->take(5)->get();
    $pendingExtraList = \App\Models\ExtraWork::with('employee')->where('status', 'pending')->latest()->take(5)->get();
    $totalPendingApprovals = $pendingLeaveList->count() + $pendingOvertimeList->count() + $pendingExtraList->count();
@endphp

<div class="space-y-5 w-full max-w-full overflow-hidden min-w-0">

    <!-- 1. OPERATIONS DASHBOARD HEADER (Signature Red Page Banner matching Day & Night Shifts) -->
    <x-page-banner
        title="Operations Dashboard"
        subtitle="Daily attendance, shifts, and pending approvals."
        icon="layout-dashboard"
        badge="Admin &bull; Operations"
    >
        <x-slot:actions>
            <div class="flex flex-col xs:flex-row xs:flex-wrap items-stretch xs:items-center gap-2 w-full sm:w-auto">
                <a href="{{ route('admin.reports.export', ['type' => 'attendance']) }}" class="w-full xs:w-auto xs:flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer shadow-xs active:scale-95 text-center shrink-0" title="Export Current Attendance CSV">
                    <x-icon name="download" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="whitespace-nowrap">Export CSV</span>
                </a>
                <a href="{{ route('admin.reports.monthly') }}" class="w-full xs:w-auto xs:flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer shadow-xs active:scale-95 text-center shrink-0">
                    <x-icon name="bar-chart-2" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="whitespace-nowrap">Monthly Summary</span>
                </a>
                <a href="{{ route('admin.attendance.create') }}" class="w-full xs:w-auto xs:flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer shadow-xs active:scale-95 text-center shrink-0" title="Manual Attendance Form">
                    <x-icon name="clipboard-pen-line" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="whitespace-nowrap">Add Attendance</span>
                </a>
                <button type="button" 
                        onclick="document.getElementById('quickClockModal').classList.remove('hidden')" 
                        class="w-full xs:w-auto xs:flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-[#F4F6F8] text-[#C71D21] text-xs font-black shadow-sm transition-colors border border-white/80 cursor-pointer text-center shrink-0">
                    <x-icon name="plus-circle" class="w-3.5 h-3.5 text-[#C71D21] shrink-0" stroke-width="2.5" />
                    <span class="whitespace-nowrap">Log attendance</span>
                </button>
            </div>
        </x-slot:actions>
    </x-page-banner>

    @if(!empty($todayHoliday))
        <div class="rounded-2xl border border-indigo-200 dark:border-indigo-500/30 bg-indigo-50/90 dark:bg-indigo-950/40 px-4 py-3.5 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
            <div class="flex items-start sm:items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-xs"><x-icon name="calendar" class="w-5 h-5 text-white" /></span>
                <div class="text-xs sm:text-sm text-indigo-950 dark:text-indigo-100">
                    <p class="font-extrabold">Today is a Holiday: {{ $todayHoliday->name }}</p>
                    <p class="text-[11px] sm:text-xs text-indigo-800/85 dark:text-indigo-200/80">
                        {{ $todayHoliday->type_label }} &middot; {{ $todayHoliday->formatted_period }} ({{ $todayHoliday->duration }} {{ $todayHoliday->duration === 1 ? 'day' : 'days' }}). Expected working hours exclude holiday dates and employees will not be marked absent automatically.
                    </p>
                </div>
            </div>
            @if(auth()->user()?->role === 'admin')
                <a href="{{ route('admin.holidays.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-indigo-200 dark:border-indigo-700 text-indigo-700 dark:text-indigo-300 text-xs font-bold hover:bg-indigo-100/70 transition-colors shrink-0">
                    Holiday Management &rarr;
                </a>
            @endif
        </div>
    @endif

    <!-- 2. FIVE KPI TILES -->
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3.5 sm:gap-4">
        
        <!-- KPI 1: Present of total -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#DDE4E9] shadow-xs relative overflow-hidden group hover:border-[#C71D21]/40 transition-all">
            <div class="absolute top-0 inset-x-0 h-1 bg-[#032E42]"></div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-[#4B5C66]">Present of total</span>
                <span class="w-7 h-7 rounded-lg bg-[#032E42]/10 text-[#032E42] flex items-center justify-center shrink-0">
                    <x-icon name="users" class="w-4 h-4" />
                </span>
            </div>
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl sm:text-3xl font-black text-[#16232B] tabular-nums tracking-tight">{{ $presentToday }}</span>
                <span class="text-xs sm:text-sm font-bold text-[#4B5C66]">/ {{ $totalEmployees }}</span>
            </div>
            <p class="text-[11px] font-bold text-emerald-700 mt-1 flex items-center gap-1">
                <span>{{ $attendancePercentage }}% present rate</span>
            </p>
        </div>

        <!-- KPI 2: Late past grace -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#DDE4E9] shadow-xs relative overflow-hidden group hover:border-amber-400 transition-all">
            <div class="absolute top-0 inset-x-0 h-1 bg-[#F59E0B]"></div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-[#4B5C66]">Late past grace</span>
                <span class="w-7 h-7 rounded-lg bg-amber-50 text-[#7A4A00] flex items-center justify-center shrink-0">
                    <x-icon name="clock" class="w-4 h-4" />
                </span>
            </div>
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl sm:text-3xl font-black text-[#7A4A00] tabular-nums tracking-tight">{{ $lateToday }}</span>
            </div>
            <p class="text-[11px] font-semibold text-[#4B5C66] mt-1">
                Exceeded grace period
            </p>
        </div>

        <!-- KPI 3: Absent (no leave) -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#DDE4E9] shadow-xs relative overflow-hidden group hover:border-red-400 transition-all">
            <div class="absolute top-0 inset-x-0 h-1 bg-[#C71D21]"></div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-[#4B5C66]">Absent (no leave)</span>
                <span class="w-7 h-7 rounded-lg bg-[#FDE3E3] text-[#9F1619] flex items-center justify-center shrink-0">
                    <x-icon name="user-x" class="w-4 h-4" />
                </span>
            </div>
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl sm:text-3xl font-black text-[#9F1619] tabular-nums tracking-tight">{{ $absentToday }}</span>
            </div>
            <p class="text-[11px] font-semibold text-[#4B5C66] mt-1">
                Unexcused absences
            </p>
        </div>

        <!-- KPI 4: On leave -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#DDE4E9] shadow-xs relative overflow-hidden group hover:border-blue-400 transition-all">
            <div class="absolute top-0 inset-x-0 h-1 bg-[#1E4E8C]"></div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-[#4B5C66]">On leave</span>
                <span class="w-7 h-7 rounded-lg bg-[#E0ECFB] text-[#1E4E8C] flex items-center justify-center shrink-0">
                    <x-icon name="calendar-days" class="w-4 h-4" />
                </span>
            </div>
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl sm:text-3xl font-black text-[#1E4E8C] tabular-nums tracking-tight">{{ $leaveToday }}</span>
            </div>
            <p class="text-[11px] font-semibold text-[#4B5C66] mt-1">
                Approved leaves today
            </p>
        </div>

        <!-- KPI 5: On night shift -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#DDE4E9] shadow-xs relative overflow-hidden group hover:border-indigo-400 transition-all col-span-2 sm:col-span-1">
            <div class="absolute top-0 inset-x-0 h-1 bg-[#032E42]"></div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-[#4B5C66]">On night shift</span>
                <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-700 flex items-center justify-center shrink-0">
                    <x-icon name="moon" class="w-4 h-4" />
                </span>
            </div>
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl sm:text-3xl font-black text-[#032E42] tabular-nums tracking-tight">{{ $nightAttendanceCount }}</span>
            </div>
            <p class="text-[11px] font-semibold text-[#4B5C66] mt-1">
                Overnight deployments
            </p>
        </div>

    </div>

    <!-- 3. ROW: LEFT = ATTENDANCE LAST 7 DAYS (STACKED BARS) | RIGHT = WAITING FOR YOU (APPROVAL QUEUE) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        
        <!-- Left: Stacked Bars Chart (7 days) -->
        <div class="lg:col-span-7 xl:col-span-7 bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 mb-4 border-b border-[#DDE4E9]">
                <div>
                    <h2 class="text-base font-extrabold text-[#16232B] flex items-center gap-2">
                        <x-icon name="bar-chart-3" class="w-4 h-4 text-[#C71D21]" />
                        <span>Attendance, last 7 days</span>
                    </h2>
                    <p class="text-xs text-[#4B5C66] mt-0.5">Daily breakdown of on-time present vs late arrivals</p>
                </div>
                <!-- Legend -->
                <div class="flex items-center gap-3 text-xs font-semibold text-[#4B5C66]">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-[#032E42] dark:bg-[#10B981]"></span>
                        <span>Present</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-[#F59E0B]"></span>
                        <span>Late</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-[#3B82F6]"></span>
                        <span>Leave</span>
                    </div>
                </div>
            </div>

            <!-- Canvas Container -->
            <div class="h-64 sm:h-72 relative w-full">
                <canvas id="attendanceTrendChart"></canvas>
            </div>
        </div>

        <!-- Right: Waiting for you approval queue -->
        <div class="lg:col-span-5 xl:col-span-5 bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs flex flex-col h-full min-h-[360px]">
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-[#DDE4E9] gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-[#16232B] flex items-center gap-2">
                        <x-icon name="inbox" class="w-4 h-4 text-[#C71D21]" />
                        <span>Waiting for you ({{ $totalPendingApprovals }})</span>
                    </h2>
                    <p class="text-xs text-[#4B5C66] mt-0.5">Approval queue requiring action</p>
                </div>
                @if($totalPendingApprovals > 0)
                    <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-[#FDE8E8] text-[#9F1619] border border-[#EADFD8]">
                        {{ $totalPendingApprovals }} pending
                    </span>
                @else
                    <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Clear
                    </span>
                @endif
            </div>

            <!-- List of Pending Items -->
            <div class="space-y-3 flex-1 overflow-y-auto max-h-[320px] pr-1">
                @if($totalPendingApprovals === 0)
                    <div class="h-full flex flex-col items-center justify-center py-10 text-center">
                        <div class="w-10 h-10 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mb-2">
                            <x-icon name="check-check" class="w-5 h-5" />
                        </div>
                        <p class="text-xs font-bold text-[#16232B]">All caught up!</p>
                        <p class="text-[11px] text-[#4B5C66] mt-0.5">No pending approvals waiting for your review.</p>
                    </div>
                @else
                    <!-- Pending Leaves -->
                    @foreach($pendingLeaveList as $pl)
                        <div class="p-3 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider bg-blue-100 text-blue-800">
                                        Leave
                                    </span>
                                    <span class="text-xs font-bold text-[#16232B] truncate">{{ $pl->employee?->full_name ?? 'Employee' }}</span>
                                </div>
                                <p class="text-[11px] text-[#4B5C66] mt-0.5" title="{{ $pl->reason }}">
                                    {{ $pl->leaveType->name ?? 'Leave' }} &bull; {{ $pl->days }} day(s) ({{ \Carbon\Carbon::parse($pl->start_date)->format('M d') }} - {{ \Carbon\Carbon::parse($pl->end_date)->format('M d') }}) &bull; <span class="italic text-slate-500">{{ Str::limit($pl->reason, 25) }}</span>
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-center">
                                <form action="{{ route('admin.leave.updateStatus', $pl) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <button type="button" 
                                            data-confirm-modal
                                            data-variant="success"
                                            data-icon="log-in"
                                            data-title="Approve leave request?"
                                            data-message="Approve leave for {{ addslashes($pl->employee?->full_name ?? 'this employee') }}? The days will be recorded as approved leave on the attendance ledger."
                                            data-confirm-text="Approve Leave"
                                            data-cancel-text="Cancel"
                                            data-employee-name="{{ $pl->employee?->full_name }}"
                                            data-employee-code="{{ $pl->employee?->employee_id }}"
                                            class="px-2.5 py-1 text-xs font-bold rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition-colors cursor-pointer">
                                        Approve
                                    </button>
                                </form>
                                <form action="{{ route('admin.leave.updateStatus', $pl) }}" method="POST" onsubmit="let r = prompt('Reason for rejection (the employee will see this):'); if (!r || !r.trim()) return false; this.querySelector('input[name=admin_notes]').value = r.trim(); return true;">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="rejected">
                                    <input type="hidden" name="admin_notes" value="">
                                    <button type="submit" class="px-2.5 py-1 text-xs font-bold rounded-lg bg-rose-50 hover:bg-rose-100 text-[#9F1619] border border-rose-200 transition-colors cursor-pointer">
                                        Reject
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach

                    <!-- Pending Overtime -->
                    @foreach($pendingOvertimeList as $pot)
                        <div class="p-3 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider bg-purple-100 text-purple-800">
                                        Overtime
                                    </span>
                                    <span class="text-xs font-bold text-[#16232B] truncate">{{ $pot->employee?->full_name ?? 'Employee' }}</span>
                                </div>
                                <p class="text-[11px] text-[#4B5C66] mt-0.5">
                                    {{ format_hours_hm($pot->overtime_hours) }} &bull; Date: {{ \Carbon\Carbon::parse($pot->date)->format('M d, Y') }}
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-center">
                                <form action="{{ route('admin.overtime.updateStatus', $pot) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <button type="button" 
                                            data-confirm-modal
                                            data-variant="success"
                                            data-icon="log-in"
                                            data-title="Approve overtime?"
                                            data-message="Approve {{ $pot->overtime_hours }} overtime hour(s) for {{ addslashes($pot->employee?->full_name ?? 'this employee') }}? The hours will be credited to overtime pay."
                                            data-confirm-text="Approve Overtime"
                                            data-cancel-text="Cancel"
                                            data-employee-name="{{ $pot->employee?->full_name }}"
                                            data-employee-code="{{ $pot->employee?->employee_id }}"
                                            class="px-2.5 py-1 text-xs font-bold rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition-colors cursor-pointer">
                                        Approve
                                    </button>
                                </form>
                                <form action="{{ route('admin.overtime.updateStatus', $pot) }}" method="POST" onsubmit="let r = prompt('Reason for rejection (the employee will see this):'); if (!r || !r.trim()) return false; return true;">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="rejected">
                                    <button type="submit" class="px-2.5 py-1 text-xs font-bold rounded-lg bg-rose-50 hover:bg-rose-100 text-[#9F1619] border border-rose-200 transition-colors cursor-pointer">
                                        Reject
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach

                    <!-- Pending Extra Work -->
                    @foreach($pendingExtraList as $pew)
                        <div class="p-3 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider bg-amber-100 text-amber-800">
                                        Extra work
                                    </span>
                                    <span class="text-xs font-bold text-[#16232B] truncate">{{ $pew->employee?->full_name ?? 'Employee' }}</span>
                                </div>
                                <p class="text-[11px] text-[#4B5C66] mt-0.5">
                                    {{ $pew->formatted_duration }} &bull; {{ \Carbon\Carbon::parse($pew->work_date)->format('M d') }} ({{ $pew->reason }})
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-center">
                                <form action="{{ route('admin.extra-work.updateStatus', $pew) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <button type="button" 
                                            data-confirm-modal
                                            data-variant="success"
                                            data-icon="log-in"
                                            data-title="Approve extra work?"
                                            data-message="Approve extra work for {{ addslashes($pew->employee?->full_name ?? 'this employee') }}? {{ $pew->formatted_duration }} will be credited to attendance and payroll."
                                            data-confirm-text="Approve Extra Work"
                                            data-cancel-text="Cancel"
                                            data-employee-name="{{ $pew->employee?->full_name }}"
                                            class="px-2.5 py-1 text-xs font-bold rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition-colors cursor-pointer">
                                        Approve
                                    </button>
                                </form>
                                <form action="{{ route('admin.extra-work.updateStatus', $pew) }}" method="POST" onsubmit="let r = prompt('Reason for rejection (the employee will see this):'); if (!r || !r.trim()) return false; this.querySelector('input[name=admin_notes]').value = r.trim(); return true;">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="rejected">
                                    <input type="hidden" name="admin_notes" value="">
                                    <button type="submit" class="px-2.5 py-1 text-xs font-bold rounded-lg bg-rose-50 hover:bg-rose-100 text-[#9F1619] border border-rose-200 transition-colors cursor-pointer">
                                        Reject
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            <!-- Queue Footer Note -->
            <p class="text-[11px] text-[#4B5C66] mt-3 pt-2.5 border-t border-[#DDE4E9] italic flex items-center gap-1.5">
                <x-icon name="info" class="w-3.5 h-3.5 text-[#4B5C66] shrink-0" />
                <span>Rejecting asks you for a reason, which the employee can see.</span>
            </p>
        </div>

    </div>

    <!-- REMOTE & EXTRA WORK SECTION (DUAL LEDGER) -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-[#DDE4E9] mb-5 gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#C71D21] shrink-0"></span>
                    <h3 class="text-sm sm:text-base font-extrabold text-[#16232B] tracking-tight">Remote &amp; Extra Work Ledger &bull; Dual Work Tracking</h3>
                    @if($pendingExtraWorksCount > 0)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                            {{ $pendingExtraWorksCount }} Pending Approval
                        </span>
                    @endif
                </div>
                <p class="text-[11px] sm:text-xs text-[#4B5C66] mt-1 max-w-2xl">
                    Tracks work performed outside standard scheduled office presence (e.g. employee works at office 8am–5pm and from home 8pm–10pm). Extra hours remain strictly isolated from normal office attendance until approved.
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('admin.extra-work.index') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-[#C71D21] hover:bg-[#9F1619] text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                    <x-icon name="house" class="w-3.5 h-3.5" />
                    <span>Manage Extra Work ({{ $pendingExtraWorksCount }})</span>
                </a>
            </div>
        </div>

        @if($todayExtraWorks->isNotEmpty())
            <!-- Employee Work Breakdown Cards -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 sm:gap-5">
                @foreach($todayExtraWorks->groupBy('employee_id') as $empId => $works)
                    @php
                        $emp = $works->first()->employee;
                        $officeAtt = ($todayAttendancesByEmployee ?? collect())->get($empId);
                        $officeHours = (float) ($officeAtt?->working_hours ?? 0);
                        $totalExtraHours = (float) $works->sum('duration_hours');
                        $approvedExtraHours = (float) $works->where('status', 'approved')->sum('duration_hours');
                        $hasPending = $works->contains('status', 'pending');
                    @endphp
                    <div class="bg-[#F4F6F8] rounded-2xl border border-[#DDE4E9] p-4 sm:p-5 flex flex-col justify-between">
                        <!-- Employee Header -->
                        <div class="flex items-center justify-between pb-3 border-b border-[#DDE4E9] gap-2">
                            <div class="flex items-center gap-3 min-w-0">
                                <img src="{{ $emp->avatar_url }}" alt="{{ $emp->full_name }}" loading="lazy" decoding="async" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl object-cover ring-1 ring-[#DDE4E9] shrink-0">
                                <div class="min-w-0">
                                    <h4 class="font-bold text-[#16232B] text-xs sm:text-sm truncate">{{ $emp->full_name }}</h4>
                                    <p class="text-[10px] sm:text-[11px] text-[#4B5C66] tabular-nums font-medium truncate">{{ $emp->employee_id }} &bull; {{ $emp->job_position }}</p>
                                </div>
                            </div>
                            <span class="px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full text-[10px] sm:text-xs font-bold shrink-0 {{ $hasPending ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $hasPending ? 'Action Required' : 'Reviewed' }}
                            </span>
                        </div>

                        <!-- Side by Side Breakdown Table -->
                        <div class="mt-3 -mx-4 sm:mx-0 px-4 sm:px-0 overflow-x-auto">
                            <table class="w-full min-w-[420px] text-left text-xs">
                                <thead class="text-[#4B5C66] font-bold uppercase text-[10px] border-b border-[#DDE4E9]">
                                    <tr>
                                        <th class="py-2">Work Type</th>
                                        <th class="py-2">Time</th>
                                        <th class="py-2 text-right">Hours</th>
                                        <th class="py-2 text-center">Status</th>
                                        <th class="py-2 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#DDE4E9]">
                                    <!-- Office Row -->
                                    <tr class="text-[#16232B]">
                                        <td class="py-2.5 font-sans font-bold flex items-center gap-1.5">
                                            <x-icon name="briefcase-business" class="w-4 h-4 text-[#4B5C66]" /> Office
                                        </td>
                                        <td class="py-2.5 tabular-nums">
                                            {{ $officeAtt && $officeAtt->check_in ? \Carbon\Carbon::parse($officeAtt->check_in)->format('g:i A') : '8:00 AM' }} &ndash; {{ $officeAtt && $officeAtt->check_out ? \Carbon\Carbon::parse($officeAtt->check_out)->format('g:i A') : ($officeAtt && $officeAtt->check_in ? 'In Progress' : '5:00 PM') }}
                                        </td>
                                        <td class="py-2.5 text-right font-bold text-[#16232B] tabular-nums">
                                            {{ number_format($officeHours, 1) }}h
                                        </td>
                                        <td class="py-2.5 text-center font-sans">
                                            @php
                                                $hasRealOfficeCheckIn = $officeAtt && ! empty($officeAtt->check_in) && ($officeAtt->work_location ?? 'office') !== 'remote';
                                                $officeCardStatus = ($isWeekend ?? false) && ! $hasRealOfficeCheckIn
                                                    ? 'Off_day'
                                                    : ($officeAtt ? ucfirst($officeAtt->status) : 'Present');
                                            @endphp
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                {{ $officeCardStatus }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 text-right font-sans text-[#4B5C66] text-[11px]">
                                            Office Log
                                        </td>
                                    </tr>

                                    <!-- Extra Work Rows -->
                                    @foreach($works as $ew)
                                        @php
                                            $tb = $ew->type_badge;
                                            $sb = $ew->status_badge;
                                        @endphp
                                        <tr class="text-[#16232B] bg-white/70">
                                            <td class="py-2.5 font-sans font-bold flex items-center gap-1.5">
                                                <x-icon :name="$ew->work_type === 'remote_work' ? 'house' : ($ew->work_type === 'night_work' ? 'moon' : 'clock')" class="w-4 h-4 {{ $tb['text'] }}" /> {{ $tb['label'] }}
                                            </td>
                                            <td class="py-2.5 tabular-nums">
                                                {{ \Carbon\Carbon::parse($ew->start_time)->format('g:i A') }} &ndash; {{ \Carbon\Carbon::parse($ew->end_time)->format('g:i A') }}
                                            </td>
                                            <td class="py-2.5 text-right font-bold tabular-nums {{ $ew->status === 'approved' ? 'text-emerald-700' : 'text-amber-700' }}">
                                                {{ number_format((float) $ew->duration_hours, 1) }}h
                                            </td>
                                            <td class="py-2.5 text-center font-sans">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $sb['bg'] }} {{ $sb['text'] }} border {{ $sb['border'] }}">
                                                    {{ $sb['label'] }}
                                                </span>
                                            </td>
                                            <td class="py-2.5 text-right font-sans">
                                                @if($ew->status === 'pending')
                                                    <div class="flex items-center justify-end gap-1">
                                                        <form action="{{ route('admin.extra-work.updateStatus', $ew) }}" method="POST">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="approved">
                                                            <button type="button" 
                                                                    data-confirm-modal
                                                                    data-variant="success"
                                                                    data-icon="log-in"
                                                                    data-title="Approve extra work?"
                                                                    data-message="Approve extra work for {{ addslashes($ew->employee?->full_name ?? 'this employee') }}? {{ $ew->formatted_duration }} will be credited."
                                                                    data-confirm-text="Approve Extra Work"
                                                                    data-cancel-text="Cancel"
                                                                    data-employee-name="{{ $ew->employee?->full_name }}"
                                                                    class="px-2 py-0.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold cursor-pointer">
                                                                Approve
                                                            </button>
                                                        </form>
                                                        <form action="{{ route('admin.extra-work.updateStatus', $ew) }}" method="POST" onsubmit="let r = prompt('Reason for rejection:'); if (!r || !r.trim()) return false; this.querySelector('input[name=admin_notes]').value = r.trim(); return true;">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="rejected">
                                                            <input type="hidden" name="admin_notes" value="">
                                                            <button type="submit" class="px-2 py-0.5 rounded bg-rose-100 hover:bg-rose-200 text-rose-800 text-[10px] font-bold cursor-pointer">
                                                                Reject
                                                            </button>
                                                        </form>
                                                    </div>
                                                @else
                                                    <span class="text-[11px] text-[#4B5C66] font-sans italic">Actioned</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach

                                    <!-- Total Row -->
                                    <tr class="border-t-2 border-[#DDE4E9] font-bold bg-[#F4F6F8]">
                                        <td class="py-2.5 font-sans font-black text-[#16232B] uppercase text-[11px]">
                                            Total
                                        </td>
                                        <td class="py-2.5 font-sans text-[11px] text-[#4B5C66]">
                                            Combined Workforce
                                        </td>
                                        <td class="py-2.5 text-right font-bold text-[#16232B] text-sm tabular-nums">
                                            {{ number_format($officeHours + $totalExtraHours, 1) }}h
                                        </td>
                                        <td colspan="2" class="py-2.5 text-right font-sans text-[10px] text-[#4B5C66]">
                                            <span>{{ number_format($officeHours, 1) }}h Office + {{ number_format($totalExtraHours, 1) }}h Extra</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Rule Notice -->
                        <div class="mt-3 pt-2 border-t border-[#DDE4E9] flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[10px] text-[#4B5C66]">
                            <span class="flex items-center gap-1.5"><x-icon name="shield-check" class="w-3.5 h-3.5 text-[#4B5C66] shrink-0" /> Extra hours are isolated from normal office attendance</span>
                            <span class="font-bold text-[#16232B]">{{ $approvedExtraHours > 0 ? number_format($approvedExtraHours, 1) . 'h Approved' : 'Awaiting Approval' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <!-- Explanatory Empty State with Sample Rule Matrix -->
            <div class="p-6 rounded-2xl bg-[#F4F6F8] border border-[#DDE4E9] text-center">
                <div class="max-w-md mx-auto space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-red-50 text-[#C71D21] flex items-center justify-center mx-auto text-lg">
                        <x-icon name="house" class="w-5 h-5 text-[#C71D21]" />
                    </div>
                    <h4 class="text-sm font-bold text-[#16232B]">No Extra Work Logged For This Date</h4>
                    <p class="text-xs text-[#4B5C66] leading-relaxed">
                        When employees work after office hours from home (e.g. 8:00 PM &ndash; 10:00 PM), their records appear here separated from physical office attendance until approved.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('admin.extra-work.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#C71D21] hover:underline">
                            <span>Open Remote & Extra Work Management</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- 4. LIVE ATTENDANCE TABLE & FILTERS -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-xs overflow-hidden">
        
        <!-- Header & Filter Bar -->
        <div class="p-5 sm:p-6 border-b border-[#DDE4E9] flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-extrabold text-[#16232B] flex items-center gap-2">
                    <x-icon name="users" class="w-4 h-4 text-[#C71D21]" />
                    <span>Live attendance</span>
                </h2>
                <p class="text-xs text-[#4B5C66] mt-0.5">Real-time daily log with edit actions and shift toggles</p>
            </div>

            <!-- Filter Controls Form -->
            <form action="{{ route('admin.dashboard') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
                <!-- Date Picker -->
                <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-xs font-medium">
                    <x-icon name="calendar" class="w-3.5 h-3.5 text-[#4B5C66] shrink-0" />
                    <input type="date" name="date" value="{{ $todayDateStr }}" class="bg-transparent border-0 text-xs font-bold text-[#16232B] focus:ring-0 p-0 cursor-pointer">
                </div>

                <!-- Status Filter -->
                <select name="status" class="px-3 py-1.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-xs font-medium text-[#16232B] focus:ring-1 focus:ring-[#C71D21] cursor-pointer">
                    <option value="">All Statuses</option>
                    <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>Present</option>
                    <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>Late</option>
                    <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>Absent</option>
                    <option value="leave" {{ request('status') === 'leave' ? 'selected' : '' }}>On Leave</option>
                    <option value="wfh" {{ request('status') === 'wfh' ? 'selected' : '' }}>Work From Home (WFH)</option>
                    <option value="hybrid" {{ request('status') === 'hybrid' ? 'selected' : '' }}>Hybrid Work (HYB)</option>
                    <option value="holiday_worked" {{ request('status') === 'holiday_worked' ? 'selected' : '' }}>Holiday Worked</option>
                    <option value="off_day" {{ request('status') === 'off_day' ? 'selected' : '' }}>Weekend Off</option>
                </select>

                <!-- Shift Filter -->
                <select name="shift_id" class="px-3 py-1.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-xs font-medium text-[#16232B] focus:ring-1 focus:ring-[#C71D21] cursor-pointer">
                    <option value="">All Shifts</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>

                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-[#032E42] hover:bg-[#043850] text-white text-xs font-bold transition-colors cursor-pointer">
                    Filter
                </button>
                @if(request()->hasAny(['date', 'status', 'shift_id']))
                    <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 rounded-xl border border-[#DDE4E9] text-[#4B5C66] hover:bg-[#F4F6F8] text-xs font-semibold transition-colors">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Attendance Data Table (14px Table Text, Hairline Dividers, Responsive Container) -->
        <div class="overflow-x-auto w-full">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-[#DDE4E9] bg-[#F4F6F8]/70 text-[#4B5C66] text-xs font-semibold uppercase tracking-wider">
                        <th class="px-4 sm:px-6 py-3.5">Employee</th>
                        <th class="px-3 sm:px-4 py-3.5 text-center">Shift</th>
                        <th class="px-3 sm:px-4 py-3.5">Clock In</th>
                        <th class="px-3 sm:px-4 py-3.5">Clock Out</th>
                        <th class="px-3 sm:px-4 py-3.5 text-center">Duration</th>
                        <th class="px-3 sm:px-4 py-3.5 text-center">Status</th>
                        <th class="px-4 sm:px-6 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DDE4E9]">
                    @forelse($recentAttendance as $att)
                        @php
                            $badge = $att->status_badge;
                            $displayStatus = $att->status;
                            $displayLabel = $badge['label'] ?? null;
                            $hasNoOfficeLog = ! $att->check_in && ! $att->check_out && (float) $att->working_hours <= 0;
                            if ($hasNoOfficeLog && (($att->work_location ?? 'office') === 'remote' || $att->status === 'present')) {
                                if (! empty($todayHoliday)) {
                                    $displayStatus = 'holiday';
                                    $displayLabel = 'Holiday';
                                } elseif (($isWeekend ?? false) || ($att->attendance_date && \Carbon\Carbon::parse($att->attendance_date)->isWeekend())) {
                                    $displayStatus = 'off_day';
                                    $displayLabel = 'Weekend Off';
                                }
                            }
                        @endphp
                        <tr class="hover:bg-[#F4F6F8]/60 transition-colors">
                            
                            <!-- Employee Column -->
                            <td class="px-4 sm:px-6 py-3.5 align-middle">
                                @if($att->employee)
                                <div class="flex items-center gap-2.5 sm:gap-3">
                                    <div class="relative shrink-0">
                                        <img src="{{ $att->employee->avatar_url }}" alt="{{ $att->employee->full_name }}" loading="lazy" decoding="async" class="w-9 h-9 rounded-full object-cover border border-[#DDE4E9]">
                                        <span class="w-2.5 h-2.5 rounded-full absolute -bottom-0.5 -right-0.5 {{ $att->check_in && !$att->check_out ? 'bg-emerald-500' : ($att->check_out ? 'bg-indigo-500' : 'bg-slate-400') }}"></span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('admin.employees.show', $att->employee) }}" class="font-bold text-[#16232B] hover:text-[#C71D21] transition-colors truncate block text-sm">
                                            {{ $att->employee->full_name }}
                                        </a>
                                        <div class="flex items-center gap-1.5 text-xs text-[#4B5C66]">
                                            <span class="font-mono text-[11px]">{{ $att->employee->employee_id }}</span>
                                            <span>&bull;</span>
                                            <span>{{ $att->employee->job_position }}</span>
                                        </div>
                                    </div>
                                </div>
                                @else
                                <span class="text-xs text-[#4B5C66] italic">Unknown Employee</span>
                                @endif
                            </td>

                            <!-- Shift & Quick Toggles -->
                            <td class="px-3 sm:px-4 py-3.5 text-center align-middle">
                                <div class="flex items-center justify-center gap-1.5">
                                    <!-- Day Shift Toggle -->
                                    <form action="{{ route('admin.attendance.toggleDayShift', $att) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="button" 
                                                data-confirm-modal
                                                data-variant="warning"
                                                data-icon="sun"
                                                data-title="{{ $att->is_day_shift ? 'Remove Day Shift for ' . addslashes($att->employee?->full_name ?? 'this employee') . '?' : 'Assign Day Shift to ' . addslashes($att->employee?->full_name ?? 'this employee') . '?' }}"
                                                data-message="{{ $att->is_day_shift ? 'This will remove the active Day Shift designation for ' . addslashes($att->employee?->full_name ?? 'this employee') . ' today.' : 'This will assign Day Shift status to ' . addslashes($att->employee?->full_name ?? 'this employee') . ' for today.' }}"
                                                data-confirm-text="{{ $att->is_day_shift ? 'Remove Day Shift' : 'Assign Day Shift' }}"
                                                data-cancel-text="Cancel"
                                                data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                class="w-7 h-7 rounded-lg inline-flex items-center justify-center transition-all cursor-pointer {{ $att->is_day_active ? 'bg-amber-400 text-amber-950 dark:text-[#1A1200] font-bold shadow-2xs ring-2 ring-amber-300 dark:ring-amber-400/50' : 'bg-[#F4F6F8] text-[#4B5C66] dark:bg-[#1B3543] dark:text-[#E2E8F0] hover:bg-amber-50 hover:text-amber-700 border border-[#DDE4E9] dark:border-[#2E5060]' }}"
                                                title="Day Shift: {{ $att->is_day_active ? 'Completed (Active)' : ($att->is_day_shift ? ($att->check_in ? 'In Progress (Punch Out Pending)' : 'Assigned') : 'Inactive') }}">
                                            <x-icon name="sun" class="w-3.5 h-3.5" />
                                        </button>
                                    </form>

                                    <!-- Night Shift Toggle -->
                                    <form action="{{ route('admin.attendance.toggleNightShift', $att) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="button" 
                                                data-confirm-modal
                                                data-variant="warning"
                                                data-icon="moon"
                                                data-title="{{ $att->is_night_shift ? 'Deactivate Night Shift for ' . addslashes($att->employee?->full_name ?? 'this employee') . '?' : 'Manually activate Night Shift for ' . addslashes($att->employee?->full_name ?? 'this employee') . '?' }}"
                                                data-message="{{ $att->is_night_shift ? 'This will deactivate the Night Shift designation for ' . addslashes($att->employee?->full_name ?? 'this employee') . '.' : 'This will record and activate Night Shift for ' . addslashes($att->employee?->full_name ?? 'this employee') . ' today.' }}"
                                                data-confirm-text="{{ $att->is_night_shift ? 'Deactivate Shift' : 'Activate Night Shift' }}"
                                                data-cancel-text="Cancel"
                                                data-employee-name="{{ $att->employee?->full_name ?? 'Employee' }}"
                                                data-employee-code="{{ $att->employee?->employee_id ?? 'EMP' }}"
                                                data-employee-title="{{ $att->employee?->job_position ?? $att->employee?->shift?->name ?? 'Staff' }}"
                                                data-employee-avatar="{{ $att->employee?->avatar_url }}"
                                                data-employee-initials="{{ $att->employee ? mb_strtoupper(mb_substr($att->employee->full_name, 0, 1)) : '?' }}"
                                                class="w-7 h-7 rounded-lg inline-flex items-center justify-center transition-all cursor-pointer {{ $att->is_night_shift ? 'bg-indigo-600 text-white font-bold shadow-2xs ring-1 dark:ring-indigo-400/60' : 'bg-[#F4F6F8] text-[#4B5C66] dark:bg-[#1B3543] dark:text-[#E2E8F0] hover:bg-indigo-50 hover:text-indigo-700 border border-[#DDE4E9] dark:border-[#2E5060]' }}"
                                                title="Night Shift: {{ $att->is_night_shift ? 'Active' : 'Inactive' }}">
                                            <x-icon name="moon" class="w-3.5 h-3.5" />
                                        </button>
                                    </form>
                                </div>
                            </td>

                            <!-- Clock In -->
                            <td class="px-3 sm:px-4 py-3.5 align-middle">
                                @if($att->check_in)
                                    <span class="font-bold text-[#16232B] font-mono text-xs block">{{ $att->formatted_check_in }}</span>
                                    @if($att->late_minutes > 0)
                                        <span class="text-[10px] font-bold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200 mt-0.5 inline-block">
                                            +{{ format_minutes_hm($att->late_minutes) }} late
                                        </span>
                                    @else
                                        <span class="text-[10px] font-semibold text-emerald-700">On time</span>
                                    @endif
                                @else
                                    <span class="text-xs text-[#4B5C66]/60 italic">&mdash;</span>
                                @endif
                            </td>

                            <!-- Clock Out -->
                            <td class="px-3 sm:px-4 py-3.5 align-middle">
                                @if($att->check_out)
                                    <span class="font-bold text-[#16232B] font-mono text-xs block">{{ $att->formatted_check_out }}</span>
                                    @if($att->early_departure_minutes > 0)
                                        <span class="text-[10px] font-bold text-rose-700 bg-rose-50 px-1.5 py-0.5 rounded border border-rose-200 mt-0.5 inline-block">
                                            -{{ format_minutes_hm($att->early_departure_minutes) }} early
                                        </span>
                                    @endif
                                @else
                                    @if($att->check_in)
                                        <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            On duty
                                        </span>
                                    @else
                                        <span class="text-xs text-[#4B5C66]/60 italic">&mdash;</span>
                                    @endif
                                @endif
                            </td>

                            <!-- Duration -->
                            <td class="px-3 sm:px-4 py-3.5 text-center align-middle font-mono text-xs font-semibold text-[#16232B]">
                                {{ $att->check_in ? $att->formatted_duration : '—' }}
                                @if($att->overtime_hours > 0)
                                    <span class="block text-[10px] font-bold text-purple-700 mt-0.5">+{{ format_hours_hm($att->overtime_hours) }} OT</span>
                                @endif
                            </td>

                            <!-- Status Chip -->
                            <td class="px-3 sm:px-4 py-3.5 text-center align-middle">
                                <x-status-chip :status="$displayStatus" :label="$displayLabel" />
                            </td>

                            <!-- Actions Column -->
                            <td class="px-4 sm:px-6 py-3.5 text-right align-middle">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.attendance.edit', $att) }}" 
                                       class="px-2.5 py-1.5 rounded-lg border border-[#DDE4E9] bg-white hover:bg-[#F4F6F8] text-xs font-bold text-[#16232B] transition-colors inline-flex items-center gap-1"
                                       title="Edit record">
                                        <x-icon name="pencil" class="w-3.5 h-3.5 text-[#4B5C66]" />
                                        <span>Edit</span>
                                    </a>
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-[#4B5C66] text-xs">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-10 h-10 rounded-full bg-[#F4F6F8] border border-[#DDE4E9] text-[#4B5C66] flex items-center justify-center mx-auto">
                                        <x-icon name="clipboard-list" class="w-5 h-5 text-[#4B5C66]" />
                                    </div>
                                    <p class="font-bold text-[#16232B]">No attendance entries found</p>
                                    <p class="text-[11px] text-[#4B5C66]">No attendance records match the selected date or filter criteria.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($recentAttendance->hasPages())
            <div class="p-4 border-t border-[#DDE4E9] bg-[#F4F6F8]/50">
                {{ $recentAttendance->links() }}
            </div>
        @endif
    </div>

    <!-- 5. SECONDARY ANALYTICS (Preserved: Day/Night Shift Volume, Status Donut, Overtime Trend) -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-[#DDE4E9]">
            <div>
                <h3 class="text-sm sm:text-base font-extrabold text-[#16232B] flex items-center gap-2">
                    <x-icon name="pie-chart" class="w-4 h-4 text-[#032E42]" />
                    <span>Operational Distribution &amp; Workload Trends</span>
                </h3>
                <p class="text-xs text-[#4B5C66] mt-0.5">Shift deployment volumes, daily attendance composition, and 7-day overtime volume</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
            <!-- Day vs Night Shift Distribution -->
            <div class="p-4 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#4B5C66] mb-2 flex items-center gap-1.5">
                    <x-icon name="sun-medium" class="w-3.5 h-3.5 text-amber-600" />
                    <span>Day vs Night Shift</span>
                </h4>
                <div class="h-44 relative">
                    <canvas id="dayNightChart"></canvas>
                </div>
            </div>

            <!-- Status Distribution Donut -->
            <div class="p-4 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#4B5C66] mb-2 flex items-center gap-1.5">
                    <x-icon name="pie-chart" class="w-3.5 h-3.5 text-emerald-600" />
                    <span>Status Composition</span>
                </h4>
                <div class="h-44 relative">
                    <canvas id="statusPieChart"></canvas>
                </div>
            </div>

            <!-- Overtime Trend -->
            <div class="p-4 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#4B5C66] mb-2 flex items-center gap-1.5">
                    <x-icon name="timer" class="w-3.5 h-3.5 text-purple-600" />
                    <span>Overtime Hours Trend</span>
                </h4>
                <div class="h-44 relative">
                    <canvas id="overtimeChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- 6. TASK TRACKER OVERVIEW WIDGET (Preserved for TaskTrackerTest) -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-[#DDE4E9]">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-red-50 text-[#C71D21] flex items-center justify-center border border-red-100">
                    <x-icon name="check-square" class="w-4 h-4 text-[#C71D21]" />
                </div>
                <div>
                    <h3 class="text-base font-extrabold text-[#16232B] flex items-center gap-2">
                        <span>Task Tracker Overview</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">Integrated</span>
                    </h3>
                    <p class="text-xs text-[#4B5C66]">Live operational workload and delivery metrics across projects.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('tasktracker.workload') }}" class="px-3.5 py-2 bg-[#F4F6F8] hover:bg-slate-200 text-[#16232B] rounded-xl text-xs font-bold border border-[#DDE4E9] transition-colors">
                    Team Workload
                </a>
                <a href="{{ route('tasktracker.dashboard') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#C71D21] hover:bg-[#9F1619] text-white rounded-xl text-xs font-bold shadow-sm transition-all">
                    <span>Task Hub &rarr;</span>
                </a>
            </div>
        </div>

        @if(isset($taskMetrics))
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5 pt-4">
                <div class="p-3.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#4B5C66]">Total Tasks</span>
                    <p class="text-xl font-black text-[#16232B] tabular-nums mt-0.5">{{ $taskMetrics['total_tasks'] ?? 0 }}</p>
                </div>
                <div class="p-3.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#4B5C66]">Completed</span>
                    <p class="text-xl font-black text-emerald-700 tabular-nums mt-0.5">{{ $taskMetrics['completed_tasks'] ?? 0 }}</p>
                </div>
                <div class="p-3.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#4B5C66]">In Progress</span>
                    <p class="text-xl font-black text-blue-700 tabular-nums mt-0.5">{{ $taskMetrics['in_progress_tasks'] ?? 0 }}</p>
                </div>
                <div class="p-3.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#4B5C66]">Overdue</span>
                    <p class="text-xl font-black text-rose-700 tabular-nums mt-0.5">{{ $taskMetrics['overdue_tasks'] ?? 0 }}</p>
                </div>
            </div>
        @endif
    </div>

    <!-- 7. MONTHLY SUMMARY WIDGET (Preserved for ExtraWorkMonthlySummaryTest) -->
    @if(isset($dashboardMonthlySummary))
        <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs">
            <div class="flex items-center justify-between pb-3 border-b border-[#DDE4E9] mb-4">
                <div>
                    <h3 class="text-base font-extrabold text-[#16232B] flex items-center gap-2">
                        <x-icon name="calendar-range" class="w-4 h-4 text-[#C71D21]" />
                        <span>Monthly Summary</span>
                    </h3>
                    <p class="text-xs text-[#4B5C66] mt-0.5">Monthly attendance summary for {{ \Carbon\Carbon::parse($todayDateStr)->format('F Y') }}</p>
                </div>
                <a href="{{ route('admin.reports.monthly') }}" class="text-xs font-bold text-[#C71D21] hover:underline">
                    Detailed View &rarr;
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
                <div class="p-3.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#4B5C66]">Working Days</span>
                    <p class="text-xl font-black text-[#16232B] tabular-nums mt-0.5">{{ $dashboardMonthlySummary['working_days'] ?? 0 }}</p>
                </div>
                <div class="p-3.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#4B5C66]">Days Worked</span>
                    <p class="text-xl font-black text-[#16232B] tabular-nums mt-0.5">{{ $dashboardMonthlySummary['days_worked'] ?? 0 }}</p>
                </div>
                <div class="p-3.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#4B5C66]">Office Hours</span>
                    <p class="text-xl font-black text-[#16232B] tabular-nums mt-0.5">{{ format_hours_hm($dashboardMonthlySummary['office_hours'] ?? 0) }}</p>
                </div>
                <div class="p-3.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#4B5C66]">Extra Hours</span>
                    <p class="text-xl font-black text-[#16232B] tabular-nums mt-0.5">{{ format_hours_hm($dashboardMonthlySummary['extra_hours'] ?? 0) }}</p>
                </div>
                <div class="p-3.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#4B5C66]">Overtime Hours</span>
                    <p class="text-xl font-black text-[#16232B] tabular-nums mt-0.5">{{ format_hours_hm($dashboardMonthlySummary['overtime_hours'] ?? 0) }}</p>
                </div>
                <div class="p-3.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#4B5C66]">Attendance Rate</span>
                    <p class="text-xl font-black text-emerald-700 tabular-nums mt-0.5">{{ $dashboardMonthlySummary['attendance_rate'] ?? 0 }}%</p>
                </div>
            </div>
        </div>
    @endif

</div>

<!-- QUICK CLOCK MODAL (Preserved Form & Logic) -->
<div id="quickClockModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-end md:items-center justify-center p-0 md:p-4">
    <div class="bg-white rounded-t-2xl md:rounded-2xl border border-[#DDE4E9] shadow-2xl md:max-w-md w-full p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))] md:p-6 max-h-[90dvh] overflow-y-auto space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-[#DDE4E9]">
            <h3 class="text-base font-extrabold text-[#16232B] flex items-center gap-2">
                <x-icon name="clock" class="w-4 h-4 text-[#C71D21]" />
                <span>Quick Clock &bull; Log Attendance</span>
            </h3>
            <button type="button" onclick="document.getElementById('quickClockModal').classList.add('hidden')" class="text-[#4B5C66] hover:text-[#16232B] p-1 rounded-lg">
                <x-icon name="x" class="w-5 h-5" />
            </button>
        </div>

        <form action="{{ route('admin.attendance.quickClock') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Employee *</label>
                <select name="employee_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-xs font-semibold focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    <option value="">Select Employee</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->full_name }} ({{ $emp->employee_id }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Date *</label>
                <input type="date" name="attendance_date" value="{{ $todayDateStr }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-xs font-semibold focus:bg-white focus:ring-2 focus:ring-red-500/20">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Check In</label>
                    <input type="time" name="check_in" class="w-full px-3.5 py-2.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-xs font-semibold focus:bg-white focus:ring-2 focus:ring-red-500/20">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#16232B] mb-1.5">Check Out</label>
                    <input type="time" name="check_out" class="w-full px-3.5 py-2.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8] text-xs font-semibold focus:bg-white focus:ring-2 focus:ring-red-500/20">
                </div>
            </div>

            <div class="pt-3 flex items-center justify-end gap-2 border-t border-[#DDE4E9]">
                <button type="button" onclick="document.getElementById('quickClockModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-[#DDE4E9] text-xs font-bold text-[#4B5C66] hover:bg-[#F4F6F8] transition-colors cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-[#C71D21] hover:bg-[#9F1619] text-white text-xs font-bold shadow-sm transition-colors cursor-pointer">
                    Save Record
                </button>
            </div>
        </form>
    </div>
</div>

<!-- SCRIPTS: CHART.JS CONFIGURATION -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        
        const isDarkTheme = () => document.documentElement.classList.contains('dark');
        const getTrendPalette = () => {
            const dark = isDarkTheme();
            return {
                present: dark ? '#10B981' : '#032E42',
                late: '#F59E0B',
                leave: dark ? '#60A5FA' : '#3B82F6',
                night: dark ? '#38BDF8' : '#032E42',
                tick: dark ? '#A9C4D5' : '#4B5C66',
                grid: dark ? 'rgba(169, 196, 213, 0.14)' : '#DDE4E9',
                tooltipBg: dark ? '#0B1920' : '#032E42',
            };
        };

        const initPalette = getTrendPalette();

        // 1. ATTENDANCE LAST 7 DAYS STACKED BAR CHART
        const trendEl = document.getElementById('attendanceTrendChart');
        let trendChart = null;
        if (trendEl && window.Chart) {
            trendChart = new Chart(trendEl, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($trendLabels) !!},
                    datasets: [
                        {
                            label: 'Present',
                            data: {!! json_encode($trendPresent) !!},
                            backgroundColor: initPalette.present,
                            borderRadius: 6,
                            borderSkipped: false
                        },
                        {
                            label: 'Late',
                            data: {!! json_encode($trendLate) !!},
                            backgroundColor: initPalette.late,
                            borderRadius: 6,
                            borderSkipped: false
                        },
                        {
                            label: 'Leave',
                            data: {!! json_encode($trendLeave ?? []) !!},
                            backgroundColor: initPalette.leave,
                            borderRadius: 6,
                            borderSkipped: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { intersect: false, mode: 'index' },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: initPalette.tooltipBg,
                            padding: 10,
                            cornerRadius: 8,
                            titleFont: { family: 'Inter', weight: 'bold', size: 12 },
                            bodyFont: { family: 'Inter', size: 11 }
                        }
                    },
                    scales: {
                        x: {
                            stacked: true,
                            grid: { display: false },
                            ticks: { font: { family: 'Inter', size: 11 }, color: initPalette.tick }
                        },
                        y: {
                            stacked: true,
                            beginAtZero: true,
                            ticks: { precision: 0, font: { family: 'Inter', size: 11 }, color: initPalette.tick },
                            grid: { color: initPalette.grid, borderDash: [2, 2] }
                        }
                    }
                }
            });
        }

        // 2. DAY VS NIGHT SHIFT BAR CHART
        const dayNightEl = document.getElementById('dayNightChart');
        let dayNightChart = null;
        if (dayNightEl && window.Chart) {
            dayNightChart = new Chart(dayNightEl, {
                type: 'bar',
                data: {
                    labels: ['Day Shift', 'Night Shift'],
                    datasets: [{
                        data: [{{ $dayAttendanceCount ?? 0 }}, {{ $nightAttendanceCount ?? 0 }}],
                        backgroundColor: [initPalette.late, initPalette.night],
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { family: 'Inter', size: 10 }, color: '#4B5C66' } },
                        y: { beginAtZero: true, ticks: { precision: 0, font: { family: 'Inter', size: 10 }, color: '#4B5C66' }, grid: { color: '#DDE4E9' } }
                    }
                }
            });
        }

        // 3. STATUS DONUT CHART
        const pieEl = document.getElementById('statusPieChart');
        let statusPieChart = null;
        if (pieEl && window.Chart) {
            statusPieChart = new Chart(pieEl, {
                type: 'doughnut',
                data: {
                    labels: ['Present', 'Late', 'Absent', 'Leave', 'Off Day', 'WFH', 'Hybrid', 'Holiday Worked'],
                    datasets: [{
                        data: [
                            {{ $statusDistribution['present'] ?? 0 }},
                            {{ $statusDistribution['late'] ?? 0 }},
                            {{ $statusDistribution['absent'] ?? 0 }},
                            {{ $statusDistribution['leave'] ?? 0 }},
                            {{ $statusDistribution['off_day'] ?? 0 }},
                            {{ $statusDistribution['wfh'] ?? 0 }},
                            {{ $statusDistribution['hybrid'] ?? 0 }},
                            {{ $statusDistribution['holiday_worked'] ?? 0 }}
                        ],
                        backgroundColor: ['#14683A', '#7A4A00', '#9F1619', '#1E4E8C', '#55626B', '#2563EB', '#7C3AED', '#0F766E'],
                        borderWidth: 2,
                        borderColor: isDarkTheme() ? '#142832' : '#FFFFFF'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 8, font: { family: 'Inter', size: 9 }, color: initPalette.tick } }
                    }
                }
            });
        }

        // 4. OVERTIME TREND CHART
        const otEl = document.getElementById('overtimeChart');
        let overtimeChart = null;
        if (otEl && window.Chart) {
            overtimeChart = new Chart(otEl, {
                type: 'line',
                data: {
                    labels: {!! json_encode($otTrendLabels ?? []) !!},
                    datasets: [{
                        label: 'Overtime (hrs)',
                        data: {!! json_encode($otTrendHours ?? []) !!},
                        borderColor: '#7C3AED',
                        backgroundColor: 'rgba(124, 58, 237, 0.1)',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { family: 'Inter', size: 9 }, color: initPalette.tick } },
                        y: { beginAtZero: true, ticks: { font: { family: 'Inter', size: 9 }, color: initPalette.tick }, grid: { color: initPalette.grid } }
                    }
                }
            });
        }

        const syncDashboardChartThemes = () => {
            const dark = isDarkTheme();
            const p = getTrendPalette();
            if (trendChart) {
                trendChart.data.datasets[0].backgroundColor = p.present;
                trendChart.data.datasets[1].backgroundColor = p.late;
                trendChart.data.datasets[2].backgroundColor = p.leave;
                trendChart.options.plugins.tooltip.backgroundColor = p.tooltipBg;
                trendChart.options.scales.x.ticks.color = p.tick;
                trendChart.options.scales.y.ticks.color = p.tick;
                trendChart.options.scales.y.grid.color = p.grid;
                trendChart.update();
            }
            if (dayNightChart) {
                dayNightChart.data.datasets[0].backgroundColor = [p.late, p.night];
                dayNightChart.options.scales.x.ticks.color = p.tick;
                dayNightChart.options.scales.y.ticks.color = p.tick;
                dayNightChart.options.scales.y.grid.color = p.grid;
                dayNightChart.update();
            }
            if (statusPieChart) {
                statusPieChart.data.datasets[0].borderColor = dark ? '#142832' : '#FFFFFF';
                statusPieChart.options.plugins.legend.labels.color = p.tick;
                statusPieChart.update();
            }
            if (overtimeChart) {
                overtimeChart.options.scales.x.ticks.color = p.tick;
                overtimeChart.options.scales.y.ticks.color = p.tick;
                overtimeChart.options.scales.y.grid.color = p.grid;
                overtimeChart.update();
            }
        };

        syncDashboardChartThemes();
        window.addEventListener('inscript:theme-changed', syncDashboardChartThemes);
        new MutationObserver(syncDashboardChartThemes).observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['class', 'data-theme']
        });
    });
</script>

</x-app-layout>
