<x-app-layout>
    <x-slot name="header">Employee Portal &bull; Personal Workspace</x-slot>

<div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0">

    <!-- EMPLOYEE PORTAL HERO BANNER -->
    <x-page-banner>
        <x-slot:badgeSlot>
            <div class="flex flex-wrap items-center gap-1.5 min-w-0 max-w-full">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-white/20 text-white border border-white/30 backdrop-blur-md shadow-xs shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                    <span>Employee Portal Workspace</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs text-white/90 font-medium bg-black/20 border border-white/15 backdrop-blur-md min-w-0 max-w-full">
                    <x-icon name="calendar-range" class="w-3.5 h-3.5 text-white/90 shrink-0" />
                    <span class="truncate">Shift Date: <strong class="text-white font-bold">{{ \Carbon\Carbon::now()->format('l, M d, Y') }}</strong></span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs text-white/90 font-medium bg-black/20 border border-white/15 backdrop-blur-md shrink-0">
                    <span>ID: <strong class="text-white font-bold tabular-nums">{{ $employee->employee_id }}</strong></span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-bold backdrop-blur-md border min-w-0 max-w-full {{ $todayAttendance && $todayAttendance->check_in && !$todayAttendance->check_out ? 'bg-emerald-500/25 border-emerald-300/40 text-emerald-200' : ($todayAttendance && $todayAttendance->check_out ? 'bg-white/20 border-white/30 text-white' : 'bg-black/20 border-white/15 text-white/90') }}">
                    @if(!$todayAttendance)
                        <span class="w-1.5 h-1.5 rounded-full bg-white/60 shrink-0"></span>
                        <span class="truncate">Shift Scheduled &bull; Pending Check-In</span>
                    @elseif($todayAttendance->status === 'off_day')
                        <span class="whitespace-nowrap" style="white-space: nowrap !important;">Weekend&nbsp;Off</span>
                    @elseif($todayAttendance->status === 'absent')
                        <span class="text-rose-200 font-bold shrink-0">Marked Absent</span>
                    @elseif($todayAttendance->check_out)
                        <span class="truncate">Shift Completed ({{ $todayAttendance->formatted_duration }})</span>
                    @else
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
                        <span class="truncate">Clocked In: {{ $todayAttendance->formatted_check_in }}</span>
                    @endif
                </span>
            </div>
        </x-slot:badgeSlot>

        <x-slot:titleSlot>
            <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-wrap sm:flex-nowrap">
                <div class="relative shrink-0">
                    <img src="{{ $employee->avatar_url }}" alt="{{ $employee->full_name }}" class="w-7 h-7 sm:w-8 sm:h-8 rounded-full object-cover ring-2 ring-white/60 shadow-md">
                    <span class="w-2.5 h-2.5 rounded-full absolute -bottom-0.5 -right-0.5 bg-emerald-400 ring-1 ring-[#C91F23] shadow-sm animate-pulse"></span>
                </div>
                <span class="truncate text-base sm:text-xl lg:text-2xl font-black text-white font-display">{{ $employee->full_name }}</span>
                <span class="text-white/80 font-normal text-xs sm:text-base hidden sm:inline">&bull; {{ $employee->job_position }}</span>
            </div>
        </x-slot:titleSlot>

        <x-slot:subtitleSlot>
            <p class="text-xs sm:text-sm text-white/85 font-normal break-words max-w-2xl leading-relaxed">
                {{ $employee->department ?? 'Engineering' }} &bull; Personal attendance monitoring, shift hours, overtime ledger, and leave management.
            </p>
        </x-slot:subtitleSlot>

        <x-slot:actions>
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full xl:w-auto pt-1 xl:pt-0">
                <button type="button" onclick="document.getElementById('dashboardExtraWorkModal').classList.remove('hidden')" class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer min-h-[40px] truncate">
                    <x-icon name="house" class="w-3.5 h-3.5 text-[#E4262A] shrink-0" />
                    <span class="truncate">+ Add Extra Work</span>
                </button>
                <a href="{{ route('employee.extra-work.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 min-h-[40px] truncate">
                    <x-icon name="house" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="truncate">Extra Work</span>
                </a>
                <a href="{{ route('employee.attendance.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 min-h-[40px] truncate">
                    <x-icon name="calendar-check" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="truncate">Attendance Log</span>
                </a>
                <a href="{{ route('employee.leave.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 min-h-[40px] truncate">
                    <x-icon name="calendar-days" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="truncate">Request Leave</span>
                </a>
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- PRIMARY SUMMARY GRID: 3 SUMMARY CARDS (1 col on mobile, 2 on tablet, 3 on desktop) -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-6 w-full max-w-full">
        
        <!-- CARD 1: TODAY'S SHIFT PUNCH STATUS -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 p-4 sm:p-6 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow min-w-0 w-full max-w-full overflow-hidden">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3.5 sm:mb-4 min-w-0">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5 min-w-0">
                        <x-icon name="clock" class="w-4 h-4 text-emerald-500 shrink-0" />
                        <span class="truncate">Today's Shift Log</span>
                    </span>
                    @if($todayAttendance)
                        @php $b = $todayAttendance->status_badge; @endphp
                        <span class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full text-xs font-black border shadow-2xs whitespace-nowrap shrink-0 {{ $b['color'] }}" style="white-space: nowrap !important;">
                            <x-icon name="{{ $b['lucide_icon'] ?? 'calendar-check' }}" class="w-3.5 h-3.5 shrink-0" />
                            <span class="whitespace-nowrap" style="white-space: nowrap !important;">{!! str_replace(' ', '&nbsp;', $b['label']) !!}</span>
                        </span>
                    @else
                        <span class="px-2.5 sm:px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200 shrink-0">Pending</span>
                    @endif
                </div>

                <div class="space-y-2.5 sm:space-y-3 text-xs">
                    <div class="flex items-center justify-between p-3 sm:p-3.5 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-100 min-w-0">
                        <span class="text-slate-500 font-semibold truncate mr-2">Check-In Time:</span>
                        <span class="font-bold text-slate-900 tabular-nums shrink-0">{{ $todayAttendance?->formatted_check_in ?? 'Not recorded' }}</span>
                    </div>

                    <div class="flex items-center justify-between p-3 sm:p-3.5 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-100 min-w-0">
                        <span class="text-slate-500 font-semibold truncate mr-2">Check-Out Time:</span>
                        <span class="font-bold text-slate-900 tabular-nums shrink-0">{{ $todayAttendance?->formatted_check_out ?? ($todayAttendance?->check_in ? 'In progress...' : 'Not recorded') }}</span>
                    </div>

                    <div class="flex items-center justify-between p-3 sm:p-3.5 rounded-xl sm:rounded-2xl bg-emerald-50/70 border border-emerald-100 min-w-0">
                        <span class="text-emerald-800 font-bold truncate mr-2">Total Work Duration:</span>
                        <span class="font-extrabold text-emerald-700 text-sm tabular-nums shrink-0">{{ $todayAttendance?->formatted_duration ?? '0h 00m' }}</span>
                    </div>
                </div>
            </div>

            <div class="pt-3.5 sm:pt-4 mt-3 border-t border-slate-100 min-w-0">
                @if($todayAttendance && $todayAttendance->late_minutes > 0)
                    <p class="text-[11px] text-amber-700 font-bold bg-amber-50 p-2 sm:p-2.5 rounded-xl border border-amber-200 flex items-center gap-1.5 min-w-0">
                        <x-icon name="clock-alert" class="w-4 h-4 text-amber-600 shrink-0" />
                        <span class="break-words">Late Arrival: +{{ $todayAttendance->late_minutes }} minutes after scheduled start time.</span>
                    </p>
                @else
                    <p class="text-[11px] text-slate-400 font-medium flex items-center gap-1.5 min-w-0">
                        <x-icon name="shield-check" class="w-4 h-4 text-slate-400 shrink-0" />
                        <span class="truncate">Biometric and administrator attendance logging policy active.</span>
                    </p>
                @endif
            </div>
        </div>

        <!-- CARD 2: MY ASSIGNED SHIFT -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 p-4 sm:p-6 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow min-w-0 w-full max-w-full overflow-hidden">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3.5 sm:mb-4 min-w-0">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5 min-w-0">
                        <x-icon name="calendar-range" class="w-4 h-4 text-[#E4262A] shrink-0" />
                        <span class="truncate">Assigned Shift</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full text-xs font-black border shadow-2xs shrink-0 {{ $employee->shift?->type === 'night' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                        @if($employee->shift?->type === 'night')
                            <x-icon name="moon" class="w-3.5 h-3.5 text-indigo-700 shrink-0" />
                            <span>Night Shift</span>
                        @else
                            <x-icon name="sun" class="w-3.5 h-3.5 text-amber-800 shrink-0" />
                            <span>Day Shift</span>
                        @endif
                    </span>
                </div>

                @if($employee->shift)
                    <h3 class="text-lg sm:text-xl font-black text-slate-900 font-display truncate">{{ $employee->shift->name }}</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed break-words">{{ $employee->shift->description }}</p>

                    <div class="mt-3.5 sm:mt-4 p-3 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-100 space-y-2 sm:space-y-2.5 text-xs">
                        <div class="flex flex-col xs:flex-row xs:items-center justify-between gap-0.5 xs:gap-2 min-w-0">
                            <span class="text-slate-500 font-medium whitespace-nowrap text-[11px] sm:text-xs">Scheduled Hours:</span>
                            <span class="font-bold text-slate-800 tabular-nums text-xs whitespace-nowrap">{{ $employee->shift->formatted_start_time }} &rarr; {{ $employee->shift->formatted_end_time }}</span>
                        </div>
                        <div class="flex flex-col xs:flex-row xs:items-center justify-between gap-0.5 xs:gap-2 min-w-0">
                            <span class="text-slate-500 font-medium whitespace-nowrap text-[11px] sm:text-xs">Working Days:</span>
                            <span class="font-semibold text-slate-700 text-xs whitespace-nowrap">Mon &ndash; Fri <span class="text-slate-400 font-normal">(Sat &amp; Sun Off)</span></span>
                        </div>
                        <div class="flex items-center justify-between gap-2 min-w-0">
                            <span class="text-slate-500 font-medium whitespace-nowrap text-[11px] sm:text-xs">Grace Period:</span>
                            <span class="font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded tabular-nums shrink-0 text-xs">{{ $employee->shift->grace_period }} mins</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 min-w-0">
                            <span class="text-slate-500 font-medium whitespace-nowrap text-[11px] sm:text-xs">Break Allowance:</span>
                            <span class="font-bold text-slate-700 tabular-nums shrink-0 text-xs">{{ $employee->shift->break_duration }} mins</span>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic py-4">No shift currently assigned.</p>
                @endif
            </div>

            <div class="pt-3.5 sm:pt-4 mt-3 border-t border-slate-100 min-w-0">
                <a href="{{ route('employee.shift.index') }}" class="text-xs font-black text-[#E4262A] hover:text-[#c71d21] flex items-center justify-between group min-h-[36px] items-center">
                    <span class="truncate">View Schedule &amp; Rotation History</span>
                    <span class="group-hover:translate-x-1 transition-transform shrink-0 ml-1">&rarr;</span>
                </a>
            </div>
        </div>

        <!-- CARD 3: MY LEAVE & OVERTIME BALANCE (Spans 2 cols on tablet for a balanced grid) -->
        <div class="md:col-span-2 xl:col-span-1 bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 p-4 sm:p-6 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow min-w-0 w-full max-w-full overflow-hidden">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3.5 sm:mb-4 min-w-0">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5 min-w-0">
                        <x-icon name="clock" class="w-4 h-4 text-purple-500 shrink-0" />
                        <span class="truncate">Leave &amp; Overtime</span>
                    </span>
                    <a href="{{ route('employee.leave.index') }}" class="text-xs font-black text-emerald-600 hover:text-emerald-800 hover:underline shrink-0">
                        Apply Leave
                    </a>
                </div>

                <!-- 2-Col Metric Cards -->
                <div class="grid grid-cols-2 gap-2.5 sm:gap-3 mb-3.5 sm:mb-4">
                    <div class="p-3 sm:p-3.5 rounded-xl sm:rounded-2xl bg-emerald-50/70 border border-emerald-100 min-w-0">
                        <span class="text-[10px] font-black uppercase tracking-wider text-emerald-800 block truncate">Remaining Leave</span>
                        <p class="text-xl sm:text-2xl font-extrabold text-emerald-700 tracking-tight tabular-nums mt-1 truncate">
                            {{ $remainingLeave }} <span class="text-xs font-medium">Days</span>
                        </p>
                        <span class="text-[10px] text-emerald-600 font-semibold block mt-0.5 tabular-nums truncate">Used: {{ $usedLeave }} / {{ $totalQuota }}</span>
                    </div>

                    <div class="p-3 sm:p-3.5 rounded-xl sm:rounded-2xl bg-purple-50/70 border border-purple-100 min-w-0">
                        <span class="text-[10px] font-black uppercase tracking-wider text-purple-800 block truncate">This Month's OT</span>
                        <p class="text-xl sm:text-2xl font-extrabold text-purple-700 tracking-tight tabular-nums mt-1 truncate">
                            {{ number_format($monthlyOvertime, 1) }} <span class="text-xs font-medium">hrs</span>
                        </p>
                        <span class="text-[10px] text-purple-600 font-semibold block mt-0.5 tabular-nums truncate">Total: {{ number_format($totalOvertime, 1) }}h</span>
                    </div>
                </div>

                <!-- Leave Quota Breakdown -->
                <div class="p-3 sm:p-3.5 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-100 text-xs space-y-1.5">
                    <span class="text-slate-400 block font-black text-[10px] uppercase tracking-wider">Leave Quota Entitlement:</span>
                    <div class="flex items-center justify-between text-xs gap-2">
                        <span class="text-slate-600 font-medium truncate">Annual Leave:</span>
                        <span class="font-bold text-slate-800 tabular-nums shrink-0">{{ $employee->annual_leave_quota }} Days</span>
                    </div>
                    <div class="flex items-center justify-between text-xs gap-2">
                        <span class="text-slate-600 font-medium truncate">Sick / Medical:</span>
                        <span class="font-bold text-slate-800 tabular-nums shrink-0">{{ $employee->sick_leave_quota }} Days</span>
                    </div>
                    <div class="flex items-center justify-between text-xs gap-2">
                        <span class="text-slate-600 font-medium truncate">Casual Leave:</span>
                        <span class="font-bold text-slate-800 tabular-nums shrink-0">{{ $employee->casual_leave_quota }} Days</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between gap-2 pt-3.5 sm:pt-4 mt-3 border-t border-slate-100 text-xs min-w-0">
                <a href="{{ route('employee.leave.index') }}" class="font-bold text-emerald-600 hover:text-emerald-800 min-h-[36px] inline-flex items-center whitespace-nowrap">Leave History &rarr;</a>
                <a href="{{ route('employee.overtime.index') }}" class="font-bold text-purple-600 hover:text-purple-800 min-h-[36px] inline-flex items-center whitespace-nowrap">Overtime History &rarr;</a>
            </div>
        </div>

    </div>

    <!-- INTEGRATED TASK TRACKER & PROJECTS WIDGET -->
    <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 p-4 sm:p-6 md:p-7 shadow-sm relative overflow-hidden group w-full max-w-full">
        <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-blue-600 via-indigo-500 to-[#E4262A]"></div>
        
        <div class="flex flex-col md:flex-row md:items-center justify-between pb-4 sm:pb-5 border-b border-slate-100 gap-3.5 sm:gap-4 min-w-0">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2 mb-1 min-w-0">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-200 shrink-0">
                        <x-icon name="check-square" class="w-3.5 h-3.5 text-blue-600 shrink-0" />
                        <span>Integrated Task Tracker</span>
                    </span>
                    <span class="text-xs text-slate-400 font-mono hidden sm:inline">&bull;</span>
                    <span class="text-xs font-semibold text-slate-500 truncate">Execution &amp; Milestones</span>
                </div>
                <h3 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                    <span class="truncate">My Assigned Tasks &amp; Active Projects</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5 break-words">
                    Understand your active assignments, deadlines, and project deliverables at a glance.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 w-full md:w-auto shrink-0">
                <a href="{{ route('tasktracker.my-tasks') }}" class="flex-1 md:flex-initial justify-center px-3.5 sm:px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#c71d21] text-white text-xs font-bold transition-all shadow-md shadow-red-500/20 flex items-center gap-1.5 cursor-pointer min-h-[38px] text-center whitespace-nowrap shrink-0">
                    <x-icon name="kanban" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span class="whitespace-nowrap">My Kanban Board</span>
                </a>
                <a href="{{ route('tasktracker.my-projects') }}" class="flex-1 md:flex-initial justify-center px-3 sm:px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer min-h-[38px] text-center whitespace-nowrap shrink-0">
                    <x-icon name="folder" class="w-3.5 h-3.5 text-slate-600 shrink-0" />
                    <span class="whitespace-nowrap">All Projects</span>
                </a>
            </div>
        </div>

        <!-- Task Stats Counters (2 cols on mobile, 2 on tablet, 4 on desktop) -->
        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5 py-3.5 sm:py-4 border-b border-slate-100 w-full max-w-full">
            <div class="p-2.5 sm:p-3 bg-slate-50 rounded-xl sm:rounded-2xl border border-slate-100 flex items-center justify-between min-w-0">
                <div class="min-w-0 mr-2">
                    <span class="text-[9px] sm:text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block truncate">Assigned Tasks</span>
                    <span class="text-lg sm:text-xl font-black font-mono text-slate-900 tabular-nums truncate block">{{ $taskStats['total_assigned'] }}</span>
                </div>
                <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                    <x-icon name="check-square" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                </div>
            </div>

            <div class="p-2.5 sm:p-3 bg-blue-50/50 rounded-xl sm:rounded-2xl border border-blue-100 flex items-center justify-between min-w-0">
                <div class="min-w-0 mr-2">
                    <span class="text-[9px] sm:text-[10px] font-extrabold uppercase tracking-wider text-blue-600 block truncate">In Progress</span>
                    <span class="text-lg sm:text-xl font-black font-mono text-blue-700 tabular-nums truncate block">{{ $taskStats['in_progress'] }}</span>
                </div>
                <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                    <x-icon name="refresh-cw" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                </div>
            </div>

            <div class="p-2.5 sm:p-3 bg-amber-50/50 rounded-xl sm:rounded-2xl border border-amber-100 flex items-center justify-between min-w-0">
                <div class="min-w-0 mr-2">
                    <span class="text-[9px] sm:text-[10px] font-extrabold uppercase tracking-wider text-amber-700 block truncate">Due Today</span>
                    <span class="text-lg sm:text-xl font-black font-mono text-amber-700 tabular-nums truncate block">{{ $taskStats['due_today'] }}</span>
                </div>
                <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <x-icon name="calendar" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                </div>
            </div>

            <div class="p-2.5 sm:p-3 {{ $taskStats['overdue'] > 0 ? 'bg-red-50 border-red-200' : 'bg-slate-50 border-slate-100' }} rounded-xl sm:rounded-2xl border flex items-center justify-between min-w-0">
                <div class="min-w-0 mr-2">
                    <span class="text-[9px] sm:text-[10px] font-extrabold uppercase tracking-wider {{ $taskStats['overdue'] > 0 ? 'text-red-600' : 'text-slate-400' }} block truncate">Overdue</span>
                    <span class="text-lg sm:text-xl font-black font-mono {{ $taskStats['overdue'] > 0 ? 'text-red-700 animate-pulse' : 'text-slate-900' }} tabular-nums truncate block">{{ $taskStats['overdue'] }}</span>
                </div>
                <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl {{ $taskStats['overdue'] > 0 ? 'bg-red-100 text-red-600' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center shrink-0">
                    <x-icon name="alert-circle" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                </div>
            </div>
        </div>

        <!-- Two Columns: Active Tasks List & Project Participation (Stacked on mobile/tablet) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6 pt-4 sm:pt-5 w-full max-w-full min-w-0">
            <!-- Left: Active Assigned Tasks -->
            <div class="min-w-0 w-full max-w-full">
                <div class="flex items-center justify-between gap-2 mb-2.5 sm:mb-3 min-w-0">
                    <h4 class="text-xs font-black uppercase tracking-wider text-slate-700 truncate">Top Priority Tasks</h4>
                    <a href="{{ route('tasktracker.my-tasks') }}" class="text-xs font-bold text-[#E4262A] hover:underline shrink-0">
                        View All ({{ $taskStats['total_assigned'] }}) &rarr;
                    </a>
                </div>

                <div class="space-y-2 sm:space-y-2.5">
                    @forelse($assignedTasks as $task)
                        <div class="p-2.5 sm:p-3 rounded-xl border {{ $task->isOverdue() ? 'border-red-200 bg-red-50/20' : 'border-slate-200/80' }} bg-white hover:border-slate-300 transition-all flex items-center justify-between gap-2.5 sm:gap-3 min-w-0 w-full max-w-full">
                            <div class="min-w-0 flex-1 overflow-hidden">
                                <div class="flex flex-wrap items-center gap-1 sm:gap-1.5 mb-1 min-w-0">
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-mono font-bold bg-slate-100 text-slate-700 shrink-0">{{ $task->task_code }}</span>
                                    <span class="px-1.5 sm:px-2 py-0.2 rounded-full text-[9px] font-extrabold border shrink-0 {{ $task->priority_badge_color }}">{{ ucfirst($task->priority) }}</span>
                                    @if($task->project)
                                        <span class="text-[10px] text-slate-400 truncate max-w-[140px] sm:max-w-[200px]">&bull; {{ $task->project->name }}</span>
                                    @endif
                                </div>
                                <a href="{{ route('tasktracker.tasks.show', $task) }}" class="text-xs font-bold text-slate-900 hover:text-[#E4262A] truncate block" title="{{ $task->title }}">
                                    {{ $task->title }}
                                </a>
                            </div>

                            <div class="text-right shrink-0">
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border {{ $task->status_badge_color }} block mb-0.5 whitespace-nowrap">
                                    {{ $task->status_label }}
                                </span>
                                <span class="font-mono text-[10px] {{ $task->isOverdue() ? 'text-red-600 font-bold' : 'text-slate-400' }} block whitespace-nowrap">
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
            <div class="min-w-0 w-full max-w-full">
                <div class="flex items-center justify-between gap-2 mb-2.5 sm:mb-3 min-w-0">
                    <h4 class="text-xs font-black uppercase tracking-wider text-slate-700 truncate">My Projects Progress</h4>
                    <a href="{{ route('tasktracker.my-projects') }}" class="text-xs font-bold text-[#E4262A] hover:underline shrink-0">
                        View All Projects &rarr;
                    </a>
                </div>

                <div class="space-y-2.5 sm:space-y-3">
                    @forelse($assignedProjects as $p)
                        <div class="p-2.5 sm:p-3 rounded-xl border border-slate-200/80 bg-slate-50/50 space-y-1.5 sm:space-y-2 min-w-0 w-full max-w-full">
                            <div class="flex items-center justify-between text-xs gap-2 min-w-0">
                                <div class="flex items-center gap-1.5 truncate min-w-0 flex-1">
                                    <span class="font-mono font-bold text-slate-600 text-[10px] shrink-0">[{{ $p->code }}]</span>
                                    <a href="{{ route('tasktracker.projects.show', $p) }}" class="font-bold text-slate-900 hover:text-[#E4262A] truncate" title="{{ $p->name }}">
                                        {{ $p->name }}
                                    </a>
                                </div>
                                <span class="font-mono font-bold text-slate-800 text-xs shrink-0 tabular-nums">{{ $p->progress_percent }}%</span>
                            </div>
                            <div class="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden">
                                <div class="bg-[#E4262A] h-full rounded-full transition-all duration-300" style="width: {{ $p->progress_percent }}%"></div>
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

        <div class="mt-3.5 sm:mt-4 pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px] text-slate-400 min-w-0">
            <span class="break-words">&bull; Task tracking is strictly for project management and does not alter attendance or overtime calculation hours.</span>
            <a href="{{ route('tasktracker.dashboard') }}" class="text-[#E4262A] font-bold hover:underline shrink-0 min-h-[32px] inline-flex items-center">
                Full Task Hub &rarr;
            </a>
        </div>
    </div>

    <!-- PERSONAL MONTHLY WORK SUMMARY (Dynamic Month Selection) -->
    <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 p-4 sm:p-6 md:p-7 shadow-sm relative overflow-hidden group w-full max-w-full">
        <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-[#E4262A] via-rose-500 to-amber-500"></div>
        
        <div class="flex flex-col xl:flex-row xl:items-center justify-between pb-4 sm:pb-5 border-b border-slate-100 gap-3.5 sm:gap-4 min-w-0">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 mb-1.5 min-w-0">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-black uppercase tracking-wider bg-red-50 text-[#E4262A] border border-red-200 shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#E4262A] animate-pulse"></span>
                        <span>My Monthly Work Summary</span>
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 shrink-0">
                        <span>Active: <strong class="text-slate-900 font-bold">{{ $employeeMonthlySummary['label'] }}</strong></span>
                    </span>
                    @if($employeeMonthlySummary['month'] === \Carbon\Carbon::now()->format('Y-m'))
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                            Current Month
                        </span>
                    @endif
                </div>

                <h3 class="text-base sm:text-lg lg:text-xl font-black text-slate-900 tracking-tight font-display min-w-0">
                    <span class="sm:hidden">Monthly Work &amp; Hours Summary</span>
                    <span class="hidden sm:inline">Monthly Work &amp; Hours Summary &bull; {{ $employeeMonthlySummary['label'] }}</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5 max-w-2xl break-words">
                    Your personal days worked, standard office hours, and separate remote &amp; extra work records for {{ $employeeMonthlySummary['label'] }}.
                </p>
            </div>

            <!-- Month Switcher & Deep Links -->
            <div class="flex flex-wrap items-center gap-2 sm:gap-2.5 w-full xl:w-auto shrink-0">
                <!-- Stepper Form -->
                <form action="{{ route('employee.dashboard') }}" method="GET" class="flex items-center justify-between sm:justify-start bg-slate-50 p-1 rounded-xl sm:rounded-2xl border border-slate-200 shadow-2xs w-full sm:w-auto">
                    <a href="{{ route('employee.dashboard', ['month' => $employeeMonthlySummary['prev_month']]) }}" 
                       class="p-1.5 sm:p-2 rounded-lg sm:rounded-xl text-slate-500 hover:text-slate-900 hover:bg-white transition-colors min-h-[36px] min-w-[36px] flex items-center justify-center shrink-0" title="Previous Month" aria-label="Previous Month">
                        <x-icon name="chevron-left" class="w-4 h-4" />
                    </a>

                    <div class="px-2 flex-1 sm:flex-initial text-center">
                        <input type="month" name="month" value="{{ $employeeMonthlySummary['month'] }}" onchange="this.form.submit()" 
                               class="bg-transparent text-xs font-bold tabular-nums text-slate-800 border-none focus:ring-0 cursor-pointer p-0 text-center min-h-[32px] w-full sm:w-auto">
                    </div>

                    <a href="{{ route('employee.dashboard', ['month' => $employeeMonthlySummary['next_month']]) }}" 
                       class="p-1.5 sm:p-2 rounded-lg sm:rounded-xl text-slate-500 hover:text-slate-900 hover:bg-white transition-colors min-h-[36px] min-w-[36px] flex items-center justify-center shrink-0" title="Next Month" aria-label="Next Month">
                        <x-icon name="chevron-right" class="w-4 h-4" />
                    </a>
                </form>

                @if($employeeMonthlySummary['month'] !== \Carbon\Carbon::now()->format('Y-m'))
                    <a href="{{ route('employee.dashboard') }}" class="px-3 py-2 rounded-xl text-xs font-bold text-[#E4262A] bg-red-50 hover:bg-red-100 border border-red-200 transition-colors min-h-[38px] inline-flex items-center">
                        Reset to This Month
                    </a>
                @endif

                <a href="{{ route('employee.attendance.monthlySummary', ['month' => $employeeMonthlySummary['month']]) }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-black shadow-sm shadow-red-500/20 transition-all hover:scale-105 active:scale-95 min-h-[38px] w-full sm:w-auto text-center">
                    <span>Full Time Card &amp; Calendar</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>

        <!-- 4-Stat Core Monthly Pillars (1 col on mobile, 2 on tablet, 4 on desktop) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mt-4 sm:mt-5 w-full max-w-full">
            <!-- Pillar 1: Days Worked -->
            <div class="p-3.5 sm:p-5 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-200/80 hover:border-slate-300 transition-colors min-w-0">
                <div class="flex items-center justify-between gap-1 min-w-0">
                    <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 truncate">Days Worked</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 tabular-nums">
                        {{ $employeeMonthlySummary['days_worked'] }} / {{ $employeeMonthlySummary['working_days'] }} Days
                    </span>
                </div>
                <div class="mt-2.5 sm:mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums truncate">
                        {{ $employeeMonthlySummary['days_worked'] }}
                        <span class="text-xs text-slate-500 font-semibold">/ {{ $employeeMonthlySummary['working_days'] }}</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-500 gap-1">
                        <span class="truncate">Attendance Target:</span>
                        <span class="font-bold text-slate-800 tabular-nums shrink-0">{{ $employeeMonthlySummary['completion_pct'] }}%</span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                        <div class="bg-slate-800 h-1.5 rounded-full transition-all duration-300" style="width: {{ min(100, $employeeMonthlySummary['completion_pct']) }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Pillar 2: Standard Office Hours -->
            <div class="p-3.5 sm:p-5 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-200/80 hover:border-slate-300 transition-colors min-w-0">
                <div class="flex items-center justify-between gap-1 min-w-0">
                    <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 truncate">Office Hours</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0">
                        Biometric / Punch
                    </span>
                </div>
                <div class="mt-2.5 sm:mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums truncate">
                        {{ number_format($employeeMonthlySummary['office_hours'], 1) }}<span class="text-xs text-slate-500 font-semibold">h</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-500 gap-1">
                        <span class="truncate">Shift Overtime:</span>
                        <span class="font-bold text-purple-700 tabular-nums shrink-0">+{{ number_format($employeeMonthlySummary['overtime_hours'], 1) }}h</span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                        <div class="bg-emerald-600 h-1.5 rounded-full transition-all duration-300" style="width: {{ min(100, $employeeMonthlySummary['hours_pct']) }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Pillar 3: Remote & Extra Work (Isolated Ledger) -->
            <div class="p-3.5 sm:p-5 rounded-xl sm:rounded-2xl bg-sky-50/60 border border-sky-100 hover:border-sky-200 transition-colors min-w-0">
                <div class="flex items-center justify-between gap-1 min-w-0">
                    <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-sky-800 truncate">Remote &amp; Extra Work</span>
                    @if($employeeMonthlySummary['pending_extra_count'] > 0)
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-200 animate-pulse shrink-0">
                            {{ $employeeMonthlySummary['pending_extra_count'] }} Pending
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-sky-700 border border-sky-200 shrink-0">
                            Approved Ledger
                        </span>
                    @endif
                </div>
                <div class="mt-2.5 sm:mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-sky-800 tracking-tight tabular-nums truncate">
                        +{{ number_format($employeeMonthlySummary['extra_hours'], 1) }}<span class="text-xs text-sky-600 font-semibold">h</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-sky-700 tabular-nums gap-1">
                        <span class="truncate">Remote: {{ number_format($employeeMonthlySummary['remote_hours'], 1) }}h</span>
                        <span class="truncate shrink-0">Extra OT: {{ number_format($employeeMonthlySummary['extra_ot_hours'], 1) }}h</span>
                    </div>
                    <div class="w-full bg-sky-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                        @php
                            $extraRatio = $employeeMonthlySummary['expected_hours'] > 0 
                                ? round(($employeeMonthlySummary['extra_hours'] / $employeeMonthlySummary['expected_hours']) * 100, 1) 
                                : 0;
                        @endphp
                        <div class="bg-sky-600 h-1.5 rounded-full transition-all duration-300" style="width: {{ min(100, $extraRatio) }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Pillar 4: Grand Total Productive Hours -->
            <div class="p-3.5 sm:p-5 rounded-xl sm:rounded-2xl bg-red-50/50 border border-red-100 hover:border-red-200 transition-colors min-w-0">
                <div class="flex items-center justify-between gap-1 min-w-0">
                    <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-rose-800 truncate">Grand Total Productive</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-[#E4262A] border border-red-200 shrink-0">
                        Combined Total
                    </span>
                </div>
                <div class="mt-2.5 sm:mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-[#E4262A] tracking-tight tabular-nums truncate">
                        {{ number_format($employeeMonthlySummary['grand_total_hours'], 1) }}<span class="text-xs text-rose-600 font-semibold">h</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-600 tabular-nums gap-1">
                        <span class="truncate">Target: {{ number_format($employeeMonthlySummary['expected_hours'], 1) }}h</span>
                        <span class="font-bold text-emerald-700 shrink-0">{{ $employeeMonthlySummary['grand_hours_pct'] }}%</span>
                    </div>
                    <div class="w-full bg-red-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                        <div class="bg-[#E4262A] h-1.5 rounded-full transition-all duration-300" style="width: {{ min(100, $employeeMonthlySummary['grand_hours_pct']) }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Breakdown Footer Strip -->
        <div class="mt-4 pt-3.5 border-t border-slate-100 flex flex-col xl:flex-row xl:items-center justify-between gap-2.5 sm:gap-3 text-xs text-slate-500 min-w-0">
            <div class="flex flex-wrap items-center gap-2 sm:gap-3 min-w-0">
                <span class="font-bold text-slate-700 shrink-0">Attendance Breakdown:</span>
                <span class="inline-flex items-center gap-1 text-emerald-700 font-bold tabular-nums shrink-0 whitespace-nowrap">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    {{ $employeeMonthlySummary['days_present'] }} Present
                </span>
                <span class="inline-flex items-center gap-1 text-amber-700 font-bold tabular-nums shrink-0 whitespace-nowrap">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    {{ $employeeMonthlySummary['days_late'] }} Late
                </span>
                <span class="inline-flex items-center gap-1 text-rose-700 font-bold tabular-nums shrink-0 whitespace-nowrap">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    {{ $employeeMonthlySummary['days_absent'] }} Absent
                </span>
                <span class="inline-flex items-center gap-1 text-sky-700 font-bold tabular-nums shrink-0 whitespace-nowrap">
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                    {{ $employeeMonthlySummary['days_leave'] }} Leave
                </span>
                <span class="text-slate-300 hidden sm:inline">|</span>
                <span class="font-semibold text-slate-600 shrink-0 whitespace-nowrap">
                    Punctuality: <strong class="text-emerald-700 font-bold tabular-nums">{{ $employeeMonthlySummary['punctuality_rate'] }}%</strong>
                </span>
            </div>
            <div class="shrink-0 pt-1 xl:pt-0">
                <a href="{{ route('employee.attendance.monthlySummary', ['month' => $employeeMonthlySummary['month']]) }}" class="text-[#E4262A] font-bold hover:underline inline-flex items-center gap-1 min-h-[32px] items-center whitespace-nowrap">
                    <span>View Calendar Time Card &amp; Daily Breakdown</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>
    </div>

    <!-- MY WORK: OFFICE ATTENDANCE & REMOTE / EXTRA WORK PANEL -->
    <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 p-4 sm:p-6 md:p-7 shadow-sm w-full max-w-full overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3.5 sm:pb-4 border-b border-slate-100 mb-4 sm:mb-5 gap-3 min-w-0">
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A] shrink-0"></span>
                    <h3 class="text-sm sm:text-base font-black text-slate-900 tracking-tight font-display truncate">My Work &bull; Office &amp; Extra Work Breakdown</h3>
                </div>
                <p class="text-xs text-slate-500 mt-0.5 break-words">
                    Office attendance and work done outside scheduled hours (Remote Work / Overtime) are kept strictly separate.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto shrink-0">
                <button type="button" onclick="document.getElementById('dashboardExtraWorkModal').classList.remove('hidden')" class="flex-1 sm:flex-initial justify-center inline-flex items-center gap-1.5 px-3.5 sm:px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold shadow-sm shadow-red-500/20 transition-all cursor-pointer min-h-[38px] text-center">
                    <x-icon name="house" class="w-3.5 h-3.5 shrink-0" />
                    <span>+ Add Extra Work</span>
                </button>
                <a href="{{ route('employee.extra-work.index') }}" class="flex-1 sm:flex-initial justify-center px-3 sm:px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors min-h-[38px] inline-flex items-center text-center">
                    <span>View All &rarr;</span>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 mb-4 sm:mb-5 w-full max-w-full">
            <!-- Today's Office Attendance Box -->
            <div class="p-4 sm:p-5 rounded-xl sm:rounded-2xl bg-slate-50/80 border border-slate-200 flex flex-col justify-between min-w-0 w-full max-w-full">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3 min-w-0">
                        <span class="text-xs font-black uppercase tracking-wider text-slate-700 flex items-center gap-1.5 min-w-0">
                            <x-icon name="briefcase-business" class="w-4 h-4 text-slate-700 shrink-0" />
                            <span class="truncate">Today's Office Attendance</span>
                        </span>
                        @if($todayAttendance)
                            @php $badge = $todayAttendance->status_badge; @endphp
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold whitespace-nowrap shrink-0 {{ $badge['color'] }}" style="white-space: nowrap !important;">
                                <x-icon name="{{ $badge['lucide_icon'] ?? 'calendar-check' }}" class="w-3.5 h-3.5 shrink-0" />
                                <span class="whitespace-nowrap" style="white-space: nowrap !important;">{!! str_replace(' ', '&nbsp;', $badge['label']) !!}</span>
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-200 text-slate-600 whitespace-nowrap shrink-0">
                                Not Clocked In
                            </span>
                        @endif
                    </div>

                    <div class="p-3 sm:p-3.5 bg-white rounded-xl border border-slate-200/80 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2 min-w-0">
                        <div class="min-w-0 flex-1">
                            <span class="text-slate-400 text-[10px] uppercase font-bold block">Office Window</span>
                            <span class="font-bold text-slate-900 text-sm tabular-nums break-words">
                                {{ $todayAttendance?->formatted_check_in ?? '08:00 AM' }} &rarr; {{ $todayAttendance?->formatted_check_out ?? ($todayAttendance?->check_in ? 'In Progress' : '05:00 PM') }}
                            </span>
                        </div>
                        <div class="text-left sm:text-right shrink-0 pt-1 sm:pt-0 border-t sm:border-t-0 border-slate-100">
                            <span class="text-slate-400 text-[10px] uppercase font-bold block">Office Hours</span>
                            <span class="font-extrabold text-[#E4262A] text-sm tabular-nums">
                                {{ $todayAttendance ? number_format($todayAttendance->working_hours, 1) . 'h' : '0.0h' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-3 pt-3 border-t border-slate-200/60 flex items-center justify-between text-[11px] text-slate-400 min-w-0">
                    <span class="truncate">Physical workplace attendance</span>
                    <span class="font-bold text-slate-600 shrink-0">Standard Shift</span>
                </div>
            </div>

            <!-- Remote Work / Extra Work Box -->
            <div class="p-4 sm:p-5 rounded-xl sm:rounded-2xl bg-red-50/30 border border-red-200/60 flex flex-col justify-between min-w-0 w-full max-w-full">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3 min-w-0">
                        <span class="text-xs font-black uppercase tracking-wider text-slate-900 flex items-center gap-1.5 min-w-0">
                            <x-icon name="house" class="w-4 h-4 text-slate-900 shrink-0" />
                            <span class="truncate">Today's Extra Work Log</span>
                        </span>
                        @php
                            $todayExtraCount = $todayExtraWorks->count();
                            $todayPendingExtra = $todayExtraWorks->where('status', 'pending')->count();
                        @endphp
                        @if($todayExtraCount > 0)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold shrink-0 {{ $todayPendingExtra > 0 ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $todayExtraCount }} Logged ({{ $todayPendingExtra }} Pending)
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 shrink-0">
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
                                <div class="p-2.5 sm:p-3 bg-white rounded-xl border border-red-100 flex flex-col sm:flex-row sm:items-center justify-between text-xs gap-2 min-w-0">
                                    <div class="flex items-center gap-2 min-w-0 flex-1">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-bold text-[10px] shrink-0 {{ $tb['bg'] }} {{ $tb['text'] }} border {{ $tb['border'] }}">
                                            <x-icon name="{{ $tb['lucide_icon'] ?? 'house' }}" class="w-3 h-3" />
                                            <span>{{ $tb['label'] }}</span>
                                        </span>
                                        <span class="font-bold text-slate-800 tabular-nums truncate">
                                            {{ \Carbon\Carbon::parse($ew->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($ew->end_time)->format('h:i A') }}
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0">
                                        <span class="font-bold text-slate-900 tabular-nums">{{ $ew->formatted_duration }}</span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-bold text-[10px] shrink-0 {{ $sb['bg'] }} {{ $sb['text'] }} border {{ $sb['border'] }}">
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
                            <button type="button" onclick="document.getElementById('dashboardExtraWorkModal').classList.remove('hidden')" class="mt-2 text-xs font-bold text-[#E4262A] hover:underline cursor-pointer min-h-[32px] inline-flex items-center">
                                + Submit Extra Work Entry
                            </button>
                        </div>
                    @endif
                </div>

                <div class="mt-3 pt-3 border-t border-red-200/50 flex items-center justify-between text-[11px] text-slate-500 min-w-0">
                    <span class="flex items-center gap-1 truncate">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                        <span>Approval Required</span>
                    </span>
                    <span class="italic text-slate-400 shrink-0">Isolated from office hours</span>
                </div>
            </div>
        </div>

        <!-- Workflow Visual Banner (Responsive step flow on all screen sizes) -->
        <div class="p-3 sm:p-3.5 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-2.5 sm:gap-3 text-xs w-full max-w-full">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-wrap sm:flex-nowrap overflow-x-auto scrollbar-none py-0.5">
                <span class="font-bold text-slate-900 shrink-0 text-xs flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                    Approval Lifecycle:
                </span>
                
                <div class="inline-flex items-center gap-1.5 shrink-0">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-amber-100 text-amber-900 font-bold text-[10px] sm:text-[11px] shadow-2xs whitespace-nowrap">
                        1. Pending
                    </span>
                    <span class="text-slate-300 text-xs font-bold shrink-0">&rarr;</span>
                </div>

                <div class="inline-flex items-center gap-1.5 shrink-0">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-blue-100 text-blue-900 font-bold text-[10px] sm:text-[11px] shadow-2xs whitespace-nowrap">
                        2. Admin Review
                    </span>
                    <span class="text-slate-300 text-xs font-bold shrink-0">&rarr;</span>
                </div>

                <div class="inline-flex items-center shrink-0">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-900 font-bold text-[10px] sm:text-[11px] shadow-2xs whitespace-nowrap">
                        <span class="xs:hidden">3. Approved</span>
                        <span class="hidden xs:inline">3. Approved Extra Work / OT</span>
                    </span>
                </div>
            </div>
            
            <div class="text-[10px] sm:text-[11px] text-slate-400 italic shrink-0">
                Prevents automatic unauthorized hours accumulation
            </div>
        </div>
    </div>

    <!-- RECENT ATTENDANCE HISTORY TABLE (Touch-friendly & horizontal scroll on mobile) -->
    <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden w-full max-w-full">
        <div class="p-4 sm:p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
            <div class="min-w-0 flex-1">
                <h3 class="text-sm sm:text-base font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                    <x-icon name="calendar-check" class="w-4 h-4 text-emerald-600 shrink-0" />
                    <span class="truncate">My Recent Attendance History</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5 break-words">Your personal check-in, check-out, duration, and overtime logs</p>
            </div>
            <a href="{{ route('employee.attendance.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 text-xs font-bold transition-all shadow-2xs w-full sm:w-auto min-h-[38px] text-center shrink-0">
                <span>View Full Attendance Log</span>
                <span>&rarr;</span>
            </a>
        </div>

        <div class="w-full max-w-full overflow-x-auto relative isolate" style="scrollbar-width: thin;">
            <table class="w-full min-w-[640px] text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50/90 text-slate-500 font-extrabold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-left align-middle">Shift Date</th>
                        <th class="px-3 sm:px-6 py-3.5 sm:py-4 text-left align-middle">Shift</th>
                        <th class="px-3 sm:px-6 py-3.5 sm:py-4 text-left align-middle">Check-In</th>
                        <th class="px-3 sm:px-6 py-3.5 sm:py-4 text-left align-middle">Check-Out</th>
                        <th class="px-3 sm:px-6 py-3.5 sm:py-4 text-center align-middle">Duration</th>
                        <th class="px-3 sm:px-6 py-3.5 sm:py-4 text-center align-middle">Overtime</th>
                        <th class="px-3 sm:px-6 py-3.5 sm:py-4 text-center align-middle">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentAttendances as $att)
                        @php $badge = $att->status_badge; @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-4 sm:px-6 py-3 sm:py-4 font-bold text-slate-900 align-middle tabular-nums">
                                <div>{{ $att->attendance_date->format('M d, Y') }}</div>
                                <span class="text-[10px] text-slate-400 font-semibold">{{ $att->attendance_date->format('l') }}</span>
                            </td>
                            <td class="px-3 sm:px-6 py-3 sm:py-4 align-middle">
                                <span class="font-bold text-slate-800">{{ $att->shift->name ?? 'N/A' }}</span>
                                <span class="flex items-center gap-1 text-[10px] text-slate-400 mt-0.5">
                                    @if($att->shift && $att->shift->type === 'night')
                                        <x-icon name="moon" class="w-3 h-3 text-indigo-600 shrink-0" />
                                        <span>Night</span>
                                    @else
                                        <x-icon name="sun" class="w-3 h-3 text-amber-500 shrink-0" />
                                        <span>Day</span>
                                    @endif
                                </span>
                            </td>
                            <td class="px-3 sm:px-6 py-3 sm:py-4 align-middle">
                                @if($att->check_in)
                                    <div class="font-bold text-slate-800 tabular-nums">{{ $att->formatted_check_in }}</div>
                                    @if($att->late_minutes > 0)
                                        <span class="text-[10px] text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded font-bold border border-amber-200 block mt-0.5 w-fit tabular-nums">+{{ $att->late_minutes }}m late</span>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic">No check-in</span>
                                @endif
                            </td>
                            <td class="px-3 sm:px-6 py-3 sm:py-4 align-middle">
                                @if($att->check_out)
                                    <div class="font-bold text-slate-800 tabular-nums">{{ $att->formatted_check_out }}</div>
                                @elseif($att->check_in)
                                    <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200 shadow-2xs whitespace-nowrap shrink-0" style="white-space: nowrap !important;">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping shrink-0"></span>
                                        <span class="whitespace-nowrap" style="white-space: nowrap !important;">In&nbsp;progress</span>
                                    </span>
                                @else
                                    <span class="text-slate-400">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-3 sm:px-6 py-3 sm:py-4 font-bold text-slate-900 text-center align-middle tabular-nums">
                                {{ $att->formatted_duration }}
                            </td>
                            <td class="px-3 sm:px-6 py-3 sm:py-4 font-bold text-purple-700 text-center align-middle tabular-nums">
                                {{ $att->overtime_hours > 0 ? '+' . $att->overtime_hours . 'h OT' : '—' }}
                            </td>
                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-center align-middle">
                                <span class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full text-xs font-black border shadow-2xs whitespace-nowrap shrink-0 {{ $badge['color'] }}" style="white-space: nowrap !important;">
                                    <x-icon name="{{ $badge['lucide_icon'] ?? 'calendar-check' }}" class="w-3.5 h-3.5 shrink-0" />
                                    <span class="whitespace-nowrap" style="white-space: nowrap !important;">{!! str_replace(' ', '&nbsp;', $badge['label']) !!}</span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 sm:px-6 py-10 sm:py-12 text-center text-slate-400 text-xs">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                        <x-icon name="calendar-days" class="w-5 h-5 sm:w-6 sm:h-6 text-slate-400" />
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

    <!-- MODAL: ADD EXTRA WORK FROM DASHBOARD (Mobile scrollable & touch-friendly) -->
    <div id="dashboardExtraWorkModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 md:p-8 max-w-lg w-full max-h-[92vh] overflow-y-auto shadow-2xl border border-slate-200 animate-in fade-in zoom-in duration-200 my-auto">
            <div class="flex items-center justify-between pb-3.5 sm:pb-4 border-b border-slate-100">
                <div class="min-w-0 flex-1 mr-2">
                    <h3 class="text-base sm:text-lg font-black text-slate-900 tracking-tight truncate">Record Extra Work</h3>
                    <p class="text-xs text-slate-500 mt-0.5 break-words">Submit hours completed outside scheduled office hours</p>
                </div>
                <button type="button" onclick="document.getElementById('dashboardExtraWorkModal').classList.add('hidden')" class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer transition-colors shrink-0 min-h-[36px] min-w-[36px] flex items-center justify-center" title="Close" aria-label="Close modal">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <!-- Workflow Visualizer -->
            <div class="my-3 sm:my-4 p-2.5 sm:p-3 rounded-xl sm:rounded-2xl bg-amber-50/70 border border-amber-200/80 flex flex-wrap items-center justify-between gap-1.5 text-[10px] sm:text-[11px] text-amber-900 font-bold">
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                    <span>Pending Submission</span>
                </span>
                <span class="text-amber-400">&rarr;</span>
                <span>Admin Review</span>
                <span class="text-amber-400">&rarr;</span>
                <span class="text-emerald-700">Approved</span>
            </div>

            <form action="{{ route('employee.extra-work.store') }}" method="POST" class="space-y-3.5 sm:space-y-4">
                @csrf

                <!-- Work Type (Radio selection) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Work Type *</label>
                    <div class="grid grid-cols-1 xs:grid-cols-2 gap-2.5 sm:gap-3">
                        <label class="flex items-center gap-3 p-3 sm:p-3.5 rounded-xl sm:rounded-2xl border border-slate-200 cursor-pointer hover:border-red-300 has-checked:border-[#E4262A] has-checked:bg-red-50/30 transition-all min-h-[48px]">
                            <input type="radio" name="work_type" value="remote_work" checked class="text-[#E4262A] focus:ring-[#E4262A]">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 flex items-center gap-1.5 truncate">
                                    <x-icon name="house" class="w-3.5 h-3.5 text-slate-700 shrink-0" />
                                    <span>Remote Work</span>
                                </p>
                                <p class="text-[10px] text-slate-400 truncate">Work from home</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-3 sm:p-3.5 rounded-xl sm:rounded-2xl border border-slate-200 cursor-pointer hover:border-red-300 has-checked:border-[#E4262A] has-checked:bg-red-50/30 transition-all min-h-[48px]">
                            <input type="radio" name="work_type" value="overtime" class="text-[#E4262A] focus:ring-[#E4262A]">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 flex items-center gap-1.5 truncate">
                                    <x-icon name="clock" class="w-3.5 h-3.5 text-purple-600 shrink-0" />
                                    <span>Overtime</span>
                                </p>
                                <p class="text-[10px] text-slate-400 truncate">Shift extension</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Date -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Work Date *</label>
                    <input type="date" name="work_date" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:bg-white focus:ring-2 focus:ring-red-500/20 min-h-[42px]">
                </div>

                <!-- Start & End Time -->
                <div class="grid grid-cols-1 xs:grid-cols-2 gap-2.5 sm:gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Start Time *</label>
                        <input type="time" name="start_time" value="20:00" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold tabular-nums focus:bg-white focus:ring-2 focus:ring-red-500/20 min-h-[42px]">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">End Time *</label>
                        <input type="time" name="end_time" value="22:00" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold tabular-nums focus:bg-white focus:ring-2 focus:ring-red-500/20 min-h-[42px]">
                    </div>
                </div>

                <!-- Reason -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Reason / Description of Work *</label>
                    <textarea name="reason" rows="3" required placeholder="e.g. Completed project work from home" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-red-500/20 leading-relaxed"></textarea>
                </div>

                <div class="pt-3.5 sm:pt-4 flex items-center justify-end gap-2.5 sm:gap-3 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('dashboardExtraWorkModal').classList.add('hidden')" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer min-h-[40px]">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold shadow-md shadow-red-500/20 cursor-pointer min-h-[40px]">
                        Submit
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

</x-app-layout>
