<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\FinanceAuditLog;
use App\Models\FinanceTransaction;
use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountingController extends Controller
{
    /**
     * Display Chart of Accounts.
     */
    public function accounts(Request $request): View
    {
        $type = $request->input('type');

        $accounts = ChartOfAccount::with(['parent', 'journalLines'])
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderBy('code')
            ->get();

        return view('finance.accounting.accounts', [
            'accounts' => $accounts,
            'selectedType' => $type,
        ]);
    }

    /**
     * Store new account in Chart of Accounts.
     */
    public function storeAccount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:chart_of_accounts,code'],
            'name' => ['required', 'string', 'max:191'],
            'type' => ['required', 'in:asset,liability,equity,revenue,cost_of_sales,expense'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $account = ChartOfAccount::create($validated);

        FinanceAuditLog::record(action: 'account_created', entityName: "Account {$account->code} - {$account->name}", model: $account);

        return back()->with('success', "Account {$account->code} created successfully.");
    }

    /**
     * Display Income and Expense Transactions.
     */
    public function transactions(Request $request): View
    {
        $type = $request->input('type');
        $search = $request->input('search');
        $start = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $end = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());

        $transactions = FinanceTransaction::with(['account', 'creator'])
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($search, function ($q, $search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('transaction_number', 'like', "%{$search}%")
                        ->orWhere('payee_payer', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->whereBetween('transaction_date', [$start, $end])
            ->latest('transaction_date')
            ->paginate(20)
            ->withQueryString();

        $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get();

        $totals = [
            'income' => (float) FinanceTransaction::where('type', 'income')->whereBetween('transaction_date', [$start, $end])->sum('amount'),
            'expense' => (float) FinanceTransaction::where('type', 'expense')->whereBetween('transaction_date', [$start, $end])->sum('amount'),
        ];

        return view('finance.accounting.transactions', [
            'transactions' => $transactions,
            'accounts' => $accounts,
            'selectedType' => $type,
            'search' => $search,
            'startDate' => $start,
            'endDate' => $end,
            'totals' => $totals,
            'incomeCategories' => FinanceTransaction::INCOME_CATEGORIES,
            'expenseCategories' => FinanceTransaction::EXPENSE_CATEGORIES,
        ]);
    }

    /**
     * Store a new income or expense transaction.
     */
    public function storeTransaction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:income,expense'],
            'category' => ['required', 'string', 'max:80'],
            'account_id' => ['nullable', 'exists:chart_of_accounts,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'transaction_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:50'],
            'reference_number' => ['nullable', 'string', 'max:191'],
            'payee_payer' => ['nullable', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $prefix = $validated['type'] === 'income' ? 'INC-' : 'EXP-';
        $txnNumber = $prefix.Carbon::parse($validated['transaction_date'])->format('Ym').'-'.strtoupper(bin2hex(random_bytes(3)));

        $transaction = FinanceTransaction::create([
            'transaction_number' => $txnNumber,
            'type' => $validated['type'],
            'category' => $validated['category'],
            'account_id' => $validated['account_id'],
            'amount' => $validated['amount'],
            'transaction_date' => $validated['transaction_date'],
            'payment_method' => $validated['payment_method'],
            'reference_number' => $validated['reference_number'],
            'payee_payer' => $validated['payee_payer'],
            'description' => $validated['description'],
            'created_by' => auth()->id(),
        ]);

        FinanceAuditLog::record(action: 'transaction_recorded', entityName: "Transaction {$transaction->transaction_number}", model: $transaction);

        return back()->with('success', "Transaction {$transaction->transaction_number} recorded successfully.");
    }

    /**
     * Display General Ledger.
     */
    public function ledger(Request $request): View
    {
        $accountId = $request->input('account_id');
        $start = $request->input('start_date', Carbon::now()->startOfYear()->toDateString());
        $end = $request->input('end_date', Carbon::now()->toDateString());

        $accounts = ChartOfAccount::orderBy('code')->get();
        $selectedAccount = $accountId ? ChartOfAccount::with(['journalLines.entry'])->find($accountId) : null;

        $lines = $selectedAccount
            ? $selectedAccount->journalLines()
                ->whereHas('entry', fn ($q) => $q->whereBetween('entry_date', [$start, $end]))
                ->with('entry')
                ->get()
            : collect();

        return view('finance.accounting.ledger', [
            'accounts' => $accounts,
            'selectedAccount' => $selectedAccount,
            'lines' => $lines,
            'startDate' => $start,
            'endDate' => $end,
        ]);
    }

    /**
     * Display Journal Entries.
     */
    public function journalEntries(Request $request): View
    {
        $entries = JournalEntry::with(['lines.account', 'creator', 'poster'])
            ->latest('entry_date')
            ->paginate(15);

        $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get();

        return view('finance.accounting.journal_entries', [
            'entries' => $entries,
            'accounts' => $accounts,
        ]);
    }

    /**
     * Store double-entry journal entry.
     */
    public function storeJournalEntry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:191'],
            'description' => ['required', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'exists:chart_of_accounts,id'],
            'lines.*.type' => ['required', 'in:debit,credit'],
            'lines.*.amount' => ['required', 'numeric', 'min:0.01'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
        ]);

        // Validate double-entry balance: total debits must equal total credits
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($validated['lines'] as $line) {
            if ($line['type'] === 'debit') {
                $totalDebit += (float) $line['amount'];
            } else {
                $totalCredit += (float) $line['amount'];
            }
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return back()->withInput()->with('error', 'Unbalanced Journal Entry: Total debits (LKR '.number_format($totalDebit, 2).') must equal total credits (LKR '.number_format($totalCredit, 2).').');
        }

        $entryNumber = 'JRN-'.Carbon::parse($validated['entry_date'])->format('Ym').'-'.strtoupper(bin2hex(random_bytes(3)));

        DB::transaction(function () use ($validated, $entryNumber) {
            $entry = JournalEntry::create([
                'entry_number' => $entryNumber,
                'entry_date' => $validated['entry_date'],
                'reference' => $validated['reference'],
                'description' => $validated['description'],
                'status' => 'posted',
                'created_by' => auth()->id(),
                'posted_by' => auth()->id(),
                'posted_at' => now(),
            ]);

            foreach ($validated['lines'] as $line) {
                $entry->lines()->create($line);
            }

            FinanceAuditLog::record(action: 'journal_entry_posted', entityName: "Journal Entry {$entry->entry_number}", model: $entry);
        });

        return back()->with('success', "Journal Entry {$entryNumber} successfully posted.");
    }
}
