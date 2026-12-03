<x-app-layout>
    <x-slot name="header">Leaves & Extra Work Summary &bull; INSCRIPT</x-slot>

<div class="space-y-6 w-full max-w-full overflow-hidden min-w-0">

    <!-- 1. HEADER -->
    <x-page-banner
        title="Leaves &amp; Extra Work Summary"
        subtitle="Overview of submitted leave applications, remote work authorizations, and extra work requests with Super Admin approvals."
        icon="calendar-days"
        badge="Operations &bull; Leave Management &bull; Super Admin Authority"
    >
        <x-slot:actions>
            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/15 border border-white/25 text-white backdrop-blur-md text-xs font-bold">
                <x-icon name="shield-check" class="w-4 h-4 text-white" />
                <span>Super Admin Leave Management &amp; Approvals Enabled</span>
            </div>
        </x-slot:actions>
    </x-page-banner>

    <!-- FLASH NOTIFICATIONS -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <x-icon name="check-circle" class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 text-sm font-black cursor-pointer">&times;</button>
        </div>
    @endif

    @if(session('info'))
        <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <x-icon name="info" class="w-4 h-4 text-blue-600 shrink-0" />
                <span>{{ session('info') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-blue-600 hover:text-blue-900 text-sm font-black cursor-pointer">&times;</button>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <x-icon name="alert-triangle" class="w-4 h-4 text-rose-600 shrink-0" />
                <span>{{ session('error') ?? $errors->first() }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900 text-sm font-black cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- 2. SUMMARY KPI TILES -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 sm:gap-4">
        
        <!-- Pending Leaves -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Pending Leaves</span>
            <div class="text-2xl font-black text-amber-600 mt-1">{{ $pendingLeaves }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Awaiting review</div>
        </div>

        <!-- Approved Leaves -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Approved Leaves</span>
            <div class="text-2xl font-black text-emerald-600 mt-1">{{ $approvedLeaves }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Granted requests</div>
        </div>

        <!-- Rejected Leaves -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Rejected Leaves</span>
            <div class="text-2xl font-black text-[#C71D21] mt-1">{{ $rejectedLeaves }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Declined requests</div>
        </div>

        <!-- Pending Extra Work -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Pending Extra Work</span>
            <div class="text-2xl font-black text-amber-600 mt-1">{{ $pendingExtraWork }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Submitted logs</div>
        </div>

        <!-- Approved Extra Work -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Approved Extra Work</span>
            <div class="text-2xl font-black text-emerald-600 mt-1">{{ $approvedExtraWork }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Verified extra hours</div>
        </div>

        <!-- Rejected Extra Work -->
        <div class="bg-white rounded-2xl p-4 border border-[#DDE4E9] shadow-xs">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Rejected Extra Work</span>
            <div class="text-2xl font-black text-[#C71D21] mt-1">{{ $rejectedExtraWork }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Declined entries</div>
        </div>

    </div>

    <!-- 3. SECTION: LEAVE REQUESTS TABLE (Management & Actions) -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-xs overflow-hidden">
        
        <div class="px-5 py-3.5 bg-[#F4F6F8]/70 border-b border-[#DDE4E9] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="p-1 rounded bg-amber-100 text-amber-700">
                    <x-icon name="calendar-days" class="w-4 h-4" />
                </span>
                <h2 class="text-xs font-black uppercase tracking-wider text-[#16232B]">Employee Leave Requests</h2>
                <span class="ml-2 px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200">
                    Actions Active
                </span>
            </div>
            
            <!-- Filter by Status -->
            <form method="GET" action="{{ route('super_admin.leaves_extra_work.summary') }}" class="flex items-center gap-2">
                <select name="leave_status" 
                        onchange="this.form.submit()" 
                        class="bg-white border border-[#DDE4E9] rounded-xl px-2.5 py-1.5 text-xs font-bold text-[#16232B] focus:outline-hidden">
                    <option value="">All Leave Statuses</option>
                    <option value="pending" {{ request('leave_status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('leave_status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('leave_status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
                @if(request('extra_status'))
                    <input type="hidden" name="extra_status" value="{{ request('extra_status') }}">
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F8FAFC] border-b border-[#DDE4E9] text-[10px] font-black uppercase text-[#4B5C66] tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Employee</th>
                        <th class="py-3 px-3">Type</th>
                        <th class="py-3 px-3">Leave Dates</th>
                        <th class="py-3 px-3">Total Days</th>
                        <th class="py-3 px-3">Reason</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($leaveRequests as $leave)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4">
                                <div class="font-bold text-[#16232B]">{{ $leave->employee?->full_name ?? 'N/A' }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $leave->employee?->employee_id ?? 'EMP' }}</div>
                            </td>
                            <td class="py-3 px-3 font-semibold text-slate-700">
                                {{ $leave->leaveType?->name ?? 'Annual Leave' }}
                            </td>
                            <td class="py-3 px-3 text-slate-600 font-mono text-[11px]">
                                {{ \Carbon\Carbon::parse($leave->start_date)->format('M d, Y') }} &rarr; {{ \Carbon\Carbon::parse($leave->end_date)->format('M d, Y') }}
                            </td>
                            <td class="py-3 px-3 font-bold text-[#16232B]">
                                {{ (float) ($leave->days ?? $leave->total_days ?? 1) }} day(s)
                            </td>
                            <td class="py-3 px-3 text-slate-600 max-w-xs truncate" title="{{ $leave->reason }}">
                                {{ $leave->reason ?: 'No specific reason entered' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $leave->status === 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($leave->status === 'rejected' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                                    {{ ucfirst($leave->status) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right align-middle whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if($leave->status === 'pending')
                                        <!-- Approve Button (Green) -->
                                        <form action="{{ route('super_admin.leaves.updateStatus', $leave) }}" 
                                              method="POST" 
                                              class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="approved">
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="success"
                                                    data-icon="log-in"
                                                    data-title="Approve leave request?"
                                                    data-message="Approve {{ (float)($leave->days ?? 1) }} day(s) of leave for {{ addslashes($leave->employee?->full_name ?? 'this employee') }}? The leave dates will be recorded as approved leave on the attendance ledger."
                                                    data-confirm-text="Approve Leave"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $leave->employee?->full_name }}"
                                                    data-employee-code="{{ $leave->employee?->employee_id }}"
                                                    data-employee-title="{{ $leave->employee?->job_position }}"
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-black shadow-2xs transition-colors cursor-pointer"
                                                    title="Approve leave request">
                                                <x-icon name="check" class="w-3.5 h-3.5" />
                                                <span>Approve</span>
                                            </button>
                                        </form>

                                        <!-- Reject Button (Red) -->
                                        <form action="{{ route('super_admin.leaves.updateStatus', $leave) }}" 
                                              method="POST" 
                                              onsubmit="let r = prompt('Please enter the reason for rejecting this leave request (the employee will see this):'); if (r === null) return false; this.querySelector('input[name=admin_notes]').value = r.trim(); return true;" 
                                              class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="rejected">
                                            <input type="hidden" name="admin_notes" value="">
                                            <button type="submit" 
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-black border border-rose-200 transition-colors cursor-pointer"
                                                    title="Reject leave request">
                                                <x-icon name="x" class="w-3.5 h-3.5" />
                                                <span>Reject</span>
                                            </button>
                                        </form>

                                        <!-- Delete Button (Red/Danger) -->
                                        <form action="{{ route('super_admin.leaves.destroy', $leave) }}" 
                                              method="POST" 
                                              class="inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="danger"
                                                    data-icon="trash-2"
                                                    data-title="Delete pending leave request?"
                                                    data-message="Delete this pending leave request for {{ addslashes($leave->employee?->full_name ?? 'this employee') }}? This removes the record permanently."
                                                    data-confirm-text="Delete Request"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $leave->employee?->full_name }}"
                                                    data-employee-code="{{ $leave->employee?->employee_id }}"
                                                    data-employee-title="{{ $leave->employee?->job_position }}"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 border border-transparent hover:border-rose-200 text-[11px] font-bold transition-colors cursor-pointer"
                                                    title="Delete pending leave request">
                                                <x-icon name="trash-2" class="w-3.5 h-3.5 text-rose-500" />
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    @elseif($leave->status === 'approved')
                                        <!-- Delete Approved (Red/Danger with Attendance Reversal Warning) -->
                                        <form action="{{ route('super_admin.leaves.destroy', $leave) }}" 
                                              method="POST" 
                                              class="inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="danger"
                                                    data-icon="trash-2"
                                                    data-title="Delete approved leave & reverse attendance?"
                                                    data-message="Delete approved leave for {{ addslashes($leave->employee?->full_name ?? 'this employee') }}? This will safely reverse the leave attendance records on the attendance ledger. Genuine check-ins will be preserved."
                                                    data-confirm-text="Delete & Reverse"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $leave->employee?->full_name }}"
                                                    data-employee-code="{{ $leave->employee?->employee_id }}"
                                                    data-employee-title="{{ $leave->employee?->job_position }}"
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-black border border-rose-200 transition-colors cursor-pointer"
                                                    title="Delete approved leave and reverse attendance">
                                                <x-icon name="trash-2" class="w-3.5 h-3.5 text-rose-600" />
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    @elseif($leave->status === 'rejected')
                                        <!-- Delete Rejected (Red/Danger) -->
                                        <form action="{{ route('super_admin.leaves.destroy', $leave) }}" 
                                              method="POST" 
                                              class="inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="danger"
                                                    data-icon="trash-2"
                                                    data-title="Delete rejected leave request?"
                                                    data-message="Delete this rejected leave request for {{ addslashes($leave->employee?->full_name ?? 'this employee') }}? This removes the record permanently."
                                                    data-confirm-text="Delete Record"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $leave->employee?->full_name }}"
                                                    data-employee-code="{{ $leave->employee?->employee_id }}"
                                                    data-employee-title="{{ $leave->employee?->job_position }}"
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 border border-transparent hover:border-rose-200 text-[11px] font-bold transition-colors cursor-pointer"
                                                    title="Delete rejected leave record">
                                                <x-icon name="trash-2" class="w-3.5 h-3.5 text-rose-500" />
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-xs text-slate-400">
                                No leave requests found matching the current filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($leaveRequests->hasPages())
            <div class="p-4 border-t border-[#DDE4E9]">
                {{ $leaveRequests->appends(request()->except('leaves_page'))->links() }}
            </div>
        @endif

    </div>

    <!-- 4. SECTION: EXTRA WORK & REMOTE LEDGER (Read-Only) -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-xs overflow-hidden">
        
        <div class="px-5 py-3.5 bg-[#F4F6F8]/70 border-b border-[#DDE4E9] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="p-1 rounded bg-blue-100 text-blue-700">
                    <x-icon name="laptop" class="w-4 h-4" />
                </span>
                <h2 class="text-xs font-black uppercase tracking-wider text-[#16232B]">Remote &amp; Extra Work Ledger</h2>
            </div>

            <!-- Filter by Extra Status -->
            <form method="GET" action="{{ route('super_admin.leaves_extra_work.summary') }}" class="flex items-center gap-2">
                <select name="extra_status" 
                        onchange="this.form.submit()" 
                        class="bg-white border border-[#DDE4E9] rounded-xl px-2.5 py-1.5 text-xs font-bold text-[#16232B] focus:outline-hidden">
                    <option value="">All Extra Work Statuses</option>
                    <option value="pending" {{ request('extra_status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('extra_status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('extra_status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
                @if(request('leave_status'))
                    <input type="hidden" name="leave_status" value="{{ request('leave_status') }}">
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F8FAFC] border-b border-[#DDE4E9] text-[10px] font-black uppercase text-[#4B5C66] tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Employee</th>
                        <th class="py-3 px-3">Work Date</th>
                        <th class="py-3 px-3">Type</th>
                        <th class="py-3 px-3">Hours</th>
                        <th class="py-3 px-3">Task Details</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($extraWorks as $extra)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4">
                                <div class="font-bold text-[#16232B]">{{ $extra->employee?->full_name ?? 'N/A' }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $extra->employee?->employee_id ?? 'EMP' }}</div>
                            </td>
                            <td class="py-3 px-3 font-mono text-[11px] text-slate-600">
                                {{ \Carbon\Carbon::parse($extra->work_date)->format('M d, Y') }}
                            </td>
                            <td class="py-3 px-3 font-semibold text-slate-700">
                                {{ ucwords(str_replace('_', ' ', $extra->work_type ?? 'Remote Work')) }}
                            </td>
                            <td class="py-3 px-3 font-black text-[#16232B]">
                                {{ number_format((float) ($extra->duration_hours ?? $extra->hours_worked ?? 0), 1) }} hrs
                            </td>
                            <td class="py-3 px-3 text-slate-600 max-w-xs truncate" title="{{ $extra->reason ?: ($extra->description ?: ($extra->task_title ?? 'Off-site technical tasks')) }}">
                                {{ $extra->reason ?: ($extra->description ?: ($extra->task_title ?? 'Off-site technical tasks')) }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $extra->status === 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($extra->status === 'rejected' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                                    {{ ucfirst($extra->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-xs text-slate-400">
                                No extra work records found matching the current filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($extraWorks->hasPages())
            <div class="p-4 border-t border-[#DDE4E9]">
                {{ $extraWorks->appends(request()->except('extra_page'))->links() }}
            </div>
        @endif

    </div>

</div>
</x-app-layout>
