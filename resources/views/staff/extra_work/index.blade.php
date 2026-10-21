<x-app-layout>
    <x-slot name="header">Staff &bull; Remote & Extra Work</x-slot>

    <!-- Header Section -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Remote & Extra Work Logs</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                    Read-Only Monitoring
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Supervisory overview of work performed outside standard office hours (Remote Work / Overtime). Records require Administrator authorization.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold border border-slate-200">
                Total Approved: {{ number_format($stats['total_approved_hours'], 1) }} hrs
            </span>
        </div>
    </div>

    <!-- SUMMARY STATS -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-amber-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Pending Approvals</span>
            <p class="text-2xl font-black text-amber-700 mt-1">{{ $stats['pending_count'] }}</p>
            <span class="text-[11px] text-slate-400">Awaiting management action</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700">Remote Work Hours</span>
            <p class="text-2xl font-black text-sky-700 mt-1">{{ number_format($stats['approved_remote_hours'], 1) }} hrs</p>
            <span class="text-[11px] text-slate-400">Approved work from home</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Overtime Hours</span>
            <p class="text-2xl font-black text-purple-700 mt-1">{{ number_format($stats['approved_overtime_hours'], 1) }} hrs</p>
            <span class="text-[11px] text-slate-400">Approved shift extensions</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Approved Total</span>
            <p class="text-2xl font-black text-emerald-700 mt-1">{{ number_format($stats['total_approved_hours'], 1) }} hrs</p>
            <span class="text-[11px] text-slate-400">Cumulative verified hours</span>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200 mb-6 shadow-sm">
        <form action="{{ route('staff.extra-work.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-5 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Employee</label>
                <select name="employee_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
                    <option value="">All Employees</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" {{ request('employee_id') == $e->id ? 'selected' : '' }}>{{ $e->full_name }} ({{ $e->employee_id }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Work Type</label>
                <select name="work_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
                    <option value="">All Types</option>
                    <option value="remote_work" {{ request('work_type') === 'remote_work' ? 'selected' : '' }}>🏠 Remote Work</option>
                    <option value="overtime" {{ request('work_type') === 'overtime' ? 'selected' : '' }}>⚡ Overtime</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Status</label>
                <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Date</label>
                <input type="date" name="date" value="{{ request('date') }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold cursor-pointer transition-all">Filter</button>
                @if(request()->hasAny(['employee_id', 'work_type', 'status', 'date']))
                    <a href="{{ route('staff.extra-work.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- TABLE -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap w-28">Date</th>
                        <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap min-w-[160px]">Employee</th>
                        <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap w-32">Work Type</th>
                        <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap w-44">Time Window</th>
                        <th class="px-3 py-3.5 text-center align-middle whitespace-nowrap w-24">Duration</th>
                        <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap w-48">Office Attendance Link</th>
                        <th class="px-4 py-3.5 text-left align-middle min-w-[180px] max-w-sm">Reason</th>
                        <th class="px-3 py-3.5 text-center align-middle whitespace-nowrap w-36">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($extraWorks as $work)
                        @php
                            $typeBadge = $work->type_badge;
                            $statusBadge = $work->status_badge;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-4 py-3.5 font-mono font-bold text-slate-900 align-middle whitespace-nowrap w-28">
                                {{ $work->work_date->format('M d, Y') }}
                            </td>
                            <td class="px-4 py-3.5 align-middle whitespace-nowrap min-w-[160px]">
                                @if($work->employee)
                                <div class="flex items-center gap-2.5">
                                    <img src="{{ $work->employee->avatar_url }}" alt="" class="w-7 h-7 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 text-xs truncate">{{ $work->employee->full_name }}</p>
                                        <p class="text-[10px] text-slate-400 font-mono">{{ $work->employee->employee_id }}</p>
                                    </div>
                                </div>
                                @else
                                <span class="text-xs text-slate-400 italic">Unknown</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-middle whitespace-nowrap w-32">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold {{ $typeBadge['bg'] }} {{ $typeBadge['text'] }} border {{ $typeBadge['border'] }}">
                                    <span>{{ $typeBadge['icon'] }}</span>
                                    <span>{{ $typeBadge['label'] }}</span>
                                </span>
                            </td>
                            <td class="px-4 py-3.5 align-middle whitespace-nowrap font-mono text-slate-700 w-44">
                                {{ \Carbon\Carbon::parse($work->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($work->end_time)->format('h:i A') }}
                            </td>
                            <td class="px-3 py-3.5 text-center align-middle whitespace-nowrap font-mono font-bold text-slate-900 w-24">
                                {{ $work->formatted_duration }}
                            </td>
                            <td class="px-4 py-3.5 align-middle whitespace-nowrap w-48">
                                @if($work->attendance)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 font-mono text-[11px] text-slate-700">
                                        🏢 {{ $work->attendance->check_in ? \Carbon\Carbon::parse($work->attendance->check_in)->format('h:i A') : '--' }} - {{ $work->attendance->check_out ? \Carbon\Carbon::parse($work->attendance->check_out)->format('h:i A') : '--' }} ({{ number_format($work->attendance->working_hours, 1) }}h)
                                    </span>
                                @else
                                    <span class="text-slate-400 text-[11px] italic">No office log</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-middle min-w-[180px] max-w-sm">
                                <p class="text-slate-800 font-medium leading-snug line-clamp-2 text-xs" title="{{ $work->reason }}">
                                    {{ $work->reason }}
                                </p>
                            </td>
                            <td class="px-3 py-3.5 text-center align-middle whitespace-nowrap w-36">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }}">
                                    <span>{{ $statusBadge['icon'] }}</span>
                                    <span>{{ $statusBadge['label'] }}</span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-slate-400">
                                No remote or extra work records found.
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
</x-app-layout>
