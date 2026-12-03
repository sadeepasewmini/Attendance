<x-app-layout>
    <x-slot name="header">Employee Portal &bull; Personal Workspace</x-slot>

@php
    $firstName = explode(' ', trim($employee->full_name))[0] ?? 'there';
    $hour = \Carbon\Carbon::now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

    // Build the 7 days of the current week (Monday to Sunday)
    $startOfWeek = \Carbon\Carbon::now()->startOfWeek();
    $weekDays = [];
    for ($i = 0; $i < 7; $i++) {
        $dayDate = $startOfWeek->copy()->addDays($i);
        $dateStr = $dayDate->toDateString();
        $isToday = $dayDate->isToday();
        $isPast = $dayDate->isPast() && !$isToday;
        $isWeekend = $dayDate->isWeekend();
        $holidayObj = ($weekHolidayMap ?? [])[$dateStr] ?? null;

        // Find attendance matching this day
        $att = $recentAttendances->firstWhere('attendance_date', $dateStr);
        if (!$att && $isToday) {
            $att = $todayAttendance;
        }

        // Determine state
        $hoursWorked = 0;
        $state = 'future'; // completed, today, holiday, off_day, absent, future

        if ($att) {
            $hoursWorked = (float) $att->working_hours;
            if ($att->status === 'off_day' || $isWeekend) {
                $state = 'off_day';
            } elseif ($holidayObj && !$att->check_in && in_array($att->status, ['absent', 'holiday'], true)) {
                $state = 'holiday';
            } elseif ($att->status === 'absent') {
                $state = 'absent';
            } elseif ($att->check_out || in_array($att->status, ['present', 'late', 'half_day'], true)) {
                $state = 'completed';
            } elseif ($isToday && $att->check_in) {
                $state = 'today';
            }
        } elseif ($holidayObj && !$isWeekend) {
            $state = 'holiday';
        } elseif ($isToday) {
            $state = 'today';
        } elseif ($isWeekend) {
            $state = 'off_day';
        } elseif ($isPast) {
            $state = 'off_day';
        }

        $weekDays[] = [
            'name' => $dayDate->format('D'),
            'date' => $dayDate->format('d'),
            'full_date' => $dateStr,
            'is_today' => $isToday,
            'state' => $state,
            'holiday_name' => $holidayObj?->name,
            'hours' => $hoursWorked > 0
                ? number_format($hoursWorked, 1) . 'h'
                : ($state === 'holiday' ? 'Holiday' : ($state === 'off_day' ? 'Off' : ($isPast ? '0h' : '—'))),
        ];
    }

    // Shift text
    $shiftText = $employee->shift 
        ? ($employee->shift->name . ' today, ' . $employee->shift->formatted_start_time . ' to ' . $employee->shift->formatted_end_time)
        : 'Day shift today, 09:00 to 18:00';

    // Status subtitle for punch card
    $punchSubtitle = 'Shift scheduled: ' . ($employee->shift?->formatted_start_time ?? '09:00 AM') . ' to ' . ($employee->shift?->formatted_end_time ?? '06:00 PM');
    if ($todayAttendance && $todayAttendance->check_in && !$todayAttendance->check_out) {
        $punchSubtitle = 'On shift since ' . $todayAttendance->formatted_check_in . ($todayAttendance->late_minutes > 0 ? ', late by ' . $todayAttendance->late_minutes . 'm' : ', on time');
    } elseif ($todayAttendance && $todayAttendance->check_out) {
        $punchSubtitle = 'Shift completed (' . $todayAttendance->formatted_duration . '), out at ' . $todayAttendance->formatted_check_out;
    }
@endphp

<div class="space-y-6 w-full max-w-full min-w-0">

    <!-- TWO-COLUMN WORKDAY GRID (Desktop: 7 cols left / 5 cols right, Stacked on Mobile) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- LEFT COLUMN (Personal Greeting, This Week, Leave Balance, Task/Project Activity) -->
        <div class="lg:col-span-7 xl:col-span-8 space-y-6 min-w-0">

            <!-- 1. GREETING CARD -->
            <div class="bg-white rounded-2xl border border-[#EADFD8] p-5 sm:p-6 shadow-xs relative overflow-hidden">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#FDE8E8] text-[#9F1619] border border-[#EADFD8]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#C71D21] animate-ping"></span>
                                <span>My Workday</span>
                            </span>
                            <span class="text-xs font-semibold text-[#55626B]">
                                {{ \Carbon\Carbon::now()->format('l, F j, Y') }}
                            </span>
                            <span class="text-xs text-[#EADFD8]">&bull;</span>
                            <span class="text-xs font-bold text-[#55626B]">ID: {{ $employee->employee_id }}</span>
                        </div>

                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#1F2A33] tracking-tight">
                            {{ $greeting }}, {{ $firstName }}!
                        </h2>

                        <p class="text-xs sm:text-sm text-[#55626B] mt-1 flex items-center gap-1.5 flex-wrap">
                            <x-icon name="clock" class="w-4 h-4 text-[#C71D21] shrink-0" />
                            <span class="font-medium text-[#1F2A33]">{{ $shiftText }}</span>
                        </p>
                    </div>

                    <!-- Quick Action Buttons -->
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-[#EADFD8] w-full sm:w-auto">
                        <button type="button" 
                                onclick="document.getElementById('dashboardExtraWorkModal').classList.remove('hidden')" 
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 min-h-[44px] rounded-xl bg-[#FBF8F5] hover:bg-white text-[#C71D21] border border-[#EADFD8] text-xs font-bold shadow-2xs hover:shadow-xs transition-all cursor-pointer">
                            <x-icon name="house" class="w-3.5 h-3.5 text-[#C71D21]" />
                            <span>+ Extra Work</span>
                        </button>
                        <a href="{{ route('employee.leave.index') }}" 
                           class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 min-h-[44px] rounded-xl bg-[#032E42] hover:bg-[#054360] text-white text-xs font-bold shadow-2xs transition-all">
                            <x-icon name="calendar-days" class="w-3.5 h-3.5 text-white" />
                            <span>Request Leave</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Clock In/Out Card (First on Mobile, directly after Greeting) -->
            <div class="block lg:hidden">
                @include('employee.partials.clock-card')
            </div>

            <!-- 2. "THIS WEEK" 7-DAY CELLS CARD -->
            <div class="bg-white rounded-2xl border border-[#EADFD8] p-5 sm:p-6 shadow-xs">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-[#1F2A33] flex items-center gap-2">
                            <x-icon name="calendar-check" class="w-4 h-4 text-[#C71D21]" />
                            <span>This week</span>
                        </h3>
                        <p class="text-xs text-[#55626B] mt-0.5">Monday to Sunday attendance timeline and logged hours</p>
                    </div>
                    <a href="{{ route('employee.attendance.index') }}" class="text-xs font-bold text-[#C71D21] hover:underline flex items-center gap-1 shrink-0">
                        <span>Attendance history</span>
                        <span>&rarr;</span>
                    </a>
                </div>

                <!-- 7 Day Grid -->
                <div class="grid grid-cols-7 gap-1 sm:gap-2.5">
                    @foreach($weekDays as $wd)
                        @php
                            $cellClass = 'bg-[#FBF8F5] text-[#55626B] border-[#EADFD8]';
                            if ($wd['state'] === 'completed') {
                                $cellClass = 'bg-[#DDF3E6] text-[#14683A] border-[#C3EAD2]';
                            } elseif ($wd['state'] === 'holiday') {
                                $cellClass = 'bg-indigo-50 text-indigo-800 border-indigo-200';
                            } elseif ($wd['state'] === 'today') {
                                $cellClass = 'bg-[#032E42] text-white border-[#032E42] shadow-sm';
                            } elseif ($wd['state'] === 'off_day') {
                                $cellClass = 'bg-[#F1F5F6] text-[#50626B] border-[#D5E0E3]';
                            } elseif ($wd['state'] === 'absent') {
                                $cellClass = 'bg-[#FDE3E3] text-[#9F1619] border-[#FAC7C7]';
                            }
                        @endphp
                        <div class="p-1 sm:p-2 md:p-3 rounded-lg sm:rounded-xl border flex flex-col items-center justify-between text-center min-h-[68px] sm:min-h-[88px] transition-all {{ $cellClass }}" title="{{ $wd['holiday_name'] ? 'Holiday: ' . $wd['holiday_name'] : $wd['full_date'] }}">
                            <span class="text-[9px] sm:text-[11px] font-black uppercase tracking-wider {{ $wd['state'] === 'today' ? 'text-slate-200' : 'text-[#55626B]' }}">
                                {{ $wd['name'] }}
                            </span>
                            <span class="text-sm sm:text-base md:text-xl font-black font-mono tabular-nums my-0.5 {{ $wd['state'] === 'today' ? 'text-white' : '' }}">
                                {{ $wd['date'] }}
                            </span>
                            <span class="text-[9px] sm:text-[11px] font-bold tabular-nums {{ $wd['state'] === 'today' ? 'text-slate-200' : '' }}">
                                {{ !empty($wd['holiday_name']) && $wd['state'] === 'completed' ? $wd['hours'] . ' 🎉' : $wd['hours'] }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <div class="mt-3.5 pt-3 border-t border-[#EADFD8]/60 flex items-center justify-between text-xs text-[#55626B] flex-wrap gap-2">
                    <div class="flex items-center flex-wrap gap-3">
                        <span class="inline-flex items-center gap-1.5 text-[11px]">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#DDF3E6] border border-[#C3EAD2]"></span> Completed
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-[11px]">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#032E42]"></span> Today
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-[11px]">
                            <span class="w-2.5 h-2.5 rounded-full bg-indigo-100 border border-indigo-300"></span> Holiday
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-[11px]">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#F1F5F6] border border-[#D5E0E3]"></span> Off Day
                        </span>
                    </div>
                    <span class="font-bold text-[#1F2A33]">
                        Target: {{ $employeeMonthlySummary['working_days'] ?? 20 }} working days this month{{ ($employeeMonthlySummary['holiday_weekdays'] ?? 0) > 0 ? ' (' . $employeeMonthlySummary['holiday_weekdays'] . ' holiday off)' : '' }}
                    </span>
                </div>
            </div>

            <!-- 3. "LEAVE BALANCE" CARD -->
            <div class="bg-white rounded-2xl border border-[#EADFD8] p-5 sm:p-6 shadow-xs">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-[#1F2A33] flex items-center gap-2">
                            <x-icon name="calendar-days" class="w-4 h-4 text-[#C71D21]" />
                            <span>Leave balance</span>
                        </h3>
                        <p class="text-xs text-[#55626B] mt-0.5">Annual quota and remaining balance for this cycle</p>
                    </div>
                    <span class="text-xs font-black text-[#1F2A33] tabular-nums">
                        {{ $remainingLeave }} of {{ $totalQuota }} days available
                    </span>
                </div>

                <!-- Primary Progress Bar in Brand Red -->
                @php
                    $leavePct = $totalQuota > 0 ? min(100, round(($remainingLeave / $totalQuota) * 100)) : 0;
                @endphp
                <div class="w-full bg-[#FBF8F5] border border-[#EADFD8] rounded-full h-2.5 overflow-hidden mb-4">
                    <div class="bg-[#C71D21] h-full rounded-full transition-all duration-500" style="width: {{ $leavePct }}%"></div>
                </div>

                <!-- 3 Category Leave Badges -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <!-- Annual -->
                    <div class="p-3 rounded-xl bg-[#FBF8F5] border border-[#EADFD8]">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#55626B] block">Annual Leave</span>
                        <p class="text-lg font-extrabold text-[#1F2A33] font-mono tabular-nums mt-0.5">
                            {{ $employee->annual_leave_quota }} <span class="text-xs font-medium text-[#55626B]">Days</span>
                        </p>
                        <span class="text-[11px] text-[#55626B] block mt-0.5 font-medium">Standard paid leave</span>
                    </div>

                    <!-- Sick / Medical -->
                    <div class="p-3 rounded-xl bg-[#FBF8F5] border border-[#EADFD8]">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#55626B] block">Sick / Medical</span>
                        <p class="text-lg font-extrabold text-[#1F2A33] font-mono tabular-nums mt-0.5">
                            {{ $employee->sick_leave_quota }} <span class="text-xs font-medium text-[#55626B]">Days</span>
                        </p>
                        <span class="text-[11px] text-[#55626B] block mt-0.5 font-medium">Medical certified</span>
                    </div>

                    <!-- Casual -->
                    <div class="p-3 rounded-xl bg-[#FBF8F5] border border-[#EADFD8]">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#55626B] block">Casual Leave</span>
                        <p class="text-lg font-extrabold text-[#1F2A33] font-mono tabular-nums mt-0.5">
                            {{ $employee->casual_leave_quota }} <span class="text-xs font-medium text-[#55626B]">Days</span>
                        </p>
                        <span class="text-[11px] text-[#55626B] block mt-0.5 font-medium">Personal exigencies</span>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-[#EADFD8]/60 flex items-center justify-between text-xs text-[#55626B]">
                    <span>Used so far: <strong class="text-[#1F2A33] font-bold tabular-nums">{{ $usedLeave }} days</strong></span>
                    <a href="{{ route('employee.leave.index') }}" class="font-bold text-[#C71D21] hover:underline flex items-center gap-1">
                        <span>Apply for leave</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>

            <!-- PERSONAL MONTHLY WORK SUMMARY -->
            <div class="bg-white rounded-2xl border border-[#EADFD8] p-5 sm:p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#EADFD8]">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#FDE8E8] text-[#9F1619]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#C71D21]"></span>
                                <span>My Monthly Work Summary</span>
                            </span>
                            <span class="text-xs font-bold text-[#1F2A33]">{{ $employeeMonthlySummary['label'] }}</span>
                        </div>
                        <h3 class="text-sm sm:text-base font-extrabold text-[#1F2A33]">
                            Monthly Work &amp; Hours Summary &bull; {{ $employeeMonthlySummary['label'] }}
                        </h3>
                    </div>
                    <a href="{{ route('employee.attendance.monthlySummary', ['month' => $employeeMonthlySummary['month']]) }}" class="text-xs font-bold text-[#C71D21] hover:underline flex items-center gap-1 shrink-0">
                        <span>Full Time Card &amp; Calendar</span>
                        <span>&rarr;</span>
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-4">
                    <div class="p-3 rounded-xl bg-[#FBF8F5] border border-[#EADFD8]">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#55626B] block">Days Worked</span>
                        <p class="text-lg font-black text-[#1F2A33] font-mono tabular-nums mt-0.5">{{ $employeeMonthlySummary['days_worked'] }} / {{ $employeeMonthlySummary['working_days'] }}</p>
                        <span class="text-[10px] text-[#55626B] block mt-0.5">{{ $employeeMonthlySummary['completion_pct'] }}% target</span>
                    </div>

                    <div class="p-3 rounded-xl bg-[#FBF8F5] border border-[#EADFD8]">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#55626B] block">Office Hours</span>
                        <p class="text-lg font-black text-[#1F2A33] font-mono tabular-nums mt-0.5">{{ number_format($employeeMonthlySummary['office_hours'], 1) }}h</p>
                        <span class="text-[10px] text-purple-700 font-bold block mt-0.5">+{{ number_format($employeeMonthlySummary['overtime_hours'], 1) }}h OT</span>
                    </div>

                    <div class="p-3 rounded-xl bg-[#FBF8F5] border border-[#EADFD8]">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#55626B] block">Remote &amp; Extra</span>
                        <p class="text-lg font-black text-[#032E42] font-mono tabular-nums mt-0.5">+{{ number_format($employeeMonthlySummary['extra_hours'], 1) }}h</p>
                        <span class="text-[10px] text-[#55626B] block mt-0.5">Approved ledger</span>
                    </div>

                    <div class="p-3 rounded-xl bg-[#FDE8E8] border border-[#FAC7C7]">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#9F1619] block">Grand Total Productive</span>
                        <p class="text-lg font-black text-[#C71D21] font-mono tabular-nums mt-0.5">{{ number_format($employeeMonthlySummary['grand_total_hours'], 1) }}h</p>
                        <span class="text-[10px] text-[#9F1619] font-bold block mt-0.5">{{ $employeeMonthlySummary['grand_hours_pct'] }}% of target</span>
                    </div>
                </div>
            </div>

            <!-- 4. ACTIVE TASKS & PROJECTS CARD (Preserved) -->
            <div class="bg-white rounded-2xl border border-[#EADFD8] p-5 sm:p-6 shadow-xs">
                <div class="flex items-center justify-between pb-3 border-b border-[#EADFD8] gap-2">
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-[#1F2A33] flex items-center gap-2">
                            <x-icon name="check-square" class="w-4 h-4 text-[#032E42]" />
                            <span>My Assigned Tasks &amp; Active Projects</span>
                        </h3>
                        <p class="text-xs text-[#55626B] mt-0.5">Assigned execution milestones and deliverables</p>
                    </div>
                    @if(isset($taskStats['total_assigned']) && $taskStats['total_assigned'] > 0)
                        <a href="{{ route('tasktracker.my-tasks') }}" class="text-xs font-bold text-[#C71D21] hover:underline shrink-0">
                            View all ({{ $taskStats['total_assigned'] }}) &rarr;
                        </a>
                    @endif
                </div>

                <!-- Assigned Tasks List -->
                <div class="pt-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-[#55626B] mb-2">My Assigned Tasks</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @if(isset($assignedTasks) && $assignedTasks->isNotEmpty())
                            @forelse($assignedTasks->take(4) as $task)
                                <div class="p-3 rounded-xl border border-[#EADFD8] bg-[#FBF8F5] flex items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <span class="text-[9px] font-mono font-bold bg-white px-1.5 py-0.5 rounded border border-[#EADFD8] text-[#55626B]">
                                            {{ $task->task_code }}
                                        </span>
                                        <a href="{{ route('tasktracker.tasks.show', $task) }}" class="text-xs font-bold text-[#1F2A33] hover:text-[#C71D21] truncate block mt-1">
                                            {{ $task->title }}
                                        </a>
                                        @if($task->project)
                                            <span class="text-[10px] text-[#55626B] truncate block">{{ $task->project->name }}</span>
                                        @endif
                                    </div>
                                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full border shrink-0 {{ $task->status_badge_color }}">
                                        {{ $task->status_label }}
                                    </span>
                                </div>
                            @empty
                                <p class="text-xs text-[#55626B] col-span-2 py-1">No active tasks assigned.</p>
                            @endforelse
                        @else
                            <p class="text-xs text-[#55626B] col-span-2 py-1">No active tasks assigned.</p>
                        @endif
                    </div>
                </div>

                <!-- Assigned Projects Progress -->
                <div class="pt-4 mt-3 border-t border-[#EADFD8]">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-[#55626B]">My Projects Progress</h4>
                        <a href="{{ route('tasktracker.my-projects') }}" class="text-xs font-bold text-[#C71D21] hover:underline shrink-0">
                            View All Projects &rarr;
                        </a>
                    </div>
                    <div class="space-y-2">
                        @if(isset($assignedProjects) && $assignedProjects->isNotEmpty())
                            @foreach($assignedProjects->take(3) as $p)
                                <div class="p-2.5 rounded-xl border border-[#EADFD8] bg-[#FBF8F5] space-y-1.5">
                                    <div class="flex items-center justify-between text-xs gap-2">
                                        <div class="flex items-center gap-1.5 truncate flex-1 min-w-0">
                                            <span class="font-mono font-bold text-[#55626B] text-[10px] shrink-0">[{{ $p->code }}]</span>
                                            <a href="{{ route('tasktracker.projects.show', $p) }}" class="font-bold text-[#1F2A33] hover:text-[#C71D21] truncate">
                                                {{ $p->name }}
                                            </a>
                                        </div>
                                        <span class="font-mono font-bold text-[#1F2A33] text-xs shrink-0 tabular-nums">{{ $p->progress_percent ?? 0 }}%</span>
                                    </div>
                                    <div class="w-full bg-[#EADFD8] h-1.5 rounded-full overflow-hidden">
                                        <div class="bg-[#C71D21] h-full rounded-full" style="width: {{ $p->progress_percent ?? 0 }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <p class="text-xs text-[#55626B] py-1">No project commitments assigned yet.</p>
                        @endif
                    </div>
                </div>
            </div>

        </div>

        <!-- RIGHT COLUMN (Punch Card, This Month, My Requests) -->
        <div class="lg:col-span-5 xl:col-span-4 space-y-6 min-w-0">

            <!-- 1. PUNCH CARD (Desktop view - shown above lg) -->
            <div class="hidden lg:block">
                @include('employee.partials.clock-card')
            </div>

            <!-- 2. "THIS MONTH" CARD -->
            <div class="bg-white rounded-2xl border border-[#EADFD8] p-5 sm:p-6 shadow-xs">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-[#1F2A33] flex items-center gap-2">
                            <x-icon name="bar-chart-3" class="w-4 h-4 text-[#C71D21]" />
                            <span>This month</span>
                        </h3>
                        <p class="text-xs text-[#55626B] mt-0.5">{{ $employeeMonthlySummary['label'] }} performance metrics</p>
                    </div>
                    <a href="{{ route('employee.attendance.monthlySummary') }}" class="text-xs font-bold text-[#C71D21] hover:underline shrink-0">
                        Summary &rarr;
                    </a>
                </div>

                <!-- 4 Metrics Grid -->
                <div class="grid grid-cols-2 gap-3">
                    <!-- Attendance % -->
                    <div class="p-3.5 rounded-xl bg-[#FBF8F5] border border-[#EADFD8]">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#55626B] block">Attendance</span>
                        <p class="text-xl sm:text-2xl font-black text-[#1F2A33] font-mono tabular-nums mt-0.5">
                            {{ $employeeMonthlySummary['completion_pct'] }}%
                        </p>
                        <span class="text-[10px] text-[#55626B] block mt-0.5 tabular-nums">
                            {{ $employeeMonthlySummary['days_worked'] }} / {{ $employeeMonthlySummary['working_days'] }} days
                        </span>
                    </div>

                    <!-- Hours Worked -->
                    <div class="p-3.5 rounded-xl bg-[#FBF8F5] border border-[#EADFD8]">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#55626B] block">Hours Worked</span>
                        <p class="text-xl sm:text-2xl font-black text-[#1F2A33] font-mono tabular-nums mt-0.5">
                            {{ number_format($employeeMonthlySummary['office_hours'], 1) }}<span class="text-xs font-normal">h</span>
                        </p>
                        <span class="text-[10px] text-[#55626B] block mt-0.5 tabular-nums">
                            Target: {{ number_format($employeeMonthlySummary['expected_hours'], 1) }}h
                        </span>
                    </div>

                    <!-- Late Count -->
                    <div class="p-3.5 rounded-xl bg-[#FBF8F5] border border-[#EADFD8]">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#55626B] block">Late Count</span>
                        <p class="text-xl sm:text-2xl font-black text-[#7A4A00] font-mono tabular-nums mt-0.5">
                            {{ $employeeMonthlySummary['days_late'] }}
                        </p>
                        <span class="text-[10px] text-[#55626B] block mt-0.5">
                            {{ $employeeMonthlySummary['punctuality_rate'] }}% on time
                        </span>
                    </div>

                    <!-- Approved Overtime -->
                    <div class="p-3.5 rounded-xl bg-[#FBF8F5] border border-[#EADFD8]">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#55626B] block">Approved OT</span>
                        <p class="text-xl sm:text-2xl font-black text-[#1E4E8C] font-mono tabular-nums mt-0.5">
                            {{ number_format($monthlyOvertime, 1) }}<span class="text-xs font-normal">h</span>
                        </p>
                        <span class="text-[10px] text-[#55626B] block mt-0.5 tabular-nums">
                            Total: {{ number_format($totalOvertime, 1) }}h
                        </span>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-[#EADFD8]/60 flex items-center justify-between text-xs text-[#55626B]">
                    <span>Remote/Extra: <strong class="text-[#1F2A33] font-bold tabular-nums">+{{ number_format($employeeMonthlySummary['extra_hours'], 1) }}h</strong></span>
                    <a href="{{ route('employee.attendance.monthlySummary') }}" class="font-bold text-[#C71D21] hover:underline">
                        Time card &rarr;
                    </a>
                </div>
            </div>

            <!-- 3. "UPCOMING HOLIDAYS" CARD (Read-Only) -->
            <div class="bg-white rounded-2xl border border-[#EADFD8] p-5 sm:p-6 shadow-xs">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-[#1F2A33] flex items-center gap-2">
                            <x-icon name="calendar" class="w-4 h-4 text-indigo-600" />
                            <span>Upcoming Holidays</span>
                        </h3>
                        <p class="text-xs text-[#55626B] mt-0.5">Scheduled public, company &amp; special holidays</p>
                    </div>
                    @if(\Illuminate\Support\Facades\Route::has('employee.holidays.index'))
                        <a href="{{ route('employee.holidays.index') }}" class="text-xs font-bold text-[#C71D21] hover:underline shrink-0">
                            View all &rarr;
                        </a>
                    @endif
                </div>

                <div class="space-y-2.5">
                    @if(isset($upcomingHolidays) && $upcomingHolidays->isNotEmpty())
                        @foreach($upcomingHolidays->take(4) as $holiday)
                            <div class="p-3 rounded-xl border border-[#EADFD8] bg-[#FBF8F5] flex items-start justify-between gap-2.5">
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-extrabold text-[#1F2A33] truncate">{{ $holiday->name }}</p>
                                    <p class="text-[11px] text-[#55626B] font-mono mt-0.5">
                                        {{ $holiday->start_date->format('d M Y') }}@if($holiday->end_date && !$holiday->end_date->isSameDay($holiday->start_date)) &ndash; {{ $holiday->end_date->format('d M Y') }}@endif
                                    </p>
                                    <span class="inline-block text-[10px] font-bold text-[#55626B] mt-1">
                                        {{ $holiday->duration }} {{ $holiday->duration === 1 ? 'Day' : 'Days' }}
                                    </span>
                                </div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0 {{ $holiday->type_badge_color }}">
                                    {{ $holiday->type_label }}
                                </span>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center py-5 px-4 bg-[#FBF8F5] rounded-xl border border-dashed border-[#EADFD8]">
                            <p class="text-xs font-bold text-[#1F2A33]">No upcoming holidays</p>
                            <p class="text-[11px] text-[#55626B] mt-0.5">Scheduled holidays will appear here once published.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- 4. "MY REQUESTS" CARD (Latest Leave and Extra-Work Requests with Pending/Approved Chips) -->
            <div class="bg-white rounded-2xl border border-[#EADFD8] p-5 sm:p-6 shadow-xs">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-[#1F2A33] flex items-center gap-2">
                            <x-icon name="file-text" class="w-4 h-4 text-[#C71D21]" />
                            <span>My requests</span>
                        </h3>
                        <p class="text-xs text-[#55626B] mt-0.5">Recent leave and extra work submissions</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" 
                                onclick="document.getElementById('dashboardExtraWorkModal').classList.remove('hidden')" 
                                class="text-xs font-bold text-[#C71D21] hover:underline cursor-pointer">
                            + Extra
                        </button>
                    </div>
                </div>

                <!-- Combined Recent Requests List -->
                <div class="space-y-2.5">
                    @php
                        $hasRequests = ($recentLeaves && $recentLeaves->isNotEmpty()) || ($recentExtraWorks && $recentExtraWorks->isNotEmpty());
                    @endphp

                    @if($hasRequests)
                        <!-- Recent Leaves -->
                        @foreach($recentLeaves->take(3) as $leave)
                            <div class="p-3 rounded-xl border border-[#EADFD8] bg-[#FBF8F5] flex items-center justify-between gap-2">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 truncate">
                                        <x-icon name="calendar-days" class="w-3.5 h-3.5 text-[#C71D21] shrink-0" />
                                        <span class="text-xs font-bold text-[#1F2A33] truncate">
                                            {{ $leave->leaveType->name ?? 'Leave Request' }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-[#55626B] font-mono mt-0.5 tabular-nums">
                                        {{ $leave->start_date->format('M d') }} @if($leave->start_date != $leave->end_date) &rarr; {{ $leave->end_date->format('M d') }} @endif
                                        <span class="text-slate-400">({{ $leave->days }} {{ Str::plural('day', $leave->days) }})</span>
                                    </p>
                                </div>
                                <x-status-chip :status="$leave->status" />
                            </div>
                        @endforeach

                        <!-- Recent Extra Work -->
                        @foreach($recentExtraWorks->take(2) as $extra)
                            <div class="p-3 rounded-xl border border-[#EADFD8] bg-[#FBF8F5] flex items-center justify-between gap-2">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 truncate">
                                        <x-icon name="house" class="w-3.5 h-3.5 text-[#032E42] shrink-0" />
                                        <span class="text-xs font-bold text-[#1F2A33] truncate">
                                            {{ $extra->work_type === 'remote_work' ? 'Remote Work' : 'Extra Overtime' }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-[#55626B] font-mono mt-0.5 tabular-nums">
                                        {{ \Carbon\Carbon::parse($extra->work_date)->format('M d') }} &bull; {{ $extra->formatted_duration }}
                                    </p>
                                </div>
                                <x-status-chip :status="$extra->status" />
                            </div>
                        @endforeach
                    @else
                        <!-- Friendly Empty State -->
                        <div class="text-center py-6 px-4 bg-[#FBF8F5] rounded-xl border border-dashed border-[#EADFD8]">
                            <div class="w-10 h-10 rounded-full bg-white border border-[#EADFD8] text-[#55626B] flex items-center justify-center mx-auto mb-2">
                                <x-icon name="inbox" class="w-5 h-5 text-[#55626B]" />
                            </div>
                            <p class="text-xs font-bold text-[#1F2A33]">No pending requests</p>
                            <p class="text-[11px] text-[#55626B] mt-0.5">Need time off or worked outside hours?</p>
                            <div class="mt-3 flex items-center justify-center gap-2">
                                <a href="{{ route('employee.leave.index') }}" class="px-2.5 py-1 rounded-lg bg-white border border-[#EADFD8] text-[11px] font-bold text-[#C71D21] hover:bg-[#FDE8E8]">
                                    Apply Leave
                                </a>
                                <button type="button" onclick="document.getElementById('dashboardExtraWorkModal').classList.remove('hidden')" class="px-2.5 py-1 rounded-lg bg-white border border-[#EADFD8] text-[11px] font-bold text-[#1F2A33] hover:bg-slate-100 cursor-pointer">
                                    + Extra Work
                                </button>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mt-4 pt-3 border-t border-[#EADFD8]/60 flex items-center justify-between text-xs text-[#55626B]">
                    <a href="{{ route('employee.leave.index') }}" class="font-bold text-[#C71D21] hover:underline">All Leaves &rarr;</a>
                    <a href="{{ route('employee.extra-work.index') }}" class="font-bold text-[#55626B] hover:text-[#1F2A33] hover:underline">All Extra Work &rarr;</a>
                </div>
            </div>

        </div>

    </div>

    <!-- MODAL: ADD EXTRA WORK FROM DASHBOARD (Preserved) -->
    <div id="dashboardExtraWorkModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl p-5 sm:p-6 md:p-8 max-w-lg w-full max-h-[92vh] overflow-y-auto shadow-2xl border border-[#EADFD8] animate-in fade-in zoom-in duration-200 my-auto">
            <div class="flex items-center justify-between pb-3.5 border-b border-[#EADFD8]">
                <div class="min-w-0 flex-1 mr-2">
                    <h3 class="text-base sm:text-lg font-black text-[#1F2A33] tracking-tight truncate">Record Extra Work</h3>
                    <p class="text-xs text-[#55626B] mt-0.5">Submit hours completed outside scheduled office hours</p>
                </div>
                <button type="button" onclick="document.getElementById('dashboardExtraWorkModal').classList.add('hidden')" class="p-2 rounded-xl text-[#55626B] hover:text-[#1F2A33] hover:bg-[#F1F5F6] cursor-pointer transition-colors shrink-0" title="Close" aria-label="Close modal">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <!-- Workflow Visualizer -->
            <div class="my-3 sm:my-4 p-2.5 sm:p-3 rounded-xl bg-[#FFF0D1] border border-[#FFE0A3] flex flex-wrap items-center justify-between gap-1.5 text-[10px] sm:text-[11px] text-[#7A4A00] font-bold">
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#7A4A00] shrink-0"></span>
                    <span>Pending Submission</span>
                </span>
                <span class="text-[#FFE0A3]">&rarr;</span>
                <span>Admin Review</span>
                <span class="text-[#FFE0A3]">&rarr;</span>
                <span class="text-[#14683A]">Approved</span>
            </div>

            <form action="{{ route('employee.extra-work.store') }}" method="POST" class="space-y-3.5 sm:space-y-4">
                @csrf

                <!-- Work Type (Radio selection) -->
                <div>
                    <label class="block text-xs font-bold text-[#1F2A33] uppercase tracking-wider mb-2">Work Type *</label>
                    <div class="grid grid-cols-1 xs:grid-cols-2 gap-2.5 sm:gap-3">
                        <label class="flex items-center gap-3 p-3 sm:p-3.5 rounded-xl border border-[#EADFD8] cursor-pointer hover:border-[#C71D21] has-checked:border-[#C71D21] has-checked:bg-[#FDE8E8]/50 transition-all min-h-[48px]">
                            <input type="radio" name="work_type" value="remote_work" checked class="text-[#C71D21] focus:ring-[#C71D21]">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[#1F2A33] flex items-center gap-1.5 truncate">
                                    <x-icon name="house" class="w-3.5 h-3.5 text-[#55626B] shrink-0" />
                                    <span>Remote Work</span>
                                </p>
                                <p class="text-[10px] text-[#55626B] truncate">Work from home</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-3 sm:p-3.5 rounded-xl border border-[#EADFD8] cursor-pointer hover:border-[#C71D21] has-checked:border-[#C71D21] has-checked:bg-[#FDE8E8]/50 transition-all min-h-[48px]">
                            <input type="radio" name="work_type" value="overtime" class="text-[#C71D21] focus:ring-[#C71D21]">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[#1F2A33] flex items-center gap-1.5 truncate">
                                    <x-icon name="clock" class="w-3.5 h-3.5 text-[#55626B] shrink-0" />
                                    <span>Overtime</span>
                                </p>
                                <p class="text-[10px] text-[#55626B] truncate">Shift extension</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Date -->
                <div>
                    <label class="block text-xs font-bold text-[#1F2A33] uppercase tracking-wider mb-1.5">Work Date *</label>
                    <input type="date" name="work_date" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-xs font-medium focus:bg-white focus:ring-2 focus:ring-red-500/20 min-h-[42px]">
                </div>

                <!-- Start & End Time -->
                <div class="grid grid-cols-1 xs:grid-cols-2 gap-2.5 sm:gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#1F2A33] uppercase tracking-wider mb-1.5">Start Time *</label>
                        <input type="time" name="start_time" value="20:00" required class="w-full px-3.5 py-2.5 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-xs font-bold tabular-nums focus:bg-white focus:ring-2 focus:ring-red-500/20 min-h-[42px]">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#1F2A33] uppercase tracking-wider mb-1.5">End Time *</label>
                        <input type="time" name="end_time" value="22:00" required class="w-full px-3.5 py-2.5 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-xs font-bold tabular-nums focus:bg-white focus:ring-2 focus:ring-red-500/20 min-h-[42px]">
                    </div>
                </div>

                <!-- Reason -->
                <div>
                    <label class="block text-xs font-bold text-[#1F2A33] uppercase tracking-wider mb-1.5">Reason / Description of Work *</label>
                    <textarea name="reason" rows="3" required placeholder="e.g. Completed urgent deliverable from home" class="w-full px-3.5 py-2.5 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-red-500/20 leading-relaxed"></textarea>
                </div>

                <div class="pt-3.5 flex items-center justify-end gap-2.5 border-t border-[#EADFD8]">
                    <button type="button" onclick="document.getElementById('dashboardExtraWorkModal').classList.add('hidden')" class="px-4 py-2.5 rounded-xl border border-[#EADFD8] text-[#55626B] hover:bg-[#FBF8F5] text-xs font-bold cursor-pointer min-h-[40px]">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C71D21] text-white text-xs font-bold shadow-md shadow-red-950/20 cursor-pointer min-h-[40px]">
                        Submit
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

</x-app-layout>
