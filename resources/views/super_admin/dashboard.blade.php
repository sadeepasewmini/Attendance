<x-app-layout>
    <x-slot name="header">Super Admin Summary &bull; INSCRIPT</x-slot>

<div class="space-y-5 w-full max-w-full overflow-hidden min-w-0">

    <!-- 1. SUPER ADMIN SUMMARY HEADER (System Admin Signature Red Page Banner) -->
    <x-page-banner
        title="Executive Operations Summary"
        subtitle="Consolidated real-time operational metrics across workforce attendance, operational queues, and ongoing projects."
        icon="layout-dashboard"
        :badge="'Super Admin &bull; Summary Dashboard &bull; Read-Only Operational View &bull; ' . \Carbon\Carbon::parse($todayDateStr)->format('l, M d, Y')"
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <a href="{{ route('super_admin.attendance.summary') }}"
                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer shadow-xs shrink-0">
                    <x-icon name="calendar-check" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span>Attendance Summary</span>
                </a>
                <a href="{{ route('super_admin.workforce.summary') }}"
                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold backdrop-blur-md border border-white/25 transition-all duration-200 hover:border-white/40 cursor-pointer shadow-xs shrink-0">
                    <x-icon name="users" class="w-3.5 h-3.5 text-white shrink-0" />
                    <span>Workforce Summary</span>
                </a>
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- 2. 11 CORE KPI TILES -->
    <div>
        <div class="flex items-center justify-between mb-3 px-1">
            <h2 class="text-xs font-black uppercase tracking-wider text-[#4B5C66]">Key Performance Indicators &bull; Operational Metrics</h2>
            <span class="text-[11px] text-[var(--muted)] font-medium">Live summary</span>
        </div>
        
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3 sm:gap-4">
            
            <!-- 1. Total Employees -->
            <div class="bg-[var(--surface)] rounded-2xl p-4 border border-[var(--border)] shadow-xs hover:border-[var(--accent)] transition-colors">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-bold text-[var(--muted)] uppercase tracking-wider">Total Employees</span>
                    <span class="p-1.5 rounded-lg bg-[var(--surface-secondary)] text-[var(--ink)]">
                        <x-icon name="users" class="w-4 h-4" />
                    </span>
                </div>
                <div class="text-2xl font-black text-[var(--ink)] tabular-nums">{{ $totalEmployees }}</div>
                <div class="text-[10px] text-[var(--muted)] mt-1">Registered roster personnel</div>
            </div>

            <!-- 2. Total Staff -->
            <div class="bg-[var(--surface)] rounded-2xl p-4 border border-[var(--border)] shadow-xs hover:border-[var(--accent)] transition-colors">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-bold text-[var(--muted)] uppercase tracking-wider">Total Staff</span>
                    <span class="p-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300">
                        <x-icon name="shield-user" class="w-4 h-4" />
                    </span>
                </div>
                <div class="text-2xl font-black text-[var(--ink)] tabular-nums">{{ $totalStaff }}</div>
                <div class="text-[10px] text-[var(--muted)] mt-1">Supervisors &amp; monitoring team</div>
            </div>

            <!-- 3. Present Today -->
            <div class="bg-[var(--surface)] rounded-2xl p-4 border border-[var(--border)] shadow-xs hover:border-emerald-500 transition-colors">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-bold text-[var(--muted)] uppercase tracking-wider">Present Today</span>
                    <span class="p-1.5 rounded-lg bg-emerald-50 text-emerald-600">
                        <x-icon name="user-check" class="w-4 h-4" />
                    </span>
                </div>
                <div class="text-2xl font-black text-emerald-600">{{ $presentToday }}</div>
                <div class="text-[10px] text-[var(--muted)] mt-1">Active logged attendance</div>
            </div>

            <!-- 4. Employees on Leave -->
            <div class="bg-[var(--surface)] rounded-2xl p-4 border border-[var(--border)] shadow-xs hover:border-blue-500 transition-colors">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-bold text-[var(--muted)] uppercase tracking-wider">Employees on Leave</span>
                    <span class="p-1.5 rounded-lg bg-blue-50 text-blue-600">
                        <x-icon name="calendar-off" class="w-4 h-4" />
                    </span>
                </div>
                <div class="text-2xl font-black text-blue-600">{{ $leaveToday }}</div>
                <div class="text-[10px] text-[var(--muted)] mt-1">Approved daily leave</div>
            </div>

            <!-- 6. Pending Leave Requests -->
            <div class="bg-[var(--surface)] rounded-2xl p-4 border border-[var(--border)] shadow-xs hover:border-amber-500 transition-colors">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-bold text-[var(--muted)] uppercase tracking-wider">Pending Leaves</span>
                    <span class="p-1.5 rounded-lg bg-amber-50 text-amber-600">
                        <x-icon name="clock" class="w-4 h-4" />
                    </span>
                </div>
                <div class="text-2xl font-black text-amber-600">{{ $pendingLeaveRequests }}</div>
                <div class="text-[10px] text-[var(--muted)] mt-1">Awaiting operational action</div>
            </div>

            <!-- 7. Pending Extra Work Requests -->
            <div class="bg-[var(--surface)] rounded-2xl p-4 border border-[var(--border)] shadow-xs hover:border-blue-500 transition-colors">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-bold text-[var(--muted)] uppercase tracking-wider">Pending Extra Work</span>
                    <span class="p-1.5 rounded-lg bg-blue-50 text-blue-600">
                        <x-icon name="laptop" class="w-4 h-4" />
                    </span>
                </div>
                <div class="text-2xl font-black text-blue-600">{{ $pendingExtraWorkRequests }}</div>
                <div class="text-[10px] text-[var(--muted)] mt-1">Remote &amp; extra hours queue</div>
            </div>

            <!-- 8. Active Projects -->
            <div class="bg-[var(--surface)] rounded-2xl p-4 border border-[var(--border)] shadow-xs hover:border-emerald-500 transition-colors">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-bold text-[var(--muted)] uppercase tracking-wider">Active Projects</span>
                    <span class="p-1.5 rounded-lg bg-emerald-50 text-emerald-600">
                        <x-icon name="folder-kanban" class="w-4 h-4" />
                    </span>
                </div>
                <div class="text-2xl font-black text-[var(--ink)] tabular-nums">{{ $activeProjects }}</div>
                <div class="text-[10px] text-[var(--muted)] mt-1">Out of {{ $totalProjects }} total projects</div>
            </div>

            <!-- 9. Total Tasks -->
            <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs hover:border-slate-500 transition-all">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-bold text-[var(--muted)] uppercase tracking-wider">Total Tasks</span>
                    <span class="p-1.5 rounded-lg bg-slate-100 text-slate-700">
                        <x-icon name="check-square" class="w-4 h-4" />
                    </span>
                </div>
                <div class="text-2xl font-black text-[var(--ink)] tabular-nums">{{ $totalTasks }}</div>
                <div class="text-[10px] text-[var(--muted)] mt-1">Overall tasks logged</div>
            </div>

            <!-- 10. Completed Tasks -->
            <div class="bg-[var(--surface)] rounded-2xl p-4 border border-[var(--border)] shadow-xs hover:border-emerald-500 transition-colors">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-bold text-[var(--muted)] uppercase tracking-wider">Completed Tasks</span>
                    <span class="p-1.5 rounded-lg bg-emerald-50 text-emerald-600">
                        <x-icon name="check-circle" class="w-4 h-4" />
                    </span>
                </div>
                <div class="text-2xl font-black text-emerald-600">{{ $completedTasks }}</div>
                <div class="text-[10px] text-[var(--muted)] mt-1">{{ $taskProgress }}% completion rate</div>
            </div>

            <!-- 11. Pending Tasks -->
            <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs hover:border-amber-500 transition-all col-span-2 sm:col-span-1">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-bold text-[var(--muted)] uppercase tracking-wider">Pending Tasks</span>
                    <span class="p-1.5 rounded-lg bg-amber-50 text-amber-600">
                        <x-icon name="hourglass" class="w-4 h-4" />
                    </span>
                </div>
                <div class="text-2xl font-black text-amber-600">{{ $pendingTasks }}</div>
                <div class="text-[10px] text-[var(--muted)] mt-1">In progress &amp; review</div>
            </div>

            <!-- Extra Metric Tile: Overdue Tasks -->
            <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs hover:border-[#C71D21] transition-all col-span-2 sm:col-span-1">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-bold text-[var(--muted)] uppercase tracking-wider">Overdue Tasks</span>
                    <span class="p-1.5 rounded-lg bg-rose-50 text-[#C71D21]">
                        <x-icon name="alert-triangle" class="w-4 h-4" />
                    </span>
                </div>
                <div class="text-2xl font-black text-[#C71D21]">{{ $overdueTasks }}</div>
                <div class="text-[10px] text-[var(--muted)] mt-1">Past target deadline</div>
            </div>

        </div>
    </div>

    <!-- 3. ATTENDANCE TREND & SHIFTS BREAKDOWN -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- 7-Day Trend Chart -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-[#DDE4E9] p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-black text-[#16232B]">7-Day Attendance Trend</h2>
                    <p class="text-xs text-[var(--muted)]">Attendance over the past 7 days</p>
                </div>
                <a href="{{ route('super_admin.attendance.summary') }}" class="text-xs font-bold text-[#032E42] hover:underline flex items-center gap-1">
                    <span>Full Ledger</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
            </div>
            <div class="h-64 w-full">
                <canvas id="superAdminTrendChart"></canvas>
            </div>
        </div>

        <!-- Shift Distribution & Read-Only Notice -->
        <div class="space-y-4">
            <!-- Shift Breakdown Card -->
            <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 shadow-xs">
                <h2 class="text-sm font-black text-[#16232B] mb-1">Shift Allocation Today</h2>
                <p class="text-xs text-[#4B5C66] mb-4">Breakdown between day and night shifts</p>
                
                <div class="space-y-3">
                    <div class="p-3.5 rounded-xl border border-amber-200 bg-amber-50/50 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="p-2 rounded-lg bg-amber-100 text-amber-700">
                                <x-icon name="sun" class="w-4 h-4" />
                            </span>
                            <div>
                                <p class="text-xs font-bold text-amber-900">Day Shift</p>
                                <p class="text-[11px] text-amber-700/80">Standard operating hours</p>
                            </div>
                        </div>
                        <span class="text-lg font-black text-amber-900">{{ $dayShiftCount }}</span>
                    </div>

                    <div class="p-3.5 rounded-xl border border-indigo-200 bg-indigo-50/50 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="p-2 rounded-lg bg-indigo-100 text-indigo-700">
                                <x-icon name="moon" class="w-4 h-4" />
                            </span>
                            <div>
                                <p class="text-xs font-bold text-indigo-900">Night Shift</p>
                                <p class="text-[11px] text-indigo-700/80">Designated night coverage</p>
                            </div>
                        </div>
                        <span class="text-lg font-black text-indigo-900">{{ $nightShiftCount }}</span>
                    </div>
                </div>
            </div>

            <!-- Read-Only Operational Policy Banner -->
            <div class="bg-[#032E42] text-white rounded-2xl p-5 shadow-xs">
                <div class="flex items-center gap-2 mb-2">
                    <x-icon name="shield-check" class="w-5 h-5 text-emerald-400" />
                    <h3 class="text-xs font-bold tracking-wide uppercase">Operational Governance</h3>
                </div>
                <p class="text-xs text-[#D3E1E8]/90 leading-relaxed">
                    Super Admin operates in high-level oversight mode across workforce operations. Actionable mutations (clocking, approvals, edits) remain delegated to operational administrators and supervisors.
                </p>
            </div>
        </div>

    </div>

    <!-- 4. RECENT OPERATIONAL REQUESTS SNAPSHOT (Read-Only) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Recent Leave Requests -->
        <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-amber-50 text-amber-600">
                        <x-icon name="calendar-days" class="w-4 h-4" />
                    </span>
                    <h2 class="text-sm font-black text-[#16232B]">Recent Leave Requests</h2>
                </div>
                <a href="{{ route('super_admin.leaves_extra_work.summary') }}" class="text-xs font-bold text-[#032E42] hover:underline flex items-center gap-1">
                    <span>View All</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
            </div>

            @if($recentLeaves->isEmpty())
                <div class="text-center py-8 text-xs text-[#4B5C66]">No recent leave requests found.</div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($recentLeaves as $leave)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[#16232B] truncate">{{ $leave->employee?->full_name ?? 'N/A' }}</p>
                                <p class="text-[11px] text-[#4B5C66]">
                                    {{ $leave->leaveType?->name ?? 'Leave' }} ({{ (float) ($leave->days ?? 1) }} {{ \Illuminate\Support\Str::plural('day', (float) ($leave->days ?? 1)) }}) &bull; 
                                    {{ \Carbon\Carbon::parse($leave->start_date)->format('M d') }} - {{ \Carbon\Carbon::parse($leave->end_date)->format('M d, Y') }}
                                </p>
                            </div>
                            <span class="shrink-0 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $leave->status === 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($leave->status === 'rejected' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                                {{ ucfirst($leave->status) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Recent Extra Work Requests -->
        <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-blue-50 text-blue-600">
                        <x-icon name="laptop" class="w-4 h-4" />
                    </span>
                    <h2 class="text-sm font-black text-[#16232B]">Recent Extra Work Logs</h2>
                </div>
                <a href="{{ route('super_admin.leaves_extra_work.summary') }}" class="text-xs font-bold text-[#032E42] hover:underline flex items-center gap-1">
                    <span>View All</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
            </div>

            @if($recentExtraWorks->isEmpty())
                <div class="text-center py-8 text-xs text-[#4B5C66]">No recent extra work records found.</div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($recentExtraWorks as $extra)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[#16232B] truncate">{{ $extra->employee?->full_name ?? 'N/A' }}</p>
                                <p class="text-[11px] text-[#4B5C66]">
                                    {{ \Carbon\Carbon::parse($extra->work_date)->format('M d, Y') }} &bull; 
                                    {{ format_hours_hm($extra->duration_hours ?? $extra->hours_worked ?? 0) }} &bull; {{ ucwords(str_replace('_', ' ', $extra->work_type ?? 'Remote Work')) }}
                                </p>
                            </div>
                            <span class="shrink-0 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $extra->status === 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($extra->status === 'rejected' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                                {{ ucfirst($extra->status) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>

</div>

<!-- Chart.js initialization script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('superAdminTrendChart');
    if (!ctx) return;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($trendLabels) !!},
            datasets: [
                {
                    label: 'Present',
                    data: {!! json_encode($trendPresent) !!},
                    backgroundColor: '#10B981',
                    borderRadius: 6,
                    maxBarThickness: 32,
                },
                {
                    label: 'Late',
                    data: {!! json_encode($trendLate) !!},
                    backgroundColor: '#F59E0B',
                    borderRadius: 6,
                    maxBarThickness: 32,
                },
                {
                    label: 'Leave',
                    data: {!! json_encode($trendLeave) !!},
                    backgroundColor: '#3B82F6',
                    borderRadius: 6,
                    maxBarThickness: 32,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        boxWidth: 12,
                        boxHeight: 12,
                        font: { size: 11, weight: '600' }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 11 } }
                },
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0, font: { size: 11 } },
                    grid: { color: '#F1F5F9' }
                }
            }
        }
    });
});
</script>
</x-app-layout>
