<x-app-layout>
    <x-slot name="header">My Leave Management</x-slot>

    <!-- Top Action Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Leave Balance & Requests</h2>
            <p class="text-xs text-slate-500">Track your available leave balance, submitted requests, and review statuses</p>
        </div>
        <button onclick="document.getElementById('applyLeaveModal').classList.remove('hidden')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c91f23] text-white text-xs font-bold shadow-md shadow-[#E4262A]/20 transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Submit Leave Request
        </button>
    </div>

    <!-- LEAVE BALANCE CARDS -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">Total Allotted</span>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ $employee->total_leave_quota }} Days</p>
            <span class="text-[11px] text-slate-400">Annual + Sick + Casual</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-amber-200">
            <span class="text-[11px] font-bold uppercase text-amber-700">Days Taken</span>
            <p class="text-2xl font-black text-amber-700 mt-1">{{ $employee->used_leave_days }} Days</p>
            <span class="text-[11px] text-slate-400">Approved leaves</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-emerald-200">
            <span class="text-[11px] font-bold uppercase text-emerald-700">Available Balance</span>
            <p class="text-2xl font-black text-emerald-700 mt-1">{{ $employee->remaining_leave_days }} Days</p>
            <span class="text-[11px] text-slate-400">Remaining to use</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">Quotas Allocated</span>
            <p class="text-xs font-mono font-bold text-slate-800 mt-2">
                Annual: {{ $employee->annual_leave_quota }}d &bull; Sick: {{ $employee->sick_leave_quota }}d &bull; Casual: {{ $employee->casual_leave_quota }}d
            </p>
        </div>
    </div>

    <!-- Leave Requests History Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="p-6 border-b border-slate-200">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">My Leave Request History</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Leave Type</th>
                        <th class="px-6 py-4 text-left align-middle">Duration Dates</th>
                        <th class="px-6 py-4 text-center align-middle">Total Days</th>
                        <th class="px-6 py-4 text-left align-middle">Reason</th>
                        <th class="px-6 py-4 text-left align-middle">Admin Remarks</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($leaveRequests as $req)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4 font-bold text-slate-900 align-middle">{{ $req->leaveType->name }}</td>
                            <td class="px-6 py-4 font-mono text-slate-800 align-middle">
                                {{ $req->start_date->format('M d, Y') }} &rarr; {{ $req->end_date->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 font-bold text-slate-900 text-center align-middle">{{ $req->days }} {{ Str::plural('day', $req->days) }}</td>
                            <td class="px-6 py-4 text-slate-600 max-w-xs truncate align-middle" title="{{ $req->reason }}">{{ $req->reason }}</td>
                            <td class="px-6 py-4 text-slate-500 italic align-middle">{{ $req->admin_notes ?? '—' }}</td>
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $req->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($req->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ ucfirst($req->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">No leave requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($leaveRequests->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $leaveRequests->links() }}
            </div>
        @endif
    </div>

    <!-- APPLY LEAVE MODAL -->
    <div id="applyLeaveModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900">Request Leave Time-Off</h3>
                <button type="button" onclick="document.getElementById('applyLeaveModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
            </div>
            <p class="text-xs text-slate-500 mb-6">Submit a formal leave application for manager approval. Available quota: <strong>{{ $employee->remaining_leave_days }} days</strong>.</p>

            <form action="{{ route('employee.leave.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Leave Type *</label>
                    <select name="leave_type_id" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                        @foreach($leaveTypes as $lt)
                            <option value="{{ $lt->id }}">{{ $lt->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Start Date *</label>
                        <input type="date" name="start_date" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">End Date *</label>
                        <input type="date" name="end_date" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Reason *</label>
                    <textarea name="reason" rows="3" required placeholder="Describe reason for leave request..." class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs"></textarea>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3">
                    <button type="button" onclick="document.getElementById('applyLeaveModal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-all">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#E4262A] hover:bg-[#c91f23] text-white rounded-xl text-xs font-bold shadow-md shadow-[#E4262A]/20 transition-all">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
