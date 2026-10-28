<x-app-layout>
    <x-slot name="header">Staff &bull; Leave Information</x-slot>

    <x-page-banner
        title="Employee Leave Requests (Read-Only)"
        subtitle="Monitor employee time-off requests, reasons, and approval statuses"
        icon="calendar"
        badge="Leave Records"
    >
        <x-slot:actions>
            <span class="px-3.5 py-2 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 text-white text-xs font-bold">
                Total Logged: <strong class="font-mono text-white">{{ $leaveRequests->total() }}</strong>
            </span>
        </x-slot:actions>
    </x-page-banner>

    <!-- Filters Bar -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200 mb-6 shadow-sm">
        <form action="{{ route('staff.leave.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Status</label>
                <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Leave Type</label>
                <select name="leave_type_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                    <option value="">All Types</option>
                    @foreach($leaveTypes as $lt)
                        <option value="{{ $lt->id }}" {{ request('leave_type_id') == $lt->id ? 'selected' : '' }}>{{ $lt->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-[#E4262A] hover:bg-[#c91f23] text-white rounded-xl text-xs font-bold shadow-sm shadow-[#E4262A]/20 transition-all">Filter</button>
                @if(request()->hasAny(['status', 'leave_type_id']))
                    <a href="{{ route('staff.leave.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition-all">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Leave Requests Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Employee</th>
                        <th class="px-6 py-4 text-left align-middle">Leave Type</th>
                        <th class="px-6 py-4 text-left align-middle">Dates</th>
                        <th class="px-6 py-4 text-center align-middle">Duration</th>
                        <th class="px-6 py-4 text-left align-middle">Reason</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($leaveRequests as $req)
                        <tr class="hover:bg-slate-50/60">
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
                            <td class="px-6 py-4 font-bold text-slate-800 text-center align-middle">{{ $req->days }} days</td>
                            <td class="px-6 py-4 text-slate-600 max-w-xs truncate align-middle" title="{{ $req->reason }}">{{ $req->reason }}</td>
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
</x-app-layout>
