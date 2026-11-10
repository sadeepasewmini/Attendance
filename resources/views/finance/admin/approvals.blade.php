@extends('finance.layouts.app', ['title' => 'Finance Approval Inbox', 'headerTitle' => 'Central Finance Approval Workflow'])

@section('content')
<div class="space-y-6">

    <!-- HEADER -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Executive Approval Inbox</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Centralized queue for submitted monthly payrolls, base salary revision requests, and P&L financial statements.
            </p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
            {{ $pendingPayrolls->count() + $pendingRevisions->count() + $pendingPnls->count() }} Items Pending
        </span>
    </div>

    <!-- 1. PENDING PAYROLL PERIODS -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i data-lucide="wallet" class="w-4 h-4 text-purple-600"></i>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-800">
                    Pending Monthly Payroll Reviews ({{ $pendingPayrolls->count() }})
                </h3>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/50 border-b border-slate-100 text-slate-500 font-bold uppercase text-[10px]">
                        <th class="py-2.5 px-4">Period</th>
                        <th class="py-2.5 px-3 text-center">Employees</th>
                        <th class="py-2.5 px-4 text-right">Gross Total</th>
                        <th class="py-2.5 px-4 text-right">Net Disbursement</th>
                        <th class="py-2.5 px-4">Submitted By</th>
                        <th class="py-2.5 px-4 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($pendingPayrolls as $p)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-bold text-slate-900">
                                <a href="{{ route('finance.payroll.show', $p->id) }}" class="hover:text-[#E4262A]">{{ $p->name }}</a>
                            </td>
                            <td class="py-3 px-3 text-center font-mono">{{ $p->total_employees }}</td>
                            <td class="py-3 px-4 text-right font-mono text-slate-800">LKR {{ number_format($p->total_gross, 2) }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-emerald-700">LKR {{ number_format($p->total_net, 2) }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ $p->submitter?->name ?? 'Accountant' }}</td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('finance.payroll.show', $p->id) }}" class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 font-bold text-[11px] hover:bg-slate-200">
                                        Review Grid
                                    </a>
                                    @if(auth()->user()->canApproveFinance())
                                        <form method="POST" action="{{ route('finance.payroll.approve', $p->id) }}" onsubmit="return confirm('Approve payroll and publish payslips?');">
                                            @csrf
                                            <button type="submit" class="px-3 py-1 rounded bg-emerald-600 text-white font-bold text-[11px] hover:bg-emerald-700">
                                                Approve
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400">
                                No payroll runs pending approval.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. PENDING BASIC SALARY REVISIONS (ADMIN ONLY) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i data-lucide="shield-check" class="w-4 h-4 text-blue-600"></i>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-800">
                    Pending Basic Salary Revisions ({{ $pendingRevisions->count() }}) &bull; Administrator Decision Required
                </h3>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/50 border-b border-slate-100 text-slate-500 font-bold uppercase text-[10px]">
                        <th class="py-2.5 px-4">Employee</th>
                        <th class="py-2.5 px-3">Effective Date</th>
                        <th class="py-2.5 px-3 text-right">Current Basic</th>
                        <th class="py-2.5 px-3 text-right">Proposed Basic</th>
                        <th class="py-2.5 px-4">Reason / Notes</th>
                        <th class="py-2.5 px-3">Requested By</th>
                        <th class="py-2.5 px-4 text-center">Admin Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($pendingRevisions as $rev)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-bold text-slate-900">
                                {{ $rev->employee?->full_name }} ({{ $rev->employee?->employee_id }})
                            </td>
                            <td class="py-3 px-3 font-mono text-slate-600">{{ \Carbon\Carbon::parse($rev->effective_date)->format('d M Y') }}</td>
                            <td class="py-3 px-3 text-right font-mono text-slate-500">LKR {{ number_format($rev->old_basic_salary, 2) }}</td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-emerald-700">LKR {{ number_format($rev->new_basic_salary, 2) }}</td>
                            <td class="py-3 px-4 text-slate-600 max-w-xs truncate" title="{{ $rev->reason }}">{{ $rev->reason }}</td>
                            <td class="py-3 px-3 text-slate-600">{{ $rev->requester?->name ?? 'System' }}</td>
                            <td class="py-3 px-4 text-center">
                                @if(auth()->user()->isAdmin())
                                    <div class="flex items-center justify-center gap-1.5">
                                        <form method="POST" action="{{ route('finance.revisions.approve', $rev->id) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white font-bold text-[11px] hover:bg-emerald-700">
                                                Approve
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('finance.revisions.reject', $rev->id) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded bg-rose-600 text-white font-bold text-[11px] hover:bg-rose-700">
                                                Reject
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-slate-400 text-xs">Admin Required</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-400">
                                No base salary revisions pending approval.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. PENDING PROFIT & LOSS STATEMENTS -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i data-lucide="trending-up" class="w-4 h-4 text-emerald-600"></i>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-800">
                    Pending Monthly Profit & Loss Statements ({{ $pendingPnls->count() }})
                </h3>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/50 border-b border-slate-100 text-slate-500 font-bold uppercase text-[10px]">
                        <th class="py-2.5 px-4">Period</th>
                        <th class="py-2.5 px-4">Statement Title</th>
                        <th class="py-2.5 px-4 text-right">Revenue</th>
                        <th class="py-2.5 px-4 text-right">Gross Profit</th>
                        <th class="py-2.5 px-4 text-right">Net Profit</th>
                        <th class="py-2.5 px-4">Prepared By</th>
                        <th class="py-2.5 px-4 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($pendingPnls as $stmt)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-mono font-bold text-slate-900">{{ $stmt->reporting_month }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900">
                                <a href="{{ route('finance.profit-loss.show', $stmt->id) }}" class="hover:text-[#E4262A]">{{ $stmt->statement_title }}</a>
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-emerald-700">LKR {{ number_format($stmt->total_revenue, 2) }}</td>
                            <td class="py-3 px-4 text-right font-mono text-blue-700">LKR {{ number_format($stmt->gross_profit, 2) }}</td>
                            <td class="py-3 px-4 text-right font-mono font-extrabold {{ $stmt->net_profit_after_tax >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                LKR {{ number_format($stmt->net_profit_after_tax, 2) }}
                            </td>
                            <td class="py-3 px-4 text-slate-600">{{ $stmt->preparer?->name ?? 'Accountant' }}</td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('finance.profit-loss.show', $stmt->id) }}" class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 font-bold text-[11px] hover:bg-slate-200">
                                        Review
                                    </a>
                                    @if(auth()->user()->canApproveFinance())
                                        <form method="POST" action="{{ route('finance.profit-loss.approve', $stmt->id) }}" onsubmit="return confirm('Approve this P&L Statement?');">
                                            @csrf
                                            <button type="submit" class="px-3 py-1 rounded bg-emerald-600 text-white font-bold text-[11px] hover:bg-emerald-700">
                                                Approve
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-400">
                                No P&L statements pending approval.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

