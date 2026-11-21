<x-app-layout>
    <x-slot name="header">Staff &bull; Overtime Inspection</x-slot>

    <div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0" x-data="{
        viewMode: 'cards',
        init() {
            if (window.innerWidth >= 1024) {
                this.viewMode = 'table';
            }
        }
    }">
        <x-page-banner
            title="Overtime Records (Read-Only)"
            subtitle="View logged overtime hours and verification status across shifts"
            badge="Overtime Records"
        >
            <x-slot:actions>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 text-white text-xs font-bold min-h-[42px] sm:min-h-0">
                    <span>Total Approved:</span>
                    <strong class="font-mono text-white">{{ number_format($stats['total'], 1) }} hrs</strong>
                </span>
            </x-slot:actions>
        </x-page-banner>

        <!-- 4 SUMMARY METRIC CARDS -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3.5 lg:gap-4 w-full max-w-full">
            <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-[#D5E0E3] shadow-xs hover:border-[#0F766E]/50 transition-all min-w-0">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#0F766E] block truncate">Today's OT</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-[#12303A] mt-1 tabular-nums whitespace-nowrap">{{ number_format($stats['today'], 1) }} <span class="text-xs sm:text-sm font-bold text-[#50626B]">hrs</span></p>
                <span class="text-[11px] text-[#50626B] mt-0.5 block truncate">Shift extensions</span>
            </div>
            <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-[#D5E0E3] shadow-xs hover:border-[#0F766E]/50 transition-all min-w-0">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#50626B] block truncate">This Week</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-[#12303A] mt-1 tabular-nums whitespace-nowrap">{{ number_format($stats['week'], 1) }} <span class="text-xs sm:text-sm font-bold text-[#50626B]">hrs</span></p>
                <span class="text-[11px] text-[#50626B] mt-0.5 block truncate">Monday &ndash; Sunday</span>
            </div>
            <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-[#D5E0E3] shadow-xs hover:border-[#0F766E]/50 transition-all min-w-0">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#50626B] block truncate">This Month</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-[#12303A] mt-1 tabular-nums whitespace-nowrap">{{ number_format($stats['month'], 1) }} <span class="text-xs sm:text-sm font-bold text-[#50626B]">hrs</span></p>
                <span class="text-[11px] text-[#50626B] mt-0.5 block truncate">Current cycle</span>
            </div>
            <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-[#D5E0E3] shadow-xs hover:border-[#0F766E]/50 transition-all min-w-0">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#50626B] block truncate">All-Time</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-[#12303A] mt-1 tabular-nums whitespace-nowrap">{{ number_format($stats['total'], 1) }} <span class="text-xs sm:text-sm font-bold text-[#50626B]">hrs</span></p>
                <span class="text-[11px] text-[#50626B] mt-0.5 block truncate">Cumulative logged</span>
            </div>
        </div>

        <!-- Filters Bar -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#D5E0E3] shadow-xs">
            <form action="{{ route('staff.overtime.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Employee</label>
                    <select name="employee_id" class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs text-[#12303A] outline-none focus:ring-2 focus:ring-[#0F766E] focus:bg-white min-h-[42px] sm:min-h-0">
                        <option value="">All Employees</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>
                                {{ $emp->full_name }}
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
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Start Date</label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" 
                           class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs font-mono text-[#12303A] outline-none focus:ring-2 focus:ring-[#0F766E] focus:bg-white min-h-[42px] sm:min-h-0">
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">End Date</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" 
                           class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs font-mono text-[#12303A] outline-none focus:ring-2 focus:ring-[#0F766E] focus:bg-white min-h-[42px] sm:min-h-0">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2.5 sm:py-2 px-4 bg-[#0F766E] hover:bg-[#0B5C55] text-white rounded-xl text-xs font-bold shadow-xs transition-all cursor-pointer min-h-[42px] sm:min-h-0 text-center">
                        Filter Overtime
                    </button>
                    @if(request()->hasAny(['employee_id', 'status', 'start_date', 'end_date']))
                        <a href="{{ route('staff.overtime.index') }}" class="py-2.5 sm:py-2 px-3.5 bg-[#F1F5F6] hover:bg-[#D9EFEC] text-[#50626B] rounded-xl text-xs font-semibold transition-all min-h-[42px] sm:min-h-0 flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Overtime Records List & View Toggle -->
        <div class="bg-white rounded-2xl border border-[#D5E0E3] shadow-xs overflow-hidden w-full max-w-full">
            <div class="p-4 sm:p-5 border-b border-[#D5E0E3] flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-bold text-[#12303A] tracking-tight flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#0F766E] shrink-0"></span>
                        <span>Overtime Entries</span>
                    </h3>
                    <p class="text-xs text-[#50626B] mt-0.5 truncate">Showing {{ $overtimes->firstItem() ?? 0 }} - {{ $overtimes->lastItem() ?? 0 }} of {{ $overtimes->total() }} records</p>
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
                    @forelse($overtimes as $ot)
                        <div class="bg-white p-4 sm:p-5 rounded-xl border border-[#D5E0E3] shadow-2xs hover:border-[#0F766E]/50 transition-all flex flex-col justify-between gap-3.5 min-w-0">
                            <!-- Card Header: Date & Status -->
                            <div class="flex items-start justify-between gap-2 min-w-0">
                                <div>
                                    <span class="font-bold text-[#12303A] block font-mono">{{ $ot->date->format('M d, Y') }}</span>
                                    <span class="text-[10px] text-[#50626B] block">{{ $ot->date->format('l') }}</span>
                                </div>
                                <x-status-chip :status="$ot->status" />
                            </div>

                            <!-- Middle Section: Employee & Shift -->
                            <div class="p-3 bg-[#F1F5F6]/60 rounded-xl border border-[#D5E0E3] space-y-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <img src="{{ $ot->employee?->avatar_url ?? \App\Services\AvatarService::createSvgDataUri($ot->employee?->full_name ?? 'User') }}" alt="" class="w-9 h-9 rounded-full object-cover ring-1 ring-[#D5E0E3] shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#12303A] text-xs truncate">{{ $ot->employee?->full_name ?? 'Unknown Employee' }}</p>
                                        <p class="text-[11px] text-[#50626B] font-mono">{{ $ot->employee?->employee_id ?? 'N/A' }}</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-[#D5E0E3] text-[11px]">
                                    <div>
                                        <span class="text-[10px] uppercase font-bold text-[#50626B] block">Shift</span>
                                        <span class="font-medium text-[#12303A]">
                                            {{ ($ot->shift?->type ?? 'day') === 'night' ? '🌙 Night' : '🌞 Day' }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-[10px] uppercase font-bold text-[#50626B] block">Overtime Hours</span>
                                        <span class="font-mono font-bold text-[#0F766E] text-xs">+{{ $ot->overtime_hours }} hrs</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Reason -->
                            <div class="text-xs min-w-0">
                                <span class="text-[10px] uppercase font-bold text-[#50626B] block mb-0.5">Reason / Task Notes</span>
                                <p class="text-[#12303A] bg-[#F1F5F6]/40 p-2.5 rounded-lg border border-[#D5E0E3] text-xs break-words">
                                    {{ $ot->reason ?? 'Standard shift extension' }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-[#50626B] text-xs">
                            <x-icon name="clock" class="w-10 h-10 mx-auto text-[#50626B]/50 mb-2" />
                            <p class="font-bold text-[#12303A] text-sm">No overtime records found.</p>
                            <p class="mt-1">Try clearing or adjusting your date range and employee filters.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 2. CONTAINED HORIZONTAL TABLE VIEW (12px muted headers, 13px row padding, hairline dividers, no zebra) -->
            <div x-show="viewMode === 'table'" class="w-full">
                <!-- Mobile Swipe Hint -->
                <div class="sm:hidden px-4 py-2 bg-[#F1F5F6] border-b border-[#D5E0E3] flex items-center justify-between text-[11px] text-[#50626B] font-medium">
                    <span>&larr; Swipe table horizontally &rarr;</span>
                    <span class="font-mono text-[10px]">7 Columns</span>
                </div>

                <div class="overflow-x-auto overscroll-x-contain pb-2">
                    <table class="w-full text-left text-xs min-w-[750px] whitespace-nowrap">
                        <thead class="bg-[#F1F5F6]/80 text-[#50626B] border-b border-[#D5E0E3]">
                            <tr>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Date</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Employee</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Shift</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle">Regular Hours</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle">Overtime Hours</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Reason / Notes</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#D5E0E3] bg-white">
                            @forelse($overtimes as $ot)
                                <tr class="hover:bg-[#F1F5F6]/60 transition-colors">
                                    <td class="py-3.5 px-4 sm:px-6 font-mono font-medium text-[#12303A] align-middle">{{ $ot->date->format('M d, Y') }}</td>
                                    <td class="py-3.5 px-4 sm:px-6 font-bold text-[#12303A] align-middle">
                                        <div class="flex items-center gap-2.5">
                                            <img src="{{ $ot->employee?->avatar_url ?? \App\Services\AvatarService::createSvgDataUri($ot->employee?->full_name ?? 'User') }}" alt="" class="w-7 h-7 rounded-full object-cover ring-1 ring-[#D5E0E3] shrink-0">
                                            <div class="min-w-0">
                                                <span class="truncate block">{{ $ot->employee?->full_name ?? 'Employee' }}</span>
                                                <span class="text-[10px] text-[#50626B] font-mono block">{{ $ot->employee?->employee_id ?? 'N/A' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 font-medium text-[#12303A] align-middle">
                                        <span>{{ ($ot->shift?->type ?? 'day') === 'night' ? '🌙' : '🌞' }}</span>
                                        {{ $ot->shift?->name ?? 'Standard Shift' }}
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 font-mono text-[#50626B] text-center align-middle">{{ $ot->regular_hours }} hrs</td>
                                    <td class="py-3.5 px-4 sm:px-6 font-mono font-bold text-[#0F766E] text-center align-middle">+{{ $ot->overtime_hours }} hrs</td>
                                    <td class="py-3.5 px-4 sm:px-6 text-[#50626B] max-w-xs truncate align-middle">{{ $ot->reason ?? 'Shift extension' }}</td>
                                    <td class="py-3.5 px-4 sm:px-6 text-center align-middle">
                                        <x-status-chip :status="$ot->status" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-[#50626B]">No overtime records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($overtimes->hasPages())
                <div class="p-4 border-t border-[#D5E0E3] bg-[#F1F5F6]/40">
                    {{ $overtimes->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
