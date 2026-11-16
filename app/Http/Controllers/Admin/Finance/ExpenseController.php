<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceCategory;
use App\Models\Finance\FinanceTransaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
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

        return view('admin.finance.expenses.index', compact('transactions', 'categories', 'selectedMonth', 'totalExpenses'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'category_id' => ['required', 'exists:finance_categories,id'],
            'transaction_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $accountingMonth = Carbon::parse($validated['transaction_date'])->startOfMonth()->toDateString();

        $tx = FinanceTransaction::create([
            'category_id' => $validated['category_id'],
            'type' => 'expense',
            'transaction_date' => $validated['transaction_date'],
            'amount' => $validated['amount'],
            'description' => $validated['description'],
            'reference_number' => $validated['reference_number'] ?? null,
            'accounting_month' => $accountingMonth,
            'source' => 'manual',
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        FinanceAuditLog::log(
            actionType: 'expense_recorded',
            module: 'expenses',
            recordId: $tx->id,
            recordType: FinanceTransaction::class,
            newValue: $tx->toArray(),
            reason: 'Expense transaction added'
        );

        return redirect()->route('admin.finance.expenses.index', ['month' => Carbon::parse($validated['transaction_date'])->format('Y-m')])
            ->with('success', 'Expense transaction recorded successfully.');
    }

    public function destroy(Request $request, FinanceTransaction $transaction): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        abort_unless($transaction->type === 'expense', 404);

        $month = Carbon::parse($transaction->transaction_date)->format('Y-m');

        FinanceAuditLog::log(
            actionType: 'expense_deleted',
            module: 'expenses',
            recordId: $transaction->id,
            recordType: FinanceTransaction::class,
            oldValue: $transaction->toArray(),
            reason: 'Expense transaction deleted by Super Admin'
        );

        $transaction->delete();

        return redirect()->route('admin.finance.expenses.index', ['month' => $month])
            ->with('success', 'Expense transaction deleted.');
    }
}
