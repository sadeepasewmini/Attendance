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

                                        <!-- Quick Reject Form -->
                                        <form action="{{ route('admin.leave.updateStatus', $req) }}" method="POST" onsubmit="let r = prompt('Please enter the reason for rejecting this leave request (required for the employee to see):'); if (!r || !r.trim()) return false; this.querySelector('input[name=admin_notes]').value = r.trim(); return true;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="rejected">
                                            <input type="hidden" name="admin_notes" value="">
                                            <button type="submit" class="min-h-[44px] px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold border border-rose-200 inline-flex items-center justify-center cursor-pointer">
                                                Reject
                                            </button>
                                        </form>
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
    </script>
</x-app-layout>
