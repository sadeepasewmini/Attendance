<x-app-layout>
    <x-slot name="header">Staff &bull; Employee Roster</x-slot>

    <x-page-banner
        title="Employee Directory (Read-Only)"
        subtitle="Monitor active employees and their assigned working shifts"
        icon="users"
        badge="Staff Directory"
    >
        <x-slot:actions>
            <span class="px-3.5 py-2 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 text-white text-xs font-bold whitespace-nowrap shrink-0">
                Total Active: <strong class="font-mono text-white">{{ $employees->total() }}</strong>
            </span>
        </x-slot:actions>
    </x-page-banner>

    <!-- Search & Filters -->
    <div class="bg-white p-4 sm:p-5 rounded-3xl border border-slate-200 mb-6 shadow-sm">
        <form action="{{ route('staff.employees.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Search Employee</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, ID, Job..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Shift</label>
                <select name="shift_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    <option value="">All Shifts</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                            {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-[#E4262A] hover:bg-[#c91f23] text-white rounded-xl text-xs font-bold shadow-sm shadow-[#E4262A]/20 transition-colors whitespace-nowrap">Search Roster</button>
                @if(request()->hasAny(['search', 'shift_id']))
                    <a href="{{ route('staff.employees.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition-colors whitespace-nowrap">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Employee Cards / Table Container -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        
        <!-- Mobile Cards (< md) -->
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($employees as $emp)
                <div class="p-4 space-y-3 hover:bg-slate-50/50 transition-colors">
                    <!-- Top row: Avatar, Name, ID & Status -->
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <img src="{{ $emp->avatar_url }}" alt="{{ $emp->full_name }}" class="w-10 h-10 rounded-2xl object-cover ring-2 ring-slate-100 shadow-2xs shrink-0">
                            <div class="min-w-0">
                                <a href="{{ route('staff.employees.show', $emp) }}" class="font-bold text-slate-900 hover:text-[#E4262A] text-xs sm:text-sm block truncate transition-colors">
                                    {{ $emp->full_name }}
                                </a>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="text-[11px] font-mono font-bold text-slate-400 whitespace-nowrap">{{ $emp->employee_id }}</span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="text-[11px] font-semibold text-slate-600 truncate">{{ $emp->job_position }}</span>
                                </div>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold whitespace-nowrap shrink-0 {{ $emp->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                            {{ ucfirst($emp->status) }}
                        </span>
                    </div>

                    <!-- Details grid: Shift & Contact -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs bg-slate-50/80 p-3 rounded-2xl border border-slate-100">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Assigned Shift</span>
                            @if($emp->shift)
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="text-xs">{{ $emp->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                                    <span class="font-bold text-slate-800 text-xs truncate">{{ $emp->shift->name }}</span>
                                </div>
                                <span class="text-[10px] text-slate-500 font-mono block mt-0.5">{{ $emp->shift->formatted_start_time }} - {{ $emp->shift->formatted_end_time }}</span>
                            @else
                                <span class="text-slate-400 text-xs italic">None</span>
                            @endif
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Contact</span>
                            <span class="text-slate-800 text-xs font-medium block truncate">{{ $emp->email }}</span>
                            <span class="text-[11px] text-slate-500 font-mono block mt-0.5">{{ $emp->phone ?? 'N/A' }}</span>
                        </div>
                    </div>

                    <!-- Actions Bar -->
                    <div class="pt-1 flex items-center justify-end border-t border-slate-100">
                        <a href="{{ route('staff.employees.show', $emp) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-[#E4262A] text-slate-700 hover:text-white text-xs font-bold transition-all shadow-2xs">
                            <span>Inspect Profile</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-slate-400 text-xs">
                    <p class="font-bold text-slate-700">No employees found</p>
                </div>
            @endforelse
        </div>

        <!-- Desktop Table (>= md) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full min-w-[800px] text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="min-w-[220px] px-6 py-4 text-left align-middle whitespace-nowrap">Employee</th>
                        <th class="min-w-[180px] px-6 py-4 text-left align-middle whitespace-nowrap">Contact</th>
                        <th class="min-w-[160px] px-6 py-4 text-left align-middle whitespace-nowrap">Job Position</th>
                        <th class="min-w-[160px] px-6 py-4 text-left align-middle whitespace-nowrap">Assigned Shift</th>
                        <th class="min-w-[110px] px-6 py-4 text-center align-middle whitespace-nowrap">Status</th>
                        <th class="min-w-[110px] px-6 py-4 text-right align-middle whitespace-nowrap">View Profile</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($employees as $emp)
                        <tr class="hover:bg-slate-50/60">
                            <td class="min-w-[220px] px-6 py-4 align-middle whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $emp->avatar_url }}" alt="" class="w-9 h-9 rounded-2xl object-cover ring-1 ring-slate-200 shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate">{{ $emp->full_name }}</p>
                                        <p class="text-[11px] text-slate-400 font-mono font-bold">{{ $emp->employee_id }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="min-w-[180px] px-6 py-4 align-middle whitespace-nowrap">
                                <p class="text-slate-800 font-medium">{{ $emp->email }}</p>
                                <p class="text-[11px] text-slate-400 font-mono">{{ $emp->phone ?? 'N/A' }}</p>
                            </td>
                            <td class="min-w-[160px] px-6 py-4 font-semibold text-slate-800 align-middle whitespace-nowrap">{{ $emp->job_position }}</td>
                            <td class="min-w-[160px] px-6 py-4 align-middle whitespace-nowrap">
                                @if($emp->shift)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold whitespace-nowrap shrink-0 {{ $emp->shift->type === 'night' ? 'bg-indigo-50 text-indigo-700' : 'bg-amber-50 text-amber-700' }}">
                                        <span>{{ $emp->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                                        <span>{{ $emp->shift->name }}</span>
                                    </span>
                                @else
                                    <span class="text-slate-400 italic">None</span>
                                @endif
                            </td>
                            <td class="min-w-[110px] px-6 py-4 text-center align-middle whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold whitespace-nowrap shrink-0 {{ $emp->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                                    {{ ucfirst($emp->status) }}
                                </span>
                            </td>
                            <td class="min-w-[110px] px-6 py-4 text-right align-middle whitespace-nowrap">
                                <a href="{{ route('staff.employees.show', $emp) }}" class="px-3 py-1 rounded-xl bg-slate-100 hover:bg-[#E4262A] text-slate-700 hover:text-white text-xs font-bold transition-all shadow-2xs whitespace-nowrap shrink-0">
                                    Inspect &rarr;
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

        @if($employees->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $employees->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
