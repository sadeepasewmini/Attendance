@extends('finance.layouts.app', ['title' => 'Prepare Monthly Profit & Loss Statement', 'headerTitle' => 'Manual Monthly Profit & Loss Entry'])

@section('content')
<div x-data="pnlForm()" class="space-y-6">

    <!-- FORM HEADER -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Prepare Income Statement (P&L)</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Enter monthly revenue and expense line items. Totals and profitability margins update dynamically.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('finance.profit-loss.index') }}" class="px-3.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                Cancel
            </a>
            <button type="button" @click="submitWithAction('draft')"
                    class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition shadow-2xs">
                Save as Draft
            </button>
            <button type="button" @click="submitWithAction('submit')"
                    class="px-4 py-1.5 rounded-lg bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-xs flex items-center gap-1.5">
                <i data-lucide="send" class="w-3.5 h-3.5"></i> Submit for Approval
            </button>
        </div>
    </div>

    <!-- LIVE REAL-TIME CALCULATION SUMMARY BAR -->
    <div class="bg-gradient-to-r from-slate-900 to-slate-800 text-white p-5 rounded-2xl shadow-sm grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-4">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Total Revenue</span>
            <span class="text-base font-extrabold font-mono text-emerald-400" x-text="'LKR ' + formatNumber(totalRevenue())"></span>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Cost of Sales</span>
            <span class="text-base font-extrabold font-mono text-slate-200" x-text="'LKR ' + formatNumber(totalCostOfSales())"></span>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Gross Profit</span>
            <span class="text-base font-extrabold font-mono text-blue-400" x-text="'LKR ' + formatNumber(grossProfit())"></span>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Operating Expenses</span>
            <span class="text-base font-extrabold font-mono text-amber-400" x-text="'LKR ' + formatNumber(totalOpex())"></span>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Profit Before Tax</span>
            <span class="text-base font-extrabold font-mono text-purple-300" x-text="'LKR ' + formatNumber(profitBeforeTax())"></span>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Net Profit After Tax</span>
            <span class="text-base font-extrabold font-mono" :class="netProfit() >= 0 ? 'text-emerald-400' : 'text-rose-400'" x-text="'LKR ' + formatNumber(netProfit())"></span>
        </div>
    </div>

    <!-- MAIN FORM -->
    <form id="pnl-statement-form" method="POST" action="{{ route('finance.profit-loss.store') }}" class="space-y-6">
        @csrf
        <input type="hidden" name="action" x-model="action">

        <!-- STATEMENT METADATA -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <h3 class="text-sm font-extrabold text-slate-900 tracking-tight pb-2 border-b border-slate-100 flex items-center gap-2">
                <i data-lucide="file-text" class="w-4 h-4 text-[#E4262A]"></i> Statement Details
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Statement Title *</label>
                    <input type="text" name="statement_title" value="Monthly Income Statement - {{ date('F Y') }}" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 font-bold focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Company Entity *</label>
                    <input type="text" name="company_name" value="INSCRIPT (PVT) LTD" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Reporting Month *</label>
                    <input type="month" name="reporting_month" value="{{ $defaultMonth }}" required
                           @change="updateMonthDates($event.target.value)"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 font-bold focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Financial Year *</label>
                    <input type="text" name="financial_year" value="{{ $financialYear }}" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Period Start *</label>
                    <input type="date" name="period_start" value="{{ $periodStart }}" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Period End *</label>
                    <input type="date" name="period_end" value="{{ $periodEnd }}" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Statement Date *</label>
                    <input type="date" name="statement_date" value="{{ $statementDate }}" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Corporate Tax Provision (LKR)</label>
                    <input type="number" step="0.01" name="income_tax_expense" x-model.number="taxExpense" placeholder="0.00"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                </div>
            </div>
        </div>

        <!-- 1. REVENUE SECTION -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs">1</span>
                    <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Revenue / Turnover</h3>
                </div>
                <button type="button" @click="addItem('revenue')"
                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center gap-1">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Add Line Item
                </button>
            </div>

            <div class="space-y-2">
                <template x-for="(item, index) in items.filter(i => i.section === 'revenue')" :key="item.id">
                    <div class="grid grid-cols-12 gap-2 items-center bg-slate-50/70 p-2 rounded-xl text-xs">
                        <div class="col-span-3">
                            <input type="text" :name="'items[' + item.globalIndex + '][category]'" x-model="item.category" placeholder="Category (e.g. Client Billing)"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        </div>
                        <div class="col-span-5">
                            <input type="text" :name="'items[' + item.globalIndex + '][description]'" x-model="item.description" placeholder="Description / Project Name"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        </div>
                        <div class="col-span-3">
                            <input type="number" step="0.01" :name="'items[' + item.globalIndex + '][amount]'" x-model.number="item.amount" placeholder="0.00"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 font-mono font-bold text-right text-emerald-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        </div>
                        <div class="col-span-1 text-center">
                            <input type="hidden" :name="'items[' + item.globalIndex + '][section]'" value="revenue">
                            <button type="button" @click="removeItem(item.id)" class="text-slate-400 hover:text-rose-600 p-1">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
            <div class="text-right text-xs font-bold text-slate-700">
                Total Revenue: <span class="font-mono text-emerald-700 font-extrabold text-sm" x-text="'LKR ' + formatNumber(totalRevenue())"></span>
            </div>
        </div>

        <!-- 2. COST OF SALES SECTION -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-blue-100 text-blue-800 flex items-center justify-center font-bold text-xs">2</span>
                    <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Cost of Sales / Direct Production Costs</h3>
                </div>
                <button type="button" @click="addItem('cost_of_sales')"
                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center gap-1">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Add Line Item
                </button>
            </div>

            <div class="space-y-2">
                <template x-for="(item, index) in items.filter(i => i.section === 'cost_of_sales')" :key="item.id">
                    <div class="grid grid-cols-12 gap-2 items-center bg-slate-50/70 p-2 rounded-xl text-xs">
                        <div class="col-span-3">
                            <input type="text" :name="'items[' + item.globalIndex + '][category]'" x-model="item.category" placeholder="Category (e.g. Direct Payroll)"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        </div>
                        <div class="col-span-5">
                            <input type="text" :name="'items[' + item.globalIndex + '][description]'" x-model="item.description" placeholder="Description"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        </div>
                        <div class="col-span-3">
                            <input type="number" step="0.01" :name="'items[' + item.globalIndex + '][amount]'" x-model.number="item.amount" placeholder="0.00"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 font-mono font-bold text-right text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        </div>
                        <div class="col-span-1 text-center">
                            <input type="hidden" :name="'items[' + item.globalIndex + '][section]'" value="cost_of_sales">
                            <button type="button" @click="removeItem(item.id)" class="text-slate-400 hover:text-rose-600 p-1">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
            <div class="text-right text-xs font-bold text-slate-700">
                Total Cost of Sales: <span class="font-mono text-slate-900 font-extrabold text-sm" x-text="'LKR ' + formatNumber(totalCostOfSales())"></span>
            </div>
        </div>

        <!-- 3. OPERATING EXPENSES SECTION -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-xs">3</span>
                    <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Operating & Administrative Expenses (OPEX)</h3>
                </div>
                <button type="button" @click="addItem('operating_expense')"
                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center gap-1">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Add Line Item
                </button>
            </div>

            <div class="space-y-2">
                <template x-for="(item, index) in items.filter(i => i.section === 'operating_expense')" :key="item.id">
                    <div class="grid grid-cols-12 gap-2 items-center bg-slate-50/70 p-2 rounded-xl text-xs">
                        <div class="col-span-3">
                            <input type="text" :name="'items[' + item.globalIndex + '][category]'" x-model="item.category" placeholder="Category (e.g. Office Rent)"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        </div>
                        <div class="col-span-5">
                            <input type="text" :name="'items[' + item.globalIndex + '][description]'" x-model="item.description" placeholder="Description"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        </div>
                        <div class="col-span-3">
                            <input type="number" step="0.01" :name="'items[' + item.globalIndex + '][amount]'" x-model.number="item.amount" placeholder="0.00"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 font-mono font-bold text-right text-amber-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        </div>
                        <div class="col-span-1 text-center">
                            <input type="hidden" :name="'items[' + item.globalIndex + '][section]'" value="operating_expense">
                            <button type="button" @click="removeItem(item.id)" class="text-slate-400 hover:text-rose-600 p-1">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
            <div class="text-right text-xs font-bold text-slate-700">
                Total Operating Expenses: <span class="font-mono text-amber-700 font-extrabold text-sm" x-text="'LKR ' + formatNumber(totalOpex())"></span>
            </div>
        </div>

        <!-- 4. FINANCE EXPENSES SECTION -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-purple-100 text-purple-800 flex items-center justify-center font-bold text-xs">4</span>
                    <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Finance & Banking Costs</h3>
                </div>
                <button type="button" @click="addItem('finance_expense')"
                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center gap-1">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Add Line Item
                </button>
            </div>

            <div class="space-y-2">
                <template x-for="(item, index) in items.filter(i => i.section === 'finance_expense')" :key="item.id">
                    <div class="grid grid-cols-12 gap-2 items-center bg-slate-50/70 p-2 rounded-xl text-xs">
                        <div class="col-span-3">
                            <input type="text" :name="'items[' + item.globalIndex + '][category]'" x-model="item.category" placeholder="Category (e.g. Bank Charges)"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        </div>
                        <div class="col-span-5">
                            <input type="text" :name="'items[' + item.globalIndex + '][description]'" x-model="item.description" placeholder="Description"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        </div>
                        <div class="col-span-3">
                            <input type="number" step="0.01" :name="'items[' + item.globalIndex + '][amount]'" x-model.number="item.amount" placeholder="0.00"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 font-mono font-bold text-right text-purple-700 focus:outline-none focus:ring-2 focus:ring-[#E4262A]">
                        </div>
                        <div class="col-span-1 text-center">
                            <input type="hidden" :name="'items[' + item.globalIndex + '][section]'" value="finance_expense">
                            <button type="button" @click="removeItem(item.id)" class="text-slate-400 hover:text-rose-600 p-1">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
            <div class="text-right text-xs font-bold text-slate-700">
                Total Finance Expenses: <span class="font-mono text-purple-700 font-extrabold text-sm" x-text="'LKR ' + formatNumber(totalFinance())"></span>
            </div>
        </div>

        <!-- NOTES -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs space-y-2">
            <label class="block font-bold text-slate-700 text-xs">Internal Financial Commentary / Notes</label>
            <textarea name="notes" rows="3" placeholder="Enter notes on revenue seasonality, significant cost variances, or tax treatments..."
                      class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#E4262A]"></textarea>
        </div>

        <!-- BOTTOM ACTIONS -->
        <div class="flex items-center justify-end gap-3 pt-4">
            <button type="button" @click="submitWithAction('draft')"
                    class="px-5 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition shadow-xs">
                Save Draft Statement
            </button>
            <button type="button" @click="submitWithAction('submit')"
                    class="px-6 py-2.5 rounded-xl bg-[#E4262A] text-white text-xs font-bold hover:bg-[#c71d21] transition shadow-xs flex items-center gap-2">
                <i data-lucide="send" class="w-4 h-4"></i> Submit For Manager Approval
            </button>
        </div>
    </form>

</div>
@endsection

@push('scripts')
<script>
function pnlForm() {
    return {
        action: 'draft',
        taxExpense: 0,
        nextId: 10,
        items: [
            { id: 1, globalIndex: 0, section: 'revenue', category: 'Software Development', description: 'Enterprise Client Projects', amount: 4500000 },
            { id: 2, globalIndex: 1, section: 'revenue', category: 'Support & Retainers', description: 'Monthly Cloud Infrastructure Maintenance', amount: 1200000 },
            { id: 3, globalIndex: 2, section: 'cost_of_sales', category: 'Engineering Payroll', description: 'Technical Delivery Staff Salaries', amount: 2200000 },
            { id: 4, globalIndex: 3, section: 'cost_of_sales', category: 'Cloud Infrastructure', description: 'AWS & Server Hosting Costs', amount: 350000 },
            { id: 5, globalIndex: 4, section: 'operating_expense', category: 'Administrative Salaries', description: 'Management & Administrative Personnel', amount: 650000 },
            { id: 6, globalIndex: 5, section: 'operating_expense', category: 'Office Facilities', description: 'Colombo Headquarters Office Lease & Utilities', amount: 280000 },
            { id: 7, globalIndex: 6, section: 'finance_expense', category: 'Bank Charges', description: 'Wire transfer fees and gateway charges', amount: 25000 }
        ],
        addItem(section) {
            const newIndex = this.items.length;
            this.items.push({
                id: this.nextId++,
                globalIndex: newIndex,
                section: section,
                category: '',
                description: '',
                amount: 0
            });
            this.reindex();
            setTimeout(() => { if (window.lucide) lucide.createIcons(); }, 50);
        },
        removeItem(id) {
            this.items = this.items.filter(i => i.id !== id);
            this.reindex();
        },
        reindex() {
            this.items.forEach((item, idx) => { item.globalIndex = idx; });
        },
        updateMonthDates(val) {
            if (!val) return;
            const parts = val.split('-');
            const year = parseInt(parts[0]);
            const month = parseInt(parts[1]);
            const lastDay = new Date(year, month, 0).getDate();
            const pad = (n) => String(n).padStart(2, '0');
            const startStr = `${year}-${pad(month)}-01`;
            const endStr = `${year}-${pad(month)}-${pad(lastDay)}`;
            
            const startInput = document.querySelector('input[name="period_start"]');
            const endInput = document.querySelector('input[name="period_end"]');
            const titleInput = document.querySelector('input[name="statement_title"]');
            
            if (startInput) startInput.value = startStr;
            if (endInput) endInput.value = endStr;
            
            const dateObj = new Date(year, month - 1, 1);
            const monthName = dateObj.toLocaleString('en-US', { month: 'long' });
            if (titleInput) titleInput.value = `Monthly Income Statement - ${monthName} ${year}`;
        },
        totalRevenue() {
            return this.items.filter(i => i.section === 'revenue').reduce((sum, i) => sum + (Number(i.amount) || 0), 0);
        },
        totalCostOfSales() {
            return this.items.filter(i => i.section === 'cost_of_sales').reduce((sum, i) => sum + (Number(i.amount) || 0), 0);
        },
        grossProfit() {
            return this.totalRevenue() - this.totalCostOfSales();
        },
        totalOpex() {
            return this.items.filter(i => i.section === 'operating_expense').reduce((sum, i) => sum + (Number(i.amount) || 0), 0);
        },
        operatingProfit() {
            return this.grossProfit() - this.totalOpex();
        },
        totalFinance() {
            return this.items.filter(i => i.section === 'finance_expense').reduce((sum, i) => sum + (Number(i.amount) || 0), 0);
        },
        profitBeforeTax() {
            return this.operatingProfit() - this.totalFinance();
        },
        netProfit() {
            return this.profitBeforeTax() - (Number(this.taxExpense) || 0);
        },
        formatNumber(num) {
            return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(num || 0);
        },
        submitWithAction(act) {
            this.action = act;
            document.getElementById('pnl-statement-form').submit();
        }
    }
}
</script>
@endpush

