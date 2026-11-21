<x-app-layout>
    <x-slot name="header">Audits & Reports Summary &bull; INSCRIPT</x-slot>

<div class="space-y-6 w-full max-w-full overflow-hidden min-w-0">

    <!-- 1. HEADER -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#032E42] text-white">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                    <span>System Analytics &bull; Read-Only</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                    <x-icon name="shield-check" class="w-3 h-3 text-slate-500" />
                    <span>Operational Scope</span>
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-[#16232B] tracking-tight font-display">
                Audits &amp; Reports Summary
            </h1>
            <p class="text-xs text-[#4B5C66] mt-0.5">
                Monthly performance overview, attendance statistics, operational audit logs, and recent access activity.
            </p>
        </div>

        <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold">
            <x-icon name="calendar" class="w-4 h-4 text-[#4B5C66]" />
            <span>Cycle: {{ \Carbon\Carbon::parse($currentMonth)->format('F Y') }}</span>
        </div>
    </div>

    <!-- 2. MONTHLY ATTENDANCE REPORT OVERVIEW TILES -->
    <div>
        <div class="flex items-center justify-between mb-3 px-1">
            <h2 class="text-xs font-black uppercase tracking-wider text-[#4B5C66]">Monthly Operational Overview &bull; {{ \Carbon\Carbon::parse($currentMonth)->format('F Y') }}</h2>
            <span class="text-[11px] text-[#4B5C66] font-medium">Auto-compiled work time classification</span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 sm:gap-4">
            
            <!-- Regular Office Hours -->
            <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Regular Hours</span>
                <div class="text-2xl font-black text-[#16232B] mt-1">{{ number_format($monthlySummary['regular_office_hours'] ?? 0, 1) }}h</div>
                <div class="text-[10px] text-slate-400 mt-0.5">Office working hours</div>
            </div>

            <!-- Overtime Hours -->
            <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Overtime Hours</span>
                <div class="text-2xl font-black text-purple-600 mt-1">{{ number_format($monthlySummary['overtime_hours'] ?? 0, 1) }}h</div>
                <div class="text-[10px] text-slate-400 mt-0.5">Approved office OT</div>
            </div>

            <!-- Remote Work Hours -->
            <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Remote Hours</span>
                <div class="text-2xl font-black text-blue-600 mt-1">{{ number_format($monthlySummary['remote_hours'] ?? 0, 1) }}h</div>
                <div class="text-[10px] text-slate-400 mt-0.5">Approved remote work</div>
            </div>

            <!-- Total Productive Hours -->
            <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Grand Total Hours</span>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ number_format($monthlySummary['grand_total_hours'] ?? 0, 1) }}h</div>
                <div class="text-[10px] text-slate-400 mt-0.5">Combined work time</div>
            </div>

            <!-- Days Worked -->
            <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Days Present</span>
                <div class="text-2xl font-black text-[#16232B] mt-1">{{ $monthlySummary['days_present'] ?? 0 }} / {{ $monthlySummary['working_days_count'] ?? 0 }}</div>
                <div class="text-[10px] text-slate-400 mt-0.5">Working days active</div>
            </div>

            <!-- Completion Rate -->
            <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Attendance Rate</span>
                <div class="text-2xl font-black text-[#032E42] mt-1">{{ $monthlySummary['completion_pct'] ?? 0 }}%</div>
                <div class="text-[10px] text-slate-400 mt-0.5">Monthly schedule rate</div>
            </div>

        </div>
    </div>

    <!-- 3. OPERATIONAL AUDITS & USER SESSIONS -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Operational Audit Activity Log -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-[#DDE4E9] shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-[#F4F6F8]/70 border-b border-[#DDE4E9] flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="p-1 rounded bg-[#032E42]/10 text-[#032E42]">
                        <x-icon name="history" class="w-4 h-4" />
                    </span>
                    <h2 class="text-xs font-black uppercase tracking-wider text-[#16232B]">Operational Audit Trail</h2>
                </div>
                <span class="text-[10px] text-slate-400 uppercase font-bold">Non-Financial Actions</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F8FAFC] border-b border-[#DDE4E9] text-[10px] font-black uppercase text-[#4B5C66] tracking-wider">
                        <tr>
                            <th class="py-3 px-4">User</th>
                            <th class="py-3 px-3">Action</th>
                            <th class="py-3 px-3">Module</th>
                            <th class="py-3 px-4 text-right">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentAuditActivities as $audit)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 font-bold text-[#16232B]">
                                    {{ $audit->user?->name ?? 'System' }}
                                </td>
                                <td class="py-3 px-3 font-semibold text-slate-700 capitalize">
                                    {{ $audit->action_type ?? 'Event' }}
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 font-mono">
                                        {{ $audit->module ?? class_basename($audit->record_type ?? 'Module') }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right text-slate-500 font-mono text-[11px]">
                                    {{ $audit->created_at->format('M d, Y h:i A') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-8 text-xs text-slate-400">
                                    No non-financial operational audit entries recorded.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent User Logins & Account Security -->
        <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-[#F4F6F8]/70 border-b border-[#DDE4E9] flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="p-1 rounded bg-emerald-100 text-emerald-700">
                        <x-icon name="user-check" class="w-4 h-4" />
                    </span>
                    <h2 class="text-xs font-black uppercase tracking-wider text-[#16232B]">Recent User Logins</h2>
                </div>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($recentUsers as $user)
                    <div class="p-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-[#16232B] truncate">{{ $user->name }}</p>
                            <p class="text-[10px] text-slate-400 capitalize">{{ $user->role }} &bull; {{ $user->email }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-bold {{ $user->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ ucfirst($user->status) }}
                            </span>
                            <p class="text-[10px] text-slate-400 font-mono mt-0.5">
                                {{ $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->diffForHumans() : 'Never' }}
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-400">No recent user activity.</div>
                @endforelse
            </div>
        </div>

    </div>

    <!-- 4. SENSITIVE DATA ISOLATION NOTICE -->
    <div class="bg-slate-50 rounded-2xl border border-slate-200 p-4 text-xs text-slate-600 flex items-center gap-3">
        <span class="p-2 rounded-xl bg-slate-200 text-slate-700 shrink-0">
            <x-icon name="info" class="w-4 h-4" />
        </span>
        <p>
            <strong>Financial Privacy Assurance:</strong> Financial ledgers, employee salary sheets, P&amp;L records, and accounting audits are strictly segregated from this operational dashboard and reside exclusively within the Finance Portal.
        </p>
    </div>

</div>
</x-app-layout>
