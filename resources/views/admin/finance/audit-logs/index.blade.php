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
                        <th class="py-3 px-4 min-w-[280px]">Values Modified</th>
                        <th class="py-3 px-4 text-center">IP Address</th>
                        <th class="py-3 px-4 text-center">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        @php
                            $diff = $log->diff;
                            $changes = $diff['changes'] ?? [];
                            $totalChanges = count($changes);
                            $logPayload = [
                                'id' => $log->id,
                                'action_type' => ucwords(str_replace('_', ' ', $log->action_type)),
                                'module' => ucfirst($log->module),
                                'user' => $log->user?->name ?? 'System',
                                'ip_address' => $log->ip_address ?: '—',
                                'created_at' => $log->created_at->format('Y-m-d H:i:s'),
                                'diff_for_humans' => $log->created_at->diffForHumans(),
                                'reason' => $log->reason ?: '—',
                                'type' => $diff['type'],
                                'changes' => array_values($changes),
                                'raw_old' => $log->old_value,
                                'raw_new' => $log->new_value,
                            ];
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
                                {{ $log->module }}
                            </td>
                            <td class="py-3 px-4 text-slate-700 max-w-xs">
                                <span class="line-clamp-2" title="{{ $log->reason }}">{{ $log->reason ?: '-' }}</span>
                            </td>
                            <td class="py-3 px-4">
                                @if($diff['type'] === 'update')
                                    <div class="space-y-1">
                                        @foreach(array_slice($changes, 0, 3, true) as $key => $item)
                                            <div class="inline-flex items-center gap-1.5 flex-wrap text-[11px] leading-tight mr-2 mb-1">
                                                <span class="text-slate-600 font-bold">{{ $item['label'] }}:</span>
                                                <span class="px-1.5 py-0.5 rounded text-[10px] line-through text-rose-700 bg-rose-50 border border-rose-200">
                                                    {{ $item['old'] }}
                                                </span>
                                                <span class="text-slate-400 font-bold">&rarr;</span>
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold text-emerald-800 bg-emerald-50 border border-emerald-200">
                                                    {{ $item['new'] }}
                                                </span>
                                            </div>
                                        @endforeach
                                        @if($totalChanges > 3)
                                            <button type="button" 
                                                    @click="openDetail(@js($logPayload))" 
                                                    class="text-[10px] font-bold text-indigo-600 hover:text-indigo-800 underline cursor-pointer inline-block">
                                                +{{ $totalChanges - 3 }} more changes
                                            </button>
                                        @endif
                                    </div>
                                @elseif($diff['type'] === 'create')
                                    <div class="flex flex-wrap gap-1">
                                        @foreach(array_slice($changes, 0, 3, true) as $key => $item)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-emerald-50 text-emerald-900 border border-emerald-200">
                                                <strong class="text-emerald-700">{{ $item['label'] }}:</strong>
                                                <span>{{ $item['new'] }}</span>
                                            </span>
                                        @endforeach
                                        @if($totalChanges > 3)
                                            <button type="button" 
                                                    @click="openDetail(@js($logPayload))" 
                                                    class="text-[10px] font-bold text-indigo-600 hover:text-indigo-800 underline cursor-pointer self-center">
                                                +{{ $totalChanges - 3 }} more
                                            </button>
                                        @endif
                                    </div>
                                @elseif($diff['type'] === 'delete')
                                    <div class="flex flex-wrap gap-1">
                                        @foreach(array_slice($changes, 0, 3, true) as $key => $item)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-rose-50 text-rose-900 border border-rose-200 line-through">
                                                <strong class="text-rose-700">{{ $item['label'] }}:</strong>
                                                <span>{{ $item['old'] }}</span>
                                            </span>
                                        @endforeach
                                        @if($totalChanges > 3)
                                            <button type="button" 
                                                    @click="openDetail(@js($logPayload))" 
                                                    class="text-[10px] font-bold text-rose-600 hover:text-rose-800 underline cursor-pointer self-center">
                                                +{{ $totalChanges - 3 }} more
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-slate-400 font-medium">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center font-mono text-slate-400 text-[11px] whitespace-nowrap">
                                {{ $log->ip_address ?: '-' }}
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <button type="button" 
                                        @click="openDetail(@js($logPayload))" 
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer group" 
                                        title="Inspect Details">
                                    <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-slate-700 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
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

    <!-- Audit Log Details / Inspect Modal -->
    <div x-show="detailModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto" 
         aria-labelledby="audit-log-title" 
         role="dialog" 
         aria-modal="true"
         style="display: none;">
        
        <!-- Backdrop -->
        <div x-show="detailModal" 
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" 
             @click="detailModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div x-show="detailModal" 
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative transform overflow-hidden rounded-3xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-2xl border border-slate-200">
                
                <!-- Modal Header -->
                <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white px-6 py-5 flex items-center justify-between border-b border-slate-700">
                    <div class="flex items-center gap-3">
                        <span class="p-2.5 rounded-2xl bg-indigo-600 text-white shadow-md shadow-indigo-600/30">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] font-black uppercase tracking-wider bg-white/10 text-white px-2 py-0.5 rounded-md" x-text="selectedLog?.module"></span>
                                <span class="text-[11px] text-slate-300 font-mono" x-text="selectedLog?.created_at"></span>
                            </div>
                            <h3 class="text-base font-black text-white mt-0.5 tracking-tight" id="audit-log-title" x-text="selectedLog?.action_type"></h3>
                            <p class="text-xs text-slate-300 font-medium" x-text="'Performed by ' + (selectedLog?.user || 'System') + ' • IP ' + (selectedLog?.ip_address || '—')"></p>
                        </div>
                    </div>
                    <button type="button" @click="detailModal = false" class="text-slate-400 hover:text-white p-2 rounded-xl hover:bg-white/10 transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-4">
                    <!-- Reason Card -->
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <span class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-0.5">Audit Reason / Authorization Notes</span>
                        <p class="text-xs font-semibold text-slate-800" x-text="selectedLog?.reason || 'No specific reason provided'"></p>
                    </div>

                    <!-- Modified Fields Table -->
                    <div>
                        <span class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-2">Attribute Comparison</span>
                        
                        <div class="overflow-hidden border border-slate-200 rounded-xl">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                        <th class="py-2 px-3">Field</th>
                                        <th class="py-2 px-3" x-show="selectedLog?.type === 'update'">Previous (Before)</th>
                                        <th class="py-2 px-3" x-text="selectedLog?.type === 'delete' ? 'Deleted Value' : (selectedLog?.type === 'update' ? 'Revised (After)' : 'Value')"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="c in (selectedLog?.changes || [])" :key="c.label">
                                        <tr class="hover:bg-slate-50/50">
                                            <td class="py-2 px-3 font-bold text-slate-800 whitespace-nowrap" x-text="c.label"></td>
                                            <td class="py-2 px-3 font-mono text-[11px] text-rose-700 bg-rose-50/30" x-show="selectedLog?.type === 'update'">
                                                <span class="line-through" x-text="c.old"></span>
                                            </td>
                                            <td class="py-2 px-3 font-mono text-[11px]" :class="selectedLog?.type === 'delete' ? 'text-rose-700 bg-rose-50/30 line-through' : 'text-emerald-800 font-bold bg-emerald-50/30'">
                                                <span x-text="c.new || c.old"></span>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="!selectedLog?.changes || selectedLog?.changes.length === 0">
                                        <td colspan="3" class="py-4 text-center text-slate-400">No attribute details logged for this action.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Raw JSON Toggle -->
                    <div class="border-t border-slate-100 pt-3">
                        <button type="button" @click="showRawJson = !showRawJson" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 flex items-center gap-1 cursor-pointer">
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
                    <button type="button" @click="detailModal = false" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-200 hover:bg-slate-300 text-slate-800 transition-colors cursor-pointer">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
    </div>
</x-app-layout>
