<x-app-layout>
    <x-slot name="header">Overtime Management</x-slot>

    <!-- Top Action Header -->
    <x-page-banner
        title="Overtime Hours & Approvals"
        subtitle="Track and approve overtime hours worked beyond scheduled shift limits"
        badge="Overtime Ledger"
    >
        <x-slot:actions>
            <button onclick="document.getElementById('recordOvertimeModal').classList.remove('hidden')" type="button" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-[#F4F6F8] text-[#C71D21] text-xs font-black shadow-md shadow-black/10 transition-all duration-200 hover:scale-105 active:scale-95 border border-white/80 cursor-pointer">
                <x-icon name="plus" class="w-3.5 h-3.5 text-[#C71D21]" stroke-width="2.5" />
                <span>Record Manual Overtime</span>
            </button>
        </x-slot:actions>
    </x-page-banner>

    <!-- OVERTIME SUMMARY CARDS -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-purple-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-purple-700">Today's Overtime</span>
            <p class="text-2xl font-black text-purple-700 mt-1">{{ number_format($stats['today'], 1) }} hrs</p>
            <span class="text-[11px] text-slate-400">Current day total</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-[#DDE4E9] shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-400">This Week</span>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['week'], 1) }} hrs</p>
            <span class="text-[11px] text-slate-400">Weekly total</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-[#DDE4E9] shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-400">This Month</span>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['month'], 1) }} hrs</p>
            <span class="text-[11px] text-slate-400">Monthly total</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-[#DDE4E9] shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-400">All-Time Logged</span>
            <p class="text-2xl font-black text-[#C71D21] mt-1">{{ number_format($stats['total'], 1) }} hrs</p>
            <span class="text-[11px] text-slate-400">Approved cumulative</span>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-5 rounded-2xl border border-[#DDE4E9] mb-6 shadow-sm">
        <form action="{{ route('admin.overtime.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-5 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search reason or notes..." class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Employee</label>
                <select name="employee_id" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs">
                    <option value="">All Employees</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" {{ request('employee_id') == $e->id ? 'selected' : '' }}>{{ $e->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Shift</label>
                <select name="shift_id" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs">
                    <option value="">All Shifts</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                            {{ $s->type === 'night' ? '🌙' : '🌞' }} {{ $s->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1.5">Status</label>
                <select name="status" class="w-full px-3 py-2 bg-[#F4F6F8] border border-[#DDE4E9] rounded-xl text-xs">
                    <option value="">All Statuses</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-[#C71D21] hover:bg-[#9F1619] text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer">Filter</button>
                @if(request()->hasAny(['search', 'employee_id', 'shift_id', 'status', 'date']))
                    <a href="{{ route('admin.overtime.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Overtime Table -->
    <div class="bg-white rounded-2xl border border-[#DDE4E9] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm font-medium text-[#16232B]">
                <thead class="bg-[#F4F6F8] text-slate-500 font-bold uppercase tracking-wider border-b border-[#DDE4E9]">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Date</th>
                        <th class="px-6 py-4 text-left align-middle">Employee</th>
                        <th class="px-6 py-4 text-left align-middle">Shift</th>
                        <th class="px-6 py-4 text-center align-middle">Regular Hours</th>
                        <th class="px-6 py-4 text-center align-middle">Overtime Hours</th>
                        <th class="px-6 py-4 text-left align-middle">Reason / Notes</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                        <th class="px-6 py-4 text-right align-middle">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DDE4E9]">
                    @forelse($overtimes as $ot)
                        <tr class="hover:bg-[#F4F6F8]">
                            <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">{{ $ot->date->format('M d, Y') }}</td>
                            <td class="px-6 py-4 align-middle">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $ot->employee?->avatar_url ?? \App\Services\AvatarService::createSvgDataUri($ot->employee?->full_name ?? 'Employee') }}" alt="" class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $ot->employee?->full_name ?? 'Employee' }}</p>
                                        <p class="text-[11px] text-slate-400 font-mono">{{ $ot->employee?->employee_id ?? 'N/A' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-medium text-slate-700 align-middle">
                                <span>{{ ($ot->shift?->type ?? 'day') === 'night' ? '🌙' : '🌞' }}</span>
                                {{ $ot->shift?->name ?? 'Standard Shift' }}
                            </td>
                            <td class="px-6 py-4 font-mono text-slate-600 text-center align-middle">{{ $ot->regular_hours }} hrs</td>
                            <td class="px-6 py-4 font-mono font-bold text-purple-700 text-center align-middle">+{{ $ot->overtime_hours }} hrs</td>
                            <td class="px-6 py-4 text-slate-600 max-w-xs truncate align-middle" title="{{ $ot->reason }}">{{ $ot->reason ?? 'Shift extension' }}</td>
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $ot->status === 'approved' ? 'bg-purple-100 text-purple-800 border border-purple-300' : ($ot->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ ucfirst($ot->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right align-middle">
                                <div class="flex items-center justify-end gap-2">
                                    @if($ot->status !== 'approved')
                                        <form action="{{ route('admin.overtime.updateStatus', $ot) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="approved">
                                            <button type="button" 
                                                    data-confirm-modal
                                                    data-variant="success"
                                                    data-icon="log-in"
                                                    data-title="Approve overtime?"
                                                    data-message="Approve {{ $ot->overtime_hours }} overtime hour(s) for {{ addslashes($ot->employee?->full_name ?? 'this employee') }}? The hours will be credited to overtime pay."
                                                    data-confirm-text="Approve Overtime"
                                                    data-cancel-text="Cancel"
                                                    data-employee-name="{{ $ot->employee?->full_name }}"
                                                    data-employee-code="{{ $ot->employee?->employee_id }}"
                                                    data-employee-title="{{ $ot->employee?->job_position }}"
                                                    class="px-2.5 py-1 rounded-lg bg-purple-600 hover:bg-purple-500 text-white text-[11px] font-bold cursor-pointer">
                                                Approve
                                            </button>
                                        </form>
                                    @endif

                                    <form action="{{ route('admin.overtime.destroy', $ot) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" 
                                                data-confirm-modal
                                                data-variant="danger"
                                                data-icon="trash-2"
                                                data-title="Delete overtime record?"
                                                data-message="Delete overtime record for {{ addslashes($ot->employee?->full_name ?? 'this employee') }} on {{ $ot->date->format('M d, Y') }}? This removes the entry permanently."
                                                data-confirm-text="Delete Record"
                                                data-cancel-text="Cancel"
                                                data-employee-name="{{ $ot->employee?->full_name }}"
                                                data-employee-code="{{ $ot->employee?->employee_id }}"
                                                data-employee-title="{{ $ot->employee?->job_position }}"
                                                class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer" 
                                                title="Delete overtime record">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-500">
                                <div class="max-w-sm mx-auto">
                                    <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2">
                                        <x-icon name="clock" class="w-5 h-5" />
                                    </div>
                                    <p class="font-bold text-slate-700">No overtime records yet</p>
                                    <p class="text-xs text-slate-500 mt-1">Overtime logged beyond regular shift hours will appear here for review. You can also record manual overtime above.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($overtimes->hasPages())
            <div class="p-4 border-t border-[#DDE4E9]">
                {{ $overtimes->links() }}
            </div>
        @endif
    </div>

    <!-- RECORD OVERTIME MODAL -->
    <div id="recordOvertimeModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-[#DDE4E9]">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900">Record Overtime</h3>
                <button type="button" onclick="document.getElementById('recordOvertimeModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
            </div>

            <form action="{{ route('admin.overtime.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Employee *</label>
                    <select name="employee_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs">
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}">{{ $e->full_name }} ({{ $e->employee_id }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Shift *</label>
                    <select name="shift_id" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs">
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Date *</label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Overtime Hours *</label>
                        <input type="number" step="0.25" name="overtime_hours" value="1.5" required class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs font-mono">
                    </div>
                </div>

                <input type="hidden" name="regular_hours" value="8.00">
                <input type="hidden" name="status" value="approved">

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Reason / Project *</label>
                    <textarea name="reason" rows="2" required placeholder="Reason for working overtime hours..." class="w-full px-3.5 py-2.5 bg-[#F4F6F8] border border-slate-300 rounded-xl text-xs"></textarea>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3">
                    <button type="button" onclick="document.getElementById('recordOvertimeModal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#C71D21] hover:bg-[#9F1619] text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer">Log Overtime</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
