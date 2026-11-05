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
        <div class="bg-white p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-sm">
            <form action="{{ route('staff.leave.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase text-slate-500 mb-1.5 tracking-wider">Employee</label>
                    <select name="employee_id" class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                        <option value="">All Employees</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>
                                {{ $emp->full_name }} ({{ $emp->employee_id }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase text-slate-500 mb-1.5 tracking-wider">Status</label>
                    <select name="status" class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase text-slate-500 mb-1.5 tracking-wider">Leave Type</label>
                    <select name="leave_type_id" class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                        <option value="">All Types</option>
                        @foreach($leaveTypes as $lt)
                            <option value="{{ $lt->id }}" {{ request('leave_type_id') == $lt->id ? 'selected' : '' }}>{{ $lt->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2.5 sm:py-2 px-4 bg-[#E4262A] hover:bg-[#c91f23] text-white rounded-xl text-xs font-black shadow-sm shadow-[#E4262A]/20 transition-all cursor-pointer min-h-[42px] sm:min-h-0 text-center">
                        Filter
                    </button>
                    @if(request()->hasAny(['status', 'leave_type_id', 'employee_id']))
                        <a href="{{ route('staff.leave.index') }}" class="py-2.5 sm:py-2 px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition-all min-h-[42px] sm:min-h-0 flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Leave Requests Container & View Toggle -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-sm overflow-hidden w-full max-w-full">
            <div class="p-4 sm:p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A] shrink-0"></span>
                        <span>Leave Records Timeline</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">Showing {{ $leaveRequests->firstItem() ?? 0 }} - {{ $leaveRequests->lastItem() ?? 0 }} of {{ $leaveRequests->total() }} records</p>
                </div>

                <!-- View Switcher -->
                <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl shrink-0 self-start sm:self-auto border border-slate-200/70">
                    <button type="button" 
                            @click="viewMode = 'cards'"
                            :class="viewMode === 'cards' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
                            class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 min-h-[32px] cursor-pointer">
                        <x-icon name="layout-grid" class="w-3.5 h-3.5 shrink-0" />
                        <span>Cards</span>
                    </button>
                    <button type="button" 
                            @click="viewMode = 'table'"
                            :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-2xs font-extrabold' : 'text-slate-500 hover:text-slate-800 font-semibold'"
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
                        <div class="bg-white p-4 sm:p-5 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-3 min-w-0">
                            <!-- Card Header: Employee & Status -->
                            <div class="flex items-start justify-between gap-2 min-w-0">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $req->employee->avatar_url }}" alt="" class="w-10 h-10 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-black text-slate-900 text-sm tracking-tight truncate">{{ $req->employee->full_name }}</p>
                                        <div class="flex items-center gap-1.5 text-xs text-slate-400 mt-0.5 font-mono">
                                            <span>{{ $req->employee->employee_id }}</span>
                                            <span>&bull;</span>
                                            <span class="text-slate-600 font-sans truncate">{{ $req->employee->job_position }}</span>
                                        </div>
                                    </div>
                                </div>

                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-extrabold border shrink-0 {{ $req->status === 'approved' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : ($req->status === 'rejected' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-amber-50 text-amber-800 border-amber-200') }}">
                                    {{ ucfirst($req->status) }}
                                </span>
                            </div>

                            <!-- Middle Details: Leave Type, Duration, Dates -->
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Leave Type</span>
                                    <span class="inline-flex items-center gap-1.5 font-extrabold text-slate-800">
                                        <span class="w-2 h-2 rounded-full" style="background-color: {{ $req->leaveType->color ?? '#3B82F6' }}"></span>
                                        <span>{{ $req->leaveType->name }}</span>
                                    </span>
                                </div>

                                <div class="text-left sm:text-right min-w-0">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Duration</span>
                                    <span class="font-bold text-slate-900 font-mono">{{ $req->start_date->format('M d') }} &rarr; {{ $req->end_date->format('M d, Y') }}</span>
                                    <span class="text-[11px] text-slate-500 font-semibold block font-mono">({{ $req->days }} {{ Str::plural('day', $req->days) }})</span>
                                </div>
                            </div>

                            <!-- Reason Box -->
                            <div class="text-xs min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Reason</span>
                                <p class="text-slate-700 bg-slate-50/60 p-2.5 rounded-lg border border-slate-100 leading-relaxed text-xs break-words">
                                    {{ $req->reason }}
                                </p>
                            </div>

                            <!-- Footer Info -->
                            @if($req->actioned_at || $req->admin_notes)
                                <div class="pt-2 border-t border-slate-100 text-[11px] text-slate-400 space-y-1">
                                    @if($req->actioned_at)
                                        <div class="flex items-center justify-between">
                                            <span>Actioned by: <strong class="text-slate-700">{{ $req->actionedByUser?->name ?? 'Admin' }}</strong></span>
                                            <span class="font-mono">{{ $req->actioned_at->format('M d, Y') }}</span>
                                        </div>
                                    @endif
                                    @if($req->admin_notes)
                                        <p class="text-slate-600 italic break-words">"{{ $req->admin_notes }}"</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-slate-400 text-xs">
                            <x-icon name="calendar-x" class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                            <p class="font-bold text-slate-700 text-sm">No leave requests found.</p>
                            <p class="mt-1">Try clearing or adjusting your status and type filters.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 2. CONTAINED HORIZONTAL TABLE VIEW -->
            <div x-show="viewMode === 'table'" class="w-full">
                <!-- Mobile Swipe Hint -->
                <div class="sm:hidden px-4 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-400 font-medium">
                    <span>&larr; Swipe table horizontally &rarr;</span>
                    <span class="font-mono text-[10px]">6 Columns</span>
                </div>

                <div class="overflow-x-auto overscroll-x-contain pb-2 scrollbar-thin">
                    <table class="w-full text-left text-xs min-w-[750px]">
                        <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-4 text-left align-middle whitespace-nowrap">Employee</th>
                                <th class="px-6 py-4 text-left align-middle whitespace-nowrap">Leave Type</th>
                                <th class="px-6 py-4 text-left align-middle whitespace-nowrap">Dates</th>
                                <th class="px-6 py-4 text-center align-middle whitespace-nowrap">Duration</th>
                                <th class="px-6 py-4 text-left align-middle">Reason</th>
                                <th class="px-6 py-4 text-center align-middle whitespace-nowrap">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($leaveRequests as $req)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="px-6 py-4 align-middle whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $req->employee->avatar_url }}" alt="" class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                                            <div class="min-w-0">
                                                <p class="font-bold text-slate-900 truncate">{{ $req->employee->full_name }}</p>
                                                <p class="text-[11px] text-slate-400 font-mono">{{ $req->employee->employee_id }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-slate-800 align-middle whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full" style="background-color: {{ $req->leaveType->color ?? '#3B82F6' }}"></span>
                                            <span>{{ $req->leaveType->name }}</span>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 font-mono text-slate-700 align-middle whitespace-nowrap">
                                        {{ $req->start_date->format('M d') }} &rarr; {{ $req->end_date->format('M d, Y') }}
                                    </td>
                                    <td class="px-6 py-4 font-bold text-slate-800 text-center align-middle whitespace-nowrap">{{ $req->days }} days</td>
                                    <td class="px-6 py-4 text-slate-600 max-w-xs truncate align-middle" title="{{ $req->reason }}">{{ $req->reason }}</td>
                                    <td class="px-6 py-4 text-center align-middle whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $req->status === 'approved' ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : ($req->status === 'rejected' ? 'bg-rose-100 text-rose-800 border-rose-200' : 'bg-amber-100 text-amber-800 border-amber-200') }}">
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
            </div>

            @if($leaveRequests->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $leaveRequests->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
