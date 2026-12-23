<x-app-layout>
    <x-slot name="header">Remote & Extra Work</x-slot>

    <!-- Top Action Header -->
    <x-page-banner
        title="Remote & Extra Work Registry"
        subtitle="Track and approve remote work from home and overtime separately from regular office attendance."
        icon="house"
        badge="Dual Ledger • Remote & Overtime"
    >
        <x-slot:actions>
            <button onclick="document.getElementById('recordExtraWorkModal').classList.remove('hidden')" type="button" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-[#F4F6F8] text-[#C71D21] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer w-full sm:w-auto justify-center">
                <x-icon name="plus" class="w-3.5 h-3.5 text-[#C71D21]" stroke-width="2.5" />
                <span>Record Extra Work</span>
            </button>
        </x-slot:actions>
    </x-page-banner>

    <!-- STATS CARDS (Remote & Extra Work Dashboard) -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3 mb-6">
        <div class="bg-white p-3.5 rounded-2xl border border-[#DDE4E9] shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Total Requests</span>
            <p class="text-xl font-black text-slate-800 mt-1 tabular-nums">{{ $stats['total_count'] ?? 0 }}</p>
            <span class="text-[10px] text-slate-400">All extra work</span>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border {{ $stats['pending_count'] > 0 ? 'border-amber-300 ring-2 ring-amber-100 bg-amber-50/20' : 'border-[#DDE4E9]' }} shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Pending</span>
                @if($stats['pending_count'] > 0)
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                @endif
            </div>
            <p class="text-xl font-black text-amber-700 mt-1 tabular-nums">{{ $stats['pending_count'] }}</p>
            <span class="text-[10px] text-slate-400">Awaiting review</span>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-[#DDE4E9] shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Approved</span>
            <p class="text-xl font-black text-emerald-700 mt-1 tabular-nums">{{ $stats['approved_count'] ?? 0 }}</p>
            <span class="text-[10px] text-slate-400">Confirmed entries</span>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-teal-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-teal-700">AHR (Remote)</span>
            <p class="text-xl font-black text-teal-700 mt-1 tabular-nums">{{ format_hours_hm($stats['ahr_hours'] ?? 0) }}</p>
            <span class="text-[10px] text-slate-400">After-hours home</span>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-orange-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-orange-700">Overtime (OT)</span>
            <p class="text-xl font-black text-orange-700 mt-1 tabular-nums">{{ format_hours_hm($stats['aho_hours'] ?? 0) }}</p>
            <span class="text-[10px] text-slate-400">After-hours office OT</span>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-amber-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700">WR (Weekend)</span>
            <p class="text-xl font-black text-amber-700 mt-1 tabular-nums">{{ format_hours_hm($stats['wr_hours'] ?? 0) }}</p>
            <span class="text-[10px] text-slate-400">Weekend remote</span>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-orange-300 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-orange-800">WO (Weekend)</span>
            <p class="text-xl font-black text-orange-800 mt-1 tabular-nums">{{ format_hours_hm($stats['wo_hours'] ?? 0) }}</p>
            <span class="text-[10px] text-slate-400">Weekend office</span>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-[#DDE4E9] shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Total Hours</span>
            <p class="text-xl font-black text-emerald-700 mt-1 tabular-nums">{{ format_hours_hm($stats['total_approved_hours']) }}</p>
            <span class="text-[10px] text-slate-400">Approved additional</span>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl sm:rounded-2xl border border-[#DDE4E9] mb-6 shadow-sm">
        <form action="{{ route('admin.extra-work.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 sm:gap-4">
            <div>
                <label class="block text-[10px] sm:text-[11px] font-bold uppercase text-slate-400 mb-1.5">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search reason or notes..." class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-medium text-slate-700 focus:bg-white">
            </div>

            <div>
                <label class="block text-[10px] sm:text-[11px] font-bold uppercase text-slate-400 mb-1.5">Employee</label>
                <select name="employee_id" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    <option value="">All Employees</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" {{ request('employee_id') == $e->id ? 'selected' : '' }}>{{ $e->full_name }} ({{ $e->employee_id }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] sm:text-[11px] font-bold uppercase text-slate-400 mb-1.5">Work Type</label>
                <select name="work_type" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    <option value="">All Work Types</option>
                    <option value="after_hours_remote" {{ request('work_type') === 'after_hours_remote' ? 'selected' : '' }}>After-Hours Remote (AHR)</option>
                    <option value="early_morning_remote" {{ request('work_type') === 'early_morning_remote' ? 'selected' : '' }}>Early-Morning Remote (EMR)</option>
                    <option value="early_morning_office" {{ request('work_type') === 'early_morning_office' ? 'selected' : '' }}>Early-Morning Office (EMO)</option>
                    <option value="overtime" {{ request('work_type') === 'overtime' ? 'selected' : '' }}>Overtime (OT)</option>
                    <option value="weekend_remote" {{ request('work_type') === 'weekend_remote' ? 'selected' : '' }}>Weekend Remote (WR)</option>
                    <option value="weekend_office" {{ request('work_type') === 'weekend_office' ? 'selected' : '' }}>Weekend Office (WO)</option>
                    <option value="night_work" {{ request('work_type') === 'night_work' ? 'selected' : '' }}>Night Work (NIGHT)</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] sm:text-[11px] font-bold uppercase text-slate-400 mb-1.5">Approval Status</label>
                <select name="status" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>⏳ Pending Review</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>✓ Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>✕ Rejected</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] sm:text-[11px] font-bold uppercase text-slate-400 mb-1.5">Date</label>
                <input type="date" name="date" value="{{ request('date') }}" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:ring-2 focus:ring-red-500/20">
            </div>

            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-1">
                <button type="submit" class="flex-1 py-2 px-4 bg-[#C71D21] hover:bg-[#9F1619] text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer transition-all">Filter</button>
                @if(request()->hasAny(['search', 'employee_id', 'work_type', 'status', 'date']))
                    <a href="{{ route('admin.extra-work.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- EXTRA WORK TABLE & MOBILE CARDS -->
    <div class="bg-white rounded-2xl sm:rounded-2xl border border-[#DDE4E9] shadow-sm overflow-hidden">
        <!-- Desktop Table View -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm font-medium text-[#16232B]">
                <thead class="bg-[#F4F6F8] text-slate-500 font-bold uppercase tracking-wider text-[11px] border-b border-[#DDE4E9]">
                    <tr>
                        <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap w-28">Date</th>
                        <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap min-w-[160px]">Employee</th>
                        <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap w-32">Work Type</th>
                        <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap w-44">Time Window</th>
                        <th class="px-3 py-3.5 text-center align-middle whitespace-nowrap w-24">Duration</th>
                        <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap w-48">Office Attendance Link</th>
                        <th class="px-4 py-3.5 text-left align-middle min-w-[180px] max-w-sm">Reason & Notes</th>
                        <th class="px-3 py-3.5 text-center align-middle whitespace-nowrap w-36">Status</th>
                        <th class="px-4 py-3.5 text-right align-middle whitespace-nowrap w-20">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DDE4E9]">
                    @forelse($extraWorks as $work)
                        @php
                            $typeBadge = $work->type_badge;
                            $statusBadge = $work->status_badge;
                        @endphp
                        <tr class="hover:bg-[#F4F6F8] transition-colors">
                            <!-- Date -->
                            <td class="px-4 py-3.5 font-mono font-bold text-slate-900 align-middle whitespace-nowrap w-28">
                                {{ $work->work_date->format('M d, Y') }}
                                <p class="text-[10px] text-slate-400 font-sans font-normal">{{ $work->work_date->format('l') }}</p>
                            </td>

                            <!-- Employee -->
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

                            <!-- Work Type -->
                            <td class="px-4 py-3.5 align-middle whitespace-nowrap w-32">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold {{ $typeBadge['bg'] }} {{ $typeBadge['text'] }} border {{ $typeBadge['border'] }}">
                                    <span>{{ $typeBadge['icon'] }}</span>
                                    <span>{{ $typeBadge['label'] }}</span>
                                </span>
                            </td>

                            <!-- Time Window -->
                            <td class="px-4 py-3.5 align-middle whitespace-nowrap font-mono text-slate-700 w-44">
                                <div class="font-semibold text-slate-900 text-xs">
                                    {{ \Carbon\Carbon::parse($work->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($work->end_time)->format('h:i A') }}
                                </div>
                                @if(\Carbon\Carbon::parse($work->end_time)->lt(\Carbon\Carbon::parse($work->start_time)))
                                    <span class="text-[10px] text-indigo-600 font-sans font-bold">Overnight (+1 day)</span>
                                @endif
                            </td>

                            <!-- Duration -->
                            <td class="px-3 py-3.5 text-center align-middle whitespace-nowrap w-24">
                                <span class="inline-block px-2.5 py-1 rounded-xl bg-slate-100 font-mono font-black text-slate-900 text-xs">
                                    {{ $work->formatted_duration }}
                                </span>
                            </td>

                            <!-- Office Attendance Link -->
                            @php
                                $hasOfficeLog = $work->attendance
                                    && ! empty($work->attendance->check_in);
                            @endphp
                            <td class="px-4 py-3.5 align-middle whitespace-nowrap w-48">
                                @if($hasOfficeLog)
                                    <div class="bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl px-2.5 py-1.5 w-[180px]">
                                        <div class="flex items-center justify-between text-[10px] font-bold text-slate-700">
                                            <span class="flex items-center gap-1">🏢 Office Check</span>
                                            <span class="px-1.5 py-0.5 rounded text-[9px] {{ $work->attendance->status === 'present' ? 'bg-emerald-100 text-emerald-800' : ($work->attendance->status === 'late' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700') }}">
                                                {{ ucfirst($work->attendance->status) }}
                                            </span>
                                        </div>
                                        <div class="mt-0.5 font-mono text-[10px] text-slate-600 flex items-center justify-between">
                                            <span>
                                                {{ $work->attendance->check_in ? \Carbon\Carbon::parse($work->attendance->check_in)->format('h:i A') : '--' }}
                                                &rarr;
                                                {{ $work->attendance->check_out ? \Carbon\Carbon::parse($work->attendance->check_out)->format('h:i A') : '--' }}
                                            </span>
                                            <span class="font-bold text-slate-800">{{ format_hours_hm($work->attendance->working_hours) }}</span>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-slate-400 text-[11px] italic">No office log on this date</span>
                                @endif
                            </td>

                            <!-- Reason & Notes -->
                            <td class="px-4 py-3.5 align-middle min-w-[180px] max-w-sm">
                                <p class="text-slate-800 font-medium leading-snug line-clamp-2 text-xs" title="{{ $work->reason }}">
                                    {{ $work->reason }}
                                </p>
                                @if($work->admin_notes)
                                    <p class="text-[10px] text-slate-400 mt-1 line-clamp-1" title="Admin Note: {{ $work->admin_notes }}">
                                        <span class="font-bold text-slate-500">Note:</span> {{ $work->admin_notes }}
                                    </p>
                                @endif
                            </td>

                            <!-- Status -->
                            <td class="px-3 py-3.5 text-center align-middle whitespace-nowrap w-36">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }}">
                                    <span>{{ $statusBadge['icon'] }}</span>
                                    <span>{{ $statusBadge['label'] }}</span>
                                </span>
                                @if($work->actionedByUser)
                                    <p class="text-[9px] text-slate-400 mt-0.5">by {{ $work->actionedByUser->name }}</p>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-3.5 text-right align-middle whitespace-nowrap w-20">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if($work->status === 'pending')
                                        <!-- Quick Approve -->
                                        <form action="{{ route('admin.extra-work.updateStatus', $work) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="approved">
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="success"
                                                    data-icon="log-in"
                                                    data-title="Approve extra work?"
                                                    data-message="Approve extra work for {{ addslashes($work->employee?->full_name ?? 'this employee') }}? {{ $work->formatted_duration }} will be credited to attendance and payroll."
                                                    data-confirm-text="Approve Extra Work"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $work->employee?->full_name }}"
                                                    data-employee-code="{{ $work->employee?->employee_id }}"
                                                    data-employee-title="{{ $work->employee?->job_position }}"
                                                    data-employee-avatar="{{ $work->employee?->avatar_url }}"
                                                    data-employee-initials="{{ $work->employee ? mb_strtoupper(mb_substr($work->employee->full_name, 0, 1)) : '?' }}"
                                                    class="min-h-[44px] px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center" 
                                                    title="Approve Record">
                                                Approve
                                            </button>
                                        </form>

                                        <!-- Quick Reject -->
                                        <button type="button"
                                                onclick="openRejectExtraWorkModal(@js(route('admin.extra-work.updateStatus', $work)), @js($work->employee?->full_name ?? 'Employee'), @js(($work->employee?->employee_id ?? 'EMP') . ' • ' . $work->formatted_duration))"
                                                class="min-h-[44px] px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition-colors cursor-pointer inline-flex items-center justify-center" title="Reject Record">
                                            Reject
                                        </button>
                                    @elseif($work->status === 'rejected')
                                        <form action="{{ route('admin.extra-work.updateStatus', $work) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="approved">
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="success"
                                                    data-icon="log-in"
                                                    data-title="Re-approve extra work?"
                                                    data-message="Re-approve extra work for {{ addslashes($work->employee?->full_name ?? 'this employee') }}? {{ $work->formatted_duration }} will be credited."
                                                    data-confirm-text="Re-Approve"
                                                    data-cancel-text="Cancel"
                                                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-emerald-600 hover:text-white text-slate-700 text-[11px] font-bold transition-colors cursor-pointer">
                                                Re-Approve
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Delete -->
                                    <form action="{{ route('admin.extra-work.destroy', $work) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" 
                                                data-confirm-modal
                                                data-variant="danger"
                                                data-icon="trash-2"
                                                data-title="Delete extra work record?"
                                                data-message="Delete extra work record for {{ addslashes($work->employee?->full_name ?? 'this employee') }}? This removes the entry permanently."
                                                data-confirm-text="Delete Record"
                                                data-cancel-text="Cancel"
                                                data-employee-name="{{ $work->employee?->full_name }}"
                                                data-employee-code="{{ $work->employee?->employee_id }}"
                                                data-employee-title="{{ $work->employee?->job_position }}"
                                                class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer" 
                                                title="Delete">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-16 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    </div>
                                    <p class="font-bold text-slate-700">No extra work records yet</p>
                                    <p class="text-xs text-slate-400 mt-1">When employees submit remote work or overtime records, they will appear here. You can also record manual extra work above.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Card List View -->
        <div class="md:hidden divide-y divide-[#DDE4E9]">
            @forelse($extraWorks as $work)
                @php
                    $typeBadge = $work->type_badge;
                    $statusBadge = $work->status_badge;
                @endphp
                <div class="p-4 space-y-3 bg-white">
                    <!-- Top row: Employee & Status -->
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <img src="{{ $work->employee?->avatar_url }}" alt="" class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-xs truncate">{{ $work->employee?->full_name ?? 'Unknown' }}</p>
                                <p class="text-[10px] text-slate-400 font-mono">{{ $work->employee?->employee_id }}</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }} shrink-0">
                            <span>{{ $statusBadge['icon'] }}</span>
                            <span>{{ $statusBadge['label'] }}</span>
                        </span>
                    </div>

                    <!-- Details Grid -->
                    <div class="grid grid-cols-2 gap-2 bg-[#F4F6F8] p-3 rounded-xl border border-[#DDE4E9] text-xs">
                        <div>
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Date</span>
                            <span class="font-bold text-slate-900 font-mono text-xs">{{ $work->work_date->format('M d, Y') }}</span>
                            <span class="text-[10px] text-slate-400 font-normal block">{{ $work->work_date->format('l') }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Work Type</span>
                            <span class="inline-flex items-center gap-1 font-semibold text-slate-800 text-xs mt-0.5">
                                <span>{{ $typeBadge['icon'] }}</span>
                                <span>{{ $typeBadge['label'] }}</span>
                            </span>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Time Window</span>
                            <span class="font-mono text-slate-800 font-semibold text-[11px]">
                                {{ \Carbon\Carbon::parse($work->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($work->end_time)->format('h:i A') }}
                            </span>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Duration</span>
                            <span class="font-mono font-black text-slate-900 text-xs">{{ $work->formatted_duration }}</span>
                        </div>
                    </div>

                    <!-- Description / Reason -->
                    @if($work->reason)
                        <div class="text-xs text-slate-700 bg-white border border-[#DDE4E9] p-2.5 rounded-xl">
                            <p class="font-medium leading-relaxed">{{ $work->reason }}</p>
                            @if($work->admin_notes)
                                <p class="text-[10px] text-slate-400 mt-1 border-t border-[#DDE4E9] pt-1">
                                    <span class="font-bold text-slate-500">Note:</span> {{ $work->admin_notes }}
                                </p>
                            @endif
                        </div>
                    @endif

                    <!-- Office Link if any -->
                    @if($work->attendance && ! empty($work->attendance->check_in) && ($work->attendance->work_location ?? 'office') !== 'remote')
                        <div class="bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl px-3 py-2 text-[11px] flex items-center justify-between">
                            <span class="text-slate-600 font-medium">🏢 Office Attendance:</span>
                            <span class="font-mono font-bold text-slate-800">
                                {{ $work->attendance->check_in ? \Carbon\Carbon::parse($work->attendance->check_in)->format('h:i A') : '--' }} &rarr; {{ $work->attendance->check_out ? \Carbon\Carbon::parse($work->attendance->check_out)->format('h:i A') : '--' }} ({{ format_hours_hm($work->attendance->working_hours) }})
                            </span>
                        </div>
                    @endif

                    <!-- Mobile Actions Bar -->
                    <div class="flex items-center justify-end gap-2 pt-1 border-t border-[#DDE4E9]">
                        @if($work->status === 'pending')
                            <form action="{{ route('admin.extra-work.updateStatus', $work) }}" method="POST" class="flex-1">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="approved">
                                <button type="button" 
                                        data-confirm-modal
                                        data-variant="success"
                                        data-icon="log-in"
                                        data-title="Approve extra work?"
                                        data-message="Approve extra work for {{ addslashes($work->employee?->full_name ?? 'this employee') }}? {{ $work->formatted_duration }} will be credited to attendance and payroll."
                                        data-confirm-text="Approve Extra Work"
                                        data-cancel-text="Cancel"
                                        data-employee-name="{{ $work->employee?->full_name }}"
                                        data-employee-code="{{ $work->employee?->employee_id }}"
                                        data-employee-title="{{ $work->employee?->job_position }}"
                                        data-employee-avatar="{{ $work->employee?->avatar_url }}"
                                        data-employee-initials="{{ $work->employee ? mb_strtoupper(mb_substr($work->employee->full_name, 0, 1)) : '?' }}"
                                        class="w-full min-h-[44px] py-1.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer text-center">
                                    Approve
                                </button>
                            </form>

                            <button type="button"
                                    onclick="openRejectExtraWorkModal(@js(route('admin.extra-work.updateStatus', $work)), @js($work->employee?->full_name ?? 'Employee'), @js(($work->employee?->employee_id ?? 'EMP') . ' • ' . $work->formatted_duration))"
                                    class="flex-1 w-full min-h-[44px] py-1.5 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition-colors cursor-pointer text-center">
                                Reject
                            </button>
                        @elseif($work->status === 'rejected')
                            <form action="{{ route('admin.extra-work.updateStatus', $work) }}" method="POST" class="flex-1">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="approved">
                                <button type="button" 
                                        data-confirm-modal
                                        data-variant="success"
                                        data-icon="log-in"
                                        data-title="Re-approve extra work?"
                                        data-message="Re-approve extra work for {{ addslashes($work->employee?->full_name ?? 'this employee') }}? {{ $work->formatted_duration }} will be credited."
                                        data-confirm-text="Re-Approve"
                                        data-cancel-text="Cancel"
                                        class="w-full min-h-[44px] py-1.5 px-3 rounded-xl bg-slate-100 hover:bg-emerald-600 hover:text-white text-slate-700 text-xs font-bold transition-colors cursor-pointer text-center">
                                    Re-Approve
                                </button>
                            </form>
                        @endif

                        <form action="{{ route('admin.extra-work.destroy', $work) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="button" 
                                    data-confirm-modal
                                    data-variant="danger"
                                    data-icon="trash-2"
                                    data-title="Delete extra work record?"
                                    data-message="Delete extra work record for {{ addslashes($work->employee?->full_name ?? 'this employee') }}? This removes the entry permanently."
                                    data-confirm-text="Delete Record"
                                    data-cancel-text="Cancel"
                                    data-employee-name="{{ $work->employee?->full_name }}"
                                    data-employee-code="{{ $work->employee?->employee_id }}"
                                    data-employee-title="{{ $work->employee?->job_position }}"
                                    class="min-h-[44px] min-w-[44px] p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-colors cursor-pointer flex items-center justify-center" 
                                    title="Delete">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-slate-500">
                    <p class="font-bold text-slate-700 text-sm">No extra work records yet</p>
                    <p class="text-xs text-slate-500 mt-1">When employees submit remote work or overtime records, they will appear here. You can also record manual extra work above.</p>
                </div>
            @endforelse
        </div>

        @if($extraWorks->hasPages())
            <div class="p-4 border-t border-[#DDE4E9] bg-[#F4F6F8]">
                {{ $extraWorks->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL: RECORD EXTRA WORK -->
    <div id="recordExtraWorkModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-8 shadow-2xl border border-[#DDE4E9] animate-in fade-in zoom-in duration-200 max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-4 border-b border-[#DDE4E9]">
                <div>
                    <h3 class="text-lg font-black text-slate-900">Record Remote / Extra Work</h3>
                    <p class="text-xs text-slate-500">Record separate work-from-home or overtime hours for an employee</p>
                </div>
                <button type="button" onclick="document.getElementById('recordExtraWorkModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-xl hover:bg-[#F4F6F8]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('admin.extra-work.store') }}" method="POST" class="mt-5 space-y-4">
                @csrf

                <!-- Employee Select -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Employee *</label>
                    <select name="employee_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-medium focus:bg-white focus:ring-2 focus:ring-red-500/20">
                        <option value="">Select Employee...</option>
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}">{{ $e->full_name }} ({{ $e->employee_id }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Additional Work Type (Full Width for Readability) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Additional Work Type *</label>
                    <select name="work_type" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-medium focus:bg-white focus:ring-2 focus:ring-red-500/20"
                        onchange="const loc = document.getElementById('admin_ew_work_location'); if (this.value === 'after_hours_remote' || this.value === 'early_morning_remote' || this.value === 'weekend_remote') { loc.value = 'remote'; } else { loc.value = 'office'; }">
                        <option value="after_hours_remote">After-Hours Remote (AHR)</option>
                        <option value="early_morning_remote">Early-Morning Remote (EMR)</option>
                        <option value="early_morning_office">Early-Morning Office (EMO)</option>
                        <option value="overtime">Overtime (OT)</option>
                        <option value="weekend_remote">Weekend Remote (WR)</option>
                        <option value="weekend_office">Weekend Office (WO)</option>
                        <option value="night_work">Night Work (NIGHT)</option>
                    </select>
                </div>

                <!-- Date & Work Location -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Work Date *</label>
                        <input type="date" name="work_date" value="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-medium focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Location *</label>
                        <select id="admin_ew_work_location" name="work_location" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-medium focus:bg-white focus:ring-2 focus:ring-red-500/20">
                            <option value="remote">🏠 Remote / Home</option>
                            <option value="office">🏢 Physical Office</option>
                        </select>
                    </div>
                </div>

                <!-- Start & End Time -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Start Time *</label>
                        <input type="time" name="start_time" value="20:00" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono font-bold focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">End Time *</label>
                        <input type="time" name="end_time" value="22:00" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-mono font-bold focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    </div>
                </div>

                <!-- Reason -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Reason / Description *</label>
                    <textarea name="reason" rows="2" required placeholder="e.g. Completed urgent project milestone from home" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-red-500/20"></textarea>
                </div>

                <!-- Status & Admin Notes -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Status *</label>
                        <select name="status" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs font-bold focus:bg-white focus:ring-2 focus:ring-red-500/20">
                            <option value="approved">✓ Approved (Direct)</option>
                            <option value="pending">⏳ Pending Review</option>
                            <option value="rejected">✕ Rejected</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Admin Note</label>
                        <input type="text" name="admin_notes" placeholder="Optional notes" class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-red-500/20">
                    </div>
                </div>

                <div class="pt-4 flex flex-col-reverse sm:flex-row items-center sm:justify-end gap-2 sm:gap-3 border-t border-[#DDE4E9]">
                    <button type="button" onclick="document.getElementById('recordExtraWorkModal').classList.add('hidden')" class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-[#DDE4E9] text-slate-600 hover:bg-[#F4F6F8] text-xs font-bold cursor-pointer text-center">
                        Cancel
                    </button>
                    <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-[#C71D21] hover:bg-[#9F1619] text-white text-xs font-bold shadow-xs cursor-pointer text-center">
                        Save Extra Work
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject Extra Work Reason Modal -->
    <div id="rejectExtraWorkModal"
         class="fixed inset-0 z-[80] hidden flex items-end md:items-center justify-center p-0 md:p-4 overflow-y-auto"
         style="background-color: rgba(10, 20, 30, 0.58); backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px);"
         role="dialog"
         aria-modal="true"
         aria-labelledby="rejectExtraWorkTitle">
        <div class="relative w-full md:max-w-[440px] mx-auto bg-white dark:bg-[#14262F] rounded-t-2xl md:rounded-[20px] border border-slate-200/80 dark:border-[#24404D] border-t-[5px] border-t-[#E4262A] shadow-[0_24px_60px_rgba(0,0,0,0.35)] p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))] md:p-7 max-h-[90dvh] overflow-y-auto">
            <div class="w-14 h-14 rounded-full mx-auto mb-3.5 flex items-center justify-center bg-rose-50 dark:bg-rose-500/15 text-[#E4262A] ring-8 ring-rose-50/70 dark:ring-rose-500/10">
                <x-icon name="x-circle" class="w-6 h-6" />
            </div>

            <h3 id="rejectExtraWorkTitle" class="text-lg font-black text-center text-slate-900 dark:text-white tracking-tight">
                Reject Extra Work?
            </h3>
            <p class="mt-1.5 text-xs text-center text-slate-500 dark:text-[#9DB1BB]">
                Please provide a rejection reason. This will be visible to the employee.
            </p>

            <!-- Employee Summary Card -->
            <div class="mt-4 rounded-xl border border-slate-200 dark:border-[#24404D] bg-slate-50 dark:bg-[#0D1B24] px-3.5 py-2.5 flex items-center gap-3">
                <div id="rejectExtraWorkAvatar" class="w-9 h-9 rounded-lg bg-[#032E42] text-white font-black text-sm flex items-center justify-center shrink-0">
                    E
                </div>
                <div class="min-w-0">
                    <p id="rejectExtraWorkEmpName" class="text-xs font-bold text-slate-900 dark:text-white truncate">Employee</p>
                    <p id="rejectExtraWorkEmpMeta" class="text-[11px] text-slate-500 dark:text-[#9DB1BB] truncate">EMP &bull; 0h 00m</p>
                </div>
            </div>

            <form id="rejectExtraWorkForm" method="POST" action="" class="mt-4 space-y-3" onsubmit="return submitRejectExtraWorkForm(this);">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="rejected">

                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#9DB1BB] mb-1.5">Quick Reasons</span>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach(['Not pre-approved', 'Insufficient details', 'Outside approved hours', 'Duplicate entry'] as $presetReason)
                            <button type="button"
                                    onclick="setRejectExtraWorkReason(@js($presetReason))"
                                    class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border border-slate-200 dark:border-[#24404D] bg-slate-50 dark:bg-[#0D1B24] text-slate-600 dark:text-[#D3E1E8] hover:border-[#E4262A]/50 hover:text-[#E4262A] transition-colors cursor-pointer">
                                {{ $presetReason }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="rejectExtraWorkReasonInput" class="block text-xs font-bold text-slate-700 dark:text-[#E8EEF1] mb-1.5">
                        Rejection Reason <span class="text-[#E4262A]">*</span>
                    </label>
                    <textarea id="rejectExtraWorkReasonInput"
                              name="admin_notes"
                              rows="3"
                              maxlength="1000"
                              required
                              placeholder="Explain why this extra work submission is being rejected..."
                              oninput="document.getElementById('rejectExtraWorkError').classList.add('hidden')"
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-[#24404D] bg-slate-50 dark:bg-[#0D1B24] text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-[#0B1920] focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]"></textarea>
                    <p id="rejectExtraWorkError" class="hidden mt-1 text-[11px] font-semibold text-[#E4262A]">
                        Please enter a rejection reason before submitting.
                    </p>
                </div>

                <div class="pt-2 flex flex-col-reverse sm:flex-row gap-2.5">
                    <button type="button"
                            onclick="closeRejectExtraWorkModal()"
                            class="w-full sm:flex-1 min-h-[44px] px-4 py-2.5 rounded-xl border border-slate-200 dark:border-[#24404D] bg-white dark:bg-transparent text-slate-700 dark:text-[#E8EEF1] hover:bg-slate-50 dark:hover:bg-white/5 text-xs font-bold transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                            id="rejectExtraWorkSubmitBtn"
                            class="w-full sm:flex-1 min-h-[44px] px-4 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C71D21] text-white text-xs font-bold shadow-sm transition-colors cursor-pointer">
                        Reject Record
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openRejectExtraWorkModal(actionUrl, employeeName, employeeMeta) {
            const modal = document.getElementById('rejectExtraWorkModal');
            const form = document.getElementById('rejectExtraWorkForm');
            const input = document.getElementById('rejectExtraWorkReasonInput');
            const err = document.getElementById('rejectExtraWorkError');
            const submitBtn = document.getElementById('rejectExtraWorkSubmitBtn');

            form.action = actionUrl;
            input.value = '';
            err.classList.add('hidden');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Reject Record';

            document.getElementById('rejectExtraWorkEmpName').textContent = employeeName || 'Employee';
            document.getElementById('rejectExtraWorkEmpMeta').textContent = employeeMeta || '';
            document.getElementById('rejectExtraWorkAvatar').textContent = (employeeName || 'E').trim().charAt(0).toUpperCase();

            modal.classList.remove('hidden');
            setTimeout(() => input.focus(), 50);
        }

        function closeRejectExtraWorkModal() {
            document.getElementById('rejectExtraWorkModal').classList.add('hidden');
        }

        function setRejectExtraWorkReason(text) {
            const input = document.getElementById('rejectExtraWorkReasonInput');
            input.value = text;
            document.getElementById('rejectExtraWorkError').classList.add('hidden');
            input.focus();
        }

        function submitRejectExtraWorkForm(form) {
            const input = document.getElementById('rejectExtraWorkReasonInput');
            const err = document.getElementById('rejectExtraWorkError');
            const submitBtn = document.getElementById('rejectExtraWorkSubmitBtn');

            if (!input.value || !input.value.trim()) {
                err.classList.remove('hidden');
                input.focus();
                return false;
            }
            input.value = input.value.trim();
            submitBtn.disabled = true;
            submitBtn.textContent = 'Rejecting…';
            return true;
        }
    </script>
</x-app-layout>
