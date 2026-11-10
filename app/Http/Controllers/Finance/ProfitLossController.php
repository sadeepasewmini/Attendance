<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceAuditLog;
use App\Models\ProfitLossStatement;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfitLossController extends Controller
{
    /**
     * Display all Profit & Loss statements.
     */
    public function index(Request $request): View
    {
        $statements = ProfitLossStatement::with(['preparer', 'approver'])
            ->orderBy('reporting_month', 'desc')
            ->paginate(12);

        return view('finance.profit_loss.index', [
            'statements' => $statements,
        ]);
    }

    /**
     * Show form to manually prepare a Profit & Loss statement.
     * Allows selecting past months or automatically redirects to edit if one already exists.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $defaultMonth = $request->input('month', Carbon::now()->format('Y-m'));

        // If an existing statement for this month already exists, redirect directly to edit mode
        $existing = ProfitLossStatement::where('reporting_month', $defaultMonth)->first();
        if ($existing) {
            return redirect()->route('finance.profit-loss.edit', $existing->id)
                ->with('info', "A Profit & Loss statement for {$defaultMonth} already exists. You are editing the existing statement.");
        }

        $start = Carbon::createFromFormat('Y-m', $defaultMonth)->startOfMonth();
        $end = Carbon::createFromFormat('Y-m', $defaultMonth)->endOfMonth();

        return view('finance.profit_loss.create', [
            'defaultMonth' => $defaultMonth,
            'periodStart' => $start->toDateString(),
            'periodEnd' => $end->toDateString(),
            'statementDate' => now()->toDateString(),
            'financialYear' => Carbon::now()->format('Y').'/'.(Carbon::now()->format('Y') + 1),
        ]);
    }

    /**
     * Store manually prepared Profit & Loss statement with itemized line items.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'statement_title' => ['required', 'string', 'max:191'],
            'company_name' => ['required', 'string', 'max:191'],
            'financial_year' => ['required', 'string', 'max:20'],
            'reporting_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'statement_date' => ['required', 'date'],
            'income_tax_expense' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.section' => ['required', 'in:revenue,cost_of_sales,operating_expense,finance_expense'],
            'items.*.category' => ['required', 'string', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.amount' => ['required', 'numeric', 'min:0'],
            'action' => ['nullable', 'in:draft,submit'],
        ]);

        $status = ($request->input('action') === 'submit') ? 'submitted' : 'draft';

        $statement = DB::transaction(function () use ($validated, $status) {
            $statement = ProfitLossStatement::create([
                'statement_title' => $validated['statement_title'],
                'company_name' => $validated['company_name'],
                'financial_year' => $validated['financial_year'],
                'reporting_month' => $validated['reporting_month'],
                'period_start' => $validated['period_start'],
                'period_end' => $validated['period_end'],
                'statement_date' => $validated['statement_date'],
                'income_tax_expense' => $validated['income_tax_expense'] ?? 0.00,
                'status' => $status,
                'prepared_by' => auth()->id(),
                'notes' => $validated['notes'],
            ]);

            foreach ($validated['items'] as $index => $itemData) {
                $statement->items()->create([
                    'section' => $itemData['section'],
                    'category' => $itemData['category'],
                    'description' => $itemData['description'],
                    'amount' => $itemData['amount'],
                    'sort_order' => $index + 1,
                ]);
            }

            $statement->recalculateTotals();

            FinanceAuditLog::record(
                action: 'profit_loss_created',
                entityName: "P&L Statement for {$statement->reporting_month}",
                model: $statement,
                newValues: [
                    'revenue' => (float) $statement->total_revenue,
                    'net_profit' => (float) $statement->net_profit_after_tax,
                    'status' => $statement->status,
                ]
            );

            return $statement;
        });

        $msg = $status === 'submitted'
            ? 'Profit & Loss statement saved and submitted for Finance Manager / Admin approval.'
            : 'Profit & Loss statement saved as draft successfully.';

        return redirect()->route('finance.profit-loss.show', $statement->id)->with('success', $msg);
    }

    /**
     * Show statement details in professional accounting layout.
     */
    public function show(int $id): View
    {
        $statement = ProfitLossStatement::with(['items', 'preparer', 'approver'])->findOrFail($id);

        $revenueItems = $statement->items->where('section', 'revenue');
        $costOfSalesItems = $statement->items->where('section', 'cost_of_sales');
        $opExpenseItems = $statement->items->where('section', 'operating_expense');
        $financeExpenseItems = $statement->items->where('section', 'finance_expense');

        return view('finance.profit_loss.show', [
            'statement' => $statement,
            'revenueItems' => $revenueItems,
            'costOfSalesItems' => $costOfSalesItems,
            'opExpenseItems' => $opExpenseItems,
            'financeExpenseItems' => $financeExpenseItems,
        ]);
    }

    /**
     * Edit statement (allows editing past months and any existing statement by Super Admin).
     */
    public function edit(int $id): View|RedirectResponse
    {
        $statement = ProfitLossStatement::with('items')->findOrFail($id);

        return view('finance.profit_loss.edit', [
            'statement' => $statement,
        ]);
    }

    /**
     * Update statement for any month (including past months).
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $statement = ProfitLossStatement::findOrFail($id);

        $validated = $request->validate([
            'statement_title' => ['required', 'string', 'max:191'],
            'company_name' => ['required', 'string', 'max:191'],
            'financial_year' => ['required', 'string', 'max:20'],
            'reporting_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'statement_date' => ['nullable', 'date'],
            'income_tax_expense' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.section' => ['required', 'in:revenue,cost_of_sales,operating_expense,finance_expense'],
            'items.*.category' => ['required', 'string', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.amount' => ['required', 'numeric', 'min:0'],
        ]);

        $wasApproved = $statement->status === 'approved';
        $oldRevenue = (float) $statement->total_revenue;
        $oldNetProfit = (float) $statement->net_profit_after_tax;

        DB::transaction(function () use ($statement, $validated, $wasApproved, $oldRevenue, $oldNetProfit) {
            $statement->update([
                'statement_title' => $validated['statement_title'],
                'company_name' => $validated['company_name'],
                'financial_year' => $validated['financial_year'],
                'reporting_month' => $validated['reporting_month'],
                'period_start' => $validated['period_start'],
                'period_end' => $validated['period_end'],
                'statement_date' => $validated['statement_date'] ?? $statement->statement_date ?? now()->toDateString(),
                'income_tax_expense' => $validated['income_tax_expense'] ?? 0.00,
                'notes' => $validated['notes'],
            ]);

            $statement->items()->delete();

            foreach ($validated['items'] as $index => $itemData) {
                $statement->items()->create([
                    'section' => $itemData['section'],
                    'category' => $itemData['category'],
                    'description' => $itemData['description'],
                    'amount' => $itemData['amount'],
                    'sort_order' => $index + 1,
                ]);
            }

            $statement->recalculateTotals();

            FinanceAuditLog::record(
                action: $wasApproved ? 'profit_loss_amended' : 'profit_loss_updated',
                entityName: "P&L Statement for {$statement->reporting_month} (ID: {$statement->id})",
                model: $statement,
                oldValues: [
                    'revenue' => $oldRevenue,
                    'net_profit' => $oldNetProfit,
                ],
                newValues: [
                    'revenue' => (float) $statement->total_revenue,
                    'net_profit' => (float) $statement->net_profit_after_tax,
                ]
            );
        });

        $msg = $wasApproved
            ? 'Approved Profit & Loss statement for '.$statement->reporting_month.' has been updated by Super Admin.'
            : 'Profit & Loss statement for '.$statement->reporting_month.' updated successfully.';

        return redirect()->route('finance.profit-loss.show', $statement->id)->with('success', $msg);
    }

    /**
     * Submit statement for approval.
     */
    public function submit(int $id): RedirectResponse
    {
        $statement = ProfitLossStatement::findOrFail($id);

        if ($statement->status === 'approved') {
            return back()->with('error', 'This statement has already been approved.');
        }

        $statement->update(['status' => 'submitted']);

        FinanceAuditLog::record(action: 'profit_loss_submitted', entityName: "P&L {$statement->reporting_month}", model: $statement);

        return back()->with('success', 'Statement submitted for approval.');
    }

    /**
     * Approve statement.
     */
    public function approve(int $id): RedirectResponse
    {
        if (! auth()->user()->canApproveFinance()) {
            return back()->with('error', 'Only Finance Managers or Administrators have permission to approve financial statements.');
        }

        $statement = ProfitLossStatement::findOrFail($id);

        $statement->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => auth()->id(),
        ]);

        FinanceAuditLog::record(action: 'profit_loss_approved', entityName: "P&L {$statement->reporting_month}", model: $statement);

        return back()->with('success', 'Profit & Loss statement approved and locked successfully.');
    }

    /**
     * Print-friendly view for PDF printing.
     */
    public function printView(int $id): View
    {
        $statement = ProfitLossStatement::with(['items', 'preparer', 'approver'])->findOrFail($id);

        return view('finance.profit_loss.print', [
            'statement' => $statement,
            'revenueItems' => $statement->items->where('section', 'revenue'),
            'costOfSalesItems' => $statement->items->where('section', 'cost_of_sales'),
            'opExpenseItems' => $statement->items->where('section', 'operating_expense'),
            'financeExpenseItems' => $statement->items->where('section', 'finance_expense'),
        ]);
    }

    /**
     * Export statement to CSV.
     */
    public function exportCsv(int $id): StreamedResponse
    {
        $statement = ProfitLossStatement::with('items')->findOrFail($id);

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"profit-loss-{$statement->reporting_month}.csv\"",
        ];

        return response()->stream(function () use ($statement) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

            fputcsv($handle, [$statement->company_name]);
            fputcsv($handle, [$statement->statement_title]);
            fputcsv($handle, ['Reporting Month', $statement->reporting_month]);
            fputcsv($handle, ['Status', strtoupper($statement->status)]);
            fputcsv($handle, []);

            fputcsv($handle, ['Section', 'Category', 'Description', 'Amount (LKR)']);

            foreach ($statement->items as $item) {
                fputcsv($handle, [
                    ucwords(str_replace('_', ' ', $item->section)),
                    $item->category,
                    $item->description,
                    number_format($item->amount, 2, '.', ''),
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['SUMMARY TOTALS', '', '', '']);
            fputcsv($handle, ['Total Revenue', '', '', number_format($statement->total_revenue, 2, '.', '')]);
            fputcsv($handle, ['Cost of Sales', '', '', number_format($statement->total_cost_of_sales, 2, '.', '')]);
            fputcsv($handle, ['Gross Profit', '', '', number_format($statement->gross_profit, 2, '.', '')]);
            fputcsv($handle, ['Operating Expenses', '', '', number_format($statement->total_operating_expenses, 2, '.', '')]);
            fputcsv($handle, ['Operating Profit', '', '', number_format($statement->operating_profit, 2, '.', '')]);
            fputcsv($handle, ['Finance Costs', '', '', number_format($statement->total_finance_costs, 2, '.', '')]);
            fputcsv($handle, ['Profit Before Tax (PBT)', '', '', number_format($statement->profit_before_tax, 2, '.', '')]);
            fputcsv($handle, ['Income Tax Expense', '', '', number_format($statement->income_tax_expense, 2, '.', '')]);
            fputcsv($handle, ['Net Profit After Tax (NPAT)', '', '', number_format($statement->net_profit_after_tax, 2, '.', '')]);

            fclose($handle);
        }, 200, $headers);
    }
}
