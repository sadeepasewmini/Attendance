<x-app-layout>
    <x-slot name="header">Finance Audit Logs</x-slot>
    <x-slot name="title">Finance Audit Logs</x-slot>

    <div class="space-y-6" x-data="{
        detailModal: false,
        selectedLog: null,
        showRawJson: false,
        openDetail(log) {
            this.selectedLog = log;
            this.showRawJson = false;
            this.detailModal = true;
        }
    }">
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
                        <th class="py-3 px-4 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        @php
                            $diff = $log->diff;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4 font-mono font-bold text-slate-600 whitespace-nowrap">
                                {{ $log->created_at->format('Y-m-d H:i:s') }}
                                <span class="block text-[10px] text-slate-400 font-normal">{{ $log->created_at->diffForHumans() }}</span>
                            </td>
                            <td class="py-3 px-4 font-black text-slate-900 whitespace-nowrap">
                                {{ $log->user?->name ?? 'System' }}
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-800 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] uppercase font-black bg-slate-100 text-slate-700">
                                    {{ ucwords(str_replace('_', ' ', $log->action_type)) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-600 uppercase text-[10px] whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-50 border border-slate-200">
                                    {{ $log->module }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-slate-700 max-w-xs">
                                <p class="line-clamp-2">{{ $log->reason ?: '—' }}</p>
                            </td>
                            <td class="py-3 px-4 min-w-[280px]">
                                @if($diff['type'] === 'update')
                                    <div class="space-y-1">
                                        @foreach(array_slice($diff['changes'], 0, 2) as $c)
                                            <div class="inline-flex flex-wrap items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-[#091219] border border-[#24404D] text-[#E8EEF1]">
                                                <span class="font-bold text-[#9DB1BB]">{{ $c['label'] }}:</span>
                                                <span class="line-through text-rose-300 text-[10px]">{{ $c['old'] }}</span>
                                                <span class="text-[#9DB1BB]">→</span>
                                                <span class="text-emerald-300 font-bold">{{ $c['new'] }}</span>
                                            </div>
                                        @endforeach
                                        @if(count($diff['changes']) > 2)
                                            <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-black bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                                                +{{ count($diff['changes']) - 2 }} more modified
                                            </span>
                                        @endif
                                    </div>
                                @elseif($diff['type'] === 'create')
                                    <div class="flex flex-wrap items-center gap-1">
                                        @foreach(array_slice($diff['changes'], 0, 3) as $c)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-400/30 text-emerald-900 dark:text-emerald-200">
                                                <span class="font-bold text-emerald-800 dark:text-emerald-300">{{ $c['label'] }}:</span>
                                                <span>{{ $c['new'] }}</span>
                                            </span>
                                        @endforeach
                                        @if(count($diff['changes']) > 3)
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-400/30">
                                                +{{ count($diff['changes']) - 3 }} more
                                            </span>
                                        @endif
                                    </div>
                                @elseif($diff['type'] === 'delete')
                                    <div class="flex flex-wrap items-center gap-1">
                                        @foreach(array_slice($diff['changes'], 0, 2) as $c)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-400/30 text-rose-800 dark:text-rose-300 line-through">
                                                <span>{{ $c['label'] }}: {{ $c['old'] }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-[#9DB1BB]">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center font-mono text-slate-500 text-[11px] whitespace-nowrap">
                                {{ $log->ip_address ?: '—' }}
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <button type="button" @click="openDetail({{ json_encode([
                                    'id' => $log->id,
                                    'action' => ucwords(str_replace('_', ' ', $log->action_type)),
                                    'module' => strtoupper($log->module),
                                    'timestamp' => $log->created_at->format('M d, Y h:i:s A'),
                                    'time_ago' => $log->created_at->diffForHumans(),
                                    'user' => $log->user?->name ?? 'System',
                                    'ip' => $log->ip_address ?: '—',
                                    'reason' => $log->reason ?: 'No notes recorded for this action.',
                                    'type' => $diff['type'],
                                    'badge' => $diff['badge'],
                                    'badge_color' => $diff['badge_color'],
                                    'changes' => $diff['changes'],
                                    'raw_old' => $log->old_value,
                                    'raw_new' => $log->new_value,
                                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }})" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer">
                                    <x-icon name="eye" class="w-3.5 h-3.5 text-slate-500" />
                                    <span>Inspect</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-6 text-center text-slate-400 font-medium">No financial audit logs recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-3">
            {{ $logs->links() }}
        </div>
    </div>

    <!-- DETAIL MODAL: AUDIT LOG INSPECT -->
    <div x-show="detailModal" @keydown.escape.window="detailModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; detailModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden">
            <div class="bg-slate-50 px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-lg text-xs font-black uppercase tracking-wider border" :class="selectedLog?.badge_color" x-text="selectedLog?.badge"></span>
                    <h3 class="text-sm font-black text-slate-900" x-text="selectedLog?.action"></h3>
                    <span class="text-xs font-bold text-slate-400 font-mono" x-text="'#' + selectedLog?.id"></span>
                </div>
                <button type="button" @click="detailModal = false" class="text-slate-400 hover:text-white text-lg font-bold cursor-pointer">&times;</button>
            </div>

            <div class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
                <!-- Meta Info Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200/70 text-xs">
                    <div>
                        <span class="block text-[10px] font-black uppercase tracking-wider text-slate-400">Module</span>
                        <span class="font-bold text-slate-800" x-text="selectedLog?.module"></span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-black uppercase tracking-wider text-slate-400">Actor</span>
                        <span class="font-bold text-slate-800" x-text="selectedLog?.user"></span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-black uppercase tracking-wider text-slate-400">Timestamp</span>
                        <span class="font-bold text-slate-800" x-text="selectedLog?.timestamp"></span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-black uppercase tracking-wider text-slate-400">IP Address</span>
                        <span class="font-bold font-mono text-slate-700" x-text="selectedLog?.ip"></span>
                    </div>
                </div>

                <!-- Reason / Memo -->
                <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-400/30 rounded-xl p-3">
                    <span class="block text-[10px] font-black uppercase tracking-wider text-amber-800 dark:text-amber-300 mb-1">Reason / Memo</span>
                    <p class="text-xs text-amber-950 dark:text-amber-100 font-medium" x-text="selectedLog?.reason"></p>
                </div>

                <!-- Attribute Comparison Table -->
                <div>
                    <span class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-2">Attribute Comparison</span>
                    
                    <div class="overflow-hidden border border-slate-200 rounded-xl">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                    <th class="py-2.5 px-3">Field</th>
                                    <th class="py-2.5 px-3" x-show="selectedLog?.type === 'update'">Previous (Before)</th>
                                    <th class="py-2.5 px-3" x-text="selectedLog?.type === 'delete' ? 'Deleted Value' : (selectedLog?.type === 'update' ? 'Revised (After)' : 'Value')"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="c in (selectedLog?.changes || [])" :key="c.key || c.label">
                                    <tr class="hover:bg-[#203E4D]/60 transition-colors">
                                        <td class="py-2.5 px-3 font-bold text-[#E8EEF1] whitespace-nowrap" x-text="c.label"></td>
                                        <td class="py-2.5 px-3 font-mono text-[11px] text-rose-800 dark:text-rose-300 bg-rose-50 dark:bg-rose-500/15" x-show="selectedLog?.type === 'update'">
                                            <span class="line-through" x-text="c.old"></span>
                                        </td>
                                        <td class="py-2.5 px-3 font-mono text-[11px]" :class="selectedLog?.type === 'delete' ? 'text-rose-800 dark:text-rose-300 bg-rose-50 dark:bg-rose-500/15 line-through' : 'text-emerald-800 dark:text-emerald-300 font-bold bg-emerald-50 dark:bg-emerald-500/15'">
                                            <span x-text="c.new || c.old"></span>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="!selectedLog?.changes || selectedLog?.changes.length === 0">
                                    <td colspan="3" class="py-4 text-center text-[#9DB1BB]">No attribute details logged for this action.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Raw JSON Toggle -->
                <div class="border-t border-slate-100 pt-3">
                    <button type="button" @click="showRawJson = !showRawJson" class="text-xs font-bold text-indigo-300 hover:text-indigo-200 flex items-center gap-1 cursor-pointer">
                        <span x-text="showRawJson ? 'Hide Raw Technical JSON Payload' : 'View Raw Technical JSON Payload'"></span>
                        <svg class="w-3.5 h-3.5 transition-transform" :class="showRawJson ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="showRawJson" class="mt-2 space-y-2">
                        <div x-show="selectedLog?.raw_old">
                            <span class="text-[10px] font-black uppercase text-slate-400">old_value</span>
                            <pre class="p-2.5 bg-slate-900 text-slate-100 rounded-xl text-[10px] font-mono overflow-x-auto max-h-40" x-text="JSON.stringify(selectedLog?.raw_old, null, 2)"></pre>
                        </div>
                        <div x-show="selectedLog?.raw_new">
                            <span class="text-[10px] font-black uppercase text-slate-400">new_value</span>
                            <pre class="p-2.5 bg-slate-900 text-slate-100 rounded-xl text-[10px] font-mono overflow-x-auto max-h-40" x-text="JSON.stringify(selectedLog?.raw_new, null, 2)"></pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="bg-slate-50 px-6 py-3 flex items-center justify-end border-t border-slate-200">
                <button type="button" @click="detailModal = false" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#24404D] hover:bg-[#2E5060] text-[#E8EEF1] transition-colors cursor-pointer">
                    Close
                </button>
            </div>
        </div>
    </div>
    </div>
</x-app-layout>
