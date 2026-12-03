<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinanceCategory;
use App\Models\Finance\FinanceTransaction;
use App\Services\Finance\FinanceSynchronizationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(
        protected FinanceSynchronizationService $syncService
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));

        $query = FinanceTransaction::where('type', 'expense')->with(['category', 'creator']);

        if ($request->filled('month')) {
            $date = Carbon::parse($selectedMonth.'-01');
            $query->whereYear('accounting_month', $date->year)->whereMonth('accounting_month', $date->month);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%");
            });
        }

        $transactions = $query->latest('transaction_date')->paginate(20)->withQueryString();
        $categories = FinanceCategory::where('type', 'expense')->get();
        $totalExpenses = (float) $query->sum('amount');

        $selectedDate = Carbon::parse($selectedMonth.'-01');
        $isSelectedPeriodLocked = $this->syncService->isPeriodLocked($selectedDate->year, $selectedDate->month);

        return view('admin.finance.expenses.index', compact('transactions', 'categories', 'selectedMonth', 'totalExpenses', 'isSelectedPeriodLocked'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'category_id' => ['required', Rule::exists('finance_categories', 'id')->where('type', 'expense')],
            'transaction_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->syncService->createTransaction('expense', $validated, $request->user()->id);
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.finance.expenses.index', ['month' => Carbon::parse($validated['transaction_date'])->format('Y-m')])
            ->with('success', 'Expense transaction recorded and synchronized with P&L and Tax.');
    }

    public function update(Request $request, FinanceTransaction $transaction): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        abort_unless($transaction->type === 'expense', 404);

        $amountRule = $transaction->source === 'pnl_reversal'
            ? ['required', 'numeric', 'not_in:0']
            : ['required', 'numeric', 'min:0.01'];

        $validated = $request->validate([
            'category_id' => ['required', Rule::exists('finance_categories', 'id')->where('type', 'expense')],
            'transaction_date' => ['required', 'date'],
            'amount' => $amountRule,
            'description' => ['required', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'audit_reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->syncService->updateTransaction($transaction, $validated);
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.finance.expenses.index', ['month' => Carbon::parse($validated['transaction_date'])->format('Y-m')])
            ->with('success', 'Expense transaction updated and synchronized with P&L and Tax.');
    }

    public function destroy(Request $request, FinanceTransaction $transaction): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        abort_unless($transaction->type === 'expense', 404);

        $month = Carbon::parse($transaction->transaction_date)->format('Y-m');

        try {
            $this->syncService->deleteTransaction($transaction);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.finance.expenses.index', ['month' => $month])
            ->with('success', 'Expense transaction deleted and synchronized with P&L and Tax.');
    }
}
