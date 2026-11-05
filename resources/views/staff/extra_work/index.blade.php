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
            <div class="bg-white p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-amber-200/90 shadow-2xs hover:shadow-md transition-all min-w-0">
                <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-amber-700 block truncate">Pending Approvals</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-amber-700 mt-1 tabular-nums whitespace-nowrap">{{ $stats['pending_count'] }}</p>
                <span class="text-[10px] text-slate-400 mt-0.5 block truncate">Awaiting review</span>
            </div>

            <div class="bg-white p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all min-w-0">
                <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-sky-700 block truncate">Remote Work</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-sky-700 mt-1 tabular-nums whitespace-nowrap">{{ number_format($stats['approved_remote_hours'], 1) }} <span class="text-xs sm:text-sm font-bold text-sky-500">hrs</span></p>
                <span class="text-[10px] text-slate-400 mt-0.5 block truncate">Work from home</span>
            </div>

            <div class="bg-white p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all min-w-0">
                <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-purple-700 block truncate">Extra Overtime</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-purple-700 mt-1 tabular-nums whitespace-nowrap">{{ number_format($stats['approved_overtime_hours'], 1) }} <span class="text-xs sm:text-sm font-bold text-purple-500">hrs</span></p>
                <span class="text-[10px] text-slate-400 mt-0.5 block truncate">Shift extensions</span>
            </div>

            <div class="bg-white p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all min-w-0">
                <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-emerald-700 block truncate">Approved Total</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-emerald-700 mt-1 tabular-nums whitespace-nowrap">{{ number_format($stats['total_approved_hours'], 1) }} <span class="text-xs sm:text-sm font-bold text-emerald-500">hrs</span></p>
                <span class="text-[10px] text-slate-400 mt-0.5 block truncate">Combined verified</span>
            </div>
        </div>

        <!-- FILTER BAR -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-sm">
            <form action="{{ route('staff.extra-work.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase text-slate-500 mb-1.5 tracking-wider">Employee</label>
                    <select name="employee_id" class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                        <option value="">All Employees</option>
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}" {{ request('employee_id') == $e->id ? 'selected' : '' }}>{{ $e->full_name }} ({{ $e->employee_id }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase text-slate-500 mb-1.5 tracking-wider">Work Type</label>
                    <select name="work_type" class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                        <option value="">All Types</option>
                        <option value="remote_work" {{ request('work_type') === 'remote_work' ? 'selected' : '' }}>🏠 Remote Work</option>
                        <option value="overtime" {{ request('work_type') === 'overtime' ? 'selected' : '' }}>⚡ Overtime</option>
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
                    <label class="block text-[11px] font-extrabold uppercase text-slate-500 mb-1.5 tracking-wider">Date</label>
                    <input type="date" name="date" value="{{ request('date') }}" 
                           class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-slate-800 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2.5 sm:py-2 px-4 bg-slate-900 hover:bg-black text-white rounded-xl text-xs font-black shadow-sm transition-all cursor-pointer min-h-[42px] sm:min-h-0 text-center">
                        Filter
                    </button>
                    @if(request()->hasAny(['employee_id', 'work_type', 'status', 'date']))
                        <a href="{{ route('staff.extra-work.index') }}" class="py-2.5 sm:py-2 px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition-all min-h-[42px] sm:min-h-0 flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Extra Work Container & View Toggle -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-sm overflow-hidden w-full max-w-full">
            <div class="p-4 sm:p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-sky-600 shrink-0"></span>
                        <span>Remote & Extra Work Logs</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">Showing {{ $extraWorks->firstItem() ?? 0 }} - {{ $extraWorks->lastItem() ?? 0 }} of {{ $extraWorks->total() }} records</p>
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
                    @forelse($extraWorks as $work)
                        @php
                            $typeBadge = $work->type_badge;
                            $statusBadge = $work->status_badge;
                        @endphp
                        <div class="bg-white p-4 sm:p-5 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-3 min-w-0">
                            <!-- Card Header: Employee & Status Badge -->
                            <div class="flex items-start justify-between gap-2 min-w-0">
                                @if($work->employee)
                                    <div class="flex items-center gap-3 min-w-0">
                                        <img src="{{ $work->employee->avatar_url }}" alt="" class="w-10 h-10 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                                        <div class="min-w-0">
                                            <p class="font-black text-slate-900 text-sm tracking-tight truncate">{{ $work->employee->full_name }}</p>
                                            <div class="flex items-center gap-1.5 text-xs text-slate-400 mt-0.5 font-mono">
                                                <span>{{ $work->employee->employee_id }}</span>
                                                <span>&bull;</span>
                                                <span class="text-slate-600 font-sans truncate">{{ $work->employee->job_position }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400 italic">Unknown</span>
                                @endif

                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }} shrink-0">
                                    <span>{{ $statusBadge['icon'] }}</span>
                                    <span>{{ $statusBadge['label'] }}</span>
                                </span>
                            </div>

                            <!-- Middle Details: Work Type, Duration, Date, Time Window -->
                            <div class="grid grid-cols-2 gap-2 p-3 bg-slate-50 rounded-xl border border-slate-100 text-xs">
                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Category</span>
                                    <span class="inline-flex items-center gap-1 font-bold {{ $typeBadge['text'] }}">
                                        <span>{{ $typeBadge['icon'] }}</span>
                                        <span class="truncate">{{ $typeBadge['label'] }}</span>
                                    </span>
                                </div>

                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Date</span>
                                    <span class="font-bold text-slate-900 block font-mono">{{ $work->work_date->format('M d, Y') }}</span>
                                </div>

                                <div class="pt-2 border-t border-slate-200/60">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Time Window</span>
                                    <span class="font-mono text-slate-700 block text-[11px]">
                                        {{ \Carbon\Carbon::parse($work->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($work->end_time)->format('h:i A') }}
                                    </span>
                                </div>

                                <div class="pt-2 border-t border-slate-200/60">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Duration</span>
                                    <span class="font-black text-slate-900 font-mono text-xs">{{ $work->formatted_duration }}</span>
                                </div>
                            </div>

                            <!-- Linked Office Attendance -->
                            @if($work->attendance)
                                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100 text-[11px] flex items-center justify-between gap-1.5 text-slate-600 font-mono">
                                    <span>Office Log:</span>
                                    <span>{{ $work->attendance->check_in ? \Carbon\Carbon::parse($work->attendance->check_in)->format('h:i A') : '--' }} - {{ $work->attendance->check_out ? \Carbon\Carbon::parse($work->attendance->check_out)->format('h:i A') : '--' }}</span>
                                    <span class="font-bold text-slate-800">({{ number_format($work->attendance->working_hours, 1) }}h)</span>
                                </div>
                            @endif

                            <!-- Reason Box -->
                            <div class="text-xs min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Reason / Description</span>
                                <p class="text-slate-700 bg-slate-50/60 p-2.5 rounded-lg border border-slate-100 leading-relaxed text-xs break-words">
                                    {{ $work->reason }}
                                </p>
                            </div>

                            <!-- Card Footer: Inspect Action -->
                            <div class="pt-2 border-t border-slate-100 flex items-center justify-end">
                                <a href="{{ route('staff.extra-work.show', $work) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-[#E4262A] text-slate-700 hover:text-white text-xs font-bold transition-all shadow-2xs min-h-[34px]">
                                    <span>Inspect Details</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-slate-400 text-xs">
                            <x-icon name="house" class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                            <p class="font-bold text-slate-700 text-sm">No remote or extra work records found.</p>
                            <p class="mt-1">Try clearing or adjusting your filter selections.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 2. CONTAINED HORIZONTAL TABLE VIEW -->
            <div x-show="viewMode === 'table'" class="w-full">
                <!-- Mobile Swipe Hint -->
                <div class="sm:hidden px-4 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-400 font-medium">
                    <span>&larr; Swipe table horizontally &rarr;</span>
                    <span class="font-mono text-[10px]">8 Columns</span>
                </div>

                <div class="overflow-x-auto overscroll-x-contain pb-2 scrollbar-thin">
                    <table class="w-full text-left text-xs min-w-[850px] whitespace-nowrap">
                        <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider text-[11px] border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap w-28">Date</th>
                                <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap min-w-[160px]">Employee</th>
                                <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap w-32">Work Type</th>
                                <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap w-44">Time Window</th>
                                <th class="px-3 py-3.5 text-center align-middle whitespace-nowrap w-24">Duration</th>
                                <th class="px-4 py-3.5 text-left align-middle whitespace-nowrap w-48">Office Attendance Link</th>
                                <th class="px-4 py-3.5 text-left align-middle min-w-[180px] max-w-sm">Reason</th>
                                <th class="px-3 py-3.5 text-center align-middle whitespace-nowrap w-36">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($extraWorks as $work)
                                @php
                                    $typeBadge = $work->type_badge;
                                    $statusBadge = $work->status_badge;
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="px-4 py-3.5 font-mono font-bold text-slate-900 align-middle whitespace-nowrap w-28">
                                        {{ $work->work_date->format('M d, Y') }}
                                    </td>
                                    <td class="px-4 py-3.5 align-middle whitespace-nowrap min-w-[160px]">
                                        @if($work->employee)
                                        <div class="flex items-center gap-2.5">
                                            <img src="{{ $work->employee->avatar_url }}" alt="" class="w-7 h-7 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                                            <div class="min-w-0">
                                                <a href="{{ route('staff.extra-work.show', $work) }}" class="font-bold text-slate-900 hover:text-[#E4262A] text-xs truncate block">
                                                    {{ $work->employee->full_name }}
                                                </a>
                                                <p class="text-[10px] text-slate-400 font-mono">{{ $work->employee->employee_id }}</p>
                                            </div>
                                        </div>
                                        @else
                                        <span class="text-xs text-slate-400 italic">Unknown</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 align-middle whitespace-nowrap w-32">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold {{ $typeBadge['bg'] }} {{ $typeBadge['text'] }} border {{ $typeBadge['border'] }}">
                                            <span>{{ $typeBadge['icon'] }}</span>
                                            <span>{{ $typeBadge['label'] }}</span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle whitespace-nowrap font-mono text-slate-700 w-44">
                                        {{ \Carbon\Carbon::parse($work->start_time)->format('h:i A') }} &rarr; {{ \Carbon\Carbon::parse($work->end_time)->format('h:i A') }}
                                    </td>
                                    <td class="px-3 py-3.5 text-center align-middle whitespace-nowrap font-mono font-bold text-slate-900 w-24">
                                        {{ $work->formatted_duration }}
                                    </td>
                                    <td class="px-4 py-3.5 align-middle whitespace-nowrap w-48">
                                        @if($work->attendance)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 font-mono text-[11px] text-slate-700">
                                                🏢 {{ $work->attendance->check_in ? \Carbon\Carbon::parse($work->attendance->check_in)->format('h:i A') : '--' }} - {{ $work->attendance->check_out ? \Carbon\Carbon::parse($work->attendance->check_out)->format('h:i A') : '--' }} ({{ number_format($work->attendance->working_hours, 1) }}h)
                                            </span>
                                        @else
                                            <span class="text-slate-400 text-[11px] italic">No office log</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 align-middle min-w-[180px] max-w-sm">
                                        <p class="text-slate-800 font-medium leading-snug line-clamp-2 text-xs" title="{{ $work->reason }}">
                                            {{ $work->reason }}
                                        </p>
                                    </td>
                                    <td class="px-3 py-3.5 text-center align-middle whitespace-nowrap w-36">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }}">
                                            <span>{{ $statusBadge['icon'] }}</span>
                                            <span>{{ $statusBadge['label'] }}</span>
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-12 text-center text-slate-400">
                                        No remote or extra work records found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($extraWorks->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $extraWorks->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
