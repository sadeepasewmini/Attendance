<x-app-layout>
    <x-slot name="header">Operations dashboard &bull; INSCRIPT</x-slot>

@php
    $pendingLeaveList = \App\Models\LeaveRequest::with('employee', 'leaveType')->where('status', 'pending')->latest()->take(5)->get();
    $pendingOvertimeList = \App\Models\Overtime::with('employee')->where('status', 'pending')->latest()->take(5)->get();
    $pendingExtraList = \App\Models\ExtraWork::with('employee')->where('status', 'pending')->latest()->take(5)->get();
    $totalPendingApprovals = $pendingLeaveList->count() + $pendingOvertimeList->count() + $pendingExtraList->count();
@endphp

<div class="space-y-6 w-full max-w-full overflow-hidden min-w-0">

    <!-- 1. OPERATIONS DASHBOARD HEADER -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#032E42] text-white">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Admin Analytics &bull; Operations Console</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F4F6F8] text-[#4B5C66] border border-[#DDE4E9]">
                    <x-icon name="calendar" class="w-3 h-3 text-[#4B5C66]" />
                    <span>{{ \Carbon\Carbon::parse($todayDateStr)->format('l, M d, Y') }}</span>
                </span>
                @if($isWeekend)
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                        <span>Weekend Off</span> &bull; <span>Non-Working Weekend</span>
                    </span>
                @endif
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-[#16232B] tracking-tight font-display">
                Operations dashboard
            </h1>
            <p class="text-xs text-[#4B5C66] mt-0.5">
                Centralized real-time workforce attendance tracking, shift deployments, and approval queues.
            </p>
        </div>

        <!-- Header Actions -->
        <div class="flex flex-wrap items-center gap-2.5 shrink-0 w-full sm:w-auto">
            <!-- Primary Red Button: Log attendance / Quick Clock -->
            <button type="button" 
                    onclick="document.getElementById('quickClockModal').classList.remove('hidden')" 
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#C71D21] hover:bg-[#9F1619] text-white text-xs font-bold shadow-sm transition-all duration-150 hover:scale-[1.02] active:scale-[0.98] cursor-pointer min-h-[44px]">
                <x-icon name="plus-circle" class="w-4 h-4 text-white" stroke-width="2.5" />
                <span>Log attendance</span>
                <span class="hidden sm:inline font-normal opacity-90">(Quick Clock)</span>
            </button>

            <!-- Create Attendance Manual Route -->
            <a href="{{ route('admin.attendance.create') }}" 
               class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-[#DDE4E9] bg-white hover:bg-[#F4F6F8] text-[#16232B] text-xs font-bold transition-colors min-h-[42px]"
               title="Manual Attendance Form">
                <x-icon name="clipboard-pen-line" class="w-4 h-4 text-[#4B5C66]" />
                <span>Add Attendance</span>
            </a>

            <!-- Monthly Summary Link -->
            <a href="{{ route('admin.reports.monthly') }}" 
               class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-[#DDE4E9] bg-white hover:bg-[#F4F6F8] text-[#16232B] text-xs font-bold transition-colors min-h-[42px]">
                <x-icon name="bar-chart-2" class="w-4 h-4 text-[#4B5C66]" />
                <span>Monthly Summary</span>
            </a>

            <!-- Export CSV -->
            <a href="{{ route('admin.reports.export', ['type' => 'attendance']) }}" 
               class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-[#DDE4E9] bg-white hover:bg-[#F4F6F8] text-[#16232B] text-xs font-bold transition-colors min-h-[42px]"
               title="Export Current Attendance CSV">
                <x-icon name="download" class="w-4 h-4 text-[#4B5C66]" />
                <span class="hidden sm:inline">Export CSV</span>
            </a>
        </div>
    </div>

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
                        <span class="w-3 h-3 rounded bg-[#032E42]"></span>
                        <span>Present</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-[#F59E0B]"></span>
                        <span>Late</span>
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
                                <form action="{{ route('admin.leave.updateStatus', $pl) }}" method="POST" onsubmit="return confirm('Approve leave for {{ addslashes($pl->employee?->full_name ?? 'this employee') }}? The days will be recorded as approved leave on the attendance ledger.');">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <button type="submit" class="px-2.5 py-1 text-xs font-bold rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition-colors cursor-pointer">
                                        Approve
                                    </button>
                                </form>
                                <form action="{{ route('admin.leave.updateStatus', $pl) }}" method="POST" onsubmit="let r = prompt('Reason for rejection (the employee will see this):'); if (!r || !r.trim()) return false; this.querySelector('input[name=admin_notes]').value = r.trim(); return confirm('Reject leave request for {{ addslashes($pl->employee?->full_name ?? 'this employee') }}? The employee will be notified with your reason.');">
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
                                    {{ $pot->overtime_hours }} hrs &bull; Date: {{ \Carbon\Carbon::parse($pot->date)->format('M d, Y') }}
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-center">
                                <form action="{{ route('admin.overtime.updateStatus', $pot) }}" method="POST" onsubmit="return confirm('Approve {{ $pot->overtime_hours }} overtime hour(s) for {{ addslashes($pot->employee?->full_name ?? 'this employee') }}? The hours will be credited to overtime pay.');">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <button type="submit" class="px-2.5 py-1 text-xs font-bold rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition-colors cursor-pointer">
                                        Approve
                                    </button>
                                </form>
                                <form action="{{ route('admin.overtime.updateStatus', $pot) }}" method="POST" onsubmit="let r = prompt('Reason for rejection (the employee will see this):'); if (!r || !r.trim()) return false; return confirm('Reject overtime for {{ addslashes($pot->employee?->full_name ?? 'this employee') }}? The employee will be notified with your reason.');">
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
                                <form action="{{ route('admin.extra-work.updateStatus', $pew) }}" method="POST" onsubmit="return confirm('Approve extra work for {{ addslashes($pew->employee?->full_name ?? 'this employee') }}? {{ $pew->formatted_duration }} will be credited to attendance and payroll.');">
                                    @csrf
                                    <input type="hidden" name="status" value="approved">
                                    <button type="submit" class="px-2.5 py-1 text-xs font-bold rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition-colors cursor-pointer">
                                        Approve
                                    </button>
                                </form>
                                <form action="{{ route('admin.extra-work.updateStatus', $pew) }}" method="POST" onsubmit="let r = prompt('Reason for rejection (the employee will see this):'); if (!r || !r.trim()) return false; this.querySelector('input[name=admin_notes]').value = r.trim(); return confirm('Reject extra work for {{ addslashes($pew->employee?->full_name ?? 'this employee') }}? The employee will be notified with your reason.');">
                                    @csrf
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
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-black bg-amber-100 text-amber-800 border border-amber-200 animate-pulse">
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
                        $officeAtt = \App\Models\Attendance::where('employee_id', $empId)
                            ->whereDate('attendance_date', $todayDateStr)
                            ->first();
                        $officeHours = (float) ($officeAtt?->working_hours ?? 0);
                        $totalExtraHours = (float) $works->sum('duration_hours');
                        $approvedExtraHours = (float) $works->where('status', 'approved')->sum('duration_hours');
                        $hasPending = $works->contains('status', 'pending');
                    @endphp
                    <div class="bg-[#F4F6F8] rounded-2xl border border-[#DDE4E9] p-4 sm:p-5 flex flex-col justify-between">
                        <!-- Employee Header -->
                        <div class="flex items-center justify-between pb-3 border-b border-[#DDE4E9] gap-2">
                            <div class="flex items-center gap-3 min-w-0">
                                <img src="{{ $emp->avatar_url }}" alt="{{ $emp->full_name }}" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl object-cover ring-1 ring-[#DDE4E9] shrink-0">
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
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                {{ $officeAtt ? ucfirst($officeAtt->status) : 'Present' }}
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
                                                {{ number_format($ew->duration_hours, 1) }}h
                                            </td>
                                            <td class="py-2.5 text-center font-sans">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $sb['bg'] }} {{ $sb['text'] }} border {{ $sb['border'] }}">
                                                    {{ $sb['label'] }}
                                                </span>
                                            </td>
                                            <td class="py-2.5 text-right font-sans">
                                                @if($ew->status === 'pending')
                                                    <div class="flex items-center justify-end gap-1">
                                                        <form action="{{ route('admin.extra-work.updateStatus', $ew) }}" method="POST" onsubmit="return confirm('Approve extra work for {{ addslashes($ew->employee?->full_name ?? 'this employee') }}? {{ $ew->formatted_duration }} will be credited.');">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="approved">
                                                            <button type="submit" class="px-2 py-0.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold cursor-pointer">
                                                                Approve
                                                            </button>
                                                        </form>
                                                        <form action="{{ route('admin.extra-work.updateStatus', $ew) }}" method="POST" onsubmit="let r = prompt('Reason for rejection:'); if (!r || !r.trim()) return false; this.querySelector('input[name=admin_notes]').value = r.trim(); return confirm('Reject extra work?');">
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
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-[#F4F6F8]/60 transition-colors">
                            
                            <!-- Employee Column -->
                            <td class="px-4 sm:px-6 py-3.5 align-middle">
                                @if($att->employee)
                                <div class="flex items-center gap-3">
                                    <div class="relative shrink-0">
                                        <img src="{{ $att->employee->avatar_url }}" alt="{{ $att->employee->full_name }}" class="w-9 h-9 rounded-full object-cover border border-[#DDE4E9]">
                                        <span class="w-2.5 h-2.5 rounded-full absolute -bottom-0.5 -right-0.5 {{ $att->check_in && !$att->check_out ? 'bg-emerald-500 ring-2 ring-white animate-pulse' : ($att->check_out ? 'bg-indigo-500 ring-2 ring-white' : 'bg-slate-400 ring-2 ring-white') }}"></span>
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
                                    <form action="{{ route('admin.attendance.toggleDayShift', $att) }}" method="POST" class="inline" onsubmit="return confirm('{{ $att->is_day_shift ? 'Remove Day Shift for ' . addslashes($att->employee?->full_name ?? 'this employee') . '?' : 'Assign Day Shift to ' . addslashes($att->employee?->full_name ?? 'this employee') . '?' }}');">
                                        @csrf
                                        <button type="submit" 
                                                class="w-7 h-7 rounded-lg inline-flex items-center justify-center transition-all cursor-pointer {{ $att->is_day_active ? 'bg-amber-400 text-amber-950 font-bold shadow-2xs ring-2 ring-amber-300' : 'bg-[#F4F6F8] text-[#4B5C66] hover:bg-amber-50 hover:text-amber-700 border border-[#DDE4E9]' }}"
                                                title="Day Shift: {{ $att->is_day_active ? 'Completed (Active)' : ($att->is_day_shift ? ($att->check_in ? 'In Progress (Punch Out Pending)' : 'Assigned') : 'Inactive') }}">
                                            <x-icon name="sun" class="w-3.5 h-3.5" />
                                        </button>
                                    </form>

                                    <!-- Night Shift Toggle -->
                                    <form action="{{ route('admin.attendance.toggleNightShift', $att) }}" method="POST" class="inline" onsubmit="return confirm('{{ $att->is_night_shift ? 'Deactivate Night Shift for ' . addslashes($att->employee?->full_name ?? 'this employee') . '?' : 'Manually activate Night Shift for ' . addslashes($att->employee?->full_name ?? 'this employee') . '?' }}');">
                                        @csrf
                                        <button type="submit" 
                                                class="w-7 h-7 rounded-lg inline-flex items-center justify-center transition-all cursor-pointer {{ $att->is_night_shift ? 'bg-indigo-600 text-white font-bold shadow-2xs' : 'bg-[#F4F6F8] text-[#4B5C66] hover:bg-indigo-50 hover:text-indigo-700 border border-[#DDE4E9]' }}"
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
                                            +{{ $att->late_minutes }}m late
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
                                            -{{ $att->early_departure_minutes }}m early
                                        </span>
                                    @endif
                                @else
                                    @if($att->check_in)
                                        <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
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
                                    <span class="block text-[10px] font-bold text-purple-700 mt-0.5">+{{ $att->overtime_hours }}h OT</span>
                                @endif
                            </td>

                            <!-- Status Chip -->
                            <td class="px-3 sm:px-4 py-3.5 text-center align-middle">
                                <x-status-chip :status="$att->status" :label="$badge['label'] ?? null" />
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
                    <p class="text-xs text-[#4B5C66] mt-0.5">Aggregated attendance ledger for {{ \Carbon\Carbon::parse($todayDateStr)->format('F Y') }}</p>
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
                    <p class="text-xl font-black text-[#16232B] tabular-nums mt-0.5">{{ number_format($dashboardMonthlySummary['office_hours'] ?? 0, 1) }}h</p>
                </div>
                <div class="p-3.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#4B5C66]">Extra Hours</span>
                    <p class="text-xl font-black text-[#16232B] tabular-nums mt-0.5">{{ number_format($dashboardMonthlySummary['extra_hours'] ?? 0, 1) }}h</p>
                </div>
                <div class="p-3.5 rounded-xl border border-[#DDE4E9] bg-[#F4F6F8]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#4B5C66]">Overtime Hours</span>
                    <p class="text-xl font-black text-[#16232B] tabular-nums mt-0.5">{{ number_format($dashboardMonthlySummary['overtime_hours'] ?? 0, 1) }}h</p>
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
<div id="quickClockModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-2xl max-w-md w-full p-6 space-y-4">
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
        
        // 1. ATTENDANCE LAST 7 DAYS STACKED BAR CHART
        const trendEl = document.getElementById('attendanceTrendChart');
        if (trendEl && window.Chart) {
            new Chart(trendEl, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($trendLabels) !!},
                    datasets: [
                        {
                            label: 'Present',
                            data: {!! json_encode($trendPresent) !!},
                            backgroundColor: '#032E42',
                            borderRadius: 6,
                            borderSkipped: false
                        },
                        {
                            label: 'Late',
                            data: {!! json_encode($trendLate) !!},
                            backgroundColor: '#F59E0B',
                            borderRadius: 6,
                            borderSkipped: false
                        },
                        {
                            label: 'Leave',
                            data: {!! json_encode($trendLeave ?? []) !!},
                            backgroundColor: '#3B82F6',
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
                            backgroundColor: '#032E42',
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
                            ticks: { font: { family: 'Inter', size: 11 }, color: '#4B5C66' }
                        },
                        y: {
                            stacked: true,
                            beginAtZero: true,
                            ticks: { precision: 0, font: { family: 'Inter', size: 11 }, color: '#4B5C66' },
                            grid: { color: '#DDE4E9', borderDash: [2, 2] }
                        }
                    }
                }
            });
        }

        // 2. DAY VS NIGHT SHIFT BAR CHART
        const dayNightEl = document.getElementById('dayNightChart');
        if (dayNightEl && window.Chart) {
            new Chart(dayNightEl, {
                type: 'bar',
                data: {
                    labels: ['Day Shift', 'Night Shift'],
                    datasets: [{
                        data: [{{ $dayAttendanceCount ?? 0 }}, {{ $nightAttendanceCount ?? 0 }}],
                        backgroundColor: ['#F59E0B', '#032E42'],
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
        if (pieEl && window.Chart) {
            new Chart(pieEl, {
                type: 'doughnut',
                data: {
                    labels: ['Present', 'Late', 'Absent', 'Leave', 'Off Day'],
                    datasets: [{
                        data: [
                            {{ $statusDistribution['present'] ?? 0 }},
                            {{ $statusDistribution['late'] ?? 0 }},
                            {{ $statusDistribution['absent'] ?? 0 }},
                            {{ $statusDistribution['leave'] ?? 0 }},
                            {{ $statusDistribution['off_day'] ?? 0 }}
                        ],
                        backgroundColor: ['#14683A', '#7A4A00', '#9F1619', '#1E4E8C', '#55626B'],
                        borderWidth: 2,
                        borderColor: '#FFFFFF'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 8, font: { family: 'Inter', size: 9 }, color: '#4B5C66' } }
                    }
                }
            });
        }

        // 4. OVERTIME TREND CHART
        const otEl = document.getElementById('overtimeChart');
        if (otEl && window.Chart) {
            new Chart(otEl, {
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
                        x: { grid: { display: false }, ticks: { font: { family: 'Inter', size: 9 }, color: '#4B5C66' } },
                        y: { beginAtZero: true, ticks: { font: { family: 'Inter', size: 9 }, color: '#4B5C66' }, grid: { color: '#DDE4E9' } }
                    }
                }
            });
        }

    });
</script>

</x-app-layout>
