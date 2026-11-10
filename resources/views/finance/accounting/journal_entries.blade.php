@extends('finance.layouts.app', ['title' => 'Journal Entries', 'headerTitle' => 'Double-Entry Journal Entries'])

@section('content')
<div class="space-y-6">

    <!-- HEADER & ACTION -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Double-Entry Journal Entries</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Balanced debits and credits ledger postings for payroll settlements, accruals, and financial adjustments.
            </p>
        </div>

        <button @click="$dispatch('open-journal-modal')"
                class="px-4 py-2 rounded-xl bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-xs flex items-center gap-2">
            <i data-lucide="plus" class="w-4 h-4"></i> New Journal Entry
        </button>
    </div>

    <!-- JOURNAL ENTRIES LIST -->
    <div class="space-y-4">
        @forelse($entries as $entry)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="bg-slate-50/80 px-5 py-3 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-3">
                        <span class="font-mono font-extrabold text-slate-900 text-sm">{{ $entry->entry_number }}</span>
                        <span class="text-slate-400">&bull;</span>
                        <span class="font-bold text-slate-700">{{ \Carbon\Carbon::parse($entry->entry_date)->format('d F Y') }}</span>
                        @if($entry->reference)
                            <span class="text-slate-400">&bull;</span>
                            <span class="text-slate-500 font-mono">Ref: {{ $entry->reference }}</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-slate-500">By {{ $entry->creator?->name ?? 'System' }}</span>
                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                            {{ strtoupper($entry->status) }}
                        </span>
                    </div>
                </div>

                <div class="px-5 py-2.5 text-xs text-slate-700 font-semibold border-b border-slate-100 bg-white">
                    {{ $entry->description }}
                </div>

                <!-- Lines Table -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-[10px] uppercase font-bold text-slate-400 bg-slate-50/30 border-b border-slate-100">
                                <th class="py-2 px-5">Account</th>
                                <th class="py-2 px-4">Line Memo</th>
                                <th class="py-2 px-4 text-right">Debit (LKR)</th>
                                <th class="py-2 px-5 text-right">Credit (LKR)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @php
                                $subDebit = 0;
                                $subCredit = 0;
                            @endphp
                            @foreach($entry->lines as $line)
                                @php
                                    $subDebit += (float) $line->debit_amount;
                                    $subCredit += (float) $line->credit_amount;
                                @endphp
                                <tr>
                                    <td class="py-2.5 px-5 font-mono font-bold text-slate-900">
                                        {{ $line->account?->code }} &mdash; <span class="font-sans font-semibold text-slate-700">{{ $line->account?->name }}</span>
                                    </td>
                                    <td class="py-2.5 px-4 text-slate-600">{{ $line->description ?? '-' }}</td>
                                    <td class="py-2.5 px-4 text-right font-mono font-bold text-slate-900">
                                        {{ $line->debit_amount > 0 ? number_format($line->debit_amount, 2) : '-' }}
                                    </td>
                                    <td class="py-2.5 px-5 text-right font-mono font-bold text-slate-900">
                                        {{ $line->credit_amount > 0 ? number_format($line->credit_amount, 2) : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="bg-slate-50/50 font-extrabold text-slate-900 text-[11px] border-t border-slate-200">
                                <td colspan="2" class="py-2 px-5 uppercase tracking-wide">Total Balanced</td>
                                <td class="py-2 px-4 text-right font-mono text-emerald-700">LKR {{ number_format($subDebit, 2) }}</td>
                                <td class="py-2 px-5 text-right font-mono text-emerald-700">LKR {{ number_format($subCredit, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="bg-white p-12 rounded-2xl border border-slate-200 text-center space-y-2">
                <i data-lucide="scale" class="w-12 h-12 text-slate-300 mx-auto"></i>
                <p class="text-xs text-slate-400">No journal entries recorded. Click "New Journal Entry" to post a double-entry transaction.</p>
            </div>
        @endforelse

        <div class="pt-4">
            {{ $entries->links() }}
        </div>
    </div>

    <!-- NEW JOURNAL ENTRY MODAL -->
    <div x-data="journalModal()"
         @open-journal-modal.window="open = true"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="open = false" class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-6 shadow-2xl space-y-4 text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Post Balanced Journal Entry</h3>
                <button @click="open = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('finance.accounting.journal-entries.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Entry Date *</label>
                        <input type="date" name="entry_date" value="{{ date('Y-m-d') }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Reference Number</label>
                        <input type="text" name="reference" placeholder="e.g. SLIP-PAYROLL-08"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Entry Description / Memo *</label>
                    <textarea name="description" rows="2" required placeholder="State entry explanation..."
                              class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]"></textarea>
                </div>

                <!-- DYNAMIC LINES -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="font-bold text-slate-800">Journal Lines (Min. 2 lines required)</label>
                        <button type="button" @click="addLine()" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] flex items-center gap-1">
                            <i data-lucide="plus" class="w-3 h-3"></i> Add Line
                        </button>
                    </div>

                    <template x-for="(line, idx) in lines" :key="line.id">
                        <div class="grid grid-cols-12 gap-2 items-center bg-slate-50/70 p-2 rounded-xl text-xs">
                            <div class="col-span-5">
                                <select :name="'lines[' + idx + '][account_id]'" x-model="line.account_id" required class="w-full px-2 py-1.5 rounded-lg border border-slate-200 font-semibold text-slate-800">
                                    <option value="">Select Account...</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-2">
                                <select :name="'lines[' + idx + '][type]'" x-model="line.type" required class="w-full px-2 py-1.5 rounded-lg border border-slate-200 font-bold text-slate-800">
                                    <option value="debit">Debit (Dr)</option>
                                    <option value="credit">Credit (Cr)</option>
                                </select>
                            </div>
                            <div class="col-span-4">
                                <input type="number" step="0.01" :name="'lines[' + idx + '][amount]'" x-model.number="line.amount" required placeholder="0.00"
                                       class="w-full px-2 py-1.5 rounded-lg border border-slate-200 font-mono font-bold text-right text-slate-900">
                            </div>
                            <div class="col-span-1 text-center">
                                <button type="button" @click="removeLine(line.id)" class="text-slate-400 hover:text-rose-600 p-1">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- LIVE BALANCE INDICATOR -->
                <div class="p-3 rounded-xl border flex items-center justify-between font-mono"
                     :class="isBalanced() ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900'">
                    <div>
                        <span>Debits: <strong x-text="'LKR ' + totalDebit().toFixed(2)"></strong></span>
                        <span class="mx-2">&bull;</span>
                        <span>Credits: <strong x-text="'LKR ' + totalCredit().toFixed(2)"></strong></span>
                    </div>
                    <div class="font-bold flex items-center gap-1">
                        <template x-if="isBalanced()">
                            <span class="text-emerald-700 flex items-center gap-1 text-[11px]"><i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Balanced</span>
                        </template>
                        <template x-if="!isBalanced()">
                            <span class="text-rose-700 flex items-center gap-1 text-[11px]"><i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i> Unbalanced</span>
                        </template>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="open = false" class="px-4 py-2 rounded-lg border border-slate-200 font-semibold text-slate-600">
                        Cancel
                    </button>
                    <button type="submit" :disabled="!isBalanced()"
                            class="px-4 py-2 rounded-lg bg-[#E4262A] text-white font-bold hover:bg-[#c71d21] disabled:opacity-50">
                        Post Journal Entry
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function journalModal() {
    return {
        open: false,
        nextId: 3,
        lines: [
            { id: 1, account_id: '', type: 'debit', amount: 0 },
            { id: 2, account_id: '', type: 'credit', amount: 0 }
        ],
        addLine() {
            this.lines.push({ id: this.nextId++, account_id: '', type: 'debit', amount: 0 });
            setTimeout(() => { if (window.lucide) lucide.createIcons(); }, 50);
        },
        removeLine(id) {
            if (this.lines.length <= 2) {
                alert('A minimum of two lines is required for a double-entry transaction.');
                return;
            }
            this.lines = this.lines.filter(l => l.id !== id);
        },
        totalDebit() {
            return this.lines.filter(l => l.type === 'debit').reduce((sum, l) => sum + (Number(l.amount) || 0), 0);
        },
        totalCredit() {
            return this.lines.filter(l => l.type === 'credit').reduce((sum, l) => sum + (Number(l.amount) || 0), 0);
        },
        isBalanced() {
            const diff = Math.abs(this.totalDebit() - this.totalCredit());
            return this.totalDebit() > 0 && diff < 0.01;
        }
    }
}
</script>
@endpush

