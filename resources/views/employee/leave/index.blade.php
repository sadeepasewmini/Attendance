<x-app-layout>
    <x-slot name="header">My Leave Management</x-slot>

    <!-- Top Action Header -->
    <x-page-banner
        title="Leave Balance & Requests"
        subtitle="Track your available leave balance, submitted requests, and review statuses"
        icon="calendar"
        badge="Leave Balance"
    >
        <x-slot:actions>
            <button onclick="document.getElementById('applyLeaveModal').classList.remove('hidden')" 
                    type="button" 
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer min-h-[42px]">
                <x-icon name="plus" class="w-3.5 h-3.5 text-[#E4262A]" stroke-width="2.5" />
                <span>Submit Leave Request</span>
            </button>
        </x-slot:actions>
    </x-page-banner>

    <!-- LEAVE BALANCE CARDS (4 Responsive Metric Pillars) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 w-full max-w-full mb-6 sm:mb-8">
        
        <!-- 1. Total Allotted -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow min-w-0">
            <div class="flex items-center justify-between text-[#55626B] gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-[#55626B] whitespace-nowrap">Total Allotted</span>
                <span class="w-7 h-7 rounded-xl bg-[#FBF8F5] border border-[#EADFD8] text-[#1F2A33] flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">
                    <x-icon name="calendar-days" class="w-4 h-4 text-[#C71D21]" />
                </span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-[#1F2A33] tabular-nums whitespace-nowrap">
                    {{ $employee->total_leave_quota }} <span class="text-xs sm:text-sm font-bold text-[#55626B]">Days</span>
                </p>
                <span class="block text-[10px] sm:text-[11px] text-[#55626B] font-semibold mt-0.5 truncate" title="Annual + Sick + Casual">Annual + Sick + Casual</span>
            </div>
        </div>

        <!-- 2. Days Taken -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow min-w-0">
            <div class="flex items-center justify-between text-[#7A4A00] gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-[#55626B] whitespace-nowrap">Days Taken</span>
                <span class="w-7 h-7 rounded-xl bg-[#FFF0D1] border border-[#FFE0A3] text-[#7A4A00] flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">
                    <x-icon name="clock" class="w-4 h-4 text-[#7A4A00]" />
                </span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-[#7A4A00] tabular-nums whitespace-nowrap">
                    {{ $employee->used_leave_days }} <span class="text-xs sm:text-sm font-bold text-[#7A4A00]">Days</span>
                </p>
                <span class="block text-[10px] sm:text-[11px] text-[#7A4A00] font-bold mt-0.5 truncate" title="Approved leaves this year">Approved this year</span>
            </div>
        </div>

        <!-- 3. Available Balance -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow min-w-0">
            <div class="flex items-center justify-between text-[#14683A] gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-[#55626B] whitespace-nowrap">Available Balance</span>
                <span class="w-7 h-7 rounded-xl bg-[#DDF3E6] border border-[#C3EAD2] text-[#14683A] flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">
                    <x-icon name="check-circle" class="w-4 h-4 text-[#14683A]" />
                </span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <p class="text-xl sm:text-2xl lg:text-3xl font-black font-mono text-[#14683A] tabular-nums whitespace-nowrap">
                    {{ $employee->remaining_leave_days }} <span class="text-xs sm:text-sm font-bold text-[#14683A]">Days</span>
                </p>
                <span class="block text-[10px] sm:text-[11px] text-[#14683A] font-bold mt-0.5 truncate" title="Remaining quota to use">Remaining quota</span>
            </div>
        </div>

        <!-- 4. Quotas Allocated (3-part Mini Grid) -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow min-w-0">
            <div class="flex items-center justify-between text-[#1F2A33] gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-tight sm:tracking-normal text-[#55626B] whitespace-nowrap">Quota Breakdown</span>
                <span class="w-7 h-7 rounded-xl bg-[#FBF8F5] border border-[#EADFD8] text-[#1F2A33] flex items-center justify-center text-xs sm:text-sm font-bold shrink-0">
                    <x-icon name="pie-chart" class="w-4 h-4 text-[#032E42]" />
                </span>
            </div>
            <div class="mt-2.5 sm:mt-3 min-w-0">
                <div class="grid grid-cols-3 gap-1 sm:gap-1.5 text-center font-mono">
                    <div class="py-1 sm:py-1.5 px-0.5 sm:px-1 rounded-lg bg-[#FBF8F5] border border-[#EADFD8] min-w-0 flex flex-col items-center justify-center">
                        <span class="block text-[9px] sm:text-[10px] uppercase font-black text-[#55626B] tracking-tight leading-none">Ann</span>
                        <span class="text-xs sm:text-[13px] xl:text-sm font-black text-[#1F2A33] block whitespace-nowrap tabular-nums tracking-tight mt-0.5 leading-tight">{{ $employee->annual_leave_quota }}<span class="text-[9px] sm:text-[10px] font-bold text-[#55626B]">d</span></span>
                    </div>
                    <div class="py-1 sm:py-1.5 px-0.5 sm:px-1 rounded-lg bg-[#FBF8F5] border border-[#EADFD8] min-w-0 flex flex-col items-center justify-center">
                        <span class="block text-[9px] sm:text-[10px] uppercase font-black text-[#55626B] tracking-tight leading-none">Sick</span>
                        <span class="text-xs sm:text-[13px] xl:text-sm font-black text-[#1F2A33] block whitespace-nowrap tabular-nums tracking-tight mt-0.5 leading-tight">{{ $employee->sick_leave_quota }}<span class="text-[9px] sm:text-[10px] font-bold text-[#55626B]">d</span></span>
                    </div>
                    <div class="py-1 sm:py-1.5 px-0.5 sm:px-1 rounded-lg bg-[#FBF8F5] border border-[#EADFD8] min-w-0 flex flex-col items-center justify-center">
                        <span class="block text-[9px] sm:text-[10px] uppercase font-black text-[#55626B] tracking-tight leading-none">Cas</span>
                        <span class="text-xs sm:text-[13px] xl:text-sm font-black text-[#1F2A33] block whitespace-nowrap tabular-nums tracking-tight mt-0.5 leading-tight">{{ $employee->casual_leave_quota }}<span class="text-[9px] sm:text-[10px] font-bold text-[#55626B]">d</span></span>
                    </div>
                </div>
                <span class="block text-[10px] sm:text-[11px] text-[#55626B] font-semibold mt-1 truncate">Annual &bull; Sick &bull; Casual</span>
            </div>
        </div>

    </div>

    <!-- LEAVE REQUESTS HISTORY PANEL (With Alpine.js Cards vs Table View Switcher) -->
    <div x-data="{ viewMode: 'cards' }" class="bg-white rounded-2xl border border-[#EADFD8] shadow-xs overflow-hidden mb-8 w-full max-w-full">
        
        <!-- Header with View Toggle -->
        <div class="p-4 sm:p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A] shrink-0"></span>
                    <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-900 font-display truncate">
                        My Leave Request History
                    </h3>
                </div>
                <p class="text-xs text-slate-500 mt-1 truncate">
                    Showing {{ $leaveRequests->total() }} recorded time-off application(s)
                </p>
            </div>

            <!-- View Switcher -->
            <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl self-start sm:self-auto shrink-0 border border-slate-200/70">
                <button @click="viewMode = 'cards'" 
                        type="button" 
                        :class="viewMode === 'cards' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-2.5 sm:px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                    <x-icon name="layout-grid" class="w-3.5 h-3.5 shrink-0" />
                    <span>Cards</span>
                </button>
                <button @click="viewMode = 'table'" 
                        type="button" 
                        :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                        class="px-2.5 sm:px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                    <x-icon name="table" class="w-3.5 h-3.5 shrink-0" />
                    <span>Table</span>
                </button>
            </div>
        </div>

        <!-- 1. MOBILE RESPONSIVE CARDS VIEW -->
        <div x-show="viewMode === 'cards'" class="p-3.5 sm:p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                @forelse($leaveRequests as $req)
                    <div class="bg-white p-4 sm:p-5 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-3 min-w-0">
                        
                        <!-- Card Top: Leave Type & Status Badge -->
                        <div class="flex items-start justify-between gap-2 min-w-0">
                            <div class="min-w-0">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-black bg-slate-100 text-slate-900 border border-slate-200/80">
                                    <span class="w-2 h-2 rounded-full" style="background-color: {{ $req->leaveType->color ?? '#3B82F6' }}"></span>
                                    <span class="truncate">{{ $req->leaveType->name }}</span>
                                </span>
                            </div>

                            <!-- Status Pill -->
                            @if($req->status === 'approved')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Approved</span>
                                </span>
                            @elseif($req->status === 'rejected')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200 shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    <span>Rejected</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200 shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                    <span>Pending</span>
                                </span>
                            @endif
                        </div>

                        <!-- Date Window & Duration -->
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2 min-w-0 text-slate-800 font-mono font-semibold">
                                <x-icon name="calendar" class="w-4 h-4 text-slate-400 shrink-0" />
                                <span class="truncate">{{ $req->start_date->format('M d, Y') }} &rarr; {{ $req->end_date->format('M d, Y') }}</span>
                            </div>
                            <div class="flex items-center gap-1 text-slate-700 font-bold self-start sm:self-auto shrink-0">
                                <x-icon name="clock" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                <span>{{ $req->days }} {{ Str::plural('working day', $req->days) }}</span>
                            </div>
                        </div>

                        <!-- Reason -->
                        <div class="text-xs min-w-0">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Reason for Request</span>
                            <p class="text-slate-700 leading-relaxed break-words bg-slate-50/50 p-2.5 rounded-lg border border-slate-100 text-xs">
                                {{ $req->reason }}
                            </p>
                        </div>

                        <!-- Admin Remarks (if present) -->
                        @if($req->admin_notes)
                            <div class="p-2.5 rounded-lg bg-amber-50/70 border border-amber-200/80 text-xs min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 block mb-0.5">Admin Remarks</span>
                                <p class="text-amber-900 italic break-words">{{ $req->admin_notes }}</p>
                            </div>
                        @endif

                        <!-- Footer Info -->
                        <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                            <span>Requested: {{ $req->created_at->format('M d, Y') }}</span>
                            @if($req->status === 'pending')
                                <form action="{{ route('employee.leave.destroy', $req) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" 
                                            data-confirm-modal
                                            data-variant="danger"
                                            data-icon="trash-2"
                                            data-title="Cancel leave request?"
                                            data-message="Are you sure you want to cancel this pending leave request for {{ $req->days }} day(s) ({{ $req->start_date->format('M d') }} - {{ $req->end_date->format('M d, Y') }})?"
                                            data-confirm-text="Cancel Request"
                                            data-cancel-text="Keep Request"
                                            class="text-rose-600 hover:text-rose-800 font-bold hover:underline cursor-pointer">
                                        Cancel Request
                                    </button>
                                </form>
                            @elseif($req->actioned_at)
                                <span class="font-medium">Reviewed: {{ $req->actioned_at->format('M d, Y') }}</span>
                            @endif
                        </div>

                    </div>
                @empty
                    <div class="col-span-full py-12 text-center">
                        <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center text-2xl mb-3 shadow-inner">
                            🏖️
                        </div>
                        <h4 class="text-sm font-bold text-slate-800">No Leave Requests Found</h4>
                        <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">You have not submitted any leave applications yet. Use the button above to request time-off.</p>
                        <button onclick="document.getElementById('applyLeaveModal').classList.remove('hidden')" 
                                type="button" 
                                class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#E4262A] hover:bg-[#c91f23] text-white text-xs font-black shadow-md shadow-[#E4262A]/20 transition-all cursor-pointer">
                            <x-icon name="plus" class="w-3.5 h-3.5 text-white" />
                            <span>Apply for Leave</span>
                        </button>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- 2. TABLE VIEW (Contained Horizontal Scroll with Swipe Hint) -->
        <div x-show="viewMode === 'table'" class="w-full">
            
            <!-- Mobile Swipe Hint -->
            <div class="sm:hidden px-4 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-400 font-medium">
                <span>&larr; Swipe table horizontally &rarr;</span>
                <span class="font-mono text-[10px]">6 Columns</span>
            </div>

            <div class="overflow-x-auto overscroll-x-contain pb-2 scrollbar-thin">
                <table class="w-full text-left text-xs min-w-[680px]">
                    <thead class="bg-slate-50/80 dark:bg-[#10232C] text-slate-500 dark:text-[#9DB1BB] font-bold uppercase tracking-wider border-b border-slate-200 dark:border-[#24404D]">
                        <tr>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-left align-middle whitespace-nowrap">Leave Type</th>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-left align-middle whitespace-nowrap">Duration Dates</th>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-center align-middle whitespace-nowrap">Total Days</th>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-left align-middle">Reason</th>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-left align-middle">Admin Remarks</th>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-center align-middle whitespace-nowrap">Status</th>
                            <th class="px-4 sm:px-6 py-3.5 sm:py-4 text-right align-middle whitespace-nowrap">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($leaveRequests as $req)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 font-bold text-slate-900 align-middle whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full" style="background-color: {{ $req->leaveType->color ?? '#3B82F6' }}"></span>
                                        <span>{{ $req->leaveType->name }}</span>
                                    </span>
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 font-mono text-slate-800 align-middle whitespace-nowrap">
                                    {{ $req->start_date->format('M d, Y') }} &rarr; {{ $req->end_date->format('M d, Y') }}
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 font-bold text-slate-900 text-center align-middle whitespace-nowrap font-mono">
                                    {{ $req->days }} {{ Str::plural('day', $req->days) }}
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 text-slate-600 max-w-xs break-words sm:truncate align-middle" title="{{ $req->reason }}">
                                    {{ $req->reason }}
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 text-slate-500 italic max-w-xs break-words sm:truncate align-middle">
                                    {{ $req->admin_notes ?? '—' }}
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 text-center align-middle whitespace-nowrap">
                                    @if($req->status === 'approved')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Approved</span>
                                        </span>
                                    @elseif($req->status === 'rejected')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            <span>Rejected</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            <span>Pending</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 sm:py-4 text-right align-middle whitespace-nowrap">
                                    @if($req->status === 'pending')
                                        <form action="{{ route('employee.leave.destroy', $req) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="danger"
                                                    data-icon="trash-2"
                                                    data-title="Cancel leave request?"
                                                    data-message="Are you sure you want to cancel this pending leave request for {{ $req->days }} day(s) ({{ $req->start_date->format('M d') }} - {{ $req->end_date->format('M d, Y') }})?"
                                                    data-confirm-text="Cancel Request"
                                                    data-cancel-text="Keep Request"
                                                    class="text-rose-600 hover:text-rose-800 font-bold hover:underline cursor-pointer">
                                                Cancel
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                                    <p class="font-bold text-slate-700">No leave requests yet</p>
                                    <p class="text-xs text-slate-500 mt-1">Submit a leave request using the button above to request time-off.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($leaveRequests->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $leaveRequests->links() }}
            </div>
        @endif
    </div>

    <!-- APPLY LEAVE MODAL (Touch-friendly & Responsive Stack) -->
    <div id="applyLeaveModal" 
         class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-end md:items-center justify-center p-0 md:p-4 overflow-y-auto">
        <div class="bg-white rounded-t-2xl md:rounded-3xl p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))] sm:p-7 md:max-w-lg w-full shadow-2xl border border-slate-200/90 md:my-auto max-h-[90dvh] overflow-y-auto flex flex-col justify-between">
            
            <div>
                <!-- Modal Header -->
                <div class="flex items-center justify-between pb-3 sm:pb-4 border-b border-slate-100 mb-4">
                    <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A] shrink-0"></span>
                        <h3 class="text-base sm:text-lg font-black text-slate-900 font-display truncate">Request Leave Time-Off</h3>
                    </div>
                    <button type="button" 
                            onclick="document.getElementById('applyLeaveModal').classList.add('hidden')" 
                            class="p-2 -mr-1 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-xl transition-colors min-h-[36px] min-w-[36px] flex items-center justify-center cursor-pointer"
                            aria-label="Close dialog">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <!-- Quota Info Callout -->
                <div class="p-3 sm:p-3.5 bg-slate-50 rounded-xl sm:rounded-2xl border border-slate-200/80 mb-4 sm:mb-5 text-xs text-slate-600 flex items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-slate-800 block">Quota Status:</span>
                        <span class="text-slate-500 text-[11px]">Leave must be approved by management</span>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-mono font-bold text-xs shrink-0 whitespace-nowrap">
                        {{ $employee->remaining_leave_days }} Days Available
                    </span>
                </div>

                <!-- Global Leave Error Banner (if quota exceeded or weekends-only) -->
                @if($errors->has('leave'))
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 font-semibold flex items-start gap-2 mb-4">
                        <x-icon name="alert-circle" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" />
                        <span class="leading-relaxed">{{ $errors->first('leave') }}</span>
                    </div>
                @endif

                <form action="{{ route('employee.leave.store') }}" method="POST" class="space-y-4">
                    @csrf
                    
                    <!-- Field 1: Leave Type -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Leave Type <span class="text-[#E4262A]">*</span>
                        </label>
                        <select name="leave_type_id" 
                                required 
                                class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm sm:text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] transition-all cursor-pointer">
                            <option value="" disabled {{ old('leave_type_id') ? '' : 'selected' }}>Select a leave category...</option>
                            @foreach($leaveTypes as $lt)
                                <option value="{{ $lt->id }}" {{ old('leave_type_id') == $lt->id ? 'selected' : '' }}>
                                    {{ $lt->name }} ({{ $lt->days_allowed }}d standard allowance)
                                </option>
                            @endforeach
                        </select>
                        @error('leave_type_id')
                            <p class="mt-1.5 text-xs text-rose-600 font-semibold flex items-center gap-1">
                                <x-icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <!-- Field 2 & 3: Start Date & End Date (Stacked on Mobile, 2 Cols on Tablet/Desktop) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Start Date <span class="text-[#E4262A]">*</span>
                            </label>
                            <input type="date" 
                                   name="start_date" 
                                   value="{{ old('start_date', date('Y-m-d')) }}" 
                                   min="{{ date('Y-m-d') }}" 
                                   required 
                                   class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm sm:text-xs font-mono font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] transition-all cursor-pointer">
                            @error('start_date')
                                <p class="mt-1.5 text-xs text-rose-600 font-semibold flex items-center gap-1">
                                    <x-icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                End Date <span class="text-[#E4262A]">*</span>
                            </label>
                            <input type="date" 
                                   name="end_date" 
                                   value="{{ old('end_date', date('Y-m-d')) }}" 
                                   min="{{ date('Y-m-d') }}" 
                                   required 
                                   class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm sm:text-xs font-mono font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[44px] transition-all cursor-pointer">
                            @error('end_date')
                                <p class="mt-1.5 text-xs text-rose-600 font-semibold flex items-center gap-1">
                                    <x-icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <!-- Field 4: Reason -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Reason for Leave <span class="text-[#E4262A]">*</span>
                        </label>
                        <textarea name="reason" 
                                  rows="3" 
                                  required 
                                  placeholder="Describe the reason for your time-off application..." 
                                  class="w-full px-3.5 py-3 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm sm:text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] min-h-[96px] leading-relaxed transition-all">{{ old('reason') }}</textarea>
                        @error('reason')
                            <p class="mt-1.5 text-xs text-rose-600 font-semibold flex items-center gap-1">
                                <x-icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <!-- Modal Actions (Stacked on Mobile, Accessible Tap Targets) -->
                    <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2.5 sm:gap-3 border-t border-slate-100 shrink-0">
                        <button type="button" 
                                onclick="document.getElementById('applyLeaveModal').classList.add('hidden')" 
                                class="w-full sm:w-auto px-4 py-3 sm:py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 text-xs font-bold cursor-pointer transition-colors text-center min-h-[44px]">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="w-full sm:w-auto px-5 py-3 sm:py-2.5 rounded-xl bg-[#E4262A] hover:bg-[#c91f23] text-white text-xs font-black shadow-md shadow-[#E4262A]/20 cursor-pointer transition-all text-center min-h-[44px]">
                            Submit Request
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
