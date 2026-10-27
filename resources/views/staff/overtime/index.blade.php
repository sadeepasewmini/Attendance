<x-app-layout>
    <x-slot name="header">Staff &bull; Overtime Inspection</x-slot>

    <x-page-banner
        title="Overtime Records (Read-Only)"
        subtitle="View logged overtime hours and verification status across shifts"
        icon="clock"
        badge="Overtime Records"
    >
        <x-slot:actions>
            <span class="px-3.5 py-2 rounded-xl bg-white/15 backdrop-blur-md border border-white/25 text-white text-xs font-bold">
                Total Logged: <strong class="font-mono text-white">{{ number_format($stats['total'], 1) }} hrs</strong>
            </span>
        </x-slot:actions>
    </x-page-banner>

    <!-- SUMMARY CARDS -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-purple-200">
            <span class="text-[11px] font-bold uppercase text-purple-700">Today's OT</span>
            <p class="text-2xl font-black text-purple-700 mt-1">{{ number_format($stats['today'], 1) }} hrs</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">This Week</span>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['week'], 1) }} hrs</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">This Month</span>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['month'], 1) }} hrs</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <span class="text-[11px] font-bold uppercase text-slate-400">All-Time</span>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['total'], 1) }} hrs</p>
        </div>
    </div>

    <!-- Overtime Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left align-middle">Date</th>
                        <th class="px-6 py-4 text-left align-middle">Employee</th>
                        <th class="px-6 py-4 text-left align-middle">Shift</th>
                        <th class="px-6 py-4 text-center align-middle">Regular Hours</th>
                        <th class="px-6 py-4 text-center align-middle">Overtime Hours</th>
                        <th class="px-6 py-4 text-left align-middle">Reason / Notes</th>
                        <th class="px-6 py-4 text-center align-middle">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($overtimes as $ot)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4 font-mono font-bold text-slate-900 align-middle">{{ $ot->date->format('M d, Y') }}</td>
                            <td class="px-6 py-4 font-bold text-slate-900 align-middle">{{ $ot->employee->full_name }} ({{ $ot->employee->employee_id }})</td>
                            <td class="px-6 py-4 font-medium text-slate-700 align-middle">
                                <span>{{ $ot->shift->type === 'night' ? '🌙' : '🌞' }}</span>
                                {{ $ot->shift->name }}
                            </td>
                            <td class="px-6 py-4 font-mono text-slate-600 text-center align-middle">{{ $ot->regular_hours }} hrs</td>
                            <td class="px-6 py-4 font-mono font-bold text-purple-700 text-center align-middle">+{{ $ot->overtime_hours }} hrs</td>
                            <td class="px-6 py-4 text-slate-600 max-w-xs truncate align-middle">{{ $ot->reason ?? 'Shift extension' }}</td>
                            <td class="px-6 py-4 text-center align-middle">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $ot->status === 'approved' ? 'bg-purple-100 text-purple-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ ucfirst($ot->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">No overtime records found.</td>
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
