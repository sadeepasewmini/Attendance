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
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white text-[#E4262A] hover:bg-white/90 text-xs font-black shadow-lg shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                <svg class="w-4 h-4 text-[#E4262A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Add Staff Member</span>
            </a>
        </x-slot:actions>
    </x-page-banner>

    <!-- Search bar -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200 mb-6 shadow-sm">
        <form action="{{ route('admin.staff.index') }}" method="GET" class="flex items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, code, designation, email..." class="flex-1 px-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
            <button type="submit" class="py-2 px-5 bg-[#E4262A] hover:bg-[#c91f23] text-white rounded-xl text-xs font-bold shadow-sm shadow-[#E4262A]/20 transition-colors">Search</button>
            @if(request('search'))
                <a href="{{ route('admin.staff.index') }}" class="py-2 px-3 text-xs text-slate-500 hover:text-slate-800">Clear</a>
            @endif
        </form>
    </div>

    <!-- Staff Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Staff Member</th>
                        <th class="px-6 py-4 text-center align-middle">Staff Code</th>
                        <th class="px-6 py-4 text-left align-middle">Designation</th>
                        <th class="px-6 py-4 text-left align-middle">Contact Phone</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                        <th class="px-6 py-4 text-right align-middle">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($staffList as $staff)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-6 py-4 align-middle">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $staff->user->avatar_url }}" alt="" class="w-9 h-9 rounded-full object-cover ring-2 ring-slate-100">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $staff->user->name }}</p>
                                        <p class="text-[11px] text-slate-400 font-mono">{{ $staff->user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-mono font-bold text-slate-700 text-center align-middle">{{ $staff->staff_code }}</td>
                            <td class="px-6 py-4 font-medium text-slate-800 align-middle">{{ $staff->designation }}</td>
                            <td class="px-6 py-4 text-slate-600 align-middle">{{ $staff->phone ?? $staff->user->phone ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $staff->user->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ ucfirst($staff->user->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right align-middle">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.staff.edit', $staff) }}" class="p-1.5 text-slate-400 hover:text-brand-600 hover:bg-slate-100 rounded-lg transition-colors" title="Edit Staff">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    </a>
                                    <form action="{{ route('admin.staff.destroy', $staff) }}" method="POST" onsubmit="return confirm('Delete this staff user?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Delete Staff">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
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
