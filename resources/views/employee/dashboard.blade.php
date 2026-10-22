<x-app-layout>
    <x-slot name="header">Employee Portal &bull; Personal Workspace</x-slot>

    <!-- EMPLOYEE PORTAL HERO BANNER (Inscript Red & White Theme - Executive Style Banner) -->
    <div class="bg-gradient-to-r from-[#E4262A] via-[#C91F23] to-[#B91C1C] rounded-2xl p-5 sm:py-5 sm:px-8 text-white shadow-xl shadow-red-500/15 border border-red-400/30 relative overflow-hidden">
        <!-- Ambient decorative accents -->
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-black/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:16px_16px] opacity-10 pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            
            <!-- Left Info & Branding -->
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-black tracking-wider uppercase bg-white/20 text-white border border-white/30 backdrop-blur-md shadow-xs">
                        <span class="w-2 h-2 rounded-full bg-white animate-ping"></span>
                        Employee Portal Workspace
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs text-white/90 font-medium bg-black/20 border border-white/15 backdrop-blur-md">
                        <x-icon name="calendar-range" class="w-3.5 h-3.5 text-white/90" />
                        <span>Shift Date: <strong class="text-white font-bold">{{ \Carbon\Carbon::now()->format('l, F d, Y') }}</strong></span>
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs text-white/90 font-medium bg-black/20 border border-white/15 backdrop-blur-md">
                        <span>ID: <strong class="text-white font-bold tabular-nums">{{ $employee->employee_id }}</strong></span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold backdrop-blur-md border {{ $todayAttendance && $todayAttendance->check_in && !$todayAttendance->check_out ? 'bg-emerald-500/25 border-emerald-300/40 text-emerald-200' : ($todayAttendance && $todayAttendance->check_out ? 'bg-white/20 border-white/30 text-white' : 'bg-black/20 border-white/15 text-white/90') }}">
                        @if(!$todayAttendance)
                            <span class="w-1.5 h-1.5 rounded-full bg-white/60"></span>
                            <span>Shift Scheduled &bull; Pending Check-In</span>
                        @elseif($todayAttendance->status === 'off_day')
                            <span>Weekend Off</span>
                        @elseif($todayAttendance->status === 'absent')
                            <span class="text-rose-200 font-bold">Marked Absent</span>
                        @elseif($todayAttendance->check_out)
                            <span>Shift Completed ({{ $todayAttendance->formatted_duration }})</span>
                        @else
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span>Clocked In: {{ $todayAttendance->formatted_check_in }}</span>
                        @endif
                    </span>
                </div>

                <div class="flex items-center gap-3.5 pt-0.5">
                    <div class="relative shrink-0">
                        <img src="{{ $employee->avatar_url }}" alt="{{ $employee->full_name }}" class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl object-cover ring-2 ring-white/60 shadow-lg">
                        <span class="w-3.5 h-3.5 rounded-full absolute -bottom-0.5 -right-0.5 bg-emerald-400 ring-2 ring-[#C91F23] shadow-sm animate-pulse"></span>
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-black tracking-tight text-white flex flex-wrap items-center gap-2 font-display">
                            <span>{{ $employee->full_name }}</span>
                            <span class="text-white/80 font-normal">&bull; {{ $employee->job_position }}</span>
                        </h2>
                        <p class="text-xs sm:text-sm text-white/90 max-w-2xl leading-relaxed font-normal">
                            {{ $employee->department ?? 'Engineering' }} &bull; Personal attendance monitoring, shift hours, overtime ledger, and leave management.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Right Digital Clock & Quick Actions -->
            <div class="flex flex-col sm:flex-row lg:flex-col items-start lg:items-end gap-2.5">
                
                <!-- Live Digital Clock Widget -->
                <div class="px-4 py-2 rounded-xl bg-white/15 backdrop-blur-xl border border-white/25 shadow-md flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-white/20 text-white flex items-center justify-center border border-white/30 text-base shadow-inner">
                        <x-icon name="clock" class="w-5 h-5" />
                    </div>
                    <div>
                        <div id="liveClock" class="text-base sm:text-lg font-bold tracking-tight tabular-nums text-white drop-shadow-xs">
                            {{ \Carbon\Carbon::now()->format('h:i:s A') }}
                        </div>
                        <div class="text-[10px] uppercase font-semibold text-white/80 tracking-wider">
                            Sri Lanka Standard Time (UTC+5:30)
                        </div>
                    </div>
                </div>

                <!-- Action Button Group -->
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="document.getElementById('dashboardExtraWorkModal').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                        <x-icon name="house" class="w-3.5 h-3.5 text-[#E4262A]" />
                        <span>+ Add Extra Work</span>
                    </button>
                    <a href="{{ route('employee.extra-work.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40">
                        <x-icon name="house" class="w-3.5 h-3.5 text-white" />
                        <span>Extra Work Ledger</span>
                    </a>
                    <a href="{{ route('employee.attendance.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40">
                        <x-icon name="calendar-check" class="w-3.5 h-3.5 text-white" />
                        <span>Attendance History</span>
                    </a>
                    <a href="{{ route('employee.leave.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40">
                        <x-icon name="calendar-days" class="w-3.5 h-3.5 text-white" />
                        <span>Request Leave</span>
                    </a>
                </div>

            </div>

        </div>
    </div>

    <!-- PRIMARY SUMMARY GRID -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        
        <!-- CARD 1: TODAY'S SHIFT PUNCH STATUS -->
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                        <x-icon name="clock" class="w-4 h-4 text-emerald-500" />
                        <span>Today's Shift Log</span>
                    </span>
                    @if($todayAttendance)
                        @php $b = $todayAttendance->status_badge; @endphp
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs {{ $b['color'] }}">
                            <x-icon name="{{ $b['lucide_icon'] ?? 'calendar-check' }}" class="w-3.5 h-3.5" />
                            <span>{{ $b['label'] }}</span>
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">Pending</span>
                    @endif
                </div>

                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-500 font-semibold">Check-In Time:</span>
                        <span class="font-bold text-slate-900 tabular-nums">{{ $todayAttendance?->formatted_check_in ?? 'Not recorded' }}</span>
                    </div>

                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-500 font-semibold">Check-Out Time:</span>
                        <span class="font-bold text-slate-900 tabular-nums">{{ $todayAttendance?->formatted_check_out ?? ($todayAttendance?->check_in ? 'In progress...' : 'Not recorded') }}</span>
                    </div>

                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-100">
                        <span class="text-emerald-800 font-bold">Total Work Duration:</span>
                        <span class="font-extrabold text-emerald-700 text-sm tabular-nums">{{ $todayAttendance?->formatted_duration ?? '0h 00m' }}</span>
                    </div>
                </div>
            </div>

            <div class="pt-4 mt-3 border-t border-slate-100">
                @if($todayAttendance && $todayAttendance->late_minutes > 0)
                    <p class="text-[11px] text-amber-700 font-bold bg-amber-50 p-2.5 rounded-xl border border-amber-200 flex items-center gap-1.5">
                        <x-icon name="clock-alert" class="w-4 h-4 text-amber-600 shrink-0" />
                        <span>Late Arrival: +{{ $todayAttendance->late_minutes }} minutes after scheduled start time.</span>
                    </p>
                @else
                    <p class="text-[11px] text-slate-400 font-medium flex items-center gap-1.5">
                        <x-icon name="shield-check" class="w-4 h-4 text-slate-400 shrink-0" />
                        <span>Biometric and administrator attendance logging policy active.</span>
                    </p>
                @endif
            </div>
        </div>

        <!-- CARD 2: MY ASSIGNED SHIFT -->
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                        <x-icon name="calendar-range" class="w-4 h-4 text-[#E4262A]" />
                        <span>Assigned Shift</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs {{ $employee->shift?->type === 'night' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                        @if($employee->shift?->type === 'night')
                            <x-icon name="moon" class="w-3.5 h-3.5 text-indigo-700" />
                            <span>Night Shift</span>
                        @else
                            <x-icon name="sun" class="w-3.5 h-3.5 text-amber-800" />
                            <span>Day Shift</span>
                        @endif
                    </span>
                </div>

                @if($employee->shift)
                    <h3 class="text-xl font-black text-slate-900 font-display">{{ $employee->shift->name }}</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">{{ $employee->shift->description }}</p>

                    <div class="mt-4 p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 font-semibold">Scheduled Hours:</span>
                            <span class="font-bold text-slate-800 tabular-nums">{{ $employee->shift->formatted_start_time }} &rarr; {{ $employee->shift->formatted_end_time }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 font-semibold">Working Days:</span>
                            <span class="font-semibold text-slate-700">Mon &ndash; Fri (Sat &amp; Sun Off)</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 font-semibold">Grace Period:</span>
                            <span class="font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded tabular-nums">{{ $employee->shift->grace_period }} mins</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 font-semibold">Break Allowance:</span>
                            <span class="font-bold text-slate-700 tabular-nums">{{ $employee->shift->break_duration }} mins</span>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic">No shift currently assigned.</p>
                @endif
            </div>

            <div class="pt-4 mt-3 border-t border-slate-100">
                <a href="{{ route('employee.shift.index') }}" class="text-xs font-black text-brand-600 hover:text-brand-800 flex items-center justify-between group">
                    <span>View Schedule & Rotation History</span>
                    <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                </a>
            </div>
        </div>

        <!-- CARD 3: MY LEAVE & OVERTIME BALANCE -->
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                        <x-icon name="clock" class="w-4 h-4 text-purple-500" />
                        <span>Leave & Overtime</span>
                    </span>
                    <a href="{{ route('employee.leave.index') }}" class="text-xs font-black text-emerald-600 hover:text-emerald-800 hover:underline">
                        Apply Leave
                    </a>
                </div>

                <!-- 2-Col Metric Cards -->
                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-100">
                        <span class="text-[10px] font-black uppercase tracking-wider text-emerald-800">Remaining Leave</span>
                        <p class="text-2xl font-extrabold text-emerald-700 tracking-tight tabular-nums mt-1">{{ $remainingLeave }} <span class="text-xs font-medium">Days</span></p>
                        <span class="text-[10px] text-emerald-600 font-semibold block mt-0.5 tabular-nums">Used: {{ $usedLeave }} / {{ $totalQuota }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-purple-50/70 border border-purple-100">
                        <span class="text-[10px] font-black uppercase tracking-wider text-purple-800">This Month's OT</span>
                        <p class="text-2xl font-extrabold text-purple-700 tracking-tight tabular-nums mt-1">{{ number_format($monthlyOvertime, 1) }} <span class="text-xs font-medium">hrs</span></p>
                        <span class="text-[10px] text-purple-600 font-semibold block mt-0.5 tabular-nums">Total: {{ number_format($totalOvertime, 1) }}h</span>
                    </div>
                </div>

                <!-- Leave Quota Breakdown -->
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 text-xs space-y-1.5">
                    <span class="text-slate-400 block font-black text-[10px] uppercase tracking-wider">Leave Quota Entitlement:</span>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-600 font-medium">Annual Leave:</span>
                        <span class="font-bold text-slate-800 tabular-nums">{{ $employee->annual_leave_quota }} Days</span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-600 font-medium">Sick / Medical:</span>
                        <span class="font-bold text-slate-800 tabular-nums">{{ $employee->sick_leave_quota }} Days</span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-600 font-medium">Casual Leave:</span>
                        <span class="font-bold text-slate-800 tabular-nums">{{ $employee->casual_leave_quota }} Days</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between pt-4 mt-3 border-t border-slate-100 text-xs">
                <a href="{{ route('employee.leave.index') }}" class="font-bold text-emerald-600 hover:text-emerald-800">Leave History &rarr;</a>
                <a href="{{ route('employee.overtime.index') }}" class="font-bold text-purple-600 hover:text-purple-800">Overtime History &rarr;</a>
            </div>
        </div>

    </div>

    <!-- INTEGRATED TASK TRACKER & PROJECTS WIDGET -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-sm relative overflow-hidden group">
        <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-blue-600 via-indigo-500 to-[#E4262A]"></div>
        
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-5 border-b border-slate-100 gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-200">
                        <x-icon name="check-square" class="w-3.5 h-3.5 text-blue-600" />
                        Integrated Task Tracker
                    </span>
                    <span class="text-xs text-slate-400 font-mono">&bull;</span>
                    <span class="text-xs font-semibold text-slate-500">Execution & Milestones</span>
                </div>
                <h3 class="text-xl font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                    <span>My Assigned Tasks & Active Projects</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Understand your active assignments, deadlines, and project deliverables at a glance.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('tasktracker.my-tasks') }}" class="px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold transition-all shadow-md shadow-red-500/20 flex items-center gap-1.5 cursor-pointer">
                    <x-icon name="kanban" class="w-3.5 h-3.5 text-white" />
                    <span>My Kanban Board</span>
                </a>
                <a href="{{ route('tasktracker.my-projects') }}" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer">
                    <x-icon name="folder" class="w-3.5 h-3.5 text-slate-600" />
                    <span>All Projects</span>
                </a>
            </div>
        </div>

        <!-- Task Stats Counters -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 py-4 border-b border-slate-100">
            <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">Assigned Tasks</span>
                    <span class="text-xl font-black font-mono text-slate-900">{{ $taskStats['total_assigned'] }}</span>
                </div>
                <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                    <x-icon name="check-square" class="w-4 h-4" />
                </div>
            </div>

            <div class="p-3 bg-blue-50/50 rounded-2xl border border-blue-100 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-600 block">In Progress</span>
                    <span class="text-xl font-black font-mono text-blue-700">{{ $taskStats['in_progress'] }}</span>
                </div>
                <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                    <x-icon name="refresh-cw" class="w-4 h-4" />
                </div>
            </div>

            <div class="p-3 bg-amber-50/50 rounded-2xl border border-amber-100 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-700 block">Due Today</span>
                    <span class="text-xl font-black font-mono text-amber-700">{{ $taskStats['due_today'] }}</span>
                </div>
                <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                    <x-icon name="calendar" class="w-4 h-4" />
                </div>
            </div>

            <div class="p-3 {{ $taskStats['overdue'] > 0 ? 'bg-red-50 border-red-200' : 'bg-slate-50 border-slate-100' }} rounded-2xl border flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider {{ $taskStats['overdue'] > 0 ? 'text-red-600' : 'text-slate-400' }} block">Overdue</span>
                    <span class="text-xl font-black font-mono {{ $taskStats['overdue'] > 0 ? 'text-red-700 animate-pulse' : 'text-slate-900' }}">{{ $taskStats['overdue'] }}</span>
                </div>
                <div class="w-8 h-8 rounded-xl {{ $taskStats['overdue'] > 0 ? 'bg-red-100 text-red-600' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center">
                    <x-icon name="alert-circle" class="w-4 h-4" />
                </div>
            </div>
        </div>

        <!-- Two Columns: Active Tasks List & Project Participation -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-5">
            <!-- Left: Active Assigned Tasks -->
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">Top Priority Tasks</h4>
                    <a href="{{ route('tasktracker.my-tasks') }}" class="text-xs font-bold text-[#E4262A] hover:underline">
                        View All ({{ $taskStats['total_assigned'] }}) &rarr;
                    </a>
                </div>

                <div class="space-y-2.5">
                    @forelse($assignedTasks as $task)
                        <div class="p-3 rounded-xl border {{ $task->isOverdue() ? 'border-red-200 bg-red-50/20' : 'border-slate-200/80' }} bg-white hover:border-slate-300 transition-all flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 mb-1">
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-mono font-bold bg-slate-100 text-slate-700">{{ $task->task_code }}</span>
                                    <span class="px-2 py-0.2 rounded-full text-[9px] font-extrabold border {{ $task->priority_badge_color }}">{{ ucfirst($task->priority) }}</span>
                                    @if($task->project)
                                        <span class="text-[10px] text-slate-400 truncate">&bull; {{ $task->project->name }}</span>
                                    @endif
                                </div>
                                <a href="{{ route('tasktracker.tasks.show', $task) }}" class="text-xs font-bold text-slate-900 hover:text-[#E4262A] truncate block">
                                    {{ $task->title }}
                                </a>
                            </div>

                            <div class="text-right shrink-0">
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border {{ $task->status_badge_color }} block mb-1">
                                    {{ $task->status_label }}
                                </span>
                                <span class="font-mono text-[10px] {{ $task->isOverdue() ? 'text-red-600 font-bold' : 'text-slate-400' }}">
                                    {{ $task->due_date ? $task->due_date->format('M d') : 'No date' }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-6 text-slate-400 text-xs bg-slate-50/50 rounded-xl border border-dashed border-slate-200">
                            <p class="font-bold text-slate-600">No active tasks assigned to you right now.</p>
                            <p class="text-[11px] mt-0.5">Check your projects or board for updates.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Right: Assigned Projects Progress -->
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">My Projects Progress</h4>
                    <a href="{{ route('tasktracker.my-projects') }}" class="text-xs font-bold text-[#E4262A] hover:underline">
                        View All Projects &rarr;
                    </a>
                </div>

                <div class="space-y-3">
                    @forelse($assignedProjects as $p)
                        <div class="p-3 rounded-xl border border-slate-200/80 bg-slate-50/50 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center gap-1.5 truncate">
                                    <span class="font-mono font-bold text-slate-600 text-[10px]">[{{ $p->code }}]</span>
                                    <a href="{{ route('tasktracker.projects.show', $p) }}" class="font-bold text-slate-900 hover:text-[#E4262A] truncate">
                                        {{ $p->name }}
                                    </a>
                                </div>
                                <span class="font-mono font-bold text-slate-800 text-xs shrink-0">{{ $p->progress_percent }}%</span>
                            </div>
                            <div class="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden">
                                <div class="bg-[#E4262A] h-full rounded-full" style="width: {{ $p->progress_percent }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-6 text-slate-400 text-xs bg-slate-50/50 rounded-xl border border-dashed border-slate-200">
                            <p class="font-bold text-slate-600">You are not assigned to any projects yet.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
            <span>&bull; Task tracking is strictly for project management and does not alter attendance or overtime calculation hours.</span>
            <a href="{{ route('tasktracker.dashboard') }}" class="text-[#E4262A] font-bold hover:underline">
                Full Task Hub &rarr;
            </a>
        </div>
    </div>

    <!-- PERSONAL MONTHLY WORK SUMMARY (Dynamic Month Selection - Defaults to October) -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-sm relative overflow-hidden group">
        <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-[#E4262A] via-rose-500 to-amber-500"></div>
        
        <div class="flex flex-col lg:flex-row lg:items-center justify-between pb-5 border-b border-slate-100 gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-black uppercase tracking-wider bg-red-50 text-[#E4262A] border border-red-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#E4262A] animate-pulse"></span>
                        My Monthly Work Summary
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        <span>Active Month: <strong class="text-slate-900">{{ $employeeMonthlySummary['label'] }}</strong></span>
                    </span>
                    @if($employeeMonthlySummary['month'] === \Carbon\Carbon::now()->format('Y-m'))
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Current Month
                        </span>
                    @endif
                </div>

                <h3 class="text-xl font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                    <span>Monthly Work &amp; Hours Summary &bull; {{ $employeeMonthlySummary['label'] }}</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5 max-w-2xl">
                    Your personal days worked, standard office hours, and separate remote & extra work records for {{ $employeeMonthlySummary['label'] }}.
                </p>
            </div>

            <!-- Month Switcher & Deep Links -->
            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Stepper Form -->
                <form action="{{ route('employee.dashboard') }}" method="GET" class="inline-flex items-center bg-slate-50 p-1 rounded-2xl border border-slate-200 shadow-2xs">
                    <a href="{{ route('employee.dashboard', ['month' => $employeeMonthlySummary['prev_month']]) }}" 
                       class="p-1.5 rounded-xl text-slate-500 hover:text-slate-900 hover:bg-white transition-colors" title="Previous Month">
                        <x-icon name="chevron-left" class="w-4 h-4" />
                    </a>

                    <div class="px-2">
                        <input type="month" name="month" value="{{ $employeeMonthlySummary['month'] }}" onchange="this.form.submit()" 
                               class="bg-transparent text-xs font-bold tabular-nums text-slate-800 border-none focus:ring-0 cursor-pointer p-0 text-center">
                    </div>

                    <a href="{{ route('employee.dashboard', ['month' => $employeeMonthlySummary['next_month']]) }}" 
                       class="p-1.5 rounded-xl text-slate-500 hover:text-slate-900 hover:bg-white transition-colors" title="Next Month">
                        <x-icon name="chevron-right" class="w-4 h-4" />
                    </a>
                </form>

                @if($employeeMonthlySummary['month'] !== \Carbon\Carbon::now()->format('Y-m'))
                    <a href="{{ route('employee.dashboard') }}" class="px-3 py-2 rounded-xl text-xs font-bold text-[#E4262A] bg-red-50 hover:bg-red-100 border border-red-200 transition-colors">
                        Reset to This Month
                    </a>
                @endif

                <a href="{{ route('employee.attendance.monthlySummary', ['month' => $employeeMonthlySummary['month']]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-black shadow-sm shadow-red-500/20 transition-all hover:scale-105 active:scale-95">
                    <span>Full Time Card &amp; Calendar</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>

        <!-- 4-Stat Core Monthly Pillars -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-5">
            <!-- Pillar 1: Days Worked -->
            <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200/80 hover:border-slate-300 transition-colors">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Days Worked</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-slate-600 border border-slate-200">
                        {{ $employeeMonthlySummary['days_worked'] }} / {{ $employeeMonthlySummary['working_days'] }} Days
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums">
                        {{ $employeeMonthlySummary['days_worked'] }}
                        <span class="text-xs text-slate-500 font-semibold">/ {{ $employeeMonthlySummary['working_days'] }}</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                        <span>Attendance Target:</span>
                        <span class="font-bold text-slate-800 tabular-nums">{{ $employeeMonthlySummary['completion_pct'] }}%</span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                        <div class="bg-slate-800 h-1.5 rounded-full" style="width: {{ min(100, $employeeMonthlySummary['completion_pct']) }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Pillar 2: Standard Office Hours -->
            <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200/80 hover:border-slate-300 transition-colors">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Office Hours</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-slate-600 border border-slate-200">
                        Biometric / Check-In
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums">
                        {{ number_format($employeeMonthlySummary['office_hours'], 1) }}<span class="text-xs text-slate-500 font-semibold">h</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                        <span>Shift Overtime:</span>
                        <span class="font-bold text-purple-700 tabular-nums">+{{ number_format($employeeMonthlySummary['overtime_hours'], 1) }}h</span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                        <div class="bg-emerald-600 h-1.5 rounded-full" style="width: {{ min(100, $employeeMonthlySummary['hours_pct']) }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Pillar 3: Remote & Extra Work (Isolated Ledger) -->
            <div class="p-4 sm:p-5 rounded-2xl bg-sky-50/60 border border-sky-100 hover:border-sky-200 transition-colors">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-sky-800">Remote &amp; Extra Work</span>
                    @if($employeeMonthlySummary['pending_extra_count'] > 0)
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-200 animate-pulse">
                            {{ $employeeMonthlySummary['pending_extra_count'] }} Pending
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-sky-700 border border-sky-200">
                            Approved Ledger
                        </span>
                    @endif
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-sky-800 tracking-tight tabular-nums">
                        +{{ number_format($employeeMonthlySummary['extra_hours'], 1) }}<span class="text-xs text-sky-600 font-semibold">h</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-sky-700 tabular-nums">
                        <span>Remote: {{ number_format($employeeMonthlySummary['remote_hours'], 1) }}h</span>
                        <span>Extra OT: {{ number_format($employeeMonthlySummary['extra_ot_hours'], 1) }}h</span>
                    </div>
                    <div class="w-full bg-sky-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                        @php
                            $extraRatio = $employeeMonthlySummary['expected_hours'] > 0 
                                ? round(($employeeMonthlySummary['extra_hours'] / $employeeMonthlySummary['expected_hours']) * 100, 1) 
                                : 0;
                        @endphp
                        <div class="bg-sky-600 h-1.5 rounded-full" style="width: {{ min(100, $extraRatio) }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Pillar 4: Grand Total Productive Hours -->
            <div class="p-4 sm:p-5 rounded-2xl bg-red-50/50 border border-red-100 hover:border-red-200 transition-colors">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-rose-800">Grand Total Productive</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-[#E4262A] border border-red-200">
                        Combined Total
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-[#E4262A] tracking-tight tabular-nums">
                        {{ number_format($employeeMonthlySummary['grand_total_hours'], 1) }}<span class="text-xs text-rose-600 font-semibold">h</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-600 tabular-nums">
                        <span>Target: {{ number_format($employeeMonthlySummary['expected_hours'], 1) }}h</span>
                        <span class="font-bold text-emerald-700">{{ $employeeMonthlySummary['grand_hours_pct'] }}%</span>
                    </div>
                    <div class="w-full bg-red-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                        <div class="bg-[#E4262A] h-1.5 rounded-full" style="width: {{ min(100, $employeeMonthlySummary['grand_hours_pct']) }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Breakdown Footer Strip -->
        <div class="mt-4 pt-3.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
            <div class="flex flex-wrap items-center gap-3">
                <span class="font-bold text-slate-700">Attendance Breakdown:</span>
                <span class="inline-flex items-center gap-1 text-emerald-700 font-bold tabular-nums">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    {{ $employeeMonthlySummary['days_present'] }} Present
                </span>
                <span class="inline-flex items-center gap-1 text-amber-700 font-bold tabular-nums">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    {{ $employeeMonthlySummary['days_late'] }} Late
                </span>
                <span class="inline-flex items-center gap-1 text-rose-700 font-bold tabular-nums">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    {{ $employeeMonthlySummary['days_absent'] }} Absent
                </span>
                <span class="inline-flex items-center gap-1 text-sky-700 font-bold tabular-nums">
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                    {{ $employeeMonthlySummary['days_leave'] }} Leave
                </span>
                <span class="text-slate-300">|</span>
                <span class="font-semibold text-slate-600">
                    Punctuality: <strong class="text-emerald-700 font-bold tabular-nums">{{ $employeeMonthlySummary['punctuality_rate'] }}%</strong>
                </span>
            </div>
            <div>
                <a href="{{ route('employee.attendance.monthlySummary', ['month' => $employeeMonthlySummary['month']]) }}" class="text-[#E4262A] font-bold hover:underline inline-flex items-center gap-1">
                    <span>View Calendar Time Card &amp; Daily Breakdown</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>
    </div>

    <!-- MY WORK: OFFICE ATTENDANCE & REMOTE / EXTRA WORK PANEL -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 mb-5 gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A]"></span>
                    <h3 class="text-base font-black text-slate-900 tracking-tight font-display">My Work &bull; Office & Extra Work Breakdown</h3>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Office attendance and work done outside scheduled hours (Remote Work / Overtime) are kept strictly separate.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="document.getElementById('dashboardExtraWorkModal').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold shadow-sm shadow-red-500/20 transition-all cursor-pointer">
                    <x-icon name="house" class="w-3.5 h-3.5" />
                    <span>+ Add Extra Work</span>
                </button>
                <a href="{{ route('employee.extra-work.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                    View All &rarr;
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
            <!-- Today's Office Attendance Box -->
            <div class="p-5 rounded-2xl bg-slate-50/80 border border-slate-200 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-black uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                            <x-icon name="briefcase-business" class="w-4 h-4 text-slate-700" />
                            <span>Today's Office Attendance</span>
                        </span>
                        @if($todayAttendance)
                            @php $badge = $todayAttendance->status_badge; @endphp
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold {{ $badge['color'] }}">
                                <x-icon name="{{ $badge['lucide_icon'] ?? 'calendar-check' }}" class="w-3.5 h-3.5" />
                                <span>{{ $badge['label'] }}</span>
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-200 text-slate-600">
                                Not Clocked In
                            </span>
                        @endif
                    </div>

                    <div class="p-3.5 bg-white rounded-xl border border-slate-200/80 text-xs flex items-center justify-between">
                        <div>
                            <span class="text-slate-400 text-[10px] uppercase font-bold block">Office Window</span>
                            <span class="font-bold text-slate-900 text-sm tabular-nums">
                                {{ $todayAttendance?->formatted_check_in ?? '08:00 AM' }} &rarr; {{ $todayAttendance?->formatted_check_out ?? ($todayAttendance?->check_in ? 'In Progress' : '05:00 PM') }}
                            </span>
                        </div>
                        <div class="text-right">
                            <span class="text-slate-400 text-[10px] uppercase font-bold block">Office Hours</span>
                            <span class="font-extrabold text-[#E4262A] text-sm tabular-nums">
                                {{ $todayAttendance ? number_format($todayAttendance->working_hours, 1) . 'h' : '0.0h' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-3 pt-3 border-t border-slate-200/60 flex items-center justify-between text-[11px] text-slate-400">
                    <span>Physical workplace attendance</span>
                    <span class="font-bold text-slate-600">Standard Shift</span>
                </div>
            </div>

            <!-- Remote Work / Extra Work Box -->
            <div class="p-5 rounded-2xl bg-red-50/30 border border-red-200/60 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-black uppercase tracking-wider text-slate-900 flex items-center gap-1.5">
                            <x-icon name="house" class="w-4 h-4 text-slate-900" />
                            <span>Today's Extra Work Log</span>
                        </span>
                        @php
                            $todayExtraCount = $todayExtraWorks->count();
                            $todayPendingExtra = $todayExtraWorks->where('status', 'pending')->count();
                        @endphp
                        @if($todayExtraCount > 0)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $todayPendingExtra > 0 ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $todayExtraCount }} Logged ({{ $todayPendingExtra }} Pending)
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-500">
                                None Logged Today
                            </span>
                        @endif
                    </div>

                    @if($todayExtraWorks->isNotEmpty())
                        <div class="space-y-2">
                            @foreach($todayExtraWorks as $ew)
                                @php
                                    $tb = $ew->type_badge;
                                    $sb = $ew->status_badge;
                                @endphp
                                <div class="p-3 bg-white rounded-xl border border-red-100 flex items-center justify-between text-xs">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-bold text-[10px] {{ $tb['bg'] }} {{ $tb['text'] }} border {{ $tb['border'] }}">
                                            <x-icon name="{{ $tb['lucide_icon'] ?? 'house' }}" class="w-3 h-3" />
                                            <span>{{ $tb['label'] }}</span>
                                        </span>
                                        <span class="font-bold text-slate-800 tabular-nums">
                                            {{ \Carbon\Carbon::parse($ew->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($ew->end_time)->format('h:i A') }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900 tabular-nums">{{ $ew->formatted_duration }}</span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-bold text-[10px] {{ $sb['bg'] }} {{ $sb['text'] }} border {{ $sb['border'] }}">
                                            <x-icon name="{{ $sb['lucide_icon'] ?? 'badge-check' }}" class="w-3 h-3" />
                                            <span>{{ $sb['label'] }}</span>
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-4 bg-white/80 rounded-xl border border-red-100/80 text-center py-4">
                            <p class="text-xs text-slate-600 font-medium">Worked late or from home tonight?</p>
                            <button type="button" onclick="document.getElementById('dashboardExtraWorkModal').classList.remove('hidden')" class="mt-2 text-xs font-bold text-[#E4262A] hover:underline cursor-pointer">
                                + Submit Extra Work Entry
                            </button>
                        </div>
                    @endif
                </div>

                <div class="mt-3 pt-3 border-t border-red-200/50 flex items-center justify-between text-[11px] text-slate-500">
                    <span class="flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        Approval Required
                    </span>
                    <span class="italic text-slate-400">Isolated from office hours</span>
                </div>
            </div>
        </div>

        <!-- Workflow Visual Banner -->
        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2 text-slate-600 font-medium">
                <span class="font-bold text-slate-900">Approval Lifecycle:</span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold text-[11px]">1. Pending</span>
                <span class="text-slate-400">&rarr;</span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-semibold text-[11px]">2. Admin Review</span>
                <span class="text-slate-400">&rarr;</span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold text-[11px]">3. Approved Extra Work / OT</span>
            </div>
            <div class="text-[11px] text-slate-400 italic">
                Prevents automatic unauthorized hours accumulation
            </div>
        </div>
    </div>

    <!-- RECENT ATTENDANCE HISTORY TABLE -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                    <x-icon name="calendar-check" class="w-4 h-4 text-emerald-600" />
                    <span>My Recent Attendance History</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">Your personal check-in, check-out, duration, and overtime logs</p>
            </div>
            <a href="{{ route('employee.attendance.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 text-xs font-bold transition-all shadow-2xs">
                <span>View Full Attendance Log</span>
                <span>&rarr;</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/90 text-slate-500 font-extrabold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Shift Date</th>
                        <th class="px-6 py-4 text-left align-middle">Shift</th>
                        <th class="px-6 py-4 text-left align-middle">Check-In</th>
                        <th class="px-6 py-4 text-left align-middle">Check-Out</th>
                        <th class="px-6 py-4 text-center align-middle">Duration</th>
                        <th class="px-6 py-4 text-center align-middle">Overtime</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentAttendances as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-6 py-4 font-bold text-slate-900 align-middle tabular-nums">
                                <div>{{ $att->attendance_date->format('M d, Y') }}</div>
                                <span class="text-[10px] text-slate-400 font-semibold">{{ $att->attendance_date->format('l') }}</span>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                <span class="font-bold text-slate-800">{{ $att->shift->name ?? 'N/A' }}</span>
                                <span class="flex items-center gap-1 text-[10px] text-slate-400 mt-0.5">
                                    @if($att->shift && $att->shift->type === 'night')
                                        <x-icon name="moon" class="w-3 h-3 text-indigo-600" />
                                        <span>Night</span>
                                    @else
                                        <x-icon name="sun" class="w-3 h-3 text-amber-500" />
                                        <span>Day</span>
                                    @endif
                                </span>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                @if($att->check_in)
                                    <div class="font-bold text-slate-800 tabular-nums">{{ $att->formatted_check_in }}</div>
                                    @if($att->late_minutes > 0)
                                        <span class="text-[10px] text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded font-bold border border-amber-200 block mt-0.5 w-fit tabular-nums">+{{ $att->late_minutes }}m late</span>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic">No check-in</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 align-middle">
                                @if($att->check_out)
                                    <div class="font-bold text-slate-800 tabular-nums">{{ $att->formatted_check_out }}</div>
                                @elseif($att->check_in)
                                    <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                        In progress
                                    </span>
                                @else
                                    <span class="text-slate-400">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-bold text-slate-900 text-center align-middle tabular-nums">
                                {{ $att->formatted_duration }}
                            </td>
                            <td class="px-6 py-4 font-bold text-purple-700 text-center align-middle tabular-nums">
                                {{ $att->overtime_hours > 0 ? '+' . $att->overtime_hours . 'h OT' : '—' }}
                            </td>
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black border shadow-2xs {{ $badge['color'] }}">
                                    <x-icon name="{{ $badge['lucide_icon'] ?? 'calendar-check' }}" class="w-3.5 h-3.5" />
                                    <span>{{ $badge['label'] }}</span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400 text-xs">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                        <x-icon name="calendar-days" class="w-6 h-6 text-slate-400" />
                                    </div>
                                    <p class="font-bold text-slate-700">No attendance records found</p>
                                    <p class="text-slate-400 text-[11px]">Your completed shift logs will appear here once recorded.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL: ADD EXTRA WORK FROM DASHBOARD -->
    <div id="dashboardExtraWorkModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200 animate-in fade-in zoom-in duration-200">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-lg font-black text-slate-900 tracking-tight">Record Extra Work</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Submit hours completed outside scheduled office hours</p>
                </div>
                <button type="button" onclick="document.getElementById('dashboardExtraWorkModal').classList.add('hidden')" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer transition-colors" title="Close">
                    <x-icon name="x" class="w-5 h-5" />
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
                                <p class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <x-icon name="house" class="w-3.5 h-3.5 text-slate-700" />
                                    <span>Remote Work</span>
                                </p>
                                <p class="text-[10px] text-slate-400">Work from home</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-3.5 rounded-2xl border border-slate-200 cursor-pointer hover:border-red-300 has-checked:border-[#E4262A] has-checked:bg-red-50/30 transition-all">
                            <input type="radio" name="work_type" value="overtime" class="text-[#E4262A] focus:ring-[#E4262A]">
                            <div>
                                <p class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <x-icon name="clock" class="w-3.5 h-3.5 text-purple-600" />
                                    <span>Overtime</span>
                                </p>
                                <p class="text-[10px] text-slate-400">Shift extension</p>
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
                        <input type="time" name="start_time" value="20:00" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold tabular-nums focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">End Time *</label>
                        <input type="time" name="end_time" value="22:00" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold tabular-nums focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    </div>
                </div>

                <!-- Reason -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Reason / Description of Work *</label>
                    <textarea name="reason" rows="3" required placeholder="e.g. Completed project work from home" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-red-500/20"></textarea>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('dashboardExtraWorkModal').classList.add('hidden')" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold shadow-md shadow-red-500/20 cursor-pointer">
                        Submit
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
