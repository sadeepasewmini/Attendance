<x-app-layout>
    <x-slot name="header">Advance Late Arrival Requests</x-slot>

    <x-page-banner
        title="Advance Late Arrival Requests"
        subtitle="Review employee advance notifications for expected late arrivals. Approval records permission only and does not modify actual check-in times or late minutes."
        icon="clock"
        badge="Advance Notice • 09:00 AM Schedule Preserved"
    />

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
        <div class="bg-white rounded-2xl p-4 border {{ $stats['pending_count'] > 0 ? 'border-amber-300 ring-2 ring-amber-100' : 'border-slate-200' }} shadow-2xs">
            <span class="text-[11px] font-black uppercase tracking-wider text-amber-700">Pending Review</span>
            <p class="text-2xl font-black font-mono text-amber-600 mt-1 tabular-nums">{{ $stats['pending_count'] }}</p>
            <span class="text-[11px] text-slate-500">Awaiting admin action</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs">
            <span class="text-[11px] font-black uppercase tracking-wider text-emerald-700">Approved</span>
            <p class="text-2xl font-black font-mono text-emerald-600 mt-1 tabular-nums">{{ $stats['approved_count'] }}</p>
            <span class="text-[11px] text-slate-500">Advance permission granted</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs">
            <span class="text-[11px] font-black uppercase tracking-wider text-rose-700">Rejected</span>
            <p class="text-2xl font-black font-mono text-rose-600 mt-1 tabular-nums">{{ $stats['rejected_count'] }}</p>
            <span class="text-[11px] text-slate-500">Declined requests</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs">
            <span class="text-[11px] font-black uppercase tracking-wider text-slate-500">Total Requests</span>
            <p class="text-2xl font-black font-mono text-slate-800 mt-1 tabular-nums">{{ $stats['total_count'] }}</p>
            <span class="text-[11px] text-slate-500">All recorded notices</span>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 shadow-2xs">
        <form method="GET" action="{{ route('admin.late-arrival-requests.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Employee</label>
                <select name="employee_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                    <option value="">All Employees</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>{{ $emp->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Attendance Date</label>
                <input type="date" name="attendance_date" value="{{ request('attendance_date') }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Reason Category</label>
                <select name="reason_category" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                    <option value="">All Categories</option>
                    @foreach(\App\Models\LateArrivalRequest::REASON_CATEGORIES as $cat)
                        <option value="{{ $cat }}" {{ request('reason_category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#C71D21] text-white text-xs font-bold cursor-pointer">Filter</button>
                <a href="{{ route('admin.late-arrival-requests.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Reset</a>
            </div>
        </form>
    </div>

    <!-- Requests Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-black uppercase tracking-wider text-slate-500">
                        <th class="px-4 py-3">Employee</th>
                        <th class="px-4 py-3">Attendance Date</th>
                        <th class="px-4 py-3">Expected Arrival</th>
                        <th class="px-4 py-3">Reason &amp; Explanation</th>
                        <th class="px-4 py-3">Submitted</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($requests as $lar)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900">{{ $lar->employee->full_name ?? 'Unknown' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $lar->employee->employee_id ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-mono font-bold text-slate-900">{{ $lar->attendance_date->format('M d, Y') }}</div>
                                <div class="text-[11px] text-slate-500">{{ $lar->attendance_date->format('l') }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-mono font-black text-amber-700">
                                {{ $lar->formatted_expected_arrival_time }}
                            </td>
                            <td class="px-4 py-3.5 max-w-xs">
                                <div class="font-bold text-slate-800">{{ $lar->reason_category }}</div>
                                @if(filled($lar->reason_explanation))
                                    <p class="text-slate-600 mt-0.5 line-clamp-2">{{ $lar->reason_explanation }}</p>
                                @endif
                                @if($lar->attachment_path)
                                    <a href="{{ route('admin.late-arrival-requests.attachment', $lar) }}" class="inline-flex items-center gap-1 mt-1 text-[11px] font-bold text-[#E4262A] hover:underline">
                                        <x-icon name="paperclip" class="w-3 h-3" />
                                        <span>Attachment</span>
                                    </a>
                                @endif
                                @if(filled($lar->admin_notes))
                                    <p class="text-[11px] text-slate-500 italic mt-1">Admin Note: {{ $lar->admin_notes }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-mono text-[11px] text-slate-500">
                                {{ $lar->created_at->format('M d, Y h:i A') }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $lar->status_badge['class'] }}">
                                    {{ $lar->status_badge['label'] }}
                                </span>
                                @if($lar->actionedByUser)
                                    <div class="text-[10px] text-slate-500 mt-1">
                                        by {{ $lar->actionedByUser->name }}
                                        @if($lar->actioned_at)
                                            &bull; {{ $lar->actioned_at->format('M d, h:i A') }}
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                @if($lar->status === 'pending')
                                    <div class="inline-flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('admin.late-arrival-requests.updateStatus', $lar) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.late-arrival-requests.updateStatus', $lar) }}" class="inline-flex items-center gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="rejected">
                                            <input type="text" name="admin_notes" placeholder="Rejection reason" class="w-32 rounded-lg border border-slate-200 px-2 py-1 text-[11px]">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold cursor-pointer">Reject</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-slate-400 text-[11px]">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                                No Advance Late Arrival Requests found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($requests->hasPages())
            <div class="px-5 py-3 border-t border-slate-200">
                {{ $requests->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
