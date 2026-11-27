<x-app-layout>
    <x-slot name="header">Staff &bull; Employee Roster</x-slot>

    <div class="space-y-4 sm:space-y-6 w-full max-w-full overflow-hidden min-w-0" x-data="{
        viewMode: 'cards',
        init() {
            if (window.innerWidth >= 1024) {
                this.viewMode = 'table';
            }
        }
    }">
        <x-page-banner
            title="Employee Directory (Read-Only)"
            subtitle="Monitor active employees and their assigned working shifts"
            icon="users"
            badge="Staff Directory"
        >
            <x-slot:actions>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 text-white text-xs font-bold min-h-[42px] sm:min-h-0">
                        <span>Total Active:</span>
                        <strong class="font-mono text-white">{{ $employees->total() }}</strong>
                    </span>
                </div>
            </x-slot:actions>
        </x-page-banner>

        <!-- Search & Filters -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#D5E0E3] shadow-xs">
            <form action="{{ route('staff.employees.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Search Employee</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, ID, Job position..." 
                           class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs text-[#12303A] outline-none focus:ring-2 focus:ring-[#0F766E] focus:bg-white min-h-[42px] sm:min-h-0">
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#50626B] uppercase tracking-wider mb-1.5">Shift</label>
                    <select name="shift_id" class="w-full px-3.5 py-2.5 sm:py-2 bg-[#F1F5F6] border border-[#D5E0E3] rounded-xl text-xs text-[#12303A] outline-none focus:ring-2 focus:ring-[#0F766E] focus:bg-white min-h-[42px] sm:min-h-0">
                        <option value="">All Shifts</option>
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2.5 sm:py-2 px-4 bg-[#0F766E] hover:bg-[#0B5C55] text-white rounded-xl text-xs font-bold shadow-xs transition-colors min-h-[42px] sm:min-h-0 text-center cursor-pointer">
                        Search Roster
                    </button>
                    @if(request()->hasAny(['search', 'shift_id']))
                        <a href="{{ route('staff.employees.index') }}" class="py-2.5 sm:py-2 px-3.5 bg-[#F1F5F6] hover:bg-[#D9EFEC] text-[#50626B] rounded-xl text-xs font-semibold transition-colors min-h-[42px] sm:min-h-0 flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Employee List Card & View Toggle -->
        <div class="bg-white rounded-2xl border border-[#D5E0E3] shadow-xs overflow-hidden w-full max-w-full">
            <div class="p-4 sm:p-5 border-b border-[#D5E0E3] flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-bold text-[#12303A] tracking-tight flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#0F766E] shrink-0"></span>
                        <span>Employee Records</span>
                    </h3>
                    <p class="text-xs text-[#50626B] mt-0.5 truncate">Showing {{ $employees->firstItem() ?? 0 }} - {{ $employees->lastItem() ?? 0 }} of {{ $employees->total() }} employees</p>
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
                    @forelse($employees as $emp)
                        <div class="bg-white p-4 sm:p-5 rounded-xl border border-[#D5E0E3] shadow-2xs hover:border-[#0F766E]/50 transition-all flex flex-col justify-between gap-3.5 min-w-0">
                            <!-- Card Header: Avatar & Info -->
                            <div class="flex items-start justify-between gap-2 min-w-0">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $emp->avatar_url }}" alt="" class="w-12 h-12 rounded-2xl object-cover ring-2 ring-[#D5E0E3] shadow-xs shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#12303A] text-sm tracking-tight truncate">{{ $emp->full_name }}</p>
                                        <div class="flex items-center gap-1.5 text-xs text-[#50626B] mt-0.5 font-mono">
                                            <span>{{ $emp->employee_id }}</span>
                                            <span>&bull;</span>
                                            <span class="text-[#50626B] font-sans font-semibold truncate">{{ $emp->job_position }}</span>
                                        </div>
                                    </div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border shrink-0 {{ $emp->status === 'active' ? 'bg-[#DDF3E6] text-[#14683A] border-[#C3EAD2]' : 'bg-[#F1F5F6] text-[#50626B] border-[#D5E0E3]' }}">
                                    {{ ucfirst($emp->status) }}
                                </span>
                            </div>

                            <!-- Shift Tag & Contact -->
                            <div class="space-y-1.5 text-xs">
                                <div class="flex items-center justify-between p-2 rounded-lg bg-[#F1F5F6]/60 border border-[#D5E0E3]">
                                    <span class="text-[11px] text-[#50626B] font-semibold">Assigned Shift:</span>
                                    @if($emp->shift)
                                        <span class="font-semibold text-[#12303A] flex items-center gap-1">
                                            <span>{{ $emp->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                                            <span>{{ $emp->shift->name }}</span>
                                        </span>
                                    @else
                                        <span class="text-[#50626B] italic">Unassigned</span>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between text-xs text-[#50626B] px-1">
                                    <span class="truncate">{{ $emp->email }}</span>
                                    <span class="font-mono shrink-0">{{ $emp->phone ?? 'N/A' }}</span>
                                </div>
                            </div>

                            <!-- Card Footer: Inspect Action -->
                            <div class="pt-2 border-t border-[#D5E0E3] flex items-center justify-end">
                                <a href="{{ route('staff.employees.show', $emp) }}" class="inline-flex items-center justify-center gap-1 px-3.5 py-2 rounded-xl bg-[#F1F5F6] hover:bg-[#D9EFEC] text-[#50626B] hover:text-[#0F766E] text-xs font-bold transition-all shadow-2xs min-h-[36px]">
                                    <span>Inspect Profile</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-[#50626B] text-xs">
                            <x-icon name="users" class="w-10 h-10 mx-auto text-[#50626B]/50 mb-2" />
                            <p class="font-bold text-[#12303A] text-sm">No employees match your search criteria.</p>
                            <p class="mt-1">Try resetting the shift filter or search term.</p>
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
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Contact</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Job Position</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-left align-middle">Assigned Shift</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-center align-middle">Status</th>
                                <th class="py-3 px-4 sm:px-6 text-xs font-semibold text-[#50626B] uppercase tracking-wider text-right align-middle">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#D5E0E3] bg-white">
                            @forelse($employees as $emp)
                                <tr class="hover:bg-[#F1F5F6]/60 transition-colors">
                                    <td class="py-3.5 px-4 sm:px-6 align-middle">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $emp->avatar_url }}" alt="" class="w-9 h-9 rounded-full object-cover ring-1 ring-[#D5E0E3] shrink-0">
                                            <div class="min-w-0">
                                                <p class="font-bold text-[#12303A] truncate">{{ $emp->full_name }}</p>
                                                <p class="text-[11px] text-[#50626B] font-mono">{{ $emp->employee_id }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 align-middle">
                                        <p class="text-[#12303A] font-medium">{{ $emp->email }}</p>
                                        <p class="text-[11px] text-[#50626B] font-mono">{{ $emp->phone ?? 'N/A' }}</p>
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 font-semibold text-[#12303A] align-middle">{{ $emp->job_position }}</td>
                                    <td class="py-3.5 px-4 sm:px-6 align-middle">
                                        @if($emp->shift)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $emp->shift->type === 'night' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                                <span>{{ $emp->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                                                <span>{{ $emp->shift->name }}</span>
                                            </span>
                                        @else
                                            <span class="text-[#50626B] italic">None</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 text-center align-middle">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $emp->status === 'active' ? 'bg-[#DDF3E6] text-[#14683A] border-[#C3EAD2]' : 'bg-[#F1F5F6] text-[#50626B] border-[#D5E0E3]' }}">
                                            {{ ucfirst($emp->status) }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-6 text-right align-middle">
                                        <a href="{{ route('staff.employees.show', $emp) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-[#F1F5F6] hover:bg-[#D9EFEC] text-[#50626B] hover:text-[#0F766E] text-xs font-bold transition-all shadow-2xs min-h-[32px]">
                                            <span>Inspect</span>
                                            <span>&rarr;</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12 text-center text-[#50626B]">No employees found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($employees->hasPages())
                <div class="p-4 border-t border-[#D5E0E3] bg-[#F1F5F6]/40">
                    {{ $employees->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
