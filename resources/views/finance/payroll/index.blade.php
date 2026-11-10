@extends('finance.layouts.app', ['title' => 'Monthly Payroll Management', 'headerTitle' => 'Monthly Payroll Management'])

@section('content')
<div class="space-y-6">

    <!-- HEADER & ACTION -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Enterprise Monthly Payroll Runs</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Execute automated attendance-integrated salary calculation, 50% OT/Night adjustment rules, and multi-tier approval workflows.
            </p>
        </div>

        <button @click="$dispatch('open-calculate-modal')"
                class="px-4 py-2 rounded-xl bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-xs flex items-center gap-2">
            <i data-lucide="play" class="w-4 h-4"></i> Calculate / Generate Payroll
        </button>
    </div>

    <!-- PAYROLL PERIODS TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider">
                        <th class="py-3 px-4">Period</th>
                        <th class="py-3 px-3">Working Days</th>
                        <th class="py-3 px-3 text-center">Staff Count</th>
                        <th class="py-3 px-4 text-right">Total Gross</th>
                        <th class="py-3 px-4 text-right">Total Net</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-4">Calculated By</th>
                        <th class="py-3 px-4">Approved By</th>
                        <th class="py-3 px-4 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($periods as $period)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-4">
                                <a href="{{ route('finance.payroll.show', $period->id) }}" class="font-bold text-slate-900 hover:text-[#E4262A] transition">
                                    {{ $period->name }}
                                </a>
                                <div class="text-[10px] text-slate-500 font-mono">{{ $period->year_month }}</div>
                            </td>
                            <td class="py-3 px-3 font-mono text-slate-700">
                                {{ $period->scheduled_working_days }} days
                            </td>
                            <td class="py-3 px-3 text-center font-mono">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-bold text-[11px]">
                                    {{ $period->total_employees }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-semibold text-slate-800">
                                LKR {{ number_format($period->total_gross, 2) }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-extrabold text-slate-900">
                                LKR {{ number_format($period->total_net, 2) }}
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($period->status === 'paid')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Paid</span>
                                @elseif($period->status === 'approved')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">Approved</span>
                                @elseif($period->status === 'under_review')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Under Review</span>
                                @elseif($period->status === 'calculated')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-800">Calculated</span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Draft</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-600">
                                <div>{{ $period->calculator?->name ?? 'System' }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $period->calculated_at ? \Carbon\Carbon::parse($period->calculated_at)->format('d M H:i') : '-' }}</div>
                            </td>
                            <td class="py-3 px-4 text-slate-600">
                                <div>{{ $period->approver?->name ?? '-' }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $period->approved_at ? \Carbon\Carbon::parse($period->approved_at)->format('d M H:i') : '-' }}</div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('finance.payroll.show', $period->id) }}"
                                       class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-[11px] transition">
                                        View Grid
                                    </a>
                                    <a href="{{ route('finance.payroll.export', $period->id) }}"
                                       class="p-1 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition"
                                       title="Download Bank Payroll Excel/CSV">
                                        <i data-lucide="download" class="w-4 h-4"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-400">
                                No payroll periods recorded. Click "Calculate / Generate Payroll" to process a period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200 bg-slate-50/50">
            {{ $periods->links() }}
        </div>
    </div>

    <!-- CALCULATE PAYROLL MODAL -->
    <div x-data="{ open: false }"
         @open-calculate-modal.window="open = true"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="open = false" class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <i data-lucide="wallet" class="w-5 h-5 text-[#E4262A]"></i>
                    <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Run Monthly Payroll Engine</h3>
                </div>
                <button @click="open = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('finance.payroll.calculate') }}" class="space-y-4 text-xs">
                @csrf

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Select Payroll Month *</label>
                    <input type="month" name="year_month" value="{{ date('Y-m') }}" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 font-bold focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>

                <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5 text-[11px] text-slate-600">
                    <p class="font-bold text-slate-800">What happens during calculation?</p>
                    <ul class="list-disc list-inside space-y-1">
                        <li>Loads all 362 active employees from database.</li>
                        <li>Retrieves actual approved attendance, OT and night shift logs.</li>
                        <li>Calculates required hours (9am-5pm) vs actual office hours.</li>
                        <li>Applies the 50% OT and Night work reduction for deficient hours.</li>
                        <li>Guarantees 100% Basic Salary protection.</li>
                        <li>Calculates Sri Lankan APIT progressive taxes.</li>
                    </ul>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="open = false" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600 hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#E4262A] text-white font-bold hover:bg-[#c71d21] shadow-xs flex items-center gap-1.5">
                        <i data-lucide="cpu" class="w-3.5 h-3.5"></i> Run Calculation Engine
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

