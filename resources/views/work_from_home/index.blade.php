<x-app-layout>
    <x-slot name="header">{{ $isEmployee ? 'My Work From Home' : 'Work From Home Management' }}</x-slot>

    <x-page-banner
        title="Work From Home (WFH) & Remote Work"
        subtitle="Submit, review, and track Work From Home requests. Approved remote work syncs automatically with attendance and Monthly Work Summary."
        icon="house"
        badge="Remote Work • 09:00 AM – 05:00 PM Standard"
    >
        <x-slot:actions>
            @if($isEmployee || $isAdmin)
                <button onclick="document.getElementById('submitWfhModal').classList.remove('hidden')" type="button"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-slate-50 dark:bg-[#0B1920] dark:hover:bg-[#142832] text-[#E4262A] dark:text-white text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 dark:border-white/20 cursor-pointer min-h-[42px]"
                    data-theme-ignore>
                    <x-icon name="plus" class="w-3.5 h-3.5 text-[#E4262A] dark:text-white" stroke-width="2.5" />
                    <span>{{ $isAdmin ? 'Add WFH Record' : 'Submit WFH Request' }}</span>
                </button>
            @endif
        </x-slot:actions>
    </x-page-banner>

    <!-- KPI Metrics Strip (WFH Dashboard) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4 w-full max-w-full mb-6">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-black uppercase tracking-wider text-slate-500">Total Requests</span>
                <span class="w-7 h-7 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 flex items-center justify-center shrink-0">
                    <x-icon name="layers" class="w-4 h-4" />
                </span>
            </div>
            <p class="text-2xl font-black font-mono text-slate-800 mt-2 tabular-nums">{{ $stats['total_count'] ?? 0 }}</p>
            <span class="text-[11px] text-slate-500 font-semibold mt-0.5">All WFH &amp; Hybrid</span>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-black uppercase tracking-wider text-slate-500">Approved</span>
                <span class="w-7 h-7 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                    <x-icon name="check-circle-2" class="w-4 h-4" />
                </span>
            </div>
            <p class="text-2xl font-black font-mono text-emerald-600 mt-2 tabular-nums">{{ $stats['approved_count'] ?? $stats['approved_days'] }}</p>
            <span class="text-[11px] text-slate-500 font-semibold mt-0.5">{{ number_format($stats['approved_hours'], 1) }}h Remote</span>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-black uppercase tracking-wider text-slate-500">Pending</span>
                <span class="w-7 h-7 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center shrink-0">
                    <x-icon name="clock" class="w-4 h-4" />
                </span>
            </div>
            <p class="text-2xl font-black font-mono text-amber-600 mt-2 tabular-nums">{{ $stats['pending_count'] }}</p>
            <span class="text-[11px] text-slate-500 font-semibold mt-0.5">Awaiting Review</span>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-black uppercase tracking-wider text-slate-500">Rejected</span>
                <span class="w-7 h-7 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 flex items-center justify-center shrink-0">
                    <x-icon name="x-circle" class="w-4 h-4" />
                </span>
            </div>
            <p class="text-2xl font-black font-mono text-rose-600 mt-2 tabular-nums">{{ $stats['rejected_count'] }}</p>
            <span class="text-[11px] text-slate-500 font-semibold mt-0.5">Declined</span>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-black uppercase tracking-wider text-slate-500">WFH Today</span>
                <span class="w-7 h-7 rounded-xl bg-blue-50 border border-blue-200 text-blue-700 flex items-center justify-center shrink-0">
                    <x-icon name="house" class="w-4 h-4" />
                </span>
            </div>
            <p class="text-2xl font-black font-mono text-blue-600 mt-2 tabular-nums">{{ $stats['wfh_today_count'] ?? 0 }}</p>
            <span class="text-[11px] text-slate-500 font-semibold mt-0.5">Full / Half-Day WFH</span>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-black uppercase tracking-wider text-slate-500">Hybrid Today</span>
                <span class="w-7 h-7 rounded-xl bg-purple-50 border border-purple-200 text-purple-700 flex items-center justify-center shrink-0">
                    <x-icon name="git-branch" class="w-4 h-4" />
                </span>
            </div>
            <p class="text-2xl font-black font-mono text-purple-600 mt-2 tabular-nums">{{ $stats['hybrid_today_count'] ?? 0 }}</p>
            <span class="text-[11px] text-slate-500 font-semibold mt-0.5">{{ $stats['hybrid_days'] ?? 0 }} Total Hybrid</span>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 shadow-2xs">
        <form method="GET" action="{{ route('work-from-home.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            @if(!$isEmployee)
                <div>
                    <label for="filter_employee_id" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Employee</label>
                    <select id="filter_employee_id" name="employee_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                        <option value="">All Employees</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>{{ $emp->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter_date" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Request Date</label>
                    <input type="date" id="filter_date" name="date" value="{{ request('date') }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                </div>
            @endif

            <div>
                <label for="filter_wfh_mode" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">WFH Type</label>
                <select id="filter_wfh_mode" name="wfh_mode" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                    <option value="">All Types</option>
                    <option value="full_day" {{ request('wfh_mode') === 'full_day' ? 'selected' : '' }}>Full-Day WFH (WFH)</option>
                    <option value="half_day" {{ request('wfh_mode') === 'half_day' ? 'selected' : '' }}>Half-Day WFH</option>
                    <option value="hybrid" {{ request('wfh_mode') === 'hybrid' ? 'selected' : '' }}>Hybrid Work (HYB)</option>
                </select>
            </div>

            <div>
                <label for="filter_location" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Work Location</label>
                <select id="filter_location" name="work_location" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                    <option value="">All Locations</option>
                    <option value="remote" {{ request('work_location') === 'remote' ? 'selected' : '' }}>Remote / Home</option>
                    <option value="office_remote" {{ request('work_location') === 'office_remote' ? 'selected' : '' }}>Office + Remote</option>
                </select>
            </div>

            <div>
                <label for="filter_status" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status</label>
                <select id="filter_status" name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#C71D21] text-white text-xs font-bold transition-colors cursor-pointer">
                    Apply Filter
                </button>
                <a href="{{ route('work-from-home.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- WFH Requests Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="px-5 py-4 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                    <x-icon name="house" class="w-4 h-4 text-[#E4262A]" />
                    <span>{{ $isEmployee ? 'My WFH Requests' : 'Work From Home Requests' }}</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Showing {{ $wfhRequests->count() }} of {{ $wfhRequests->total() }} WFH records</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-[#24414D] bg-slate-50/80 dark:bg-[#0f1b24] text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-[#A9C4D5]">
                        @if(!$isEmployee)
                            <th class="px-4 py-3">Employee</th>
                        @endif
                        <th class="px-4 py-3">Request Date</th>
                        <th class="px-4 py-3">Work Location</th>
                        <th class="px-4 py-3">Schedule &amp; Type</th>
                        <th class="px-4 py-3">Hours</th>
                        <th class="px-4 py-3">Reason &amp; Attachment</th>
                        <th class="px-4 py-3">Status</th>
                        @if($isAdmin || $isEmployee)
                            <th class="px-4 py-3 text-right">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($wfhRequests as $wfh)
                        @php
                            $locBadge = $wfh->location_badge;
                            $statusBadge = $wfh->status_badge;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            @if(!$isEmployee)
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-slate-900">{{ $wfh->employee->full_name ?? 'Unknown' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $wfh->employee->employee_code ?? '' }}</div>
                                </td>
                            @endif
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-bold text-slate-900 font-mono">{{ $wfh->work_date->format('M d, Y') }}</div>
                                <div class="text-[11px] text-slate-500">{{ $wfh->work_date->format('l') }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @php $typeBadge = $wfh->type_badge; @endphp
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $typeBadge['class'] }}">
                                    <span>{{ $typeBadge['label'] }}</span>
                                </span>
                                <div class="text-[10px] text-slate-500 mt-0.5">{{ $locBadge['label'] }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-mono font-bold text-slate-800">
                                    {{ \Carbon\Carbon::parse($wfh->start_time)->format('h:i A') }} – {{ \Carbon\Carbon::parse($wfh->end_time)->format('h:i A') }}
                                </div>
                                <div class="text-[11px] text-slate-500 font-semibold">{{ $wfh->day_type_label }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-mono font-black text-sky-600">
                                <div>{{ $wfh->formatted_duration }}</div>
                                <div class="text-[10px] font-semibold text-slate-400">{{ number_format((float) $wfh->duration_hours, 1) }}h</div>
                            </td>
                            <td class="px-4 py-3.5 max-w-xs">
                                @if(filled($wfh->reason))
                                    <p class="text-slate-700 line-clamp-2">{{ $wfh->reason }}</p>
                                @else
                                    <p class="text-slate-400 italic">No reason provided</p>
                                @endif
                                @if($wfh->attachment_path)
                                    <a href="{{ route('work-from-home.attachment', $wfh) }}" class="inline-flex items-center gap-1 mt-1 text-[11px] font-bold text-[#E4262A] hover:underline">
                                        <x-icon name="paperclip" class="w-3 h-3" />
                                        <span>View Attachment</span>
                                    </a>
                                @endif
                                @if($wfh->admin_notes)
                                    <p class="text-[11px] text-slate-500 mt-1 italic">Note: {{ $wfh->admin_notes }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $statusBadge['class'] }}">
                                    <span>{{ $statusBadge['label'] }}</span>
                                </span>
                                @if($wfh->actionedByUser)
                                    <div class="text-[10px] text-slate-500 mt-1">
                                        by {{ $wfh->actionedByUser->name }}
                                        @if($wfh->actioned_at)
                                            &bull; {{ $wfh->actioned_at->format('M d, h:i A') }}
                                        @endif
                                    </div>
                                @endif
                            </td>
                            @if($isAdmin || $isEmployee)
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    @if($isAdmin && $wfh->status === 'pending')
                                        <div class="inline-flex items-center gap-1.5">
                                            <form method="POST" action="{{ route('work-from-home.updateStatus', $wfh) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="approved">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                                                    Approve
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('work-from-home.updateStatus', $wfh) }}" class="inline-flex items-center gap-1">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="rejected">
                                                <input type="text" name="admin_notes" placeholder="Rejection reason (optional)" class="w-36 rounded-lg border border-slate-200 px-2 py-1 text-[11px]">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold cursor-pointer">
                                                    Reject
                                                </button>
                                            </form>
                                        </div>
                                    @elseif(($isAdmin) || ($isEmployee && $wfh->status === 'pending'))
                                        <form method="POST" action="{{ route('work-from-home.destroy', $wfh) }}" onsubmit="return confirm('Remove this Work From Home request?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-rose-50 text-rose-600 text-[11px] font-bold cursor-pointer">
                                                {{ $isEmployee ? 'Cancel' : 'Delete' }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-slate-400 text-[11px]">—</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-500">
                                <div class="flex flex-col items-center gap-2">
                                    <x-icon name="house" class="w-8 h-8 text-slate-400" />
                                    <p class="text-sm font-bold text-slate-700">No Work From Home requests found</p>
                                    <p class="text-xs text-slate-500">Submitted WFH requests will appear here with approval status and attendance sync.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($wfhRequests->hasPages())
            <div class="px-5 py-3 border-t border-slate-200">
                {{ $wfhRequests->links() }}
            </div>
        @endif
    </div>

    <!-- WFH Calendar (Current Month) -->
    @if(!empty($calendarEvents))
        <div class="mt-6 bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                        <x-icon name="calendar" class="w-4 h-4 text-[#E4262A]" />
                        <span>WFH Schedule Calendar ({{ $calendarMonth ?? now()->format('F Y') }})</span>
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Click any entry to inspect schedule, hours, and approval details.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[10px] font-bold">
                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200">WFH</span>
                    <span class="px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200">Half-Day WFH</span>
                    <span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200">Hybrid</span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200">Pending</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Approved</span>
                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200">Rejected</span>
                </div>
            </div>
            <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                @foreach($calendarEvents as $calDate => $dayItems)
                    @foreach($dayItems as $ev)
                        @php
                            $evType = $ev->type_badge['label'] ?? 'WFH';
                            $evClass = match ($evType) {
                                'HYB' => 'border-purple-200 bg-purple-50/50 text-purple-900',
                                'Half-Day WFH' => 'border-sky-200 bg-sky-50/50 text-sky-900',
                                default => 'border-blue-200 bg-blue-50/50 text-blue-900',
                            };
                            $evStatusClass = match ($ev->status ?? 'pending') {
                                'approved' => 'bg-emerald-100 text-emerald-800',
                                'rejected' => 'bg-rose-100 text-rose-800',
                                default => 'bg-amber-100 text-amber-800',
                            };
                            $evTime = ($ev->start_time && $ev->end_time)
                                ? \Carbon\Carbon::parse($ev->start_time)->format('h:i A').' – '.\Carbon\Carbon::parse($ev->end_time)->format('h:i A')
                                : 'Full Day';
                            $evHours = number_format((float) $ev->duration_hours, 1);
                            $evEmpName = $ev->employee?->full_name ?? 'Employee';
                            $evDateFmt = $ev->work_date->format('M d, Y');
                        @endphp
                        <button type="button"
                            onclick="alert('Employee: {{ addslashes($evEmpName) }}\nDate: {{ $evDateFmt }}\nType: {{ $evType }}\nTime: {{ $evTime }} ({{ $evHours }}h)\nStatus: {{ ucfirst($ev->status) }}')"
                            class="text-left p-3 rounded-xl border {{ $evClass }} hover:shadow-xs transition cursor-pointer">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] font-bold">{{ $evDateFmt }}</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-black uppercase {{ $evStatusClass }}">{{ $ev->status }}</span>
                            </div>
                            <div class="text-xs font-extrabold mt-1 truncate">{{ $evEmpName }}</div>
                            <div class="text-[11px] font-semibold mt-0.5">{{ $evType }} &bull; {{ $evTime }} ({{ $evHours }}h)</div>
                        </button>
                    @endforeach
                @endforeach
            </div>
        </div>
    @endif

    <!-- Employee-wise WFH Summary (Admin / Staff / Super Admin) -->
    @if(!$isEmployee && isset($employeeWfhSummary) && $employeeWfhSummary->isNotEmpty())
        <div class="mt-6 bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                        <x-icon name="users" class="w-4 h-4 text-blue-600" />
                        <span>Employee-wise WFH Summary ({{ $calStart->format('F Y') }})</span>
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Approved scheduled WFH and Hybrid attendance totals per employee</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-black uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Employee</th>
                            <th class="px-4 py-3 text-center">Full/Half WFH Days</th>
                            <th class="px-4 py-3 text-center">Hybrid Days (HYB)</th>
                            <th class="px-4 py-3 text-right">Total Remote Hours</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($employeeWfhSummary as $empRow)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-bold text-slate-900">
                                    {{ $empRow['employee']->full_name }}
                                    <span class="text-[11px] font-normal text-slate-500 ml-1">({{ $empRow['employee']->employee_id }})</span>
                                </td>
                                <td class="px-4 py-3 text-center font-mono font-bold text-blue-700">{{ $empRow['wfh_days'] }}</td>
                                <td class="px-4 py-3 text-center font-mono font-bold text-purple-700">{{ $empRow['hybrid_days'] }}</td>
                                <td class="px-4 py-3 text-right font-mono font-black text-emerald-700">{{ number_format($empRow['remote_hours'], 1) }}h</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Submit / Add WFH Request Modal -->
    @if($isEmployee || $isAdmin)
        <div id="submitWfhModal" class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="text-sm font-black text-slate-900 flex items-center gap-2">
                        <x-icon name="house" class="w-4 h-4 text-[#E4262A]" />
                        <span>{{ $isAdmin ? 'Add Work From Home Record' : 'Submit Work From Home Request' }}</span>
                    </h3>
                    <button type="button" onclick="document.getElementById('submitWfhModal').classList.add('hidden')" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 cursor-pointer">
                        <x-icon name="x" class="w-4 h-4" />
                    </button>
                </div>

                <form method="POST" action="{{ route('work-from-home.store') }}" enctype="multipart/form-data" class="p-5 space-y-4">
                    @csrf

                    @if($isAdmin)
                        <div>
                            <label for="wfh_employee_id" class="block text-xs font-bold text-slate-700 mb-1">Employee</label>
                            <select id="wfh_employee_id" name="employee_id" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                                <option value="">Select Employee</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}" {{ old('employee_id') == $emp->id ? 'selected' : '' }}>{{ $emp->full_name }} ({{ $emp->employee_code }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="work_date" class="block text-xs font-bold text-slate-700 mb-1">Request Date</label>
                            <input type="date" id="work_date" name="work_date" value="{{ old('work_date', now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                        </div>
                        <div>
                            <label for="wfh_mode" class="block text-xs font-bold text-slate-700 mb-1">WFH Type</label>
                            <select id="wfh_mode" name="wfh_mode" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold"
                                onchange="
                                    const m = this.value;
                                    const dt = document.getElementById('day_type');
                                    const wl = document.getElementById('work_location');
                                    const st = document.getElementById('start_time');
                                    const et = document.getElementById('end_time');
                                    if (m === 'half_day') {
                                        dt.value = 'half_day'; wl.value = 'remote'; st.value = '09:00'; et.value = '13:00';
                                        st.readOnly = false; et.readOnly = false;
                                        st.classList.remove('bg-slate-100', 'cursor-not-allowed'); et.classList.remove('bg-slate-100', 'cursor-not-allowed');
                                    } else if (m === 'hybrid') {
                                        dt.value = 'half_day'; wl.value = 'office_remote'; st.value = '13:00'; et.value = '17:00';
                                        st.readOnly = false; et.readOnly = false;
                                        st.classList.remove('bg-slate-100', 'cursor-not-allowed'); et.classList.remove('bg-slate-100', 'cursor-not-allowed');
                                    } else {
                                        dt.value = 'full_day'; wl.value = 'remote'; st.value = '09:00'; et.value = '17:00';
                                        st.readOnly = true; et.readOnly = true;
                                        st.classList.add('bg-slate-100', 'cursor-not-allowed'); et.classList.add('bg-slate-100', 'cursor-not-allowed');
                                    }
                                ">
                                <option value="full_day" {{ old('wfh_mode', 'full_day') === 'full_day' ? 'selected' : '' }}>Full-Day WFH (09:00–17:00, 8h)</option>
                                <option value="half_day" {{ old('wfh_mode') === 'half_day' ? 'selected' : '' }}>Half-Day WFH (4h)</option>
                                <option value="hybrid" {{ old('wfh_mode') === 'hybrid' ? 'selected' : '' }}>Hybrid Work (HYB — Office + Home)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="work_location" class="block text-xs font-bold text-slate-700 mb-1">Work Location</label>
                            <select id="work_location" name="work_location" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                                <option value="remote" {{ old('work_location', 'remote') === 'remote' ? 'selected' : '' }}>Remote / Work From Home</option>
                                <option value="office_remote" {{ old('work_location') === 'office_remote' ? 'selected' : '' }}>Office + Remote (Hybrid)</option>
                            </select>
                        </div>
                        <div>
                            <label for="day_type" class="block text-xs font-bold text-slate-700 mb-1">Full Day / Half Day</label>
                            <select id="day_type" name="day_type" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                                <option value="full_day" {{ old('day_type', 'full_day') === 'full_day' ? 'selected' : '' }}>Full Day (8h)</option>
                                <option value="half_day" {{ old('day_type') === 'half_day' ? 'selected' : '' }}>Half Day (4h)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="start_time" class="block text-xs font-bold text-slate-700 mb-1">Remote Start Time</label>
                            <input type="time" id="start_time" name="start_time" value="{{ old('wfh_mode', 'full_day') === 'full_day' ? '09:00' : old('start_time', '09:00') }}" {{ old('wfh_mode', 'full_day') === 'full_day' ? 'readonly' : '' }} required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold {{ old('wfh_mode', 'full_day') === 'full_day' ? 'bg-slate-100 cursor-not-allowed' : '' }}">
                        </div>
                        <div>
                            <label for="end_time" class="block text-xs font-bold text-slate-700 mb-1">Remote End Time</label>
                            <input type="time" id="end_time" name="end_time" value="{{ old('wfh_mode', 'full_day') === 'full_day' ? '17:00' : old('end_time', '17:00') }}" {{ old('wfh_mode', 'full_day') === 'full_day' ? 'readonly' : '' }} required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold {{ old('wfh_mode', 'full_day') === 'full_day' ? 'bg-slate-100 cursor-not-allowed' : '' }}">
                        </div>
                    </div>

                    <div>
                        <label for="reason" class="block text-xs font-bold text-slate-700 mb-1">Reason <span class="text-slate-400 font-normal">(optional)</span></label>
                        <textarea id="reason" name="reason" rows="3" placeholder="Additional notes (optional)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">{{ old('reason') }}</textarea>
                    </div>

                    <div>
                        <label for="attachment" class="block text-xs font-bold text-slate-700 mb-1">Optional Attachment (PDF, JPG, PNG, DOC)</label>
                        <input type="file" id="attachment" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    </div>

                    @if($isAdmin)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="wfh_status" class="block text-xs font-bold text-slate-700 mb-1">Initial Status</label>
                                <select id="wfh_status" name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                                    <option value="approved" selected>Approved</option>
                                    <option value="pending">Pending</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div>
                                <label for="admin_notes" class="block text-xs font-bold text-slate-700 mb-1">Admin Notes</label>
                                <input type="text" id="admin_notes" name="admin_notes" value="{{ old('admin_notes') }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                            </div>
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" onclick="document.getElementById('submitWfhModal').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#C71D21] text-white text-xs font-bold cursor-pointer">
                            {{ $isAdmin ? 'Save WFH Record' : 'Submit Request' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-app-layout>
