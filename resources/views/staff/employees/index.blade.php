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
        <div class="bg-white p-4 sm:p-5 rounded-2xl sm:rounded-3xl border border-slate-200 shadow-sm">
            <form action="{{ route('staff.employees.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-400 mb-1.5">Search Employee</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, ID, Job position..." 
                           class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-400 mb-1.5">Shift</label>
                    <select name="shift_id" class="w-full px-3.5 py-2.5 sm:py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#E4262A] min-h-[42px] sm:min-h-0">
                        <option value="">All Shifts</option>
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2.5 sm:py-2 px-4 bg-[#E4262A] hover:bg-[#c91f23] text-white rounded-xl text-xs font-black shadow-sm shadow-[#E4262A]/20 transition-colors min-h-[42px] sm:min-h-0 text-center cursor-pointer">
                        Search Roster
                    </button>
                    @if(request()->hasAny(['search', 'shift_id']))
                        <a href="{{ route('staff.employees.index') }}" class="py-2.5 sm:py-2 px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition-colors min-h-[42px] sm:min-h-0 flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Employee List Card & View Toggle -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-sm overflow-hidden w-full max-w-full">
            <div class="p-4 sm:p-6 border-b border-slate-200 bg-gradient-to-r from-slate-50/90 via-white to-slate-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-black text-slate-900 tracking-tight font-display flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#E4262A] shrink-0"></span>
                        <span>Employee Records</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">Showing {{ $employees->firstItem() ?? 0 }} - {{ $employees->lastItem() ?? 0 }} of {{ $employees->total() }} employees</p>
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
                    @forelse($employees as $emp)
                        <div class="bg-white p-4 sm:p-5 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-3.5 min-w-0">
                            <!-- Card Header: Avatar & Info -->
                            <div class="flex items-start justify-between gap-2 min-w-0">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $emp->avatar_url }}" alt="" class="w-12 h-12 rounded-2xl object-cover ring-2 ring-slate-200 shadow-xs shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-black text-slate-900 text-sm tracking-tight truncate">{{ $emp->full_name }}</p>
                                        <div class="flex items-center gap-1.5 text-xs text-slate-400 mt-0.5 font-mono">
                                            <span>{{ $emp->employee_id }}</span>
                                            <span>&bull;</span>
                                            <span class="text-slate-600 font-sans font-semibold truncate">{{ $emp->job_position }}</span>
                                        </div>
                                    </div>
                                </div>

                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border shrink-0 {{ $emp->status === 'active' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                    {{ ucfirst($emp->status) }}
                                </span>
                            </div>

                            <!-- Card Middle: Shift & Contact Info -->
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Shift</span>
                                    @if($emp->shift)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold {{ $emp->shift->type === 'night' ? 'bg-indigo-50 text-indigo-700' : 'bg-amber-50 text-amber-700' }}">
                                            <span>{{ $emp->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                                            <span>{{ $emp->shift->name }}</span>
                                        </span>
                                    @else
                                        <span class="text-slate-400 italic">None assigned</span>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between gap-2 text-slate-600 pt-1 border-t border-slate-200/50">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Email</span>
                                    <span class="font-mono text-[11px] truncate break-all max-w-[200px]">{{ $emp->email }}</span>
                                </div>
                                @if($emp->phone)
                                    <div class="flex items-center justify-between gap-2 text-slate-600">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Phone</span>
                                        <span class="font-mono text-[11px]">{{ $emp->phone }}</span>
                                    </div>
                                @endif
                            </div>

                            <!-- Card Footer: Inspect Action -->
                            <div class="pt-2 border-t border-slate-100 flex items-center justify-end">
                                <a href="{{ route('staff.employees.show', $emp) }}" class="inline-flex items-center justify-center gap-1 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-[#E4262A] text-slate-700 hover:text-white text-xs font-bold transition-all shadow-2xs min-h-[36px]">
                                    <span>Inspect Profile</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-slate-400 text-xs">
                            <x-icon name="users" class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                            <p class="font-bold text-slate-700 text-sm">No employees match your search criteria.</p>
                            <p class="mt-1">Try resetting the shift filter or search term.</p>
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
                                <th class="px-6 py-4 text-left align-middle whitespace-nowrap">Contact</th>
                                <th class="px-6 py-4 text-left align-middle whitespace-nowrap">Job Position</th>
                                <th class="px-6 py-4 text-left align-middle whitespace-nowrap">Assigned Shift</th>
                                <th class="px-6 py-4 text-center align-middle whitespace-nowrap">Status</th>
                                <th class="px-6 py-4 text-right align-middle whitespace-nowrap">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($employees as $emp)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="px-6 py-4 align-middle whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $emp->avatar_url }}" alt="" class="w-9 h-9 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                                            <div class="min-w-0">
                                                <p class="font-bold text-slate-900 truncate">{{ $emp->full_name }}</p>
                                                <p class="text-[11px] text-slate-400 font-mono">{{ $emp->employee_id }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 align-middle whitespace-nowrap">
                                        <p class="text-slate-800 font-medium">{{ $emp->email }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $emp->phone ?? 'N/A' }}</p>
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-slate-800 align-middle whitespace-nowrap">{{ $emp->job_position }}</td>
                                    <td class="px-6 py-4 align-middle whitespace-nowrap">
                                        @if($emp->shift)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $emp->shift->type === 'night' ? 'bg-indigo-50 text-indigo-700' : 'bg-amber-50 text-amber-700' }}">
                                                <span>{{ $emp->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                                                <span>{{ $emp->shift->name }}</span>
                                            </span>
                                        @else
                                            <span class="text-slate-400 italic">None</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center align-middle whitespace-nowrap">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $emp->status === 'active' ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-800 border-slate-200' }}">
                                            {{ ucfirst($emp->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right align-middle whitespace-nowrap">
                                        <a href="{{ route('staff.employees.show', $emp) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-[#E4262A] text-slate-700 hover:text-white text-xs font-bold transition-all shadow-2xs min-h-[32px]">
                                            <span>Inspect</span>
                                            <span>&rarr;</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-slate-400">No employees found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($employees->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $employees->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
