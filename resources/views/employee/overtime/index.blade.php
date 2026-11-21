<x-app-layout>
    <x-slot name="header">My Overtime History</x-slot>

    <div class="space-y-6 w-full max-w-full min-w-0">
        <x-page-banner
            title="Personal Overtime Records"
            subtitle="Track approved overtime hours logged beyond your regular shift schedule"
            icon="clock"
            badge="Overtime Ledger"
        >
            <x-slot:actions>
                <div class="px-3.5 py-2 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 text-white text-xs font-bold min-h-[38px] flex items-center">
                    <span>Total Overtime: <strong class="font-mono text-white tabular-nums">{{ number_format($stats['total'], 1) }} hrs</strong></span>
                </div>
            </x-slot:actions>
        </x-page-banner>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-[#EADFD8] shadow-xs hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#55626B]">Total Approved Overtime</span>
                    <div class="w-8 h-8 rounded-xl bg-[#FDE8E8] text-[#C71D21] flex items-center justify-center">
                        <x-icon name="clock" class="w-4 h-4" />
                    </div>
                </div>
                <p class="text-2xl font-black text-[#1F2A33] font-mono tabular-nums mt-1">{{ number_format($stats['total'], 1) }} <span class="text-xs font-medium text-[#55626B]">hrs</span></p>
                <span class="text-[11px] text-[#55626B] mt-1 block">Cumulative approved</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-[#EADFD8] shadow-xs hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#55626B]">This Month's Overtime</span>
                    <div class="w-8 h-8 rounded-xl bg-[#FBF8F5] border border-[#EADFD8] text-[#1F2A33] flex items-center justify-center">
                        <x-icon name="calendar" class="w-4 h-4 text-[#032E42]" />
                    </div>
                </div>
                <p class="text-2xl font-black text-[#1F2A33] font-mono tabular-nums mt-1">{{ number_format($stats['month'], 1) }} <span class="text-xs font-medium text-[#55626B]">hrs</span></p>
                <span class="text-[11px] text-[#55626B] mt-1 block">Current calendar month</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-[#EADFD8] shadow-xs hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#55626B]">Overtime Sessions</span>
                    <div class="w-8 h-8 rounded-xl bg-[#DDF3E6] text-[#14683A] flex items-center justify-center">
                        <x-icon name="check" class="w-4 h-4" />
                    </div>
                </div>
                <p class="text-2xl font-black text-[#1F2A33] font-mono tabular-nums mt-1">{{ $stats['count'] }} <span class="text-xs font-medium text-[#55626B]">times</span></p>
                <span class="text-[11px] text-[#55626B] mt-1 block">Approved shift extensions</span>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EADFD8] shadow-xs">
            <form action="{{ route('employee.overtime.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <label class="text-xs font-bold text-[#55626B]">Filter by Month:</label>
                <input type="month" name="month" value="{{ request('month') }}" class="px-3 py-2 bg-[#FBF8F5] border border-[#EADFD8] rounded-xl text-xs font-mono text-[#1F2A33] focus:bg-white focus:border-[#C71D21] focus:ring-2 focus:ring-[#C71D21]/20 min-h-[40px]">
                <button type="submit" class="py-2 px-4 bg-[#E4262A] hover:bg-[#C71D21] text-white rounded-xl text-xs font-bold shadow-sm shadow-red-950/20 transition-all cursor-pointer min-h-[40px]">Filter</button>
                @if(request('month'))
                    <a href="{{ route('employee.overtime.index') }}" class="py-2 px-3 text-xs font-bold text-[#55626B] hover:text-[#1F2A33] min-h-[40px] flex items-center">Reset</a>
                @endif
            </form>
        </div>

        <!-- Overtime Table -->
        <div class="bg-white rounded-2xl border border-[#EADFD8] shadow-xs overflow-hidden mb-8">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#FBF8F5] text-[#55626B] font-bold uppercase tracking-wider border-b border-[#EADFD8]">
                        <tr>
                            <th class="px-6 py-4 text-left align-middle">Date</th>
                            <th class="px-6 py-4 text-left align-middle">Shift</th>
                            <th class="px-6 py-4 text-center align-middle">Regular Shift Hours</th>
                            <th class="px-6 py-4 text-center align-middle">Overtime Hours</th>
                            <th class="px-6 py-4 text-left align-middle">Reason</th>
                            <th class="px-6 py-4 text-center align-middle">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EADFD8]">
                        @forelse($overtimes as $ot)
                            <tr class="hover:bg-[#FBF8F5]/60 transition-colors">
                                <td class="px-6 py-4 font-mono font-bold text-[#1F2A33] align-middle tabular-nums">{{ $ot->date->format('M d, Y') }}</td>
                                <td class="px-6 py-4 align-middle text-[#55626B] font-medium">{{ $ot->shift->name ?? 'N/A' }}</td>
                                <td class="px-6 py-4 font-mono text-[#55626B] text-center align-middle tabular-nums">{{ $ot->regular_hours }} hrs</td>
                                <td class="px-6 py-4 font-mono font-bold text-[#032E42] text-center align-middle tabular-nums">+{{ $ot->overtime_hours }} hrs</td>
                                <td class="px-6 py-4 text-[#55626B] max-w-xs truncate align-middle">{{ $ot->reason ?? 'Extended coverage' }}</td>
                                <td class="px-6 py-4 text-center align-middle">
                                    <x-status-chip :status="$ot->status" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-[#55626B]">
                                    <div class="max-w-xs mx-auto space-y-2">
                                        <div class="w-12 h-12 rounded-2xl bg-[#FBF8F5] border border-[#EADFD8] text-[#55626B] flex items-center justify-center mx-auto">
                                            <x-icon name="clock" class="w-6 h-6 text-[#55626B]" />
                                        </div>
                                        <p class="font-bold text-[#1F2A33] text-sm">No overtime records found</p>
                                        <p class="text-[#55626B] text-xs">Overtime hours logged beyond your regular shift will appear here.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($overtimes->hasPages())
                <div class="p-4 border-t border-[#EADFD8]">
                    {{ $overtimes->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
