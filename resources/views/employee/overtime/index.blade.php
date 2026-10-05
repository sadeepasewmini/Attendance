<x-app-layout>
    <x-slot name="header">My Overtime History</x-slot>

    <!-- Top Action Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Personal Overtime Records</h2>
            <p class="text-xs text-slate-500">Track approved overtime hours logged beyond your regular shift schedule</p>
        </div>
        <span class="px-3 py-1 rounded-full bg-purple-100 text-purple-800 text-xs font-bold">
            Total Overtime: {{ number_format($stats['total'], 1) }} hrs
        </span>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-purple-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-purple-700">Total Approved Overtime</span>
            <p class="text-2xl font-black text-purple-700 mt-1">{{ number_format($stats['total'], 1) }} hrs</p>
            <span class="text-[11px] text-slate-400">Cumulative logged</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-400">This Month's Overtime</span>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['month'], 1) }} hrs</p>
            <span class="text-[11px] text-slate-400">Current calendar month</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-400">Overtime Sessions</span>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ $stats['count'] }} Times</p>
            <span class="text-[11px] text-slate-400">Approved shift extensions</span>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200 mb-6 shadow-sm">
        <form action="{{ route('employee.overtime.index') }}" method="GET" class="flex items-center gap-3">
            <label class="text-xs font-bold text-slate-500">Filter by Month:</label>
            <input type="month" name="month" value="{{ request('month') }}" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
            <button type="submit" class="py-2 px-4 bg-[#E4262A] hover:bg-[#c91f23] text-white rounded-xl text-xs font-bold shadow-sm shadow-[#E4262A]/20 transition-all">Filter</button>
            @if(request('month'))
                <a href="{{ route('employee.overtime.index') }}" class="py-2 px-3 text-xs text-slate-500 hover:text-slate-800">Clear</a>
            @endif
        </form>
    </div>

    <!-- Overtime Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Date</th>
                        <th class="px-6 py-4 text-left align-middle">Shift</th>
                        <th class="px-6 py-4 text-center align-middle">Regular Shift Hours</th>
                        <th class="px-6 py-4 text-center align-middle">Overtime Hours</th>
                        <th class="px-6 py-4 text-left align-middle">Reason</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($overtimes as $ot)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">{{ $ot->date->format('M d, Y') }}</td>
                            <td class="px-6 py-4 align-middle">{{ $ot->shift->name ?? 'N/A' }}</td>
                            <td class="px-6 py-4 font-mono text-slate-600 text-center align-middle">{{ $ot->regular_hours }} hrs</td>
                            <td class="px-6 py-4 font-mono font-bold text-purple-700 text-center align-middle">+{{ $ot->overtime_hours }} hrs</td>
                            <td class="px-6 py-4 text-slate-600 max-w-xs truncate align-middle">{{ $ot->reason ?? 'Extended coverage' }}</td>
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $ot->status === 'approved' ? 'bg-purple-100 text-purple-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ ucfirst($ot->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">No overtime records logged.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($overtimes->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $overtimes->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
