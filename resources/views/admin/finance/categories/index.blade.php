<x-app-layout>
    <x-slot name="header">Finance Categories</x-slot>
    <x-slot name="title">Finance Categories Management</x-slot>

    <div class="space-y-6" x-data="{ addModal: false, editModal: false, currentCategory: {} }">
        <!-- Page Banner -->
        <x-page-banner 
            title="Finance Categories Management" 
            subtitle="Master category registry for operational expenses and revenues. Only Super Admin can add, edit, or delete categories."
            icon="tag"
            badge="SUPER ADMIN EXCLUSIVE"
            badgeIcon="shield-check">
            <x-slot:actions>
                <button type="button" @click="addModal = true" data-theme-ignore class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black bg-white dark:bg-white hover:bg-[#F4F6F8] dark:hover:bg-[#F4F6F8] text-[#C71D21] border border-white/80 transition-all shadow-md shadow-black/10 cursor-pointer">
                    <x-icon name="plus-circle" class="w-3.5 h-3.5 text-[#C71D21]" />
                    <span>New Category</span>
                </button>
            </x-slot:actions>
        </x-page-banner>

        <!-- Quick Jump Bar -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="text-xs font-bold text-slate-500">Categories Summary:</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    {{ $expenseCategories->count() }} Expense Categories
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    {{ $incomeCategories->count() }} Income Categories
                </span>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.finance.pnl.index') }}" class="text-xs font-bold text-slate-600 hover:text-[#E4262A] flex items-center gap-1">
                    <span>View P&L Statement</span> &rarr;
                </a>
            </div>
        </div>

        <!-- SECTION 1: EXPENSE CATEGORIES -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="p-5 sm:p-6 bg-slate-50/70 border-b border-slate-200/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold border border-rose-200">
                        <x-icon name="trending-down" class="w-4 h-4" />
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-slate-900 tracking-tight">Operating & Administrative Expense Categories</h3>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5">Used in monthly P&L statements, payroll cost mapping, and expense transactions.</p>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/50 text-slate-400 font-black uppercase tracking-wider text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 sm:px-6">Category Name</th>
                            <th class="py-3 px-4">Code</th>
                            <th class="py-3 px-4">Description</th>
                            <th class="py-3 px-4 text-center">Transactions</th>
                            <th class="py-3 px-4 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-semibold">
                        @forelse($expenseCategories as $cat)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-4 sm:px-6 font-bold text-slate-900">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                        <span>{{ $cat->name }}</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="font-mono text-[11px] bg-slate-100 px-2 py-0.5 rounded text-slate-700 font-bold border border-slate-200">{{ $cat->code }}</span>
                                </td>
                                <td class="py-3.5 px-4 text-slate-500 text-xs max-w-xs truncate">
                                    {{ $cat->description ?: '—' }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold {{ $cat->transactions_count > 0 ? 'bg-slate-100 text-slate-800' : 'bg-slate-50 text-slate-400' }}">
                                        {{ $cat->transactions_count }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button @click="currentCategory = {{ json_encode($cat) }}; editModal = true" 
                                                class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-600 hover:text-slate-900 transition-colors cursor-pointer" 
                                                title="Edit Category">
                                            <x-icon name="edit" class="w-4 h-4" />
                                        </button>
                                        @php
                                            $deleteExpCatConfirm = [
                                                'title' => 'Delete expense category?',
                                                'message' => "Delete expense category '{$cat->name}'? Existing expense transactions will be kept but unlinked.",
                                                'variant' => 'danger',
                                                'icon' => 'bin',
                                                'confirmText' => 'Delete category',
                                                'submittingText' => 'Deleting…',
                                                'item' => [
                                                    'name' => $cat->name,
                                                    'subtitle' => 'Expense Category · ' . ($cat->transactions_count ?? 0) . ' linked transactions',
                                                ],
                                            ];
                                        @endphp
                                        <form method="POST" action="{{ route('admin.finance.categories.destroy', $cat) }}" data-confirm='@json($deleteExpCatConfirm)' class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 rounded-lg hover:bg-rose-50 text-rose-500 hover:text-rose-700 transition-colors cursor-pointer" title="Delete Category">
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-500 font-medium">No expense categories registered yet. Click Add Category above to classify expenditures.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SECTION 2: INCOME CATEGORIES -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="p-5 sm:p-6 bg-slate-50/70 border-b border-slate-200/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold border border-emerald-200">
                        <x-icon name="trending-up" class="w-4 h-4" />
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-slate-900 tracking-tight">Revenue & Operating Income Categories</h3>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5">Used in revenue forecasting, customer billings, and income transactions.</p>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/50 text-slate-400 font-black uppercase tracking-wider text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 sm:px-6">Category Name</th>
                            <th class="py-3 px-4">Code</th>
                            <th class="py-3 px-4">Description</th>
                            <th class="py-3 px-4 text-center">Transactions</th>
                            <th class="py-3 px-4 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-semibold">
                        @forelse($incomeCategories as $cat)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-4 sm:px-6 font-bold text-slate-900">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                        <span>{{ $cat->name }}</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="font-mono text-[11px] bg-slate-100 px-2 py-0.5 rounded text-slate-700 font-bold border border-slate-200">{{ $cat->code }}</span>
                                </td>
                                <td class="py-3.5 px-4 text-slate-500 text-xs max-w-xs truncate">
                                    {{ $cat->description ?: '—' }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold {{ $cat->transactions_count > 0 ? 'bg-slate-100 text-slate-800' : 'bg-slate-50 text-slate-400' }}">
                                        {{ $cat->transactions_count }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button @click="currentCategory = {{ json_encode($cat) }}; editModal = true" 
                                                class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-600 hover:text-slate-900 transition-colors cursor-pointer" 
                                                title="Edit Category">
                                            <x-icon name="edit" class="w-4 h-4" />
                                        </button>
                                        @php
                                            $deleteIncCatConfirm = [
                                                'title' => 'Delete income category?',
                                                'message' => "Delete income category '{$cat->name}'? Existing income transactions will be kept but unlinked.",
                                                'variant' => 'danger',
                                                'icon' => 'bin',
                                                'confirmText' => 'Delete category',
                                                'submittingText' => 'Deleting…',
                                                'item' => [
                                                    'name' => $cat->name,
                                                    'subtitle' => 'Income Category · ' . ($cat->transactions_count ?? 0) . ' linked transactions',
                                                ],
                                            ];
                                        @endphp
                                        <form method="POST" action="{{ route('admin.finance.categories.destroy', $cat) }}" data-confirm='@json($deleteIncCatConfirm)' class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 rounded-lg hover:bg-rose-50 text-rose-500 hover:text-rose-700 transition-colors cursor-pointer" title="Delete Category">
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-500 font-medium">No income categories registered yet. Click Add Category above to classify revenues.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL: ADD CATEGORY -->
        <div x-show="addModal" @keydown.escape.window="addModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; addModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-black text-slate-900">Add Finance Category</h3>
                    <button type="button" @click="addModal = false" class="text-slate-400 hover:text-slate-700 text-lg p-1.5 min-h-[34px] min-w-[34px] inline-flex items-center justify-center cursor-pointer" aria-label="Close modal">&times;</button>
                </div>
                <form method="POST" action="{{ route('admin.finance.categories.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Category Type *</label>
                        <select name="type" required class="w-full text-xs font-semibold rounded-xl border border-slate-300 dark:border-[#24404D] bg-slate-50 dark:bg-[#0D1B24] text-slate-900 dark:text-white p-2.5 focus:outline-none focus:ring-2 focus:ring-[#E4262A]/25 focus:border-[#E4262A]">
                            <option value="expense">Operating Expense</option>
                            <option value="income">Revenue & Income</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Category Name *</label>
                        <input type="text" name="name" required placeholder="e.g. Office Snacks or Cloud Hosting" class="w-full text-xs font-semibold rounded-xl border border-slate-300 dark:border-[#24404D] bg-slate-50 dark:bg-[#0D1B24] text-slate-900 dark:text-white p-2.5 focus:outline-none focus:ring-2 focus:ring-[#E4262A]/25 focus:border-[#E4262A]">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Code (Optional, auto-generated if blank)</label>
                        <input type="text" name="code" placeholder="e.g. EXP-SNCK" class="w-full text-xs font-semibold rounded-xl border border-slate-300 dark:border-[#24404D] bg-slate-50 dark:bg-[#0D1B24] text-slate-900 dark:text-white p-2.5 font-mono uppercase focus:outline-none focus:ring-2 focus:ring-[#E4262A]/25 focus:border-[#E4262A]">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Description (Optional)</label>
                        <textarea name="description" rows="2" placeholder="Brief accounting description..." class="w-full text-xs font-semibold rounded-xl border border-slate-300 dark:border-[#24404D] bg-slate-50 dark:bg-[#0D1B24] text-slate-900 dark:text-white p-2.5 focus:outline-none focus:ring-2 focus:ring-[#E4262A]/25 focus:border-[#E4262A]"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23]">Create Category</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: EDIT CATEGORY -->
        <div x-show="editModal" @keydown.escape.window="editModal = false" @pointerdown="if ($event.target === $el) $el.dataset.bd = '1'; else delete $el.dataset.bd;" @click.self="if ($el.dataset.bd === '1') { delete $el.dataset.bd; editModal = false; }" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-black text-slate-900">Edit Category</h3>
                    <button type="button" @click="editModal = false" class="text-slate-400 hover:text-slate-700 text-lg p-1.5 min-h-[34px] min-w-[34px] inline-flex items-center justify-center cursor-pointer" aria-label="Close modal">&times;</button>
                </div>
                <form :action="'{{ url('admin/finance/categories') }}/' + currentCategory.id" method="POST" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Category Name *</label>
                        <input type="text" name="name" :value="currentCategory.name" required class="w-full text-xs font-semibold rounded-xl border border-slate-300 dark:border-[#24404D] bg-slate-50 dark:bg-[#0D1B24] text-slate-900 dark:text-white p-2.5 focus:outline-none focus:ring-2 focus:ring-[#E4262A]/25 focus:border-[#E4262A]">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Code</label>
                        <input type="text" name="code" :value="currentCategory.code" class="w-full text-xs font-semibold rounded-xl border border-slate-300 dark:border-[#24404D] bg-slate-50 dark:bg-[#0D1B24] text-slate-900 dark:text-white p-2.5 font-mono uppercase focus:outline-none focus:ring-2 focus:ring-[#E4262A]/25 focus:border-[#E4262A]">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Description</label>
                        <textarea name="description" rows="2" x-model="currentCategory.description" class="w-full text-xs font-semibold rounded-xl border border-slate-300 dark:border-[#24404D] bg-slate-50 dark:bg-[#0D1B24] text-slate-900 dark:text-white p-2.5 focus:outline-none focus:ring-2 focus:ring-[#E4262A]/25 focus:border-[#E4262A]"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E4262A] text-white hover:bg-[#C91F23]">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
