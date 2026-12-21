<?php

namespace App\Services\Finance;

use App\Models\Finance\CreditNote;
use App\Models\Finance\Customer;
use App\Models\Finance\FinanceCategory;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinanceTransaction;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceAuditLog;
use App\Models\Finance\InvoicePayment;
use App\Models\Finance\InvoiceSeries;
use App\Models\Finance\InvoiceSetting;
use App\Models\Finance\InvoiceTaxCode;
use App\Models\Finance\TaxConfiguration;
use App\Models\Finance\TaxIndirectTaxEntry;
use App\Models\Finance\TaxRevenueReview;
use App\Models\Finance\TaxWithholdingEntry;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InvoiceService
{
    public function createDraft(array $data, array $items, User $user): Invoice
    {
        return DB::transaction(function () use ($data, $items, $user): Invoice {
            $customer = Customer::findOrFail((int) $data['customer_id']);
            $series = ! empty($data['series_id'])
                ? InvoiceSeries::findOrFail((int) $data['series_id'])
                : InvoiceSeries::where('is_active', true)->orderByDesc('is_default')->orderBy('id')->firstOrFail();

            $issueDate = ! empty($data['issue_date']) ? Carbon::parse($data['issue_date']) : Carbon::today();
            $termsDays = (int) ($data['payment_terms_days'] ?? $customer->payment_terms_days ?? 14);
            $dueDate = ! empty($data['due_date']) ? Carbon::parse($data['due_date']) : $issueDate->copy()->addDays($termsDays);

            $currency = strtoupper((string) ($data['currency'] ?? $customer->default_currency ?? 'LKR'));
            $exchangeRate = $currency === 'LKR' ? 1.0 : round((float) ($data['exchange_rate'] ?? 0), 6);
            if ($exchangeRate <= 0) {
                throw new DomainException('Foreign-currency invoices require a positive exchange rate.');
            }

            $calculated = $this->calculateLineItems($items, $issueDate);

            $invoice = Invoice::create([
                'customer_id' => $customer->id,
                'series_id' => $series->id,
                'project_id' => $data['project_id'] ?? null,
                'service_export_contract_id' => $data['service_export_contract_id'] ?? null,
                'invoice_number' => null,
                'status' => 'draft',
                'issue_date' => $issueDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'currency' => $currency,
                'exchange_rate' => $exchangeRate,
                'exchange_rate_source' => $currency === 'LKR' ? 'Base Currency' : ($data['exchange_rate_source'] ?? null),
                'exchange_rate_date' => $currency === 'LKR' ? $issueDate->toDateString() : ($data['exchange_rate_date'] ?? $issueDate->toDateString()),
                'subtotal' => $calculated['subtotal'],
                'discount_total' => $calculated['discount_total'],
                'tax_total' => $calculated['tax_total'],
                'tax_breakdown' => $calculated['tax_breakdown'],
                'total' => $calculated['total'],
                'lkr_total' => round($calculated['total'] * $exchangeRate, 2),
                'amount_paid' => 0,
                'wht_deducted_total' => 0,
                'notes' => $data['notes'] ?? null,
                'terms' => $data['terms'] ?? null,
                'created_by' => $user->id,
                'is_locked' => false,
            ]);

            foreach ($calculated['items'] as $idx => $itemRow) {
                $invoice->items()->create([
                    ...$itemRow,
                    'sort_order' => $idx + 1,
                ]);
            }

            $this->logAudit($invoice, 'draft_created', null, 'draft', null, [
                'total' => $invoice->total,
                'currency' => $invoice->currency,
            ], $user);

            return $invoice->fresh(['items', 'customer', 'series']);
        });
    }

    public function updateDraft(Invoice $invoice, array $data, array $items, User $user): Invoice
    {
        if ($invoice->isImmutable()) {
            throw new DomainException("Issued invoice {$invoice->invoice_number} is immutable and cannot be edited.");
        }

        return DB::transaction(function () use ($invoice, $data, $items, $user): Invoice {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($locked->isImmutable()) {
                throw new DomainException("Issued invoice {$locked->invoice_number} is immutable and cannot be edited.");
            }

            $customer = ! empty($data['customer_id']) ? Customer::findOrFail((int) $data['customer_id']) : $locked->customer;
            $seriesId = ! empty($data['series_id']) ? (int) $data['series_id'] : $locked->series_id;

            $issueDate = ! empty($data['issue_date']) ? Carbon::parse($data['issue_date']) : Carbon::parse($locked->issue_date ?? now());
            $dueDate = ! empty($data['due_date']) ? Carbon::parse($data['due_date']) : Carbon::parse($locked->due_date ?? $issueDate);

            $currency = strtoupper((string) ($data['currency'] ?? $locked->currency));
            $exchangeRate = $currency === 'LKR' ? 1.0 : round((float) ($data['exchange_rate'] ?? $locked->exchange_rate), 6);
            if ($exchangeRate <= 0) {
                throw new DomainException('Foreign-currency invoices require a positive exchange rate.');
            }

            $calculated = $this->calculateLineItems($items, $issueDate);

            $locked->update([
                'customer_id' => $customer->id,
                'series_id' => $seriesId,
                'project_id' => $data['project_id'] ?? $locked->project_id,
                'service_export_contract_id' => $data['service_export_contract_id'] ?? $locked->service_export_contract_id,
                'issue_date' => $issueDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'currency' => $currency,
                'exchange_rate' => $exchangeRate,
                'exchange_rate_source' => $currency === 'LKR' ? 'Base Currency' : ($data['exchange_rate_source'] ?? $locked->exchange_rate_source),
                'exchange_rate_date' => $currency === 'LKR' ? $issueDate->toDateString() : ($data['exchange_rate_date'] ?? $locked->exchange_rate_date),
                'subtotal' => $calculated['subtotal'],
                'discount_total' => $calculated['discount_total'],
                'tax_total' => $calculated['tax_total'],
                'tax_breakdown' => $calculated['tax_breakdown'],
                'total' => $calculated['total'],
                'lkr_total' => round($calculated['total'] * $exchangeRate, 2),
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $locked->notes,
                'terms' => array_key_exists('terms', $data) ? $data['terms'] : $locked->terms,
            ]);

            $locked->items()->delete();
            foreach ($calculated['items'] as $idx => $itemRow) {
                $locked->items()->create([
                    ...$itemRow,
                    'sort_order' => $idx + 1,
                ]);
            }

            $this->logAudit($locked, 'draft_updated', 'draft', 'draft', null, [
                'total' => $locked->total,
                'currency' => $locked->currency,
            ], $user);

            return $locked->fresh(['items', 'customer', 'series']);
        });
    }

    public function issue(Invoice $invoice, User $user, ?CarbonInterface $issueDate = null): Invoice
    {
        return DB::transaction(function () use ($invoice, $user, $issueDate): Invoice {
            $locked = Invoice::with(['items.taxCode', 'customer', 'serviceExportContract'])
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isImmutable()) {
                throw new DomainException("Invoice {$locked->invoice_number} is already issued and locked.");
            }

            if ($locked->items->isEmpty()) {
                throw new DomainException('Cannot issue an invoice with no line items.');
            }

            if ($locked->currency !== 'LKR' && (float) $locked->exchange_rate <= 0) {
                throw new DomainException('Foreign-currency invoice requires a positive exchange rate before issuing.');
            }

            $series = InvoiceSeries::whereKey($locked->series_id)->lockForUpdate()->firstOrFail();
            $sequence = (int) $series->next_number;
            $invoiceNumber = $series->formatNumber($sequence);

            $series->update(['next_number' => $sequence + 1]);

            $effectiveIssueDate = $issueDate
                ? Carbon::parse($issueDate)
                : ($locked->issue_date ? Carbon::parse($locked->issue_date) : Carbon::today());
            $termsDays = (int) ($locked->customer?->payment_terms_days ?? 14);
            $effectiveDueDate = $locked->due_date
                ? Carbon::parse($locked->due_date)
                : $effectiveIssueDate->copy()->addDays($termsDays);

            $snapshot = $this->buildSnapshot($locked, $effectiveIssueDate);

            $locked->update([
                'invoice_number' => $invoiceNumber,
                'status' => 'issued',
                'issue_date' => $effectiveIssueDate->toDateString(),
                'due_date' => $effectiveDueDate->toDateString(),
                'snapshot' => $snapshot,
                'issued_by' => $user->id,
                'issued_at' => now(),
                'is_locked' => true,
            ]);

            $this->syncRevenueReviewOnIssue($locked);
            $this->syncIndirectTaxOnIssue($locked);

            $this->logAudit($locked, 'issued', 'draft', 'issued', null, [
                'invoice_number' => $invoiceNumber,
                'total' => $locked->total,
                'lkr_total' => $locked->lkr_total,
            ], $user);

            return $locked->fresh(['items', 'customer', 'series', 'auditLogs']);
        });
    }

    public function recordPayment(Invoice $invoice, array $data, User $user): InvoicePayment
    {
        return DB::transaction(function () use ($invoice, $data, $user): InvoicePayment {
            $locked = Invoice::with('customer')->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($locked->isDraft() || $locked->status === 'cancelled') {
                throw new DomainException('Payments can only be recorded against active issued invoices.');
            }

            $amount = round((float) $data['amount'], 2);
            $whtDeducted = (bool) ($data['wht_deducted'] ?? false);
            $whtAmount = $whtDeducted ? round((float) ($data['wht_amount'] ?? 0), 2) : 0.00;

            if ($amount <= 0 && $whtAmount <= 0) {
                throw new DomainException('Payment amount or WHT deducted must be greater than zero.');
            }

            $balanceDue = $locked->balance_due;
            if (($amount + $whtAmount) > ($balanceDue + 0.01)) {
                throw new DomainException("Payment + WHT ({$amount} + {$whtAmount}) exceeds invoice balance due ({$balanceDue}).");
            }

            $paymentDate = ! empty($data['payment_date']) ? Carbon::parse($data['payment_date']) : Carbon::today();
            $rate = (float) $locked->exchange_rate;
            $lkrCashAmount = round($amount * $rate, 2);
            $lkrWhtAmount = round($whtAmount * $rate, 2);

            $financeTxId = null;
            if ($lkrCashAmount > 0 && Schema::hasTable('finance_transactions')) {
                $incomeCategory = FinanceCategory::where('type', 'income')->first();
                if (! $incomeCategory) {
                    $incomeCategory = FinanceCategory::create([
                        'name' => 'Invoice Receipts',
                        'type' => 'income',
                        'description' => 'Customer invoice payments',
                    ]);
                }

                $tx = FinanceTransaction::create([
                    'invoice_id' => $locked->id,
                    'category_id' => $incomeCategory->id,
                    'type' => 'income',
                    'transaction_date' => $paymentDate->toDateString(),
                    'amount' => $lkrCashAmount,
                    'description' => "Invoice {$locked->invoice_number} payment ({$locked->customer?->name})",
                    'reference_number' => $data['reference'] ?? $locked->invoice_number,
                    'accounting_month' => $paymentDate->copy()->startOfMonth()->toDateString(),
                    'source' => 'invoicing',
                    'notes' => $data['notes'] ?? null,
                    'created_by' => $user->id,
                ]);
                $financeTxId = $tx->id;
            }

            $payment = InvoicePayment::create([
                'company_id' => $locked->company_id,
                'invoice_id' => $locked->id,
                'payment_date' => $paymentDate->toDateString(),
                'amount' => $amount,
                'lkr_amount' => $lkrCashAmount,
                'payment_method' => $data['payment_method'] ?? 'bank_transfer',
                'reference' => $data['reference'] ?? null,
                'wht_deducted' => $whtDeducted,
                'wht_amount' => $whtAmount,
                'wht_certificate_no' => $data['wht_certificate_no'] ?? null,
                'finance_transaction_id' => $financeTxId,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $user->id,
            ]);

            if ($whtDeducted && $lkrWhtAmount > 0 && Schema::hasTable('tax_withholding_entries')) {
                $taxYear = TaxConfiguration::getAssessmentYear($paymentDate);
                $grossLkr = round($lkrCashAmount + $lkrWhtAmount, 2);
                $ratePct = $grossLkr > 0 ? round(($lkrWhtAmount / $grossLkr) * 100, 2) : 0.00;

                TaxWithholdingEntry::create([
                    'company_id' => $locked->company_id,
                    'invoice_id' => $locked->id,
                    'tax_year' => $taxYear,
                    'direction' => 'suffered_by_us',
                    'wht_category' => $data['wht_category'] ?? 'resident_service_fee',
                    'counterparty_name' => $locked->customer?->name ?? 'Customer',
                    'counterparty_tin' => $locked->customer?->tax_vat_no,
                    'transaction_date' => $paymentDate->toDateString(),
                    'gross_amount' => $grossLkr,
                    'rate_percent' => $ratePct,
                    'tax_amount' => $lkrWhtAmount,
                    'certificate_number' => $data['wht_certificate_no'] ?? null,
                    'status' => 'recorded',
                    'notes' => "WHT deducted on Invoice {$locked->invoice_number} (Payment #{$payment->id})",
                ]);
            }

            $oldStatus = $locked->status;
            $newPaid = round((float) $locked->amount_paid + $amount, 2);
            $newWht = round((float) $locked->wht_deducted_total + $whtAmount, 2);

            $locked->amount_paid = $newPaid;
            $locked->wht_deducted_total = $newWht;
            $remaining = $locked->balance_due;
            $newStatus = $remaining <= 0.01 ? 'paid' : 'partially_paid';
            $locked->status = $newStatus;
            $locked->save();

            $this->syncRevenueReviewOnPayment($locked);

            $this->logAudit($locked, 'payment_recorded', $oldStatus, $newStatus, null, [
                'payment_id' => $payment->id,
                'amount' => $amount,
                'wht_amount' => $whtAmount,
                'lkr_cash_amount' => $lkrCashAmount,
                'remaining_balance' => $remaining,
            ], $user);

            return $payment;
        });
    }

    public function createCreditNote(Invoice $invoice, array $data, User $user): CreditNote
    {
        return DB::transaction(function () use ($invoice, $data, $user): CreditNote {
            $locked = Invoice::with('customer')->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($locked->isDraft() || $locked->status === 'cancelled') {
                throw new DomainException('Credit notes can only be issued for active issued invoices.');
            }

            $reason = trim((string) ($data['reason'] ?? ''));
            if ($reason === '') {
                throw new DomainException('A reason is required to issue a credit note.');
            }

            $subtotal = round((float) $data['subtotal'], 2);
            $taxTotal = round((float) ($data['tax_total'] ?? 0), 2);
            $total = round($subtotal + $taxTotal, 2);

            if ($total <= 0) {
                throw new DomainException('Credit note total must be greater than zero.');
            }

            $existingCredited = (float) CreditNote::where('invoice_id', $locked->id)
                ->where('status', '!=', 'cancelled')
                ->sum('total');
            if (($existingCredited + $total) > ((float) $locked->total + 0.01)) {
                throw new DomainException('Credit note total exceeds remaining creditable invoice amount.');
            }

            $existingCount = CreditNote::where('company_id', $locked->company_id)
                ->lockForUpdate()
                ->count();
            $cnNumber = 'CN-'.str_pad((string) ($existingCount + 1), 4, '0', STR_PAD_LEFT);
            $issueDate = ! empty($data['issue_date']) ? Carbon::parse($data['issue_date']) : Carbon::today();
            $lkrTotal = round($total * (float) $locked->exchange_rate, 2);

            $creditNote = CreditNote::create([
                'company_id' => $locked->company_id,
                'invoice_id' => $locked->id,
                'credit_note_number' => $cnNumber,
                'issue_date' => $issueDate->toDateString(),
                'reason' => $reason,
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => $total,
                'lkr_total' => $lkrTotal,
                'status' => 'issued',
                'snapshot' => $locked->snapshot,
                'created_by' => $user->id,
            ]);

            $oldStatus = $locked->status;
            if ($locked->balance_due <= 0.01 && (float) $locked->amount_paid <= 0) {
                $locked->status = 'paid';
                $locked->save();
            }

            $this->syncRevenueReviewOnCreditNote($locked, $creditNote);

            $this->logAudit($locked, 'credit_note_issued', $oldStatus, $locked->status, $reason, [
                'credit_note_id' => $creditNote->id,
                'credit_note_number' => $cnNumber,
                'total' => $total,
            ], $user);

            return $creditNote;
        });
    }

    public function cancel(Invoice $invoice, string $reason, User $user): Invoice
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new DomainException('A cancellation reason is required.');
        }

        return DB::transaction(function () use ($invoice, $reason, $user): Invoice {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($locked->isDraft()) {
                throw new DomainException('Draft invoices cannot be cancelled; delete or edit the draft instead.');
            }

            if ($locked->status === 'cancelled') {
                throw new DomainException("Invoice {$locked->invoice_number} is already cancelled.");
            }

            if ((float) $locked->amount_paid > 0) {
                throw new DomainException('Invoices with recorded payments cannot be cancelled; issue a credit note instead.');
            }

            $oldStatus = $locked->status;
            $locked->update([
                'status' => 'cancelled',
                'cancelled_by' => $user->id,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            if (Schema::hasTable('tax_revenue_reviews')) {
                TaxRevenueReview::where('invoice_id', $locked->id)->update([
                    'amount_invoiced' => 0,
                    'amount_outstanding' => 0,
                    'accounting_revenue_recognised' => 0,
                    'taxable_income_recognised' => 0,
                ]);
            }

            if (Schema::hasTable('tax_indirect_tax_entries')) {
                TaxIndirectTaxEntry::where('invoice_id', $locked->id)->update([
                    'net_amount' => 0,
                    'tax_amount' => 0,
                    'gross_amount' => 0,
                    'notes' => "Cancelled invoice {$locked->invoice_number}: {$reason}",
                ]);
            }

            $this->logAudit($locked, 'cancelled', $oldStatus, 'cancelled', $reason, [], $user);

            return $locked->fresh(['auditLogs']);
        });
    }

    public function markOverdueInvoices(?CarbonInterface $asOf = null): int
    {
        $today = ($asOf ? Carbon::parse($asOf) : Carbon::today())->toDateString();
        $candidates = Invoice::withoutCompanyScope()
            ->whereIn('status', ['issued', 'sent', 'viewed', 'partially_paid'])
            ->whereDate('due_date', '<', $today)
            ->get();

        $count = 0;
        foreach ($candidates as $invoice) {
            if ($invoice->balance_due <= 0.01) {
                continue;
            }

            $oldStatus = $invoice->status;
            CompanyContext::runAsCompany((int) $invoice->company_id, function () use ($invoice, $oldStatus, $today): void {
                $invoice->status = 'overdue';
                $invoice->save();

                $this->logAudit($invoice, 'marked_overdue', $oldStatus, 'overdue', "Past due date ({$invoice->due_date?->toDateString()}) as of {$today}");
            });
            $count++;
        }

        return $count;
    }

    public function logAudit(
        Invoice $invoice,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $reason = null,
        array $metadata = [],
        ?User $user = null
    ): InvoiceAuditLog {
        return InvoiceAuditLog::create([
            'company_id' => $invoice->company_id,
            'invoice_id' => $invoice->id,
            'user_id' => $user?->id,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'reason' => $reason,
            'metadata' => $metadata,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{items: array<int, array<string, mixed>>, subtotal: float, discount_total: float, tax_total: float, total: float, tax_breakdown: array<int, array<string, mixed>>}
     */
    private function calculateLineItems(array $items, CarbonInterface $issueDate): array
    {
        $calculatedItems = [];
        $subtotal = 0.0;
        $discountTotal = 0.0;
        $taxTotal = 0.0;
        $breakdown = [];

        foreach ($items as $item) {
            $qty = round((float) ($item['quantity'] ?? 1), 3);
            $unitPrice = round((float) ($item['unit_price'] ?? 0), 2);
            $discount = round((float) ($item['discount_amount'] ?? 0), 2);
            $gross = round($qty * $unitPrice, 2);
            $lineSub = max(0.0, round($gross - $discount, 2));

            $taxCode = ! empty($item['tax_code_id'])
                ? InvoiceTaxCode::find((int) $item['tax_code_id'])
                : null;

            $taxRate = $taxCode ? (float) $taxCode->rate_percent : round((float) ($item['tax_rate_percent'] ?? 0), 3);
            $taxAmount = round($lineSub * ($taxRate / 100), 2);
            $lineTotal = round($lineSub + $taxAmount, 2);

            $subtotal += $lineSub;
            $discountTotal += $discount;
            $taxTotal += $taxAmount;

            if ($taxCode) {
                $key = (string) $taxCode->id;
                if (! isset($breakdown[$key])) {
                    $breakdown[$key] = [
                        'tax_code_id' => $taxCode->id,
                        'code' => $taxCode->code,
                        'name' => $taxCode->name,
                        'tax_type' => $taxCode->tax_type,
                        'rate_percent' => (float) $taxCode->rate_percent,
                        'legal_reference' => $taxCode->legal_reference,
                        'verification_status' => $taxCode->verification_status,
                        'taxable_base' => 0.0,
                        'tax_amount' => 0.0,
                    ];
                }
                $breakdown[$key]['taxable_base'] = round($breakdown[$key]['taxable_base'] + $lineSub, 2);
                $breakdown[$key]['tax_amount'] = round($breakdown[$key]['tax_amount'] + $taxAmount, 2);
            }

            $calculatedItems[] = [
                'description' => (string) $item['description'],
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'discount_amount' => $discount,
                'tax_code_id' => $taxCode?->id,
                'tax_rate_percent' => $taxRate,
                'tax_amount' => $taxAmount,
                'line_subtotal' => $lineSub,
                'line_total' => $lineTotal,
            ];
        }

        return [
            'items' => $calculatedItems,
            'subtotal' => round($subtotal, 2),
            'discount_total' => round($discountTotal, 2),
            'tax_total' => round($taxTotal, 2),
            'total' => round($subtotal + $taxTotal, 2),
            'tax_breakdown' => array_values($breakdown),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSnapshot(Invoice $invoice, CarbonInterface $issueDate): array
    {
        $company = CompanyContext::current();
        $settings = InvoiceSetting::where('company_id', $invoice->company_id)->first();

        return [
            'captured_at' => now()->toIso8601String(),
            'issue_date' => $issueDate->toDateString(),
            'company_profile' => [
                'legal_name' => $company?->legal_name ?? FinanceSetting::get('tax_company_name', 'INSCRIPT (PVT) LTD'),
                'registration_no' => $company?->registration_no,
                'tin' => $company?->tin ?? FinanceSetting::get('tax_tin_number', ''),
                'country' => $company?->country ?? 'Sri Lanka',
                'tax_jurisdiction' => $company?->tax_jurisdiction ?? 'Sri Lanka (IRD)',
            ],
            'customer' => [
                'id' => $invoice->customer?->id,
                'name' => $invoice->customer?->name,
                'email' => $invoice->customer?->email,
                'address' => $invoice->customer?->address,
                'tax_vat_no' => $invoice->customer?->tax_vat_no,
                'country' => $invoice->customer?->country,
            ],
            'tax_settings' => [
                'vat_registered' => (string) FinanceSetting::get('tax_vat_registered', '0') === '1',
                'sscl_registered' => (string) FinanceSetting::get('tax_sscl_registered', '0') === '1',
                'bank_details' => $settings?->bank_details,
                'legal_footer_text' => $settings?->legal_footer_text,
                'legal_wording_verified' => (bool) ($settings?->legal_wording_verified ?? false),
            ],
            'tax_breakdown' => $invoice->tax_breakdown ?? [],
            'exchange_rate' => [
                'currency' => $invoice->currency,
                'rate' => (float) $invoice->exchange_rate,
                'source' => $invoice->exchange_rate_source,
                'date' => $invoice->exchange_rate_date?->toDateString(),
            ],
            'service_export_contract_id' => $invoice->service_export_contract_id,
        ];
    }

    private function syncRevenueReviewOnIssue(Invoice $invoice): void
    {
        if (! Schema::hasTable('tax_revenue_reviews') || ! Schema::hasColumn('tax_revenue_reviews', 'invoice_id')) {
            return;
        }

        $taxYear = TaxConfiguration::getAssessmentYear($invoice->issue_date);
        $rate = (float) $invoice->exchange_rate;
        $lkrSubtotal = round((float) $invoice->subtotal * $rate, 2);
        $lkrTotal = round((float) $invoice->lkr_total, 2);

        TaxRevenueReview::updateOrCreate(
            ['invoice_id' => $invoice->id],
            [
                'company_id' => $invoice->company_id,
                'tax_year' => $taxYear,
                'customer_name' => $invoice->customer?->name ?? 'Customer',
                'project_name' => "Invoice {$invoice->invoice_number}",
                'invoice_number' => $invoice->invoice_number,
                'invoice_date' => $invoice->issue_date,
                'category' => 'completed_unpaid',
                'contract_value' => $lkrSubtotal,
                'amount_invoiced' => $lkrTotal,
                'amount_received' => 0,
                'amount_outstanding' => $lkrTotal,
                'accounting_revenue_recognised' => $lkrSubtotal,
                'taxable_income_recognised' => $lkrSubtotal,
            ]
        );
    }

    private function syncRevenueReviewOnPayment(Invoice $invoice): void
    {
        if (! Schema::hasTable('tax_revenue_reviews') || ! Schema::hasColumn('tax_revenue_reviews', 'invoice_id')) {
            return;
        }

        $review = TaxRevenueReview::where('invoice_id', $invoice->id)->first();
        if (! $review) {
            return;
        }

        $rate = (float) $invoice->exchange_rate;
        $lkrReceived = round(((float) $invoice->amount_paid + (float) $invoice->wht_deducted_total) * $rate, 2);
        $lkrOutstanding = max(0.0, round((float) $review->amount_invoiced - $lkrReceived, 2));

        $review->update([
            'amount_received' => $lkrReceived,
            'amount_outstanding' => $lkrOutstanding,
        ]);
    }

    private function syncRevenueReviewOnCreditNote(Invoice $invoice, CreditNote $creditNote): void
    {
        if (! Schema::hasTable('tax_revenue_reviews') || ! Schema::hasColumn('tax_revenue_reviews', 'invoice_id')) {
            return;
        }

        $review = TaxRevenueReview::where('invoice_id', $invoice->id)->first();
        if (! $review) {
            return;
        }

        $rate = (float) $invoice->exchange_rate;
        $cnLkrSub = round((float) $creditNote->subtotal * $rate, 2);
        $cnLkrTotal = round((float) $creditNote->lkr_total, 2);

        $newInvoiced = max(0.0, round((float) $review->amount_invoiced - $cnLkrTotal, 2));
        $newAcc = max(0.0, round((float) $review->accounting_revenue_recognised - $cnLkrSub, 2));
        $newTaxable = max(0.0, round((float) $review->taxable_income_recognised - $cnLkrSub, 2));
        $newOutstanding = max(0.0, round($newInvoiced - (float) $review->amount_received, 2));

        $review->update([
            'amount_invoiced' => $newInvoiced,
            'amount_outstanding' => $newOutstanding,
            'accounting_revenue_recognised' => $newAcc,
            'taxable_income_recognised' => $newTaxable,
        ]);
    }

    private function syncIndirectTaxOnIssue(Invoice $invoice): void
    {
        if (! Schema::hasTable('tax_indirect_tax_entries') || ! Schema::hasColumn('tax_indirect_tax_entries', 'invoice_id')) {
            return;
        }

        $breakdown = $invoice->tax_breakdown ?? [];
        if (empty($breakdown)) {
            return;
        }

        $taxYear = TaxConfiguration::getAssessmentYear($invoice->issue_date);
        $rate = (float) $invoice->exchange_rate;
        $periodMonth = Carbon::parse($invoice->issue_date)->startOfMonth()->toDateString();

        // Remove any prior auto-synced rows for this invoice_id to guarantee idempotency (zero double counting)
        TaxIndirectTaxEntry::where('invoice_id', $invoice->id)->delete();

        foreach ($breakdown as $line) {
            $taxType = in_array($line['tax_type'] ?? '', ['vat', 'sscl'], true)
                ? $line['tax_type']
                : 'vat';

            $classification = match ($line['tax_type'] ?? '') {
                'zero_rated' => 'zero_rated_export_0',
                'exempt' => 'exempt',
                'sscl' => 'sscl_liable_2_5',
                default => 'standard_18',
            };

            $netLkr = round((float) ($line['taxable_base'] ?? 0) * $rate, 2);
            $taxLkr = round((float) ($line['tax_amount'] ?? 0) * $rate, 2);

            TaxIndirectTaxEntry::create([
                'company_id' => $invoice->company_id,
                'invoice_id' => $invoice->id,
                'tax_year' => $taxYear,
                'tax_type' => $taxType,
                'entry_direction' => 'output',
                'supply_classification' => $classification,
                'period_month' => $periodMonth,
                'invoice_date' => $invoice->issue_date,
                'invoice_number' => $invoice->invoice_number,
                'counterparty_name' => $invoice->customer?->name ?? 'Customer',
                'counterparty_vat_tin' => $invoice->customer?->tax_vat_no,
                'net_amount' => $netLkr,
                'tax_rate' => (float) ($line['rate_percent'] ?? 0),
                'tax_amount' => $taxLkr,
                'gross_amount' => round($netLkr + $taxLkr, 2),
                'export_evidence_verified' => $classification === 'zero_rated_export_0' && $invoice->service_export_contract_id !== null,
                'notes' => "Auto-synced from Invoice {$invoice->invoice_number} ({$line['code']})",
            ]);
        }
    }
}
