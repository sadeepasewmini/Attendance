<x-app-layout>
    <x-slot name="header">Staff Monitors Management</x-slot>

    <x-page-banner
        title="Staff Monitoring Accounts"
        subtitle="Manage supervisory staff members with display-only monitoring access to attendance & reports"
        icon="users"
        badge="Access Control"
        badge-icon="shield-check"
    >
        <x-slot:actions>
            <a href="{{ route('admin.staff.create') }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white text-[#E4262A] hover:bg-white/90 text-xs font-black shadow-lg shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 text-[#E4262A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Add Staff Member</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <!-- Search bar -->
    <div class="bg-white p-4 sm:p-5 rounded-3xl border border-slate-200 mb-6 shadow-sm">
        <form action="{{ route('admin.staff.index') }}" method="GET" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, code, designation, email..." class="flex-1 px-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 sm:flex-initial py-2 px-5 bg-[#E4262A] hover:bg-[#c91f23] text-white rounded-xl text-xs font-bold shadow-sm shadow-[#E4262A]/20 transition-colors whitespace-nowrap">Search</button>
                @if(request('search'))
                    <a href="{{ route('admin.staff.index') }}" class="py-2 px-3 text-xs font-bold text-slate-500 hover:text-slate-800 whitespace-nowrap">Clear</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Staff Cards / Table Container -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        
        <!-- Mobile Cards (< md) -->
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($staffList as $staff)
                <div class="p-4 space-y-3 hover:bg-slate-50/50 transition-colors">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <img src="{{ $staff->user->avatar_url }}" alt="{{ $staff->user->name }}" class="w-10 h-10 rounded-2xl object-cover ring-2 ring-slate-100 shadow-2xs shrink-0">
                            <div class="min-w-0">
                                <p class="font-black text-slate-900 text-xs sm:text-sm block truncate">{{ $staff->user->name }}</p>
                                <p class="text-[11px] text-slate-400 font-mono truncate">{{ $staff->user->email }}</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black whitespace-nowrap shrink-0 {{ $staff->user->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                            {{ ucfirst($staff->user->status) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50/80 p-3 rounded-2xl border border-slate-100">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Staff Code</span>
                            <span class="font-mono font-bold text-slate-800 text-xs">{{ $staff->staff_code }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Designation</span>
                            <span class="font-medium text-slate-800 text-xs truncate block">{{ $staff->designation }}</span>
                        </div>
                        <div class="col-span-2 pt-1 border-t border-slate-200/50">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Contact Phone</span>
                            <span class="text-slate-600 font-mono text-xs">{{ $staff->phone ?? $staff->user->phone ?? 'N/A' }}</span>
                        </div>
                    </div>

                    <div class="pt-1 flex items-center justify-end gap-2 border-t border-slate-100">
                        <a href="{{ route('admin.staff.edit', $staff) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                            <x-icon name="pencil" class="w-3.5 h-3.5" />
                            <span>Edit</span>
                        </a>
                        <form action="{{ route('admin.staff.destroy', $staff) }}" method="POST" onsubmit="return confirm('Delete this staff user?');" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-1.5 rounded-xl border border-slate-200 hover:border-rose-200 text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer" title="Delete Staff">
                                <x-icon name="trash-2" class="w-3.5 h-3.5" />
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-slate-400 text-xs">
                    <p class="font-bold text-slate-700">No staff members found.</p>
                </div>
            @endforelse
        </div>

        <!-- Desktop Table (>= md) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full min-w-[800px] text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="min-w-[220px] px-6 py-4 text-left align-middle whitespace-nowrap">Staff Member</th>
                        <th class="min-w-[120px] px-6 py-4 text-center align-middle whitespace-nowrap">Staff Code</th>
                        <th class="min-w-[160px] px-6 py-4 text-left align-middle whitespace-nowrap">Designation</th>
                        <th class="min-w-[140px] px-6 py-4 text-left align-middle whitespace-nowrap">Contact Phone</th>
                        <th class="min-w-[100px] px-6 py-4 text-center align-middle whitespace-nowrap">Status</th>
                        <th class="min-w-[100px] px-6 py-4 text-right align-middle whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($staffList as $staff)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="min-w-[220px] px-6 py-4 align-middle whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $staff->user->avatar_url }}" alt="{{ $staff->user->name }}" class="w-9 h-9 rounded-2xl object-cover ring-2 ring-slate-100 shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate">{{ $staff->user->name }}</p>
                                        <p class="text-[11px] text-slate-400 font-mono truncate">{{ $staff->user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="min-w-[120px] px-6 py-4 font-mono font-bold text-slate-700 text-center align-middle whitespace-nowrap">{{ $staff->staff_code }}</td>
                            <td class="min-w-[160px] px-6 py-4 font-medium text-slate-800 align-middle whitespace-nowrap">{{ $staff->designation }}</td>
                            <td class="min-w-[140px] px-6 py-4 text-slate-600 align-middle whitespace-nowrap">{{ $staff->phone ?? $staff->user->phone ?? 'N/A' }}</td>
                            <td class="min-w-[100px] px-6 py-4 text-center align-middle whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold whitespace-nowrap shrink-0 {{ $staff->user->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ ucfirst($staff->user->status) }}
                                </span>
                            </td>
                            <td class="min-w-[100px] px-6 py-4 text-right align-middle whitespace-nowrap">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.staff.edit', $staff) }}" class="p-1.5 text-slate-400 hover:text-[#E4262A] hover:bg-red-50 rounded-lg transition-colors" title="Edit Staff">
                                        <x-icon name="pencil" class="w-4 h-4" />
                                    </a>
                                    <form action="{{ route('admin.staff.destroy', $staff) }}" method="POST" onsubmit="return confirm('Delete this staff user?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer" title="Delete Staff">
                                            <x-icon name="trash-2" class="w-4 h-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">No staff members found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($staffList->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $staffList->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
