<x-app-layout>
    <x-slot name="header">Staff &bull; Leave Information</x-slot>

    <div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0" x-data="{
        viewMode: 'cards',
        init() {
            if (window.innerWidth >= 1024) {
                this.viewMode = 'table';
            }
        }
    }">
        <x-page-banner
            title="Employee Leave Requests (Read-Only)"
            subtitle="Monitor employee time-off requests, reasons, and approval statuses"
            icon="calendar"
            badge="Leave Records"
        >
            <x-slot:actions>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 text-white text-xs font-bold min-h-[42px] sm:min-h-0">
                    <span>Total Logged:</span>
                    <strong class="font-mono text-white">{{ $leaveRequests->total() }}</strong>
                </span>
            </x-slot:actions>
        </x-page-banner>

        <!-- Filters Bar -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#D5E0E3] shadow-xs">
            <form action="{{ route('staff.leave.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Employee</label>
                    <select name="employee_id" class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs text-[#12303A] outline-none focus:ring-2 focus:ring-[#0F766E] focus:bg-white min-h-[42px] sm:min-h-0">
                        <option value="">All Employees</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>
                                {{ $emp->full_name }} ({{ $emp->employee_id }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Status</label>
                    <select name="status" class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs text-[#12303A] outline-none focus:ring-2 focus:ring-[#0F766E] focus:bg-white min-h-[42px] sm:min-h-0">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Leave Type</label>
                    <select name="leave_type_id" class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs text-[#12303A] outline-none focus:ring-2 focus:ring-[#0F766E] focus:bg-white min-h-[42px] sm:min-h-0">
                        <option value="">All Types</option>
                        @foreach($leaveTypes as $lt)
                            <option value="{{ $lt->id }}" {{ request('leave_type_id') == $lt->id ? 'selected' : '' }}>{{ $lt->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2.5 sm:py-2 px-4 bg-[#0F766E] hover:bg-[#0B5C55] text-white rounded-xl text-xs font-bold shadow-xs transition-all cursor-pointer min-h-[42px] sm:min-h-0 text-center">
                        Filter Records
                    </button>
                    @if(request()->hasAny(['status', 'leave_type_id', 'employee_id']))
                        <a href="{{ route('staff.leave.index') }}" class="py-2.5 sm:py-2 px-3.5 bg-[#F1F5F6] hover:bg-[#D9EFEC] text-[#50626B] rounded-xl text-xs font-semibold transition-all min-h-[42px] sm:min-h-0 flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Leave Requests List & View Toggle -->
        <div class="bg-white rounded-2xl border border-[#D5E0E3] shadow-xs overflow-hidden w-full max-w-full">
            <div class="p-4 sm:p-5 border-b border-[#D5E0E3] flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-bold text-[#12303A] tracking-tight flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#0F766E] shrink-0"></span>
                        <span>Leave Applications (Read-Only)</span>
                    </h3>
                    <p class="text-xs text-[#50626B] mt-0.5 truncate">Showing {{ $leaveRequests->firstItem() ?? 0 }} - {{ $leaveRequests->lastItem() ?? 0 }} of {{ $leaveRequests->total() }} leave requests</p>
                </div>

                <!-- View Switcher -->
                <div class="flex items-center gap-1 bg-[#F1F5F6] p-1 rounded-xl shrink-0 self-start sm:self-auto border border-[#D5E0E3]">
                    <button type="button" 
                            @click="viewMode = 'cards'"
                            :class="viewMode === 'cards' ? 'bg-white text-[#12303A] shadow-2xs font-bold' : 'text-[#50626B] hover:text-[#12303A] font-semibold'"
                            class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                        <x-icon name="layout-grid" class="w-3.5 h-3.5 shrink-0" />
                        <span>Cards</span>
                    </button>
                    <button type="button" 
                            @click="viewMode = 'table'"
                            :class="viewMode === 'table' ? 'bg-white text-[#12303A] shadow-2xs font-bold' : 'text-[#50626B] hover:text-[#12303A] font-semibold'"
                            class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                        <x-icon name="table" class="w-3.5 h-3.5 shrink-0" />
                        <span>Table</span>
                    </button>
                </div>
            </div>

            <!-- 1. MOBILE RESPONSIVE CARDS VIEW -->
            <div x-show="viewMode === 'cards'" class="p-3.5 sm:p-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                    @forelse($leaveRequests as $req)
                        <div class="bg-white p-4 sm:p-5 rounded-xl border border-[#D5E0E3] shadow-2xs hover:border-[#0F766E]/50 transition-all flex flex-col justify-between gap-3.5 min-w-0">
                            <!-- Card Header: Employee & Status -->
                            <div class="flex items-start justify-between gap-2 min-w-0">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $req->employee->avatar_url }}" alt="" class="w-10 h-10 rounded-full object-cover ring-1 ring-[#D5E0E3] shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#12303A] text-xs truncate">{{ $req->employee->full_name }}</p>
                                        <p class="text-[11px] text-[#50626B] font-mono">{{ $req->employee->employee_id }}</p>
                                    </div>
                                </div>
                                <x-status-chip :status="$req->status" />
                            </div>

                            <!-- Middle Details: Leave Type, Duration, Dates -->
                            <div class="p-3 bg-[#F1F5F6]/60 rounded-xl border border-[#D5E0E3] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <span class="text-[10px] uppercase font-bold text-[#50626B] block mb-0.5">Leave Type</span>
                                    <span class="inline-flex items-center gap-1.5 font-bold text-[#12303A]">
                                        <span class="w-2 h-2 rounded-full" style="background-color: {{ $req->leaveType->color ?? '#3B82F6' }}"></span>
                                        <span>{{ $req->leaveType->name }}</span>
                                    </span>
                                </div>

                                <div class="text-left sm:text-right min-w-0">
                                    <span class="text-[10px] uppercase font-bold text-[#50626B] block mb-0.5">Duration</span>
                                    <span class="font-bold text-[#12303A] font-mono">{{ $req->start_date->format('M d') }} &rarr; {{ $req->end_date->format('M d, Y') }}</span>
                                    <span class="text-[11px] text-[#50626B] font-semibold block font-mono">({{ $req->days }} {{ Str::plural('day', $req->days) }})</span>
                                </div>
                            </div>

                            <!-- Reason Box -->
                            <div class="text-xs min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#50626B] block mb-1">Reason</span>
                                <p class="text-[#12303A] bg-[#F1F5F6]/40 p-2.5 rounded-lg border border-[#D5E0E3] leading-relaxed text-xs break-words">
                                    {{ $req->reason }}
                                </p>
                            </div>

                            <!-- Footer Info -->
                            @if($req->actioned_at || $req->admin_notes)
                                <div class="pt-2 border-t border-[#D5E0E3] text-[11px] text-[#50626B] space-y-1">
                                    @if($req->actioned_at)
                                        <div class="flex items-center justify-between">
                                            <span>Actioned by: <strong class="text-[#12303A]">{{ $req->actionedByUser?->name ?? 'Admin' }}</strong></span>
                                            <span class="font-mono">{{ $req->actioned_at->format('M d, Y') }}</span>
                                        </div>
                                    @endif
                                    @if($req->admin_notes)
                                        <p class="text-[#50626B] italic break-words">"{{ $req->admin_notes }}"</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-[#50626B] text-xs">
                            <x-icon name="calendar-x" class="w-10 h-10 mx-auto text-[#50626B]/50 mb-2" />
                            <p class="font-bold text-[#12303A] text-sm">No leave requests found.</p>
                            <p class="mt-1">Try clearing or adjusting your status and type filters.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 2. CONTAINED HORIZONTAL TABLE VIEW (12px muted headers, 13px row padding, hairline dividers, no zebra) -->
            <div x-show="viewMode === 'table'" class="w-full">
                <!-- Mobile Swipe Hint -->
                <div class="sm:hidden px-4 py-2 bg-[#F1F5F6] border-b border-[#D5E0E3] flex items-center justify-between text-[11px] text-[#50626B] font-medium">
                    <span>&larr; Swipe table horizontally &rarr;</span>
                    <span class="font-mono text-[10px]">6 Columns</span>
                </div>

                <div class="overflow-x-auto overscroll-x-contain pb-2">
                    <table class="w-full text-left text-xs min-w-[750px] whitespace-nowrap">
                        <thead class="bg-[#F1F5F6]/80 text-[#50626B] border-b border-[#D5E0E3]">
                            <tr>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Employee</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Leave Type</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Dates</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle">Duration</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Reason</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#D5E0E3] bg-white">
                            @forelse($leaveRequests as $req)
                                <tr class="hover:bg-[#F1F5F6]/60 transition-colors">
                                    <td class="py-3.5 px-4 sm:px-6 align-middle">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $req->employee->avatar_url }}" alt="" class="w-8 h-8 rounded-full object-cover ring-1 ring-[#D5E0E3] shrink-0">
                                            <div class="min-w-0">
                                                <p class="font-bold text-[#12303A] truncate">{{ $req->employee->full_name }}</p>
                                                <p class="text-[11px] text-[#50626B] font-mono">{{ $req->employee->employee_id }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 font-semibold text-[#12303A] align-middle">
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full" style="background-color: {{ $req->leaveType->color ?? '#3B82F6' }}"></span>
                                            <span>{{ $req->leaveType->name }}</span>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 font-mono text-[#12303A] align-middle">
                                        {{ $req->start_date->format('M d') }} &rarr; {{ $req->end_date->format('M d, Y') }}
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 font-bold text-[#12303A] text-center align-middle">{{ $req->days }} days</td>
                                    <td class="py-3.5 px-4 sm:px-6 text-[#50626B] max-w-xs truncate align-middle" title="{{ $req->reason }}">{{ $req->reason }}</td>
                                    <td class="py-3.5 px-4 sm:px-6 text-center align-middle">
                                        <x-status-chip :status="$req->status" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12 text-center text-[#50626B]">No leave requests found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($leaveRequests->hasPages())
                <div class="p-4 border-t border-[#D5E0E3] bg-[#F1F5F6]/40">
                    {{ $leaveRequests->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
