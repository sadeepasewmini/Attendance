<x-app-layout>
    <x-slot name="header">Employee Leave Management</x-slot>

    <!-- Top Action Header -->
    <x-page-banner
        title="Leave Approvals & Records"
        subtitle="Review employee time-off requests, approve leaves, and monitor leave balances"
        icon="calendar"
        badge="Time Off & Absences"
    >
        <x-slot:actions>
            <button onclick="document.getElementById('recordLeaveModal').classList.remove('hidden')" type="button" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-[#F4F6F8] text-[#C71D21] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                <x-icon name="plus" class="w-3.5 h-3.5 text-[#C71D21]" stroke-width="2.5" />
                <span>Record Manual Leave</span>
            </button>
        </x-slot:actions>
    </x-page-banner>

    <!-- STATS SUMMARY CARDS -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-[#DDE4E9]">
            <span class="text-[11px] font-bold uppercase text-slate-400">Total Requests</span>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-amber-200">
            <span class="text-[11px] font-bold uppercase text-amber-600">Pending Review</span>
            <p class="text-2xl font-black text-amber-600 mt-1">{{ $stats['pending'] }}</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-emerald-200">
            <span class="text-[11px] font-bold uppercase text-emerald-600">Approved</span>
            <p class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['approved'] }}</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-rose-200">
            <span class="text-[11px] font-bold uppercase text-rose-600">Rejected</span>
            <p class="text-2xl font-black text-rose-600 mt-1">{{ $stats['rejected'] }}</p>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white p-5 rounded-2xl border border-[#DDE4E9] mb-6 shadow-sm">
        <form action="{{ route('admin.leave.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-5 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search reason or notes..." class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Status</label>
                <select name="status" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs">
                    <option value="">All statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Leave Type</label>
                <select name="leave_type_id" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs">
                    <option value="">All types</option>
                    @foreach($leaveTypes as $lt)
                        <option value="{{ $lt->id }}" {{ request('leave_type_id') == $lt->id ? 'selected' : '' }}>{{ $lt->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Employee</label>
                <select name="employee_id" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs">
                    <option value="">All employees</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" {{ request('employee_id') == $e->id ? 'selected' : '' }}>{{ $e->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-[#C71D21] hover:bg-[#9F1619] text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer">Filter</button>
                @if(request()->hasAny(['search', 'status', 'leave_type_id', 'employee_id']))
                    <a href="{{ route('admin.leave.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Leave Requests Table -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm font-medium text-[#16232B]">
                <thead class="bg-[#F4F6F8] text-slate-500 font-bold uppercase tracking-wider border-b border-[#DDE4E9]">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Employee</th>
                        <th class="px-6 py-4 text-left align-middle">Leave Type</th>
                        <th class="px-6 py-4 text-left align-middle">Duration</th>
                        <th class="px-6 py-4 text-center align-middle">Days</th>
                        <th class="px-6 py-4 text-left align-middle">Reason</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                        <th class="px-6 py-4 text-right align-middle">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DDE4E9]">
                    @forelse($leaveRequests as $req)
                        <tr class="hover:bg-[#F4F6F8]">
                            <td class="px-6 py-4 align-middle">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $req->employee->avatar_url }}" alt="" class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $req->employee->full_name }}</p>
                                        <p class="text-[11px] text-slate-400 font-mono">{{ $req->employee->employee_id }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-semibold text-slate-800 align-middle">{{ $req->leaveType->name }}</td>
                            <td class="px-6 py-4 font-mono text-slate-700 align-middle">
                                {{ $req->start_date->format('M d') }} &rarr; {{ $req->end_date->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 font-bold text-slate-800 text-center align-middle">{{ $req->days }} {{ Str::plural('day', $req->days) }}</td>
                            <td class="px-6 py-4 text-slate-600 max-w-xs truncate align-middle" title="{{ $req->reason }}">{{ $req->reason }}</td>
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $req->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($req->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ ucfirst($req->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right align-middle">
                                <div class="flex items-center justify-end gap-2">
                                    @if($req->status === 'pending')
                                        <!-- Quick Approve Form -->
                                        <form action="{{ route('admin.leave.updateStatus', $req) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="approved">
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="success"
                                                    data-icon="log-in"
                                                    data-title="Approve leave request?"
                                                    data-message="Approve {{ $req->days }} day(s) of leave for {{ addslashes($req->employee?->full_name ?? 'this employee') }}? The days will be recorded as approved leave on the attendance ledger."
                                                    data-confirm-text="Approve Leave"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $req->employee?->full_name }}"
                                                    data-employee-code="{{ $req->employee?->employee_id }}"
                                                    data-employee-title="{{ $req->employee?->job_position }}"
                                                    class="min-h-[44px] px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm inline-flex items-center justify-center cursor-pointer">
                                                Approve
                                            </button>
                                        </form>

                                        <!-- Quick Reject Button -->
                                        <button type="button"
                                                onclick="openRejectLeaveModal(@js(route('admin.leave.updateStatus', $req)), @js($req->employee?->full_name ?? 'Employee'), @js(($req->employee?->employee_id ?? 'EMP') . ' • ' . ($req->leaveType?->name ?? 'Leave') . ' (' . $req->start_date->format('M d') . ' – ' . $req->end_date->format('M d') . ')'))"
                                                class="min-h-[44px] px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold border border-rose-200 inline-flex items-center justify-center cursor-pointer">
                                            Reject
                                        </button>
                                    @endif

                                    <button type="button" 
                                            data-id="{{ $req->id }}"
                                            data-employee-id="{{ $req->employee_id }}"
                                            data-leave-type-id="{{ $req->leave_type_id }}"
                                            data-start-date="{{ $req->start_date->format('Y-m-d') }}"
                                            data-end-date="{{ $req->end_date->format('Y-m-d') }}"
                                            data-status="{{ $req->status }}"
                                            data-reason="{{ $req->reason }}"
                                            data-admin-notes="{{ $req->admin_notes ?? '' }}"
                                            data-update-url="{{ route('admin.leave.update', $req) }}"
                                            onclick="openEditModal(this.dataset)" 
                                            class="p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg cursor-pointer" 
                                            title="Edit leave record">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>

                                    <form action="{{ route('admin.leave.destroy', $req) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" 
                                                data-confirm-modal
                                                data-variant="danger"
                                                data-icon="trash-2"
                                                data-title="Delete leave record?"
                                                data-message="Delete this leave record for {{ addslashes($req->employee?->full_name ?? 'this employee') }}? This removes the leave request permanently."
                                                data-confirm-text="Delete Record"
                                                data-cancel-text="Cancel"
                                                data-employee-name="{{ $req->employee?->full_name }}"
                                                data-employee-code="{{ $req->employee?->employee_id }}"
                                                data-employee-title="{{ $req->employee?->job_position }}"
                                                class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer" 
                                                title="Delete leave record">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                                <div class="max-w-sm mx-auto">
                                    <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2">
                                        <x-icon name="calendar" class="w-5 h-5" />
                                    </div>
                                    <p class="font-bold text-slate-700">No leave requests yet</p>
                                    <p class="text-xs text-slate-500 mt-1">Leave requests submitted by employees will appear here for review. You can also record a manual leave above.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($leaveRequests->hasPages())
            <div class="p-4 border-t border-[#DDE4E9]">
                {{ $leaveRequests->links() }}
            </div>
        @endif
    </div>

    <!-- RECORD MANUAL LEAVE MODAL -->
    <div id="recordLeaveModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-[#DDE4E9]">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900">Record Employee Leave</h3>
                <button type="button" onclick="document.getElementById('recordLeaveModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
            </div>
            <p class="text-xs text-slate-500 mb-6">Manually log pre-approved or emergency employee leaves.</p>

            <form action="{{ route('admin.leave.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Employee *</label>
                    <select name="employee_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs">
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}">{{ $e->full_name }} ({{ $e->employee_id }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Leave Type *</label>
                    <select name="leave_type_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs">
                        @foreach($leaveTypes as $lt)
                            <option value="{{ $lt->id }}">{{ $lt->name }} (Allowed: {{ $lt->days_allowed }}d)</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Start Date *</label>
                        <input type="date" name="start_date" value="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">End Date *</label>
                        <input type="date" name="end_date" value="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Status *</label>
                    <select name="status" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs">
                        <option value="approved">Approved</option>
                        <option value="pending">Pending</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Reason *</label>
                    <textarea name="reason" rows="2" required placeholder="Reason for leave request..." class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs"></textarea>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3">
                    <button type="button" onclick="document.getElementById('recordLeaveModal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-bold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#C71D21] hover:bg-[#9F1619] text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer">Record Leave</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT LEAVE MODAL -->
    <div id="editLeaveModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-[#DDE4E9]">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900">Edit Leave Request</h3>
                <button type="button" onclick="document.getElementById('editLeaveModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
            </div>
            <p class="text-xs text-slate-500 mb-6">Modify dates, reason, or status. Attendance ledger will automatically synchronize.</p>

            <form id="editLeaveForm" action="" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Employee *</label>
                    <select id="edit_employee_id" name="employee_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs">
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}">{{ $e->full_name }} ({{ $e->employee_id }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Leave Type *</label>
                    <select id="edit_leave_type_id" name="leave_type_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs">
                        @foreach($leaveTypes as $lt)
                            <option value="{{ $lt->id }}">{{ $lt->name }} (Allowed: {{ $lt->days_allowed }}d)</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Start Date *</label>
                        <input type="date" id="edit_start_date" name="start_date" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">End Date *</label>
                        <input type="date" id="edit_end_date" name="end_date" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Status *</label>
                    <select id="edit_status" name="status" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs">
                        <option value="approved">Approved</option>
                        <option value="pending">Pending</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Reason *</label>
                    <textarea id="edit_reason" name="reason" rows="2" required placeholder="Reason for leave request..." class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Admin Notes / History</label>
                    <textarea id="edit_admin_notes" name="admin_notes" rows="2" placeholder="Internal remarks or approval comments..." class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs"></textarea>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3">
                    <button type="button" onclick="document.getElementById('editLeaveModal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-bold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#C71D21] hover:bg-[#9F1619] text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(data) {
            document.getElementById('editLeaveForm').action = data.updateUrl || data.update_url;
            document.getElementById('edit_employee_id').value = data.employeeId || data.employee_id;
            document.getElementById('edit_leave_type_id').value = data.leaveTypeId || data.leave_type_id;
            document.getElementById('edit_start_date').value = data.startDate || data.start_date;
            document.getElementById('edit_end_date').value = data.endDate || data.end_date;
            document.getElementById('edit_status').value = data.status;
            document.getElementById('edit_reason').value = data.reason;
            document.getElementById('edit_admin_notes').value = data.adminNotes || data.admin_notes || '';
            document.getElementById('editLeaveModal').classList.remove('hidden');
        }

        function openRejectLeaveModal(actionUrl, employeeName, employeeMeta) {
            const modal = document.getElementById('rejectLeaveModal');
            const form = document.getElementById('rejectLeaveForm');
            const input = document.getElementById('rejectLeaveReasonInput');
            const err = document.getElementById('rejectLeaveError');
            const submitBtn = document.getElementById('rejectLeaveSubmitBtn');

            form.action = actionUrl;
            input.value = '';
            err.classList.add('hidden');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Reject Request';

            document.getElementById('rejectLeaveEmpName').textContent = employeeName || 'Employee';
            document.getElementById('rejectLeaveEmpMeta').textContent = employeeMeta || '';
            document.getElementById('rejectLeaveAvatar').textContent = (employeeName || 'E').trim().charAt(0).toUpperCase();

            modal.classList.remove('hidden');
            setTimeout(() => input.focus(), 50);
        }

        function closeRejectLeaveModal() {
            document.getElementById('rejectLeaveModal').classList.add('hidden');
        }

        function setRejectLeaveReason(text) {
            const input = document.getElementById('rejectLeaveReasonInput');
            input.value = text;
            document.getElementById('rejectLeaveError').classList.add('hidden');
            input.focus();
        }

        function submitRejectLeaveForm(form) {
            const input = document.getElementById('rejectLeaveReasonInput');
            const err = document.getElementById('rejectLeaveError');
            const submitBtn = document.getElementById('rejectLeaveSubmitBtn');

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

    <!-- Reject Leave Request Modal -->
    <div id="rejectLeaveModal"
         class="fixed inset-0 z-[80] hidden flex items-end md:items-center justify-center p-0 md:p-4 overflow-y-auto"
         style="background-color: rgba(10, 20, 30, 0.58); backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px);"
         role="dialog"
         aria-modal="true"
         aria-labelledby="rejectLeaveTitle">
        <div class="relative w-full md:max-w-[440px] mx-auto bg-white dark:bg-[#14262F] rounded-t-2xl md:rounded-[20px] border border-slate-200/80 dark:border-[#24404D] border-t-[5px] border-t-[#E4262A] shadow-[0_24px_60px_rgba(0,0,0,0.35)] p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))] md:p-7 max-h-[90dvh] overflow-y-auto">
            <div class="w-14 h-14 rounded-full mx-auto mb-3.5 flex items-center justify-center bg-rose-50 dark:bg-rose-500/15 text-[#E4262A] ring-8 ring-rose-50/70 dark:ring-rose-500/10">
                <x-icon name="x-circle" class="w-6 h-6" />
            </div>

            <h3 id="rejectLeaveTitle" class="text-lg font-black text-center text-slate-900 dark:text-white tracking-tight">
                Reject Leave Request?
            </h3>
            <p class="mt-1.5 text-xs text-center text-slate-500 dark:text-[#9DB1BB]">
                Please provide a rejection reason. This will be visible to the employee.
            </p>

            <!-- Employee Summary Card -->
            <div class="mt-4 rounded-xl border border-slate-200 dark:border-[#24404D] bg-slate-50 dark:bg-[#0D1B24] px-3.5 py-2.5 flex items-center gap-3">
                <div id="rejectLeaveAvatar" class="w-9 h-9 rounded-lg bg-[#032E42] text-white font-black text-sm flex items-center justify-center shrink-0">
                    E
                </div>
                <div class="min-w-0">
                    <p id="rejectLeaveEmpName" class="text-xs font-bold text-slate-900 dark:text-white truncate">Employee</p>
                    <p id="rejectLeaveEmpMeta" class="text-[11px] text-slate-500 dark:text-[#9DB1BB] truncate">EMP &bull; Leave</p>
                </div>
            </div>

            <form id="rejectLeaveForm" method="POST" action="" class="mt-4 space-y-3" onsubmit="return submitRejectLeaveForm(this);">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="rejected">

                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#9DB1BB] mb-1.5">Quick Reasons</span>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach(['Team coverage conflict', 'Peak workload period', 'Insufficient leave balance', 'Inadequate advance notice'] as $presetReason)
                            <button type="button"
                                    onclick="setRejectLeaveReason(@js($presetReason))"
                                    class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border border-slate-200 dark:border-[#24404D] bg-slate-50 dark:bg-[#0D1B24] text-slate-600 dark:text-[#D3E1E8] hover:border-[#E4262A]/50 hover:text-[#E4262A] transition-colors cursor-pointer">
                                {{ $presetReason }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="rejectLeaveReasonInput" class="block text-xs font-bold text-slate-700 dark:text-[#E8EEF1] mb-1.5">
                        Rejection Reason <span class="text-[#E4262A]">*</span>
                    </label>
                    <textarea id="rejectLeaveReasonInput"
                              name="admin_notes"
                              rows="3"
                              maxlength="1000"
                              required
                              placeholder="Explain why this leave request is being rejected..."
                              oninput="document.getElementById('rejectLeaveError').classList.add('hidden')"
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-[#24404D] bg-slate-50 dark:bg-[#0D1B24] text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-[#0B1920] focus:outline-hidden focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]"></textarea>
                    <p id="rejectLeaveError" class="hidden mt-1 text-[11px] font-semibold text-[#E4262A]">
                        Please enter a rejection reason before submitting.
                    </p>
                </div>

                <div class="pt-2 flex flex-col-reverse sm:flex-row gap-2.5">
                    <button type="button"
                            onclick="closeRejectLeaveModal()"
                            class="w-full sm:flex-1 min-h-[44px] px-4 py-2.5 rounded-xl border border-slate-200 dark:border-[#24404D] bg-white dark:bg-transparent text-slate-700 dark:text-[#E8EEF1] hover:bg-slate-50 dark:hover:bg-white/5 text-xs font-bold transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                            id="rejectLeaveSubmitBtn"
                            class="w-full sm:flex-1 min-h-[44px] px-4 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#C71D21] text-white text-xs font-bold shadow-sm transition-colors cursor-pointer">
                        Reject Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
