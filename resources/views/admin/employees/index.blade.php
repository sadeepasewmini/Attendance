<x-app-layout>
    <x-slot name="header">Employee Management</x-slot>

    <!-- Consistent Page Header -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#032E42] text-white">
                    Operations Console
                </span>
                <span class="text-xs font-bold text-[#4B5C66]">&bull; {{ $employees->total() }} Employees</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-[#16232B] tracking-tight font-display">
                Active Employee Roster
            </h1>
            <p class="text-xs text-[#4B5C66] mt-0.5">
                Manage employee accounts, shift assignments, and profile records
            </p>
        </div>
        <div class="shrink-0">
            <a href="{{ route('admin.employees.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#C71D21] hover:bg-[#9F1619] text-white text-xs font-bold shadow-sm transition-all duration-150 hover:scale-[1.02] active:scale-[0.98] cursor-pointer min-h-[42px]">
                <x-icon name="plus" class="w-4 h-4 text-white" stroke-width="2.5" />
                <span>Add New Employee</span>
            </a>
        </div>
    </div>

    <!-- Filters & Search Bar -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#DDE4E9] mb-6 shadow-xs">
        <form action="{{ route('admin.employees.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase text-[#4B5C66] mb-1.5 tracking-wider">Search Employee</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, ID, Job position..." class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 placeholder-slate-400 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-[#4B5C66] mb-1.5 tracking-wider">Assigned Shift</label>
                <select name="shift_id" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                    <option value="">All Shifts</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                            {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-[#4B5C66] mb-1.5 tracking-wider">Status</label>
                <select name="status" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C71D21]">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>🟢 Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>⚪ Inactive</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>🔴 Suspended</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-[#C71D21] hover:bg-[#9F1619] text-white rounded-xl text-xs font-bold shadow-xs transition-all cursor-pointer">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'shift_id', 'status']))
                    <a href="{{ route('admin.employees.index') }}" class="py-2 px-3 bg-[#F4F6F8] hover:bg-slate-200 text-[#16232B] rounded-xl text-xs font-bold border border-[#DDE4E9] transition-colors">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Employees Table -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-xs overflow-hidden mb-8">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm font-medium text-[#16232B]">
                <thead class="bg-[#F4F6F8]/70 text-[#4B5C66] text-xs font-semibold uppercase tracking-wider border-b border-[#DDE4E9]">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Employee</th>
                        <th class="px-6 py-4 text-left align-middle">Contact</th>
                        <th class="px-6 py-4 text-left align-middle">Job Position</th>
                        <th class="px-6 py-4 text-left align-middle">Assigned Shift</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                        <th class="px-6 py-4 text-right align-middle">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DDE4E9]">
                    @forelse($employees as $emp)
                        <tr class="hover:bg-[#F4F6F8]/60 transition-colors group">
                            <td class="px-6 py-4 align-middle">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $emp->avatar_url }}" alt="" class="w-9 h-9 rounded-2xl object-cover ring-2 ring-slate-100 group-hover:ring-red-200 shadow-2xs transition-all">
                                    <div>
                                        <a href="{{ route('admin.employees.show', $emp) }}" class="font-black text-[#16232B] hover:text-[#C71D21] block truncate transition-colors">
                                            {{ $emp->full_name }}
                                        </a>
                                        <span class="text-[11px] text-[#4B5C66] font-mono">{{ $emp->employee_id }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                <p class="text-[#16232B] font-medium">{{ $emp->email }}</p>
                                <p class="text-[11px] text-[#4B5C66]">{{ $emp->phone ?? 'N/A' }}</p>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                <span class="font-bold text-[#16232B]">{{ $emp->job_position }}</span>
                                <span class="block text-[11px] text-[#4B5C66]">Joined {{ $emp->joining_date->format('M d, Y') }}</span>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                @if($emp->shift)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-black {{ $emp->shift->type === 'night' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        <span>{{ $emp->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                                        <span>{{ $emp->shift->name }}</span>
                                    </span>
                                    <span class="block text-[10px] text-[#4B5C66] font-mono mt-0.5">{{ $emp->shift->formatted_start_time }} - {{ $emp->shift->formatted_end_time }}</span>
                                @else
                                    <span class="text-slate-400 italic">No shift assigned</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-black {{ $emp->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($emp->status === 'suspended' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-600 border border-[#DDE4E9]') }}">
                                    {{ ucfirst($emp->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right align-middle">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.employees.show', $emp) }}" class="p-2 text-slate-400 hover:text-slate-700 hover:bg-[#F4F6F8] rounded-xl transition-colors" title="View Profile">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                    <a href="{{ route('admin.employees.edit', $emp) }}" class="p-2 text-slate-400 hover:text-[#C71D21] hover:bg-red-50 rounded-xl transition-colors" title="Edit Employee">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    </a>
                                    <form action="{{ route('admin.employees.destroy', $emp) }}" method="POST" onsubmit="return confirm('Delete employee record for {{ addslashes($emp->full_name) }} ({{ $emp->employee_id }})? This will deactivate their user access and remove their profile.');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 text-[#C71D21] hover:text-[#9F1619] hover:bg-[#FDE8E8] rounded-xl transition-colors cursor-pointer" title="Delete Employee">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-[#4B5C66] text-xs">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-[#F4F6F8] border border-[#DDE4E9] text-slate-400 flex items-center justify-center mx-auto text-xl">
                                        👥
                                    </div>
                                    <p class="font-bold text-slate-700">No employees found</p>
                                    <p class="text-slate-500 text-[11px]">Add a new employee using the button above to populate the workforce roster.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->hasPages())
            <div class="p-4 border-t border-[#DDE4E9] bg-[#F4F6F8]/50">
                {{ $employees->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
