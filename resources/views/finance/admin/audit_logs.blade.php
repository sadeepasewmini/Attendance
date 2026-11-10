@extends('finance.layouts.app', ['title' => 'Finance Audit Trail', 'headerTitle' => 'Finance System Audit Trail'])

@section('content')
<div class="space-y-6">

    <!-- HEADER & FILTERS -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Permanent Financial Audit Logs</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Immutable chronological log of all payroll calculations, approvals, salary adjustments, and financial entries.
            </p>
        </div>

        <form method="GET" action="{{ route('finance.admin.audit-logs') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search action, entity..."
                   class="px-3 py-1.5 rounded-lg border border-slate-200 w-52 font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">

            <select name="action" class="px-3 py-1.5 rounded-lg border border-slate-200 font-semibold text-slate-700">
                <option value="">All Actions</option>
                @foreach($actions as $act)
                    <option value="{{ $act }}" {{ $selectedAction === $act ? 'selected' : '' }}>
                        {{ ucwords(str_replace('_', ' ', $act)) }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white font-bold hover:bg-slate-800">
                Filter Logs
            </button>
            @if($search || $selectedAction)
                <a href="{{ route('finance.admin.audit-logs') }}" class="text-slate-500 hover:text-slate-800">Reset</a>
            @endif
        </form>
    </div>

    <!-- AUDIT LOGS TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4">Timestamp</th>
                        <th class="py-3 px-3">Actor / User</th>
                        <th class="py-3 px-3">Action</th>
                        <th class="py-3 px-4">Target Entity</th>
                        <th class="py-3 px-4">Audit Values (Old &rarr; New)</th>
                        <th class="py-3 px-3">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-4 text-slate-500 text-[11px] whitespace-nowrap tabular-nums">
                                {{ $log->created_at->format('d M Y H:i:s') }}
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <div class="font-bold text-slate-900">{{ $log->user?->name ?? 'System Process' }}</div>
                                <div class="text-[10px] text-slate-400 tabular-nums">{{ $log->user?->email ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                @php
                                    $act = $log->action;
                                    $badgeClass = 'bg-slate-100 text-slate-700 border-slate-200';
                                    if (str_contains($act, 'approved') || str_contains($act, 'created') || str_contains($act, 'posted')) {
                                        $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                    } elseif (str_contains($act, 'amended') || str_contains($act, 'updated')) {
                                        $badgeClass = 'bg-amber-50 text-amber-800 border-amber-200';
                                    } elseif (str_contains($act, 'rejected') || str_contains($act, 'cancelled') || str_contains($act, 'deleted')) {
                                        $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                                    } elseif (str_contains($act, 'submitted') || str_contains($act, 'recorded')) {
                                        $badgeClass = 'bg-blue-50 text-blue-700 border-blue-200';
                                    }
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $badgeClass }}">
                                    {{ ucwords(str_replace('_', ' ', $log->action)) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-900 min-w-[200px]" title="{{ $log->entity_name }}">
                                {{ $log->entity_name }}
                            </td>
                            <td class="py-3 px-4 text-[11px] text-slate-700 min-w-[240px]">
                                @php
                                    $oldVals = is_array($log->old_values) ? $log->old_values : json_decode($log->old_values ?? '[]', true);
                                    $newVals = is_array($log->new_values) ? $log->new_values : json_decode($log->new_values ?? '[]', true);
                                    $hasValues = !empty($oldVals) || !empty($newVals);
                                @endphp

                                @if($hasValues)
                                    @php
                                        $allKeys = array_unique(array_merge(
                                            array_keys($oldVals ?? []),
                                            array_keys($newVals ?? [])
                                        ));

                                        $formatAuditValue = function($val, $k) {
                                            if (is_null($val)) return '-';
                                            if (is_numeric($val) && (str_contains($k, 'salary') || str_contains($k, 'amount') || str_contains($k, 'allowance') || str_contains($k, 'pay') || str_contains($k, 'revenue') || str_contains($k, 'profit') || str_contains($k, 'cost') || str_contains($k, 'tax'))) {
                                                return 'LKR ' . number_format((float)$val, 2);
                                            }
                                            if (is_bool($val)) return $val ? 'True' : 'False';
                                            if (is_array($val)) return json_encode($val);
                                            return (string)$val;
                                        };
                                    @endphp

                                    <div class="space-y-1">
                                        @foreach($allKeys as $key)
                                            @php
                                                $oldVal = $oldVals[$key] ?? null;
                                                $newVal = $newVals[$key] ?? null;
                                                $label = ucwords(str_replace('_', ' ', $key));
                                            @endphp
                                            <div class="flex flex-wrap items-center gap-1.5 leading-snug">
                                                <span class="font-semibold text-slate-500">{{ $label }}:</span>
                                                @if($oldVal !== null && $newVal !== null)
                                                    <span class="px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200 text-rose-700 font-bold line-through tabular-nums">
                                                        {{ $formatAuditValue($oldVal, $key) }}
                                                    </span>
                                                    <span class="text-slate-400 font-bold">&rarr;</span>
                                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold tabular-nums">
                                                        {{ $formatAuditValue($newVal, $key) }}
                                                    </span>
                                                @elseif($oldVal !== null)
                                                    <span class="px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200 text-rose-700 font-bold tabular-nums">
                                                        Old: {{ $formatAuditValue($oldVal, $key) }}
                                                    </span>
                                                @elseif($newVal !== null)
                                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold tabular-nums">
                                                        New: {{ $formatAuditValue($newVal, $key) }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-slate-300 font-bold">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-slate-400 text-[11px] whitespace-nowrap tabular-nums">
                                {{ $log->ip_address ?? '127.0.0.1' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                No audit log records found matching your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200 bg-slate-50/50">
            {{ $logs->links() }}
        </div>
    </div>

</div>
@endsection

