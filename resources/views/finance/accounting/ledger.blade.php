@extends('finance.layouts.app', ['title' => 'General Ledger', 'headerTitle' => 'General Ledger Accounts'])

@section('content')
<div class="space-y-6">

    <!-- HEADER & ACCOUNT SELECTOR -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">General Ledger Book</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Audit trail of posted debit and credit postings for specific Chart of Accounts.
            </p>
        </div>

        <form method="GET" action="{{ route('finance.accounting.ledger') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <select name="account_id" class="px-3 py-1.5 rounded-lg border border-slate-200 font-bold text-slate-800">
                <option value="">Select Account...</option>
                @foreach($accounts as $acc)
                    <option value="{{ $acc->id }}" {{ $selectedAccount && $selectedAccount->id == $acc->id ? 'selected' : '' }}>
                        {{ $acc->code }} - {{ $acc->name }} ({{ strtoupper($acc->type) }})
                    </option>
                @endforeach
            </select>

            <input type="date" name="start_date" value="{{ $startDate }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200">
            <span class="text-slate-400">to</span>
            <input type="date" name="end_date" value="{{ $endDate }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200">

            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white font-bold hover:bg-slate-800">
                Load Ledger
            </button>
        </form>
    </div>

    @if($selectedAccount)
        <!-- SELECTED ACCOUNT INFO CARD -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center justify-between">
            <div>
                <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-100 text-slate-700">
                    {{ $selectedAccount->type }}
                </span>
                <h3 class="text-lg font-extrabold text-slate-900 tracking-tight mt-1">
                    <span class="font-mono text-[#E4262A]">{{ $selectedAccount->code }}</span> &mdash; {{ $selectedAccount->name }}
                </h3>
                <p class="text-xs text-slate-500">{{ $selectedAccount->description ?? 'Standard ledger account' }}</p>
            </div>
            <div class="text-right">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Current Balance</span>
                <span class="text-xl font-extrabold font-mono text-slate-950">
                    LKR {{ number_format($selectedAccount->current_balance, 2) }}
                </span>
            </div>
        </div>

        <!-- LEDGER POSTINGS TABLE -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-3">Entry #</th>
                            <th class="py-3 px-4">Description / Reference</th>
                            <th class="py-3 px-4 text-right">Debit (LKR)</th>
                            <th class="py-3 px-4 text-right">Credit (LKR)</th>
                            <th class="py-3 px-4 text-right">Running Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @php
                            $running = 0.0;
                            $isDebitNormal = in_array($selectedAccount->type, ['asset', 'expense', 'cost_of_sales']);
                        @endphp
                        @forelse($lines as $line)
                            @php
                                $d = (float) $line->debit_amount;
                                $c = (float) $line->credit_amount;
                                if ($isDebitNormal) {
                                    $running += ($d - $c);
                                } else {
                                    $running += ($c - $d);
                                }
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3 px-4 text-slate-500 font-mono">{{ \Carbon\Carbon::parse($line->entry?->entry_date)->format('d M Y') }}</td>
                                <td class="py-3 px-3 font-mono font-bold text-slate-900">{{ $line->entry?->entry_number }}</td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-800">{{ $line->description ?: $line->entry?->description }}</div>
                                    @if($line->entry?->reference)
                                        <div class="text-[10px] text-slate-400">Ref: {{ $line->entry->reference }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold {{ $d > 0 ? 'text-slate-900' : 'text-slate-300' }}">
                                    {{ $d > 0 ? number_format($d, 2) : '-' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold {{ $c > 0 ? 'text-slate-900' : 'text-slate-300' }}">
                                    {{ $c > 0 ? number_format($c, 2) : '-' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-extrabold text-slate-950 bg-slate-50/50">
                                    LKR {{ number_format($running, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">
                                    No ledger entries found for this account in the selected date range.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="bg-white p-12 rounded-2xl border border-slate-200 text-center space-y-3">
            <i data-lucide="book-open" class="w-12 h-12 text-slate-300 mx-auto"></i>
            <h3 class="text-base font-extrabold text-slate-800">Select an Account to View Ledger</h3>
            <p class="text-xs text-slate-500 max-w-sm mx-auto">Choose a Chart of Account from the dropdown above to inspect detailed debit and credit postings.</p>
        </div>
    @endif

</div>
@endsection

