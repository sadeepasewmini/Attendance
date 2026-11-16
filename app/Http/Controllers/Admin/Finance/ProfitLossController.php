<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\MonthlyPlLine;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\PlAuditLog;
use App\Services\Finance\MonthlyProfitAndLossService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ProfitLossController extends Controller
{
    public function __construct(
        protected MonthlyProfitAndLossService $plService
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $now = Carbon::now();
        $selectedYear = (int) $request->input('year', $now->year);
        $selectedMonth = (int) $request->input('month', $now->month);
        $viewMode = $request->input('view', 'monthly'); // 'monthly' or 'ytd'

        $statement = $this->plService->getOrInitializeStatement($selectedYear, $selectedMonth);
        $ytd = $this->plService->getYtdSummary($selectedYear, $selectedMonth);

        $prevMonthDate = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->subMonth();
        $nextMonthDate = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->addMonth();

        $currency = FinanceSetting::get('currency_symbol', 'Rs.');

        return view('admin.finance.pnl.index', compact(
            'statement',
            'ytd',
            'selectedYear',
            'selectedMonth',
            'viewMode',
            'prevMonthDate',
            'nextMonthDate',
            'currency'
        ));
    }

    public function updateLine(Request $request, MonthlyPlStatement $statement, MonthlyPlLine $line): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($statement->isLocked()) {
            return back()->with('error', 'This accounting period is locked. Please reopen the period before editing.');
        }

        $validated = $request->validate([
            'label' => ['sometimes', 'nullable', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
            'override_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $oldAmount = (float) $line->amount;
        $newAmount = (float) $validated['amount'];
        $oldLabel = $line->label;
        $newLabel = ! empty($validated['label']) ? $validated['label'] : $line->label;

        $line->update([
            'label' => $newLabel,
            'amount' => $newAmount,
            'note' => $validated['note'] ?? $line->note,
            'override_reason' => $validated['override_reason'] ?? $line->override_reason,
        ]);

        $this->plService->recalculateStatementTotals($statement);

        PlAuditLog::create([
            'statement_id' => $statement->id,
            'action' => 'line_updated',
            'line_key' => $newLabel,
            'old_value' => (string) $oldAmount,
            'new_value' => (string) $newAmount,
            'reason' => $validated['override_reason'] ?? ($oldLabel !== $newLabel ? "Renamed from '{$oldLabel}' to '{$newLabel}'" : 'Line amount edited'),
            'user_id' => $request->user()->id,
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('admin.finance.pnl.index', ['year' => $statement->year, 'month' => $statement->month])
            ->with('success', "Line item '{$newLabel}' updated successfully.");
    }

    public function storeLine(Request $request, MonthlyPlStatement $statement): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($statement->isLocked()) {
            return back()->with('error', 'This accounting period is locked. Reopen the period to add items.');
        }

        $validated = $request->validate([
            'section' => ['required', 'in:income,expense'],
            'label' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $maxOrder = $statement->lines()->max('sort_order') ?? 0;

        $line = MonthlyPlLine::create([
            'statement_id' => $statement->id,
            'section' => $validated['section'],
            'label' => $validated['label'],
            'amount' => $validated['amount'],
            'is_standard' => false,
            'note' => $validated['note'] ?? null,
            'sort_order' => $maxOrder + 1,
        ]);

        $this->plService->recalculateStatementTotals($statement);

        PlAuditLog::create([
            'statement_id' => $statement->id,
            'action' => 'line_added',
            'line_key' => $line->label,
            'new_value' => (string) $line->amount,
            'reason' => 'Line item added by Super Admin',
            'user_id' => $request->user()->id,
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('admin.finance.pnl.index', ['year' => $statement->year, 'month' => $statement->month])
            ->with('success', "Line item '{$line->label}' added.");
    }

    public function destroyLine(Request $request, MonthlyPlStatement $statement, MonthlyPlLine $line): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        if ($statement->isLocked()) {
            return back()->with('error', 'This period is locked. Reopen the period to make modifications.');
        }

        $label = $line->label;
        $amount = $line->amount;
        $line->delete();

        $this->plService->recalculateStatementTotals($statement);

        PlAuditLog::create([
            'statement_id' => $statement->id,
            'action' => 'line_deleted',
            'line_key' => $label,
            'old_value' => (string) $amount,
            'reason' => 'Line item deleted by Super Admin',
            'user_id' => $request->user()->id,
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('admin.finance.pnl.index', ['year' => $statement->year, 'month' => $statement->month])
            ->with('success', "Line item '{$label}' deleted successfully.");
    }

    public function lock(Request $request, MonthlyPlStatement $statement): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $this->plService->lockStatement($statement, $request->user()->id);

        return redirect()->route('admin.finance.pnl.index', ['year' => $statement->year, 'month' => $statement->month])
            ->with('success', "P&L Statement for {$statement->year}-".sprintf('%02d', $statement->month).' locked and finalized.');
    }

    public function reopen(Request $request, MonthlyPlStatement $statement): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $this->plService->reopenStatement($statement, $request->user()->id, $request->input('reason'));

        return redirect()->route('admin.finance.pnl.index', ['year' => $statement->year, 'month' => $statement->month])
            ->with('success', "Accounting period reopened for {$statement->year}-".sprintf('%02d', $statement->month).'.');
    }

    public function export(Request $request, MonthlyPlStatement $statement): Response
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $statement->load('lines');
        $csvFileName = "PnL_Statement_{$statement->year}_".sprintf('%02d', $statement->month).'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$csvFileName}\"",
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['INSCRIPT (PVT) LTD - Profit & Loss Statement']);
        fputcsv($handle, ['Period:', Carbon::createFromDate($statement->year, $statement->month, 1)->format('F Y')]);
        fputcsv($handle, ['Currency:', $statement->currency_code]);
        fputcsv($handle, ['Status:', strtoupper($statement->status)]);
        fputcsv($handle, []);

        fputcsv($handle, ['REVENUE / INCOME', 'Amount (LKR)', 'Notes']);
        foreach ($statement->lines->where('section', 'income') as $line) {
            fputcsv($handle, [$line->label, number_format((float) $line->amount, 2, '.', ''), $line->note ?? '']);
        }
        fputcsv($handle, ['TOTAL REVENUE', number_format((float) $statement->total_income, 2, '.', ''), '']);
        fputcsv($handle, []);

        fputcsv($handle, ['OPERATING EXPENSES', 'Amount (LKR)', 'Notes']);
        foreach ($statement->lines->where('section', 'expense') as $line) {
            fputcsv($handle, [$line->label, number_format((float) $line->amount, 2, '.', ''), $line->note ?? '']);
        }
        fputcsv($handle, ['TOTAL EXPENSES', number_format((float) $statement->total_expenses, 2, '.', ''), '']);
        fputcsv($handle, []);

        fputcsv($handle, ['OPERATING PROFIT / (LOSS) BEFORE TAX', number_format((float) $statement->net_profit, 2, '.', ''), '']);
        fputcsv($handle, ['Tax Expense ('.$statement->tax_rate_percent.'%)', number_format((float) $statement->tax_expense, 2, '.', ''), '']);
        fputcsv($handle, ['NET EARNINGS AFTER TAX', number_format((float) $statement->net_earnings, 2, '.', ''), '']);

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content, 200, $headers);
    }
}
