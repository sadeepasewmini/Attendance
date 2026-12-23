<x-app-layout>
    <x-slot name="header">Staff &bull; Remote & Extra Work</x-slot>

    <div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0" x-data="{
        viewMode: 'cards',
        init() {
            if (window.innerWidth >= 1024) {
                this.viewMode = 'table';
            }
        }
    }">
        <!-- Header Section -->
        <x-page-banner
            title="Remote & Extra Work Logs"
            subtitle="Supervisory overview of work performed outside standard office hours (Remote Work / Overtime)."
            icon="house"
            badge="Read-Only Monitoring"
        >
            <x-slot:actions>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 text-white text-xs font-bold min-h-[42px] sm:min-h-0">
                    <span>Total Approved:</span>
                    <strong class="font-mono text-white">{{ number_format($stats['total_approved_hours'], 1) }} hrs</strong>
                </span>
            </x-slot:actions>
        </x-page-banner>

        <!-- SUMMARY STATS -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3.5 lg:gap-4 w-full max-w-full">
            <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-[#D5E0E3] shadow-xs hover:border-amber-300 transition-all min-w-0">
                <span class="text-xs font-semibold uppercase tracking-wider text-amber-700 block truncate">Pending Approvals</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-amber-700 mt-1 tabular-nums whitespace-nowrap">{{ $stats['pending_count'] }}</p>
                <span class="text-[11px] text-[#50626B] mt-0.5 block truncate">Awaiting review</span>
            </div>

            <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-[#D5E0E3] shadow-xs hover:border-teal-300 transition-all min-w-0">
                <span class="text-xs font-semibold uppercase tracking-wider text-teal-700 block truncate">AHR &amp; WR (Remote)</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-teal-700 mt-1 tabular-nums whitespace-nowrap">{{ number_format(($stats['ahr_hours'] ?? 0) + ($stats['wr_hours'] ?? 0), 1) }} <span class="text-xs sm:text-sm font-bold text-[#50626B]">hrs</span></p>
                <span class="text-[11px] text-[#50626B] mt-0.5 block truncate">AHR {{ number_format($stats['ahr_hours'] ?? 0, 1) }}h &bull; WR {{ number_format($stats['wr_hours'] ?? 0, 1) }}h</span>
            </div>

            <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-[#D5E0E3] shadow-xs hover:border-orange-300 transition-all min-w-0">
                <span class="text-xs font-semibold uppercase tracking-wider text-orange-700 block truncate">OT &amp; WO (Office)</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-orange-700 mt-1 tabular-nums whitespace-nowrap">{{ number_format(($stats['aho_hours'] ?? 0) + ($stats['wo_hours'] ?? 0), 1) }} <span class="text-xs sm:text-sm font-bold text-[#50626B]">hrs</span></p>
                <span class="text-[11px] text-[#50626B] mt-0.5 block truncate">OT {{ number_format($stats['aho_hours'] ?? 0, 1) }}h &bull; WO {{ number_format($stats['wo_hours'] ?? 0, 1) }}h</span>
            </div>

            <div class="bg-white p-3.5 sm:p-5 rounded-2xl border border-[#D5E0E3] shadow-xs hover:border-emerald-300 transition-all min-w-0">
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-700 block truncate">Approved Total</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-emerald-700 mt-1 tabular-nums whitespace-nowrap">{{ number_format($stats['total_approved_hours'], 1) }} <span class="text-xs sm:text-sm font-bold text-[#50626B]">hrs</span></p>
                <span class="text-[11px] text-[#50626B] mt-0.5 block truncate">Combined verified</span>
            </div>
        </div>

        <!-- FILTER BAR -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#D5E0E3] shadow-xs">
            <form action="{{ route('staff.extra-work.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Employee</label>
                    <select name="employee_id" class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs text-[#12303A] outline-none focus:ring-2 focus:ring-[#0F766E] focus:bg-white min-h-[42px] sm:min-h-0">
                        <option value="">All Employees</option>
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}" {{ request('employee_id') == $e->id ? 'selected' : '' }}>{{ $e->full_name }} ({{ $e->employee_id }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Work Type</label>
                    <select name="work_type" class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs text-[#12303A] outline-none focus:ring-2 focus:ring-[#0F766E] focus:bg-white min-h-[42px] sm:min-h-0">
                        <option value="">All Types</option>
                        <option value="after_hours_remote" {{ request('work_type') === 'after_hours_remote' ? 'selected' : '' }}>After-Hours Remote (AHR)</option>
                        <option value="early_morning_remote" {{ request('work_type') === 'early_morning_remote' ? 'selected' : '' }}>Early-Morning Remote (EMR)</option>
                        <option value="early_morning_office" {{ request('work_type') === 'early_morning_office' ? 'selected' : '' }}>Early-Morning Office (EMO)</option>
                        <option value="overtime" {{ request('work_type') === 'overtime' ? 'selected' : '' }}>Overtime (OT)</option>
                        <option value="weekend_remote" {{ request('work_type') === 'weekend_remote' ? 'selected' : '' }}>Weekend Remote (WR)</option>
                        <option value="weekend_office" {{ request('work_type') === 'weekend_office' ? 'selected' : '' }}>Weekend Office (WO)</option>
                        <option value="night_work" {{ request('work_type') === 'night_work' ? 'selected' : '' }}>Night Work (NIGHT)</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Status</label>
                    <select name="status" class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs text-[#12303A] outline-none focus:ring-2 focus:ring-[#0F766E] focus:bg-white min-h-[42px] sm:min-h-0">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Date</label>
                    <input type="date" name="date" value="{{ request('date') }}" 
                           class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs font-mono text-[#12303A] outline-none focus:ring-2 focus:ring-[#0F766E] focus:bg-white min-h-[42px] sm:min-h-0">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2.5 sm:py-2 px-4 bg-[#0F766E] hover:bg-[#0B5C55] text-white rounded-xl text-xs font-bold shadow-xs transition-all cursor-pointer min-h-[42px] sm:min-h-0 text-center">
                        Filter Logs
                    </button>
                    @if(request()->hasAny(['employee_id', 'work_type', 'status', 'date']))
                        <a href="{{ route('staff.extra-work.index') }}" class="py-2.5 sm:py-2 px-3.5 bg-[#F1F5F6] hover:bg-[#D9EFEC] text-[#50626B] rounded-xl text-xs font-semibold transition-all min-h-[42px] sm:min-h-0 flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Extra Work Logs Table Card & View Toggle -->
        <div class="bg-white rounded-2xl border border-[#D5E0E3] shadow-xs overflow-hidden w-full max-w-full">
            <div class="p-4 sm:p-5 border-b border-[#D5E0E3] flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-bold text-[#12303A] tracking-tight flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#0F766E] shrink-0"></span>
                        <span>Extra Work Records</span>
                    </h3>
                    <p class="text-xs text-[#50626B] mt-0.5 truncate">Showing {{ $extraWorks->firstItem() ?? 0 }} - {{ $extraWorks->lastItem() ?? 0 }} of {{ $extraWorks->total() }} records</p>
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
                    @forelse($extraWorks as $work)
                        @php
                            $typeBadge = $work->type_badge;
                            $statusBadge = $work->status_badge;
                        @endphp
                        <div class="bg-white p-4 sm:p-5 rounded-xl border border-[#D5E0E3] shadow-2xs hover:border-[#0F766E]/50 transition-all flex flex-col justify-between gap-3.5 min-w-0">
                            <!-- Card Header: Date, Employee, Status -->
                            <div class="flex items-start justify-between gap-2 min-w-0">
                                <div>
                                    <span class="font-bold text-[#12303A] block font-mono">{{ $work->work_date->format('M d, Y') }}</span>
                                    <span class="text-[10px] text-[#50626B] block">{{ $work->work_date->format('l') }}</span>
                                </div>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }}">
                                    <span>{{ $statusBadge['icon'] }}</span>
                                    <span>{{ $statusBadge['label'] }}</span>
                                </span>
                            </div>

                            <!-- Middle Section: Employee & Time -->
                            <div class="p-3 bg-[#F1F5F6]/60 rounded-xl border border-[#D5E0E3] space-y-2">
                                @if($work->employee)
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <img src="{{ $work->employee->avatar_url }}" alt="" class="w-9 h-9 rounded-full object-cover ring-1 ring-[#D5E0E3] shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#12303A] text-xs truncate">{{ $work->employee->full_name }}</p>
                                        <p class="text-[11px] text-[#50626B] font-mono">{{ $work->employee->employee_id }}</p>
                                    </div>
                                </div>
                                @endif

                                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-[#D5E0E3] text-[11px]">
                                    <div>
                                        <span class="text-[10px] uppercase font-bold text-[#50626B] block">Category</span>
                                        <span class="inline-flex items-center gap-1 font-semibold text-[#12303A]">
                                            <span>{{ $typeBadge['icon'] }}</span>
                                            <span>{{ $typeBadge['label'] }}</span>
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-[10px] uppercase font-bold text-[#50626B] block">Duration</span>
                                        <span class="font-mono font-bold text-[#0F766E]">{{ $work->formatted_duration }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Reason Box -->
                            <div class="text-xs min-w-0">
                                <span class="text-[10px] uppercase font-bold text-[#50626B] block mb-1">Reason / Description</span>
                                <p class="text-[#12303A] bg-[#F1F5F6]/40 p-2.5 rounded-lg border border-[#D5E0E3] leading-relaxed text-xs break-words">
                                    {{ $work->reason }}
                                </p>
                            </div>

                            <!-- Card Footer: Inspect Action -->
                            <div class="pt-2 border-t border-[#D5E0E3] flex items-center justify-end">
                                <a href="{{ route('staff.extra-work.show', $work) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-[#F1F5F6] hover:bg-[#D9EFEC] text-[#50626B] hover:text-[#0F766E] text-xs font-bold transition-all shadow-2xs min-h-[34px]">
                                    <span>Inspect Details</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-[#50626B] text-xs">
                            <x-icon name="house" class="w-10 h-10 mx-auto text-[#50626B]/50 mb-2" />
                            <p class="font-bold text-[#12303A] text-sm">No remote or extra work records found.</p>
                            <p class="mt-1">Try clearing or adjusting your filter selections.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 2. CONTAINED HORIZONTAL TABLE VIEW (12px muted headers, 13px row padding, hairline dividers, no zebra) -->
            <div x-show="viewMode === 'table'" class="w-full">
                <!-- Mobile Swipe Hint -->
                <div class="sm:hidden px-4 py-2 bg-[#F1F5F6] border-b border-[#D5E0E3] flex items-center justify-between text-[11px] text-[#50626B] font-medium">
                    <span>&larr; Swipe table horizontally &rarr;</span>
                    <span class="font-mono text-[10px]">8 Columns</span>
                </div>

                <div class="overflow-x-auto overscroll-x-contain pb-2">
                    <table class="w-full text-left text-xs min-w-[850px] whitespace-nowrap">
                        <thead class="bg-[#F1F5F6]/80 text-[#50626B] border-b border-[#D5E0E3]">
                            <tr>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle whitespace-nowrap w-28">Date</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle whitespace-nowrap min-w-[160px]">Employee</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle whitespace-nowrap w-32">Work Type</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle whitespace-nowrap w-44">Time Window</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle whitespace-nowrap w-24">Duration</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle whitespace-nowrap w-48">Office Attendance Link</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle min-w-[180px] max-w-sm">Reason</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle whitespace-nowrap w-36">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#D5E0E3] bg-white">
                            @forelse($extraWorks as $work)
                                @php
                                    $typeBadge = $work->type_badge;
                                    $statusBadge = $work->status_badge;
                                @endphp
                                <tr class="hover:bg-[#F1F5F6]/60 transition-colors">
                                    <td class="py-3.5 px-4 sm:px-6 font-mono font-medium text-[#12303A] align-middle whitespace-nowrap w-28">
                                        {{ $work->work_date->format('M d, Y') }}
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 align-middle whitespace-nowrap min-w-[160px]">
                                        @if($work->employee)
                                        <div class="flex items-center gap-2.5">
                                            <img src="{{ $work->employee->avatar_url }}" alt="" class="w-8 h-8 rounded-full object-cover ring-1 ring-[#D5E0E3] shrink-0">
                                            <div class="min-w-0">
                                                <a href="{{ route('staff.extra-work.show', $work) }}" class="font-bold text-[#12303A] hover:text-[#0F766E] text-xs truncate block">
                                                    {{ $work->employee->full_name }}
                                                </a>
                                                <p class="text-[10px] text-[#50626B] font-mono">{{ $work->employee->employee_id }}</p>
                                            </div>
                                        </div>
                                        @else
                                        <span class="text-xs text-[#50626B] italic">Unknown</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 align-middle whitespace-nowrap w-32">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold {{ $typeBadge['bg'] }} {{ $typeBadge['text'] }} border {{ $typeBadge['border'] }}">
                                            <span>{{ $typeBadge['icon'] }}</span>
                                            <span>{{ $typeBadge['label'] }}</span>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 align-middle whitespace-nowrap font-mono text-[#12303A] w-44">
                                        {{ \Carbon\Carbon::parse($work->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($work->end_time)->format('h:i A') }}
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 text-center align-middle whitespace-nowrap font-mono font-bold text-[#12303A] w-24">
                                        {{ $work->formatted_duration }}
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 align-middle whitespace-nowrap w-48">
                                        @if($work->attendance)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#F1F5F6] font-mono text-[11px] text-[#50626B] border border-[#D5E0E3]">
                                                🏢 {{ $work->attendance->check_in ? \Carbon\Carbon::parse($work->attendance->check_in)->format('h:i A') : '--' }} - {{ $work->attendance->check_out ? \Carbon\Carbon::parse($work->attendance->check_out)->format('h:i A') : '--' }} ({{ number_format($work->attendance->working_hours, 1) }}h)
                                            </span>
                                        @else
                                            <span class="text-[#50626B] text-[11px] italic">No office log</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 align-middle min-w-[180px] max-w-sm">
                                        <p class="text-[#12303A] font-medium leading-snug line-clamp-2 text-xs" title="{{ $work->reason }}">
                                            {{ $work->reason }}
                                        </p>
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 text-center align-middle whitespace-nowrap w-36">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }}">
                                            <span>{{ $statusBadge['icon'] }}</span>
                                            <span>{{ $statusBadge['label'] }}</span>
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-12 text-center text-[#50626B]">
                                        No remote or extra work records found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($extraWorks->hasPages())
                <div class="p-4 border-t border-[#D5E0E3] bg-[#F1F5F6]/40">
                    {{ $extraWorks->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
