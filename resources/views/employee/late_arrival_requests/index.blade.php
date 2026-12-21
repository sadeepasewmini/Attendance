<x-app-layout>
    <x-slot name="header">My Late Arrival Requests</x-slot>

    <x-page-banner
        title="My Late Arrival Requests"
        subtitle="Notify Admin in advance before 09:00 AM if you expect to arrive late. Approval records permission only and does not waive actual late minutes."
        icon="clock"
        badge="Advance Notice • 09:00 AM Schedule"
    >
        <x-slot:actions>
            <button type="button"
                    onclick="document.getElementById('employeeLateArrivalModal').classList.remove('hidden')"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all border border-white/80 cursor-pointer min-h-[42px]">
                <x-icon name="plus" class="w-3.5 h-3.5 text-[#E4262A]" stroke-width="2.5" />
                <span>Request Late Arrival</span>
            </button>
        </x-slot:actions>
    </x-page-banner>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
        <div class="bg-white rounded-2xl p-4 border border-[#EADFD8] shadow-2xs">
            <span class="text-[11px] font-black uppercase tracking-wider text-amber-700">Pending</span>
            <p class="text-2xl font-black font-mono text-amber-600 mt-1 tabular-nums">{{ $stats['pending_count'] }}</p>
            <span class="text-[11px] text-[#55626B]">Awaiting admin review</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-[#EADFD8] shadow-2xs">
            <span class="text-[11px] font-black uppercase tracking-wider text-emerald-700">Approved</span>
            <p class="text-2xl font-black font-mono text-emerald-600 mt-1 tabular-nums">{{ $stats['approved_count'] }}</p>
            <span class="text-[11px] text-[#55626B]">Permission granted</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-[#EADFD8] shadow-2xs">
            <span class="text-[11px] font-black uppercase tracking-wider text-rose-700">Rejected</span>
            <p class="text-2xl font-black font-mono text-rose-600 mt-1 tabular-nums">{{ $stats['rejected_count'] }}</p>
            <span class="text-[11px] text-[#55626B]">Declined requests</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-[#EADFD8] shadow-2xs">
            <span class="text-[11px] font-black uppercase tracking-wider text-[#55626B]">Total</span>
            <p class="text-2xl font-black font-mono text-[#1F2A33] mt-1 tabular-nums">{{ $stats['total_count'] }}</p>
            <span class="text-[11px] text-[#55626B]">All submitted notices</span>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl border border-[#EADFD8] p-4 mb-6 shadow-2xs">
        <form method="GET" action="{{ route('employee.late-arrival-requests.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#55626B] mb-1">Attendance Date</label>
                <input type="date" name="attendance_date" value="{{ request('attendance_date') }}" class="w-full rounded-xl border border-[#EADFD8] px-3 py-2 text-xs font-semibold">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#55626B] mb-1">Status</label>
                <select name="status" class="w-full rounded-xl border border-[#EADFD8] px-3 py-2 text-xs font-semibold">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#55626B] mb-1">Reason Category</label>
                <select name="reason_category" class="w-full rounded-xl border border-[#EADFD8] px-3 py-2 text-xs font-semibold">
                    <option value="">All Categories</option>
                    @foreach(\App\Models\LateArrivalRequest::REASON_CATEGORIES as $cat)
                        <option value="{{ $cat }}" {{ request('reason_category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#C71D21] text-white text-xs font-bold cursor-pointer">Filter</button>
                <a href="{{ route('employee.late-arrival-requests.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Reset</a>
            </div>
        </form>
    </div>

    <!-- Request History Table -->
    <div class="bg-white rounded-2xl border border-[#EADFD8] shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#EADFD8] bg-[#FBF8F5] text-[11px] font-black uppercase tracking-wider text-[#55626B]">
                        <th class="px-4 py-3">Attendance Date</th>
                        <th class="px-4 py-3">Expected Arrival</th>
                        <th class="px-4 py-3">Reason &amp; Details</th>
                        <th class="px-4 py-3">Submitted</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($requests as $lar)
                        <tr class="hover:bg-[#FBF8F5]/70">
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-mono font-bold text-[#1F2A33]">{{ $lar->attendance_date->format('M d, Y') }}</div>
                                <div class="text-[11px] text-[#55626B]">{{ $lar->attendance_date->format('l') }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-mono font-black text-amber-700">
                                {{ $lar->formatted_expected_arrival_time }}
                            </td>
                            <td class="px-4 py-3.5 max-w-sm">
                                <div class="font-bold text-[#1F2A33]">{{ $lar->reason_category }}</div>
                                @if(filled($lar->reason_explanation))
                                    <p class="text-[#55626B] mt-0.5">{{ $lar->reason_explanation }}</p>
                                @endif
                                @if($lar->attachment_path)
                                    <a href="{{ route('employee.late-arrival-requests.attachment', $lar) }}" class="inline-flex items-center gap-1 mt-1 text-[11px] font-bold text-[#E4262A] hover:underline">
                                        <x-icon name="paperclip" class="w-3 h-3" />
                                        <span>View Attachment</span>
                                    </a>
                                @endif
                                @if(filled($lar->admin_notes))
                                    <p class="text-[11px] {{ $lar->status === 'rejected' ? 'text-rose-700 font-semibold' : 'text-[#55626B] italic' }} mt-1">Admin Note: {{ $lar->admin_notes }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-mono text-[11px] text-[#55626B]">
                                {{ $lar->created_at->format('M d, Y h:i A') }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $lar->status_badge['class'] }}">
                                    {{ $lar->status_badge['label'] }}
                                </span>
                                @if($lar->actioned_at)
                                    <div class="text-[10px] text-[#55626B] mt-1">
                                        {{ $lar->actioned_at->format('M d, h:i A') }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                @if($lar->status === 'pending')
                                    <form method="POST" action="{{ route('employee.late-arrival-requests.cancel', $lar) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-rose-50 text-rose-600 text-[11px] font-bold cursor-pointer">Cancel</button>
                                    </form>
                                @else
                                    <span class="text-slate-400 text-[11px]">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-[#55626B]">
                                No Advance Late Arrival Requests submitted yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($requests->hasPages())
            <div class="px-5 py-3 border-t border-[#EADFD8]">
                {{ $requests->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL: REQUEST ADVANCE LATE ARRIVAL -->
    <div id="employeeLateArrivalModal" class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl p-5 sm:p-6 max-w-lg w-full shadow-2xl border border-[#EADFD8]">
            <div class="flex items-center justify-between pb-3.5 border-b border-[#EADFD8]">
                <div>
                    <h3 class="text-base sm:text-lg font-black text-[#1F2A33]">Request Late Arrival</h3>
                    <p class="text-xs text-[#55626B] mt-0.5">Notify Admin before 09:00 AM. Actual check-in time still determines late minutes.</p>
                </div>
                <button type="button" onclick="document.getElementById('employeeLateArrivalModal').classList.add('hidden')" class="p-2 rounded-xl text-[#55626B] hover:text-[#1F2A33] cursor-pointer">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>
            <form action="{{ route('employee.late-arrival-requests.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5 mt-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#1F2A33] mb-1">Attendance Date *</label>
                        <input type="date" name="attendance_date" value="{{ old('attendance_date', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required class="w-full px-3 py-2 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#1F2A33] mb-1">Expected Arrival Time *</label>
                        <input type="time" name="expected_arrival_time" value="{{ old('expected_arrival_time', '09:30') }}" required class="w-full px-3 py-2 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-xs font-mono font-bold">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#1F2A33] mb-1">Reason Category *</label>
                    <select name="reason_category" required class="w-full px-3 py-2 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-xs font-semibold">
                        @foreach(\App\Models\LateArrivalRequest::REASON_CATEGORIES as $cat)
                            <option value="{{ $cat }}" {{ old('reason_category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#1F2A33] mb-1">Additional Explanation <span class="font-normal text-[#55626B]">(required if Other)</span></label>
                    <textarea name="reason_explanation" rows="2" placeholder="Provide details about your expected delay" class="w-full px-3 py-2 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-xs">{{ old('reason_explanation') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#1F2A33] mb-1">Supporting Attachment <span class="font-normal text-[#55626B]">(optional)</span></label>
                    <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="w-full px-3 py-2 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-xs">
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#EADFD8]">
                    <button type="button" onclick="document.getElementById('employeeLateArrivalModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-[#EADFD8] text-xs font-bold text-[#55626B] cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold cursor-pointer">Submit Late Request</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
