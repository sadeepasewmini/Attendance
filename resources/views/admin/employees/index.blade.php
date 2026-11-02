<x-app-layout>
    <x-slot name="header">Employee Management</x-slot>

    <!-- Top Action Header -->
    <x-page-banner
        title="Active Employee Roster"
        subtitle="Manage employee accounts, shift assignments, and profile records"
        icon="users"
        badge="Employee Management"
    >
        <x-slot:actions>
            <a href="{{ route('admin.employees.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-[#E4262A] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer whitespace-nowrap shrink-0">
                <x-icon name="plus" class="w-3.5 h-3.5 text-[#E4262A]" stroke-width="2.5" />
                <span>Add New Employee</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <!-- Filters & Search Bar -->
    <div class="bg-white p-4 sm:p-5 rounded-3xl border border-slate-200/90 mb-6 shadow-sm">
        <form action="{{ route('admin.employees.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider">Search Employee</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, ID, Job position..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider">Assigned Shift</label>
                <select name="shift_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    <option value="">All Shifts</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                            {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1.5 tracking-wider">Status</label>
                <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>🟢 Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>⚪ Inactive</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>🔴 Suspended</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-[#E4262A] hover:bg-[#C91F23] text-white rounded-xl text-xs font-bold shadow-sm shadow-red-500/20 transition-all cursor-pointer whitespace-nowrap">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'shift_id', 'status']))
                    <a href="{{ route('admin.employees.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 transition-colors whitespace-nowrap">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Employees Card / Table Container -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden mb-8">
        
        <!-- Mobile Cards (< md) -->
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($employees as $emp)
                <div class="p-4 space-y-3 hover:bg-slate-50/50 transition-colors">
                    <!-- Top row: Avatar, Name, ID & Status -->
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <img src="{{ $emp->avatar_url }}" alt="{{ $emp->full_name }}" class="w-10 h-10 rounded-2xl object-cover ring-2 ring-slate-100 shadow-2xs shrink-0">
                            <div class="min-w-0">
                                <a href="{{ route('admin.employees.show', $emp) }}" class="font-black text-slate-900 hover:text-[#E4262A] text-xs sm:text-sm block truncate transition-colors">
                                    {{ $emp->full_name }}
                                </a>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="text-[11px] font-mono font-bold text-slate-500 whitespace-nowrap">{{ $emp->employee_id }}</span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="text-[11px] font-semibold text-slate-600 truncate">{{ $emp->job_position }}</span>
                                </div>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black whitespace-nowrap shrink-0 {{ $emp->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($emp->status === 'suspended' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-600 border border-slate-200') }}">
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
                                <span class="text-slate-400 text-xs italic">No shift assigned</span>
                            @endif
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Contact</span>
                            <span class="text-slate-800 text-xs font-medium block truncate">{{ $emp->email }}</span>
                            <span class="text-[11px] text-slate-500 font-mono block mt-0.5">{{ $emp->phone ?? 'No phone' }}</span>
                        </div>
                    </div>

                    <!-- Actions Bar -->
                    <div class="pt-1 flex items-center justify-between gap-2 border-t border-slate-100">
                        <span class="text-[10px] text-slate-400">Joined {{ $emp->joining_date->format('M d, Y') }}</span>
                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('admin.employees.show', $emp) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors" title="View Profile">
                                <x-icon name="eye" class="w-3.5 h-3.5" />
                                <span>Profile</span>
                            </a>
                            <a href="{{ route('admin.employees.edit', $emp) }}" class="p-1.5 rounded-xl border border-slate-200 hover:border-red-200 text-slate-500 hover:text-[#E4262A] hover:bg-red-50 transition-colors" title="Edit Employee">
                                <x-icon name="pencil" class="w-3.5 h-3.5" />
                            </a>
                            <form action="{{ route('admin.employees.destroy', $emp) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this employee?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 rounded-xl border border-slate-200 hover:border-rose-200 text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer" title="Delete Employee">
                                    <x-icon name="trash-2" class="w-3.5 h-3.5" />
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-slate-500 text-xs">
                    <p class="font-bold text-slate-700">No employees found</p>
                    <p class="text-slate-400 text-[11px] mt-1">No active employee profiles match the specified filters.</p>
                </div>
            @endforelse
        </div>

        <!-- Desktop Table (>= md) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50 text-slate-600 font-extrabold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="min-w-[240px] px-6 py-4 text-left align-middle whitespace-nowrap">Employee</th>
                        <th class="min-w-[180px] px-6 py-4 text-left align-middle whitespace-nowrap">Contact</th>
                        <th class="min-w-[160px] px-6 py-4 text-left align-middle whitespace-nowrap">Job Position</th>
                        <th class="min-w-[160px] px-6 py-4 text-left align-middle whitespace-nowrap">Assigned Shift</th>
                        <th class="min-w-[110px] px-6 py-4 text-center align-middle whitespace-nowrap">Status</th>
                        <th class="min-w-[120px] px-6 py-4 text-right align-middle whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($employees as $emp)
                        <tr class="hover:bg-red-50/20 transition-colors group">
                            <td class="min-w-[240px] px-6 py-4 align-middle whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $emp->avatar_url }}" alt="{{ $emp->full_name }}" class="w-9 h-9 rounded-2xl object-cover ring-2 ring-slate-100 group-hover:ring-red-200 shadow-2xs transition-all shrink-0">
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.employees.show', $emp) }}" class="font-black text-slate-900 hover:text-[#E4262A] block truncate transition-colors">
                                            {{ $emp->full_name }}
                                        </a>
                                        <span class="text-[11px] text-slate-500 font-mono font-bold">{{ $emp->employee_id }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="min-w-[180px] px-6 py-4 align-middle whitespace-nowrap">
                                <p class="text-slate-900 font-medium">{{ $emp->email }}</p>
                                <p class="text-[11px] text-slate-500 font-mono">{{ $emp->phone ?? 'N/A' }}</p>
                            </td>
                            <td class="min-w-[160px] px-6 py-4 align-middle whitespace-nowrap">
                                <span class="font-bold text-slate-900">{{ $emp->job_position }}</span>
                                <span class="block text-[11px] text-slate-500">Joined {{ $emp->joining_date->format('M d, Y') }}</span>
                            </td>
                            <td class="min-w-[160px] px-6 py-4 align-middle whitespace-nowrap">
                                @if($emp->shift)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-black whitespace-nowrap shrink-0 {{ $emp->shift->type === 'night' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        <span>{{ $emp->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                                        <span>{{ $emp->shift->name }}</span>
                                    </span>
                                    <span class="block text-[10px] text-slate-500 font-mono mt-0.5">{{ $emp->shift->formatted_start_time }} - {{ $emp->shift->formatted_end_time }}</span>
                                @else
                                    <span class="text-slate-400 italic">No shift assigned</span>
                                @endif
                            </td>
                            <td class="min-w-[110px] px-6 py-4 text-center align-middle whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-black whitespace-nowrap shrink-0 {{ $emp->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($emp->status === 'suspended' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-600 border border-slate-200') }}">
                                    {{ ucfirst($emp->status) }}
                                </span>
                            </td>
                            <td class="min-w-[120px] px-6 py-4 text-right align-middle whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.employees.show', $emp) }}" class="p-2 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-xl transition-colors" title="View Profile">
                                        <x-icon name="eye" class="w-4 h-4" />
                                    </a>
                                    <a href="{{ route('admin.employees.edit', $emp) }}" class="p-2 text-slate-400 hover:text-[#E4262A] hover:bg-red-50 rounded-xl transition-colors" title="Edit Employee">
                                        <x-icon name="pencil" class="w-4 h-4" />
                                    </a>
                                    <form action="{{ route('admin.employees.destroy', $emp) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this employee?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-colors cursor-pointer" title="Delete Employee">
                                            <x-icon name="trash-2" class="w-4 h-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500 text-xs">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                        👥
                                    </div>
                                    <p class="font-bold text-slate-700">No employees found</p>
                                    <p class="text-slate-400 text-[11px]">No active employee profiles match the specified filters.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->hasPages())
            <div class="p-4 border-t border-slate-200 bg-slate-50">
                {{ $employees->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
