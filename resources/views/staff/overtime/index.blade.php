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
            <div class="bg-white p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-purple-200/90 shadow-2xs hover:shadow-md transition-all min-w-0">
                <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-purple-700 block truncate">Today's OT</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-purple-700 mt-1 tabular-nums whitespace-nowrap">{{ number_format($stats['today'], 1) }} <span class="text-xs sm:text-sm font-bold text-purple-500">hrs</span></p>
                <span class="text-[10px] text-slate-400 mt-0.5 block truncate">Shift extensions</span>
            </div>
            <div class="bg-white p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all min-w-0">
                <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 block truncate">This Week</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-slate-900 mt-1 tabular-nums whitespace-nowrap">{{ number_format($stats['week'], 1) }} <span class="text-xs sm:text-sm font-bold text-slate-500">hrs</span></p>
                <span class="text-[10px] text-slate-400 mt-0.5 block truncate">Monday &ndash; Sunday</span>
            </div>
            <div class="bg-white p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all min-w-0">
                <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 block truncate">This Month</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-slate-900 mt-1 tabular-nums whitespace-nowrap">{{ number_format($stats['month'], 1) }} <span class="text-xs sm:text-sm font-bold text-slate-500">hrs</span></p>
                <span class="text-[10px] text-slate-400 mt-0.5 block truncate">Current cycle</span>
            </div>
            <div class="bg-white p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all min-w-0">
                <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 block truncate">All-Time</span>
                <p class="text-xl sm:text-2xl lg:text-3xl font-black text-slate-900 mt-1 tabular-nums whitespace-nowrap">{{ number_format($stats['total'], 1) }} <span class="text-xs sm:text-sm font-bold text-slate-500">hrs</span></p>
                <span class="text-[10px] text-slate-400 mt-0.5 block truncate">Cumulative logged</span>
            </div>
        </div>

        <!-- Filters Bar -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-sm">
            <form action="{{ route('staff.overtime.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase text-slate-500 mb-1.5 tracking-wider">Employee</label>
                    <select name="employee_id" class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                        <option value="">All Employees</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>
                                {{ $emp->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase text-slate-500 mb-1.5 tracking-wider">Shift</label>
                    <select name="shift_id" class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                        <option value="">All Shifts</option>
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase text-slate-500 mb-1.5 tracking-wider">Status</label>
                    <select name="status" class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                        <option value="">All Statuses</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase text-slate-500 mb-1.5 tracking-wider">Date</label>
                    <input type="date" name="date" value="{{ request('date') }}" 
                           class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-slate-800 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2.5 sm:py-2 px-4 bg-[#E4262A] hover:bg-[#c91f23] text-white rounded-xl text-xs font-black shadow-sm shadow-[#E4262A]/20 transition-all cursor-pointer min-h-[42px] sm:min-h-0 text-center">
                        Filter
                    </button>
                    @if(request()->hasAny(['employee_id', 'shift_id', 'status', 'date']))
                        <a href="{{ route('staff.overtime.index') }}" class="py-2.5 sm:py-2 px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition-all min-h-[42px] sm:min-h-0 flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Overtime Table & View Toggle -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-sm overflow-hidden w-full max-w-full">
            <div class="p-4 sm:p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-purple-600 shrink-0"></span>
                        <span>Overtime Ledger Records</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">Showing {{ $overtimes->firstItem() ?? 0 }} - {{ $overtimes->lastItem() ?? 0 }} of {{ $overtimes->total() }} records</p>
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
                    @forelse($overtimes as $ot)
                        <div class="bg-white p-4 sm:p-5 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-3 min-w-0">
                            <!-- Card Header: Employee & Status -->
                            <div class="flex items-start justify-between gap-2 min-w-0">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $ot->employee?->avatar_url ?? \App\Services\AvatarService::createSvgDataUri($ot->employee?->full_name ?? 'User') }}" alt="" class="w-10 h-10 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-black text-slate-900 text-sm tracking-tight truncate">{{ $ot->employee?->full_name ?? 'Employee' }}</p>
                                        <div class="flex items-center gap-1.5 text-xs text-slate-400 mt-0.5 font-mono">
                                            <span>{{ $ot->employee?->employee_id ?? 'N/A' }}</span>
                                            <span>&bull;</span>
                                            <span class="text-slate-600 font-sans truncate">{{ $ot->employee?->job_position ?? '' }}</span>
                                        </div>
                                    </div>
                                </div>

                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-extrabold border shrink-0 {{ $ot->status === 'approved' ? 'bg-purple-50 text-purple-800 border-purple-200' : ($ot->status === 'rejected' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-amber-50 text-amber-800 border-amber-200') }}">
                                    {{ ucfirst($ot->status) }}
                                </span>
                            </div>

                            <!-- Middle Details: Shift, Date, Regular & OT Hours -->
                            <div class="grid grid-cols-2 gap-2 p-3 bg-slate-50 rounded-xl border border-slate-100 text-xs">
                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Date</span>
                                    <span class="font-bold text-slate-900 block font-mono">{{ $ot->date->format('M d, Y') }}</span>
                                    <span class="text-[10px] text-slate-400 block">{{ $ot->date->format('l') }}</span>
                                </div>

                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Assigned Shift</span>
                                    <span class="font-bold text-slate-800 flex items-center gap-1 truncate">
                                        @if(($ot->shift?->type ?? 'day') === 'night')
                                            <x-icon name="moon" class="w-3.5 h-3.5 text-indigo-600 shrink-0" />
                                        @else
                                            <x-icon name="sun" class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                                        @endif
                                        <span class="truncate">{{ $ot->shift?->name ?? 'Standard Shift' }}</span>
                                    </span>
                                </div>

                                <div class="pt-2 border-t border-slate-200/60">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Regular Work</span>
                                    <span class="font-bold text-slate-700 font-mono">{{ $ot->regular_hours }} hrs</span>
                                </div>

                                <div class="pt-2 border-t border-slate-200/60">
                                    <span class="text-[10px] uppercase font-bold text-purple-600 block mb-0.5">Overtime Duration</span>
                                    <span class="font-black text-purple-700 font-mono text-sm">+{{ $ot->overtime_hours }} hrs</span>
                                </div>
                            </div>

                            <!-- Reason / Notes -->
                            <div class="text-xs min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Reason / Notes</span>
                                <p class="text-slate-700 bg-slate-50/60 p-2.5 rounded-lg border border-slate-100 leading-relaxed text-xs break-words">
                                    {{ $ot->reason ?? 'Shift extension' }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-slate-400 text-xs">
                            <x-icon name="clock" class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                            <p class="font-bold text-slate-700 text-sm">No overtime records found.</p>
                            <p class="mt-1">Try clearing or adjusting your date range and employee filters.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 2. CONTAINED HORIZONTAL TABLE VIEW -->
            <div x-show="viewMode === 'table'" class="w-full">
                <!-- Mobile Swipe Hint -->
                <div class="sm:hidden px-4 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-400 font-medium">
                    <span>&larr; Swipe table horizontally &rarr;</span>
                    <span class="font-mono text-[10px]">7 Columns</span>
                </div>

                <div class="overflow-x-auto overscroll-x-contain pb-2 scrollbar-thin">
                    <table class="w-full text-left text-xs min-w-[750px] whitespace-nowrap">
                        <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-4 text-left align-middle">Date</th>
                                <th class="px-6 py-4 text-left align-middle">Employee</th>
                                <th class="px-6 py-4 text-left align-middle">Shift</th>
                                <th class="px-6 py-4 text-center align-middle">Regular Hours</th>
                                <th class="px-6 py-4 text-center align-middle">Overtime Hours</th>
                                <th class="px-6 py-4 text-left align-middle">Reason / Notes</th>
                                <th class="px-6 py-4 text-center align-middle">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($overtimes as $ot)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">{{ $ot->date->format('M d, Y') }}</td>
                                    <td class="px-6 py-4 font-bold text-slate-900 align-middle">
                                        <div class="flex items-center gap-2">
                                            <img src="{{ $ot->employee?->avatar_url ?? \App\Services\AvatarService::createSvgDataUri($ot->employee?->full_name ?? 'User') }}" alt="" class="w-7 h-7 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                                            <div class="min-w-0">
                                                <span class="truncate block">{{ $ot->employee?->full_name ?? 'Employee' }}</span>
                                                <span class="text-[10px] text-slate-400 font-mono block">{{ $ot->employee?->employee_id ?? 'N/A' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 font-medium text-slate-700 align-middle">
                                        <span>{{ ($ot->shift?->type ?? 'day') === 'night' ? '🌙' : '🌞' }}</span>
                                        {{ $ot->shift?->name ?? 'Standard Shift' }}
                                    </td>
                                    <td class="px-6 py-4 font-mono text-slate-600 text-center align-middle">{{ $ot->regular_hours }} hrs</td>
                                    <td class="px-6 py-4 font-mono font-bold text-purple-700 text-center align-middle">+{{ $ot->overtime_hours }} hrs</td>
                                    <td class="px-6 py-4 text-slate-600 max-w-xs truncate align-middle">{{ $ot->reason ?? 'Shift extension' }}</td>
                                    <td class="px-6 py-4 text-center align-middle">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $ot->status === 'approved' ? 'bg-purple-100 text-purple-800 border-purple-200' : 'bg-amber-100 text-amber-800 border-amber-200' }}">
                                            {{ ucfirst($ot->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-slate-400">No overtime records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($overtimes->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $overtimes->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
