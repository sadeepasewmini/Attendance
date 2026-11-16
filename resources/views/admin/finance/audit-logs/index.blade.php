<x-app-layout>
    <x-slot name="header">Finance Audit Logs</x-slot>
    <x-slot name="title">Finance Audit Logs</x-slot>

    <div class="space-y-6">
    <!-- Page Banner -->
    <x-page-banner 
        title="Finance Audit Trail & Compliance" 
        subtitle="Immutable audit log of all financial modifications, salary revisions, period locks, reopenings, and manual adjustments."
        icon="shield"
        badge="SUPER ADMIN EXCLUSIVE"
        badgeIcon="shield-check" />

    <!-- Filters Bar -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <form method="GET" action="{{ route('admin.finance.audit-logs.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search action, reason, IP..." class="text-xs font-semibold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A] w-64">
            <select name="module" class="text-xs font-bold rounded-xl border-slate-200 bg-slate-50 py-1.5 px-3 focus:ring-2 focus:ring-[#E4262A]/20 focus:border-[#E4262A]">
                <option value="">All Modules</option>
                @foreach($modules as $mod)
                    <option value="{{ $mod }}" {{ request('module') == $mod ? 'selected' : '' }}>{{ ucfirst($mod) }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-1.5 bg-[#E4262A] hover:bg-[#C91F23] text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                Filter
            </button>
        </form>

        <span class="text-xs font-bold text-slate-500">
            Total Logged Events: <strong class="text-slate-900">{{ $logs->total() }}</strong>
        </span>
    </div>

    <!-- Audit Logs Table -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden p-5 space-y-3">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-slate-600 text-[11px] font-black uppercase tracking-wider">
                        <th class="py-3 px-4">Timestamp</th>
                        <th class="py-3 px-4">User</th>
                        <th class="py-3 px-4">Action</th>
                        <th class="py-3 px-4">Module</th>
                        <th class="py-3 px-4">Reason / Notes</th>
                        <th class="py-3 px-4">Values Modified</th>
                        <th class="py-3 px-4 text-center">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4 font-mono font-bold text-slate-600">
                                {{ $log->created_at->format('Y-m-d H:i:s') }}
                                <span class="block text-[10px] text-slate-400 font-normal">{{ $log->created_at->diffForHumans() }}</span>
                            </td>
                            <td class="py-3 px-4 font-black text-slate-900">
                                {{ $log->user?->name ?? 'System' }}
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-800">
                                <span class="px-2 py-0.5 rounded text-[10px] uppercase font-black bg-slate-100 text-slate-700">
                                    {{ ucwords(str_replace('_', ' ', $log->action_type)) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-600 uppercase text-[10px]">
                                {{ $log->module }}
                            </td>
                            <td class="py-3 px-4 text-slate-700">
                                {{ $log->reason ?: '-' }}
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px] max-w-xs truncate text-slate-500" title="{{ json_encode($log->new_value) }}">
                                @if($log->new_value)
                                    <span class="text-emerald-700 font-semibold">{{ json_encode($log->new_value) }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center font-mono text-slate-400 text-[11px]">
                                {{ $log->ip_address ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-400 font-medium">No financial audit logs recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-3">
            {{ $logs->links() }}
        </div>
    </div>
    </div>
</x-app-layout>
