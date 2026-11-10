@extends('finance.layouts.app', ['title' => 'Edit P&L Statement', 'headerTitle' => 'Edit Profit & Loss Statement'])

@section('content')
<div x-data="editPnlForm()" class="space-y-6">

    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Edit Profit & Loss Statement</h2>
                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $statement->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($statement->status === 'submitted' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                    {{ ucfirst($statement->status) }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Reporting Month: <strong class="text-slate-800 font-mono">{{ $statement->reporting_month }}</strong> ({{ \Carbon\Carbon::createFromFormat('Y-m', $statement->reporting_month)->format('F Y') }}) &bull; Super Admin Edit Mode
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('finance.profit-loss.show', $statement->id) }}" class="px-3.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                Cancel
            </a>
            <button type="button" @click="document.getElementById('edit-pnl-form').submit()"
                    class="px-4 py-1.5 rounded-lg bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-xs">
                Save Statement
            </button>
        </div>
    </div>

    @if($statement->status === 'approved')
        <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-2xl flex items-start gap-3 text-xs">
            <i data-lucide="shield-alert" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="font-bold text-amber-950">Super Admin Override Active</p>
                <p class="text-amber-800 mt-0.5 leading-relaxed">
                    This Profit & Loss statement was previously marked as <strong>Approved</strong>. As Super Admin, you are permitted to edit past and approved months' P&L figures. Saving changes will recalculate gross profit, EBITDA, and net profit margins and record an audit trail entry.
                </p>
            </div>
        </div>
    @endif

    <form id="edit-pnl-form" method="POST" action="{{ route('finance.profit-loss.update', $statement->id) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <h3 class="text-sm font-extrabold text-slate-900 pb-2 border-b border-slate-100">Statement Details & Reporting Period</h3>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Statement Title *</label>
                    <input type="text" name="statement_title" value="{{ $statement->statement_title }}" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 font-bold focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Company Entity *</label>
                    <input type="text" name="company_name" value="{{ $statement->company_name }}" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Financial Year *</label>
                    <input type="text" name="financial_year" value="{{ $statement->financial_year }}" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tax Provision (LKR)</label>
                    <input type="number" step="0.01" name="income_tax_expense" value="{{ $statement->income_tax_expense }}"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
            </div>

            <!-- Month & Period Dates (Allows Past Months Editing) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs pt-2">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Reporting Month *</label>
                    <input type="month" name="reporting_month" value="{{ $statement->reporting_month }}" required
                           @change="updatePeriodDates($event.target.value)"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 font-bold font-mono focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">Select any past or current month</span>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Period Start *</label>
                    <input type="date" name="period_start" x-model="periodStart" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 font-mono focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Period End *</label>
                    <input type="date" name="period_end" x-model="periodEnd" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 font-mono focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Statement Date *</label>
                    <input type="date" name="statement_date" value="{{ $statement->statement_date ? \Carbon\Carbon::parse($statement->statement_date)->toDateString() : now()->toDateString() }}" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 font-mono focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1 text-xs">Commentary / Notes</label>
                <textarea name="notes" rows="3" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">{{ $statement->notes }}</textarea>
            </div>
        </div>

        <!-- ITEMS SECTION -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-2 border-b border-slate-100 gap-2">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Line Items & Financial Accounts</h3>
                    <p class="text-xs text-slate-500">Add or adjust revenue, cost of sales, operating expenses, and financing costs.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="addItem('revenue')" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-bold hover:bg-emerald-100 transition">+ Revenue</button>
                    <button type="button" @click="addItem('cost_of_sales')" class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 text-xs font-bold hover:bg-blue-100 transition">+ Cost of Sales</button>
                    <button type="button" @click="addItem('operating_expense')" class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 text-xs font-bold hover:bg-amber-100 transition">+ Opex</button>
                    <button type="button" @click="addItem('finance_expense')" class="px-2.5 py-1 rounded-lg bg-purple-50 text-purple-700 text-xs font-bold hover:bg-purple-100 transition">+ Finance</button>
                </div>
            </div>

            <div class="space-y-2">
                <template x-for="(item, index) in items" :key="item.id">
                    <div class="grid grid-cols-12 gap-2 items-center bg-slate-50/80 p-2.5 rounded-xl text-xs border border-slate-200/60">
                        <div class="col-span-12 sm:col-span-3">
                            <label class="block text-[10px] uppercase font-bold text-slate-400 sm:hidden mb-1">Section</label>
                            <select :name="'items[' + item.globalIndex + '][section]'" x-model="item.section" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 font-bold text-slate-700 bg-white">
                                <option value="revenue">Revenue</option>
                                <option value="cost_of_sales">Cost of Sales</option>
                                <option value="operating_expense">Operating Exp</option>
                                <option value="finance_expense">Finance Exp</option>
                            </select>
                        </div>
                        <div class="col-span-12 sm:col-span-3">
                            <label class="block text-[10px] uppercase font-bold text-slate-400 sm:hidden mb-1">Category</label>
                            <input type="text" :name="'items[' + item.globalIndex + '][category]'" x-model="item.category" placeholder="Category" required
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 font-semibold text-slate-800 bg-white">
                        </div>
                        <div class="col-span-12 sm:col-span-3">
                            <label class="block text-[10px] uppercase font-bold text-slate-400 sm:hidden mb-1">Description</label>
                            <input type="text" :name="'items[' + item.globalIndex + '][description]'" x-model="item.description" placeholder="Description" required
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 bg-white">
                        </div>
                        <div class="col-span-10 sm:col-span-2">
                            <label class="block text-[10px] uppercase font-bold text-slate-400 sm:hidden mb-1">Amount (LKR)</label>
                            <input type="number" step="0.01" min="0" :name="'items[' + item.globalIndex + '][amount]'" x-model.number="item.amount" placeholder="0.00" required
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 font-mono font-bold text-right text-slate-900 bg-white">
                        </div>
                        <div class="col-span-2 sm:col-span-1 text-center">
                            <button type="button" @click="removeItem(item.id)" class="text-slate-400 hover:text-rose-600 p-1.5 rounded-lg hover:bg-rose-50 transition" title="Remove line item">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('finance.profit-loss.show', $statement->id) }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold hover:bg-slate-50 transition">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-md shadow-red-500/20">
                Save Updated Statement
            </button>
        </div>
    </form>

</div>
@endsection

@push('scripts')
<script>
function editPnlForm() {
    return {
        nextId: 1000,
        periodStart: '{{ $statement->period_start ? \Carbon\Carbon::parse($statement->period_start)->toDateString() : '' }}',
        periodEnd: '{{ $statement->period_end ? \Carbon\Carbon::parse($statement->period_end)->toDateString() : '' }}',
        updatePeriodDates(monthStr) {
            if (!monthStr) return;
            const parts = monthStr.split('-');
            const year = parseInt(parts[0], 10);
            const month = parseInt(parts[1], 10);
            const firstDay = new Date(year, month - 1, 1);
            const lastDay = new Date(year, month, 0);
            
            const formatLocalDate = (d) => {
                const y = d.getFullYear();
                const m = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                return `${y}-${m}-${day}`;
            };
            
            this.periodStart = formatLocalDate(firstDay);
            this.periodEnd = formatLocalDate(lastDay);
        },
        items: [
            @foreach($statement->items as $idx => $it)
            {
                id: {{ $it->id }},
                globalIndex: {{ $idx }},
                section: '{{ $it->section }}',
                category: '{{ addslashes($it->category) }}',
                description: '{{ addslashes($it->description) }}',
                amount: {{ (float) $it->amount }}
            },
            @endforeach
        ],
        addItem(section) {
            const idx = this.items.length;
            this.items.push({
                id: this.nextId++,
                globalIndex: idx,
                section: section,
                category: '',
                description: '',
                amount: 0
            });
            this.reindex();
            setTimeout(() => { if (window.lucide) lucide.createIcons(); }, 50);
        },
        removeItem(id) {
            if (this.items.length <= 1) {
                alert('A Profit & Loss statement must have at least one line item.');
                return;
            }
            this.items = this.items.filter(i => i.id !== id);
            this.reindex();
        },
        reindex() {
            this.items.forEach((item, idx) => { item.globalIndex = idx; });
        }
    }
}
</script>
@endpush
