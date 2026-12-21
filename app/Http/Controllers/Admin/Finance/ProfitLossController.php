<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceCategory;
use App\Models\Finance\MonthlyPlLine;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\Payroll;
use App\Models\Finance\PlAuditLog;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxConfiguration;
use App\Services\Finance\AnnualTaxService;
use App\Services\Finance\FinanceSynchronizationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfitLossController extends Controller
{
    public function __construct(
        protected FinanceSynchronizationService $syncService,
        protected AnnualTaxService $annualTaxService
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $now = Carbon::now();
        $selectedYear = (int) $request->input('year', $now->year);
        $selectedMonth = (int) $request->input('month', $now->month);
        $viewMode = $request->input('view', 'monthly');

        $statement = $this->syncService->getOrInitializeStatement($selectedYear, $selectedMonth);
        $ytd = $this->syncService->getYtdSummary($selectedYear, $selectedMonth);

        $prevMonthDate = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->subMonth();
        $nextMonthDate = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->addMonth();

        $currency = finance_currency_symbol();
        $operatingMargin = $statement->operating_margin;
        $netProfitMargin = $statement->net_profit_margin;

        $periodDate = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->toDateString();
        $taxAssessment = TaxAssessment::with('adjustments')->where('period_month', $periodDate)->first();
        if ($taxAssessment) {
            $taxAssessment = $this->syncService->reconcileDraftAssessmentWithStatement($taxAssessment, $statement);
        }

        $unlockHistory = $statement->auditLogs()
            ->with('user:id,name,email')
            ->where('action', 'reopened')
            ->latest('id')
            ->paginate(10, ['*'], 'unlock_page')
            ->withQueryString();

        $annualTaxYear = TaxConfiguration::getAssessmentYear(Carbon::createFromDate($selectedYear, $selectedMonth, 1));
        $annualTaxAssessment = $this->annualTaxService->syncAnnualAssessment($annualTaxYear, createIfMissing: false);

        return view('admin.finance.pnl.index', compact(
            'statement',
            'ytd',
            'selectedYear',
            'selectedMonth',
            'viewMode',
            'prevMonthDate',
            'nextMonthDate',
            'currency',
            'operatingMargin',
            'netProfitMargin',
            'taxAssessment',
            'annualTaxYear',
            'annualTaxAssessment',
            'unlockHistory'
        ));
    }

    public function updateLine(Request $request, MonthlyPlStatement $statement, MonthlyPlLine $line): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        abort_unless((int) $line->statement_id === (int) $statement->id, 404);

        if ($statement->isLocked()) {
            return back()->with('error', 'This accounting period is locked. Please reopen the period before editing.');
        }

        if ($line->is_linked && str_starts_with((string) $line->link_source, 'Monthly Payroll')) {
            $periodDate = Carbon::createFromDate($statement->year, $statement->month, 1)->toDateString();
            $payroll = Payroll::whereDate('payroll_month', $periodDate)->first();
            if ($payroll && ($payroll->isLocked() || in_array($payroll->status, ['approved', 'paid'], true))) {
                return back()->with('error', 'Cannot modify linked Salary line because Monthly Payroll for this period is approved or paid.');
            }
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
        $newLabel = ! empty($validated['label']) ? trim($validated['label']) : $line->label;

        DB::transaction(function () use ($statement, $line, $validated, $oldAmount, $newAmount, $oldLabel, $newLabel, $request) {
            $line->update([
                'label' => $newLabel,
                'amount' => $newAmount,
                'note' => array_key_exists('note', $validated) ? $validated['note'] : $line->note,
                'override_reason' => array_key_exists('override_reason', $validated) ? $validated['override_reason'] : $line->override_reason,
            ]);

            $reason = $validated['override_reason']
                ?? ($oldLabel !== $newLabel ? "Renamed from '{$oldLabel}' to '{$newLabel}'" : 'Line amount edited from P&L');

            $this->syncService->syncPlLineAdjusted($statement, $line->fresh(), $reason, $oldLabel);

            PlAuditLog::create([
                'statement_id' => $statement->id,
                'action' => 'line_updated',
                'line_key' => $newLabel,
                'old_value' => (string) $oldAmount,
                'new_value' => (string) $newAmount,
                'reason' => $reason,
                'user_id' => $request->user()->id,
                'ip_address' => $request->ip(),
            ]);

            FinanceAuditLog::log(
                actionType: 'pnl_line_updated',
                module: 'pnl',
                recordId: $line->id,
                recordType: MonthlyPlLine::class,
                oldValue: ['label' => $oldLabel, 'amount' => $oldAmount],
                newValue: ['label' => $newLabel, 'amount' => $newAmount],
                reason: $reason
            );
        });

        $this->syncAnnualTaxForStatement($statement);

        return redirect()->route('admin.finance.pnl.index', ['year' => $statement->year, 'month' => $statement->month])
            ->with('success', "Line item '{$newLabel}' updated and synchronized across Income, Expenses, and Tax.");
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

        $lineLabel = trim($validated['label']);
        $createdOrUpdatedLabel = $lineLabel;

        DB::transaction(function () use ($statement, $validated, $lineLabel, &$createdOrUpdatedLabel, $request) {
            $existingLine = $statement->lines()
                ->where('section', $validated['section'])
                ->whereRaw('LOWER(label) = ?', [strtolower($lineLabel)])
                ->first();

            if ($existingLine) {
                $oldAmount = (float) $existingLine->amount;
                $newAmount = round($oldAmount + (float) $validated['amount'], 2);

                $existingLine->update([
                    'amount' => $newAmount,
                    'note' => $validated['note'] ?? $existingLine->note,
                ]);

                $this->syncService->syncPlLineAdjusted($statement, $existingLine->fresh(), $validated['note'] ?? 'Merged addition into existing P&L line');
                $createdOrUpdatedLabel = $existingLine->label;

                PlAuditLog::create([
                    'statement_id' => $statement->id,
                    'action' => 'line_updated',
                    'line_key' => $existingLine->label,
                    'old_value' => (string) $oldAmount,
                    'new_value' => (string) $newAmount,
                    'reason' => $validated['note'] ?? 'Amount added to existing category line',
                    'user_id' => $request->user()->id,
                    'ip_address' => $request->ip(),
                ]);

                FinanceAuditLog::log(
                    actionType: 'pnl_line_updated',
                    module: 'pnl',
                    recordId: $existingLine->id,
                    recordType: MonthlyPlLine::class,
                    oldValue: ['label' => $existingLine->label, 'amount' => $oldAmount],
                    newValue: ['label' => $existingLine->label, 'amount' => $newAmount],
                    reason: $validated['note'] ?? 'Merged addition into existing P&L line'
                );

                return;
            }

            $matchingCategory = FinanceCategory::where('type', $validated['section'])
                ->whereRaw('LOWER(name) = ?', [strtolower($lineLabel)])
                ->first();

            $maxOrder = $statement->lines()->max('sort_order') ?? 0;

            $line = MonthlyPlLine::create([
                'statement_id' => $statement->id,
                'section' => $validated['section'],
                'label' => $matchingCategory ? $matchingCategory->name : $lineLabel,
                'amount' => $validated['amount'],
                'is_standard' => (bool) $matchingCategory,
                'note' => $validated['note'] ?? null,
                'sort_order' => $maxOrder + 1,
            ]);

            $this->syncService->syncPlLineAdjusted($statement, $line, $validated['note'] ?? 'Line item added via P&L');
            $createdOrUpdatedLabel = $line->label;

            PlAuditLog::create([
                'statement_id' => $statement->id,
                'action' => 'line_added',
                'line_key' => $line->label,
                'new_value' => (string) $line->amount,
                'reason' => $validated['note'] ?? 'Line item added by Super Admin',
                'user_id' => $request->user()->id,
                'ip_address' => $request->ip(),
            ]);

            FinanceAuditLog::log(
                actionType: 'pnl_line_added',
                module: 'pnl',
                recordId: $line->id,
                recordType: MonthlyPlLine::class,
                newValue: ['section' => $line->section, 'label' => $line->label, 'amount' => (float) $line->amount],
                reason: $validated['note'] ?? 'Line item added via P&L'
            );
        });

        $this->syncAnnualTaxForStatement($statement);

        return redirect()->route('admin.finance.pnl.index', ['year' => $statement->year, 'month' => $statement->month])
            ->with('success', "Line item '{$createdOrUpdatedLabel}' saved and synchronized.");
    }

    public function destroyLine(Request $request, MonthlyPlStatement $statement, MonthlyPlLine $line): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        abort_unless((int) $line->statement_id === (int) $statement->id, 404);

        if ($statement->isLocked()) {
            return back()->with('error', 'This period is locked. Reopen the period to make modifications.');
        }

        if ($line->is_linked && str_starts_with((string) $line->link_source, 'Monthly Payroll')) {
            return back()->with('error', 'Cannot delete the linked Monthly Payroll expense line.');
        }

        $label = $line->label;
        $section = $line->section;
        $amount = $line->amount;

        DB::transaction(function () use ($statement, $line, $section, $label, $amount, $request) {
            $lineId = $line->id;

            $line->delete();

            $this->syncService->syncPlLineDeleted($statement, $section, $label, "Line item '{$label}' deleted/reversed from P&L");

            PlAuditLog::create([
                'statement_id' => $statement->id,
                'action' => 'line_deleted',
                'line_key' => $label,
                'old_value' => (string) $amount,
                'reason' => 'Line item deleted by Super Admin',
                'user_id' => $request->user()->id,
                'ip_address' => $request->ip(),
            ]);

            FinanceAuditLog::log(
                actionType: 'pnl_line_deleted',
                module: 'pnl',
                recordId: $lineId,
                recordType: MonthlyPlLine::class,
                oldValue: ['section' => $section, 'label' => $label, 'amount' => (float) $amount],
                reason: "Line item '{$label}' deleted from P&L"
            );
        });

        $this->syncAnnualTaxForStatement($statement);

        return redirect()->route('admin.finance.pnl.index', ['year' => $statement->year, 'month' => $statement->month])
            ->with('success', "Line item '{$label}' removed and synchronized across Income, Expenses, and Tax.");
    }

    public function lock(Request $request, MonthlyPlStatement $statement): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $this->syncService->lockStatement($statement, $request->user()->id);
        $this->syncAnnualTaxForStatement($statement);

        return redirect()->route('admin.finance.pnl.index', ['year' => $statement->year, 'month' => $statement->month])
            ->with('success', "P&L Statement for {$statement->year}-".sprintf('%02d', $statement->month).' locked and finalized.');
    }

    public function reopen(Request $request, MonthlyPlStatement $statement): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        if (! $statement->isLocked()) {
            return redirect()->route('admin.finance.pnl.index', ['year' => $statement->year, 'month' => $statement->month])
                ->with('error', 'This P&L statement is already unlocked.');
        }

        $this->syncService->reopenStatement($statement, $request->user()->id, trim($validated['reason']));
        $this->syncAnnualTaxForStatement($statement);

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

        $curr = finance_currency_code();

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['INSCRIPT (PVT) LTD - Profit & Loss Statement']);
        fputcsv($handle, ['Period:', Carbon::createFromDate($statement->year, $statement->month, 1)->format('F Y')]);
        fputcsv($handle, ['Currency:', $curr]);
        fputcsv($handle, ['Status:', strtoupper($statement->status)]);
        fputcsv($handle, []);

        fputcsv($handle, ['REVENUE / INCOME', "Amount ({$curr})", 'Notes']);
        foreach ($statement->lines->where('section', 'income') as $line) {
            fputcsv($handle, [$line->label, finance_money_raw($line->amount), $line->note ?? '']);
        }
        fputcsv($handle, ['TOTAL REVENUE', finance_money_raw($statement->total_income), '']);
        fputcsv($handle, []);

        fputcsv($handle, ['OPERATING EXPENSES', "Amount ({$curr})", 'Notes']);
        foreach ($statement->lines->where('section', 'expense') as $line) {
            fputcsv($handle, [$line->label, finance_money_raw($line->amount), $line->note ?? '']);
        }
        fputcsv($handle, ['TOTAL EXPENSES', finance_money_raw($statement->total_expenses), '']);
        fputcsv($handle, []);

        fputcsv($handle, ['OPERATING PROFIT / (LOSS) BEFORE TAX', finance_money_raw($statement->net_profit), '']);
        fputcsv($handle, ['Operating Margin (%)', number_format($statement->operating_margin, 2).'%', '']);
        fputcsv($handle, ['Tax Expense ('.$statement->tax_rate_percent.'%)', finance_money_raw($statement->tax_expense), '']);
        fputcsv($handle, ['NET EARNINGS AFTER TAX', finance_money_raw($statement->net_earnings), '']);
        fputcsv($handle, ['Net Profit Margin (%)', number_format($statement->net_profit_margin, 2).'%', '']);

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content, 200, $headers);
    }

    public function exportPdf(Request $request, MonthlyPlStatement $statement): Response
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $statement->load(['lines', 'finalizer']);
        $ytd = $this->syncService->getYtdSummary($statement->year, $statement->month);

        $logoPath = public_path('images/inscript-logo-official.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
            : null;

        $fileName = "PnL_Statement_{$statement->year}_".sprintf('%02d', $statement->month).'.pdf';

        return Pdf::loadView('admin.finance.pnl.pdf', [
            'statement' => $statement,
            'ytd' => $ytd,
            'currencyCode' => finance_currency_code(),
            'decimals' => finance_currency_decimals(),
            'logoBase64' => $logoBase64,
            'generatedAt' => Carbon::now(config('app.timezone', 'Asia/Colombo'))->format('d M Y, h:i A'),
        ])
            ->setPaper('a4', 'portrait')
            ->download($fileName);
    }

    private function syncAnnualTaxForStatement(MonthlyPlStatement $statement): void
    {
        $periodDate = Carbon::createFromDate($statement->year, $statement->month, 1);
        $taxYear = TaxConfiguration::getAssessmentYear($periodDate);
        $this->annualTaxService->syncAnnualAssessment($taxYear, createIfMissing: true);
    }
}
