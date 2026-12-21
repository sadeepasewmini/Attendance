<?php

namespace Tests\Feature;

use App\Models\Finance\Company;
use App\Models\Finance\Customer;
use App\Models\Finance\FinanceTransaction;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceSeries;
use App\Models\Finance\InvoiceSetting;
use App\Models\Finance\InvoiceTaxCode;
use App\Models\Finance\OrganizationType;
use App\Models\Finance\TaxIndirectTaxEntry;
use App\Models\Finance\TaxRevenueReview;
use App\Models\Finance\TaxWithholdingEntry;
use App\Models\User;
use App\Services\Finance\CompanyContext;
use App\Services\Finance\InvoiceService;
use Database\Seeders\TaxCompanyFoundationSeeder;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Tests\TestCase;

class InvoicingPhase1Test extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;

    private Company $company;

    private Customer $customer;

    private InvoiceSeries $series;

    private InvoiceTaxCode $vatCode;

    private InvoiceService $invoiceService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TaxCompanyFoundationSeeder::class);
        $this->company = Company::where('is_default', true)->firstOrFail();
        CompanyContext::setCompany($this->company);

        $this->superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);
        $this->company->users()->syncWithoutDetaching([$this->superAdmin->id => ['role' => 'admin']]);

        $this->customer = Customer::create([
            'name' => 'Ceylon Digital (Pvt) Ltd',
            'email' => 'accounts@ceylondigital.lk',
            'address' => '42 Galle Road, Colombo 03',
            'tax_vat_no' => '114567890-7000',
            'country' => 'Sri Lanka',
            'default_currency' => 'LKR',
            'payment_terms_days' => 14,
        ]);

        $this->series = InvoiceSeries::create([
            'name' => 'Standard LKR Series',
            'prefix' => 'INV-2026-',
            'next_number' => 1,
            'padding' => 4,
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->vatCode = InvoiceTaxCode::create([
            'code' => 'VAT18',
            'name' => 'Standard VAT 18%',
            'tax_type' => 'vat',
            'rate_percent' => 18.000,
            'effective_from' => '2025-04-01',
            'legal_reference' => 'VAT Act (Needs Accountant Verification)',
            'verification_status' => 'needs_verification',
            'is_active' => true,
        ]);

        InvoiceSetting::create([
            'company_id' => $this->company->id,
            'default_payment_terms_days' => 14,
            'bank_details' => 'Commercial Bank PLC · A/C 1000456789',
            'legal_footer_text' => 'Thank you for your business.',
            'legal_wording_verified' => false,
        ]);

        $this->invoiceService = app(InvoiceService::class);
    }

    protected function tearDown(): void
    {
        CompanyContext::clearOverride();
        parent::tearDown();
    }

    public function test_gapless_numbering_assigned_only_on_issue_and_stored_snapshot(): void
    {
        $draft1 = $this->invoiceService->createDraft([
            'customer_id' => $this->customer->id,
            'series_id' => $this->series->id,
            'issue_date' => '2026-01-10',
            'currency' => 'LKR',
        ], [
            ['description' => 'Web App Development', 'quantity' => 1, 'unit_price' => 100000, 'tax_code_id' => $this->vatCode->id],
        ], $this->superAdmin);

        $draft2 = $this->invoiceService->createDraft([
            'customer_id' => $this->customer->id,
            'series_id' => $this->series->id,
            'issue_date' => '2026-01-11',
            'currency' => 'LKR',
        ], [
            ['description' => 'Hosting Retainer', 'quantity' => 1, 'unit_price' => 50000, 'tax_code_id' => $this->vatCode->id],
        ], $this->superAdmin);

        $this->assertNull($draft1->invoice_number);
        $this->assertNull($draft2->invoice_number);
        $this->assertSame('draft', $draft1->status);

        $issued1 = $this->invoiceService->issue($draft1, $this->superAdmin);
        $issued2 = $this->invoiceService->issue($draft2, $this->superAdmin);

        $this->assertSame('INV-2026-0001', $issued1->invoice_number);
        $this->assertSame('INV-2026-0002', $issued2->invoice_number);
        $this->assertSame(3, $this->series->fresh()->next_number);
        $this->assertTrue($issued1->is_locked);
        $this->assertIsArray($issued1->snapshot);
        $this->assertSame('Ceylon Digital (Pvt) Ltd', $issued1->snapshot['customer']['name']);
        $this->assertSame('INSCRIPT (PVT) LTD', $issued1->snapshot['company_profile']['legal_name']);
    }

    public function test_issued_invoice_and_items_are_immutable_and_audit_is_append_only(): void
    {
        $draft = $this->invoiceService->createDraft([
            'customer_id' => $this->customer->id,
            'series_id' => $this->series->id,
            'issue_date' => '2026-01-15',
        ], [
            ['description' => 'Software Support', 'quantity' => 2, 'unit_price' => 25000],
        ], $this->superAdmin);

        $issued = $this->invoiceService->issue($draft, $this->superAdmin);

        try {
            $issued->update(['total' => 999999]);
            $this->fail('Expected DomainException when updating issued invoice total.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }

        try {
            $issued->items->first()->update(['unit_price' => 1]);
            $this->fail('Expected DomainException when updating issued invoice item.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('issued invoice', $e->getMessage());
        }

        try {
            $issued->delete();
            $this->fail('Expected DomainException when deleting issued invoice.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('cannot be deleted', $e->getMessage());
        }

        $audit = $issued->auditLogs()->firstOrFail();
        $this->expectException(RuntimeException::class);
        $audit->update(['action' => 'tampered']);
    }

    public function test_tax_fx_calculations_and_no_double_counting_in_revenue_or_tax(): void
    {
        $fxCustomer = Customer::create([
            'name' => 'Nordic AB',
            'email' => 'ap@nordic.se',
            'country' => 'Sweden',
            'default_currency' => 'USD',
            'payment_terms_days' => 30,
        ]);

        $zeroRated = InvoiceTaxCode::create([
            'code' => 'EXP0',
            'name' => 'Zero-Rated Service Export 0%',
            'tax_type' => 'zero_rated',
            'rate_percent' => 0.000,
            'effective_from' => '2025-04-01',
            'verification_status' => 'needs_verification',
            'is_active' => true,
        ]);

        $draft = $this->invoiceService->createDraft([
            'customer_id' => $fxCustomer->id,
            'series_id' => $this->series->id,
            'issue_date' => '2026-02-01',
            'currency' => 'USD',
            'exchange_rate' => 300.00,
            'exchange_rate_source' => 'CBSL Mid Rate',
            'exchange_rate_date' => '2026-02-01',
        ], [
            ['description' => 'SaaS API Work', 'quantity' => 10, 'unit_price' => 200, 'discount_amount' => 100, 'tax_code_id' => $zeroRated->id],
        ], $this->superAdmin);

        $this->assertEquals(1900.00, (float) $draft->subtotal);
        $this->assertEquals(0.00, (float) $draft->tax_total);
        $this->assertEquals(1900.00, (float) $draft->total);
        $this->assertEquals(570000.00, (float) $draft->lkr_total);

        $issued = $this->invoiceService->issue($draft, $this->superAdmin);

        // Linked Revenue Review & Indirect Tax Entry exist once per invoice_id (no double counting)
        $this->assertSame(1, TaxRevenueReview::where('invoice_id', $issued->id)->count());
        $review = TaxRevenueReview::where('invoice_id', $issued->id)->firstOrFail();
        $this->assertEquals(570000.00, (float) $review->taxable_income_recognised);
        $this->assertEquals(570000.00, (float) $review->amount_outstanding);

        $this->assertSame(1, TaxIndirectTaxEntry::where('invoice_id', $issued->id)->count());
        $vatEntry = TaxIndirectTaxEntry::where('invoice_id', $issued->id)->firstOrFail();
        $this->assertFalse((bool) $vatEntry->export_evidence_verified);
    }

    public function test_partial_payment_and_wht_updates_status_finance_tx_and_tax_records(): void
    {
        $draft = $this->invoiceService->createDraft([
            'customer_id' => $this->customer->id,
            'series_id' => $this->series->id,
            'issue_date' => '2026-01-20',
            'currency' => 'LKR',
        ], [
            ['description' => 'Consulting Fee', 'quantity' => 1, 'unit_price' => 100000],
        ], $this->superAdmin);

        $issued = $this->invoiceService->issue($draft, $this->superAdmin);

        // Partial payment: 45,000 cash + 5,000 WHT deducted = 50,000 settled
        $payment1 = $this->invoiceService->recordPayment($issued, [
            'payment_date' => '2026-01-25',
            'amount' => 45000,
            'wht_deducted' => true,
            'wht_amount' => 5000,
            'wht_certificate_no' => 'WHT-2026-01',
            'reference' => 'TRX-1001',
        ], $this->superAdmin);

        $issued->refresh();
        $this->assertSame('partially_paid', $issued->status);
        $this->assertEquals(45000.00, (float) $issued->amount_paid);
        $this->assertEquals(5000.00, (float) $issued->wht_deducted_total);
        $this->assertEquals(50000.00, $issued->balance_due);
        $this->assertNotNull($payment1->finance_transaction_id);

        $this->assertSame(1, FinanceTransaction::where('invoice_id', $issued->id)->count());
        $this->assertSame(1, TaxWithholdingEntry::where('invoice_id', $issued->id)->count());

        // Revenue review taxable_income_recognised stays 100,000 while received updates to 50,000
        $review = TaxRevenueReview::where('invoice_id', $issued->id)->firstOrFail();
        $this->assertEquals(100000.00, (float) $review->taxable_income_recognised);
        $this->assertEquals(50000.00, (float) $review->amount_received);
        $this->assertEquals(50000.00, (float) $review->amount_outstanding);

        // Final payment settles remaining 50,000
        $this->invoiceService->recordPayment($issued, [
            'payment_date' => '2026-02-01',
            'amount' => 50000,
            'reference' => 'TRX-1002',
        ], $this->superAdmin);

        $issued->refresh();
        $this->assertSame('paid', $issued->status);
        $this->assertEquals(0.00, $issued->balance_due);
    }

    public function test_overdue_command_transitions_past_due_invoices_and_logs_audit(): void
    {
        $draft = $this->invoiceService->createDraft([
            'customer_id' => $this->customer->id,
            'series_id' => $this->series->id,
            'issue_date' => '2026-01-01',
            'due_date' => '2026-01-10',
        ], [
            ['description' => 'Overdue Item', 'quantity' => 1, 'unit_price' => 20000],
        ], $this->superAdmin);

        $issued = $this->invoiceService->issue($draft, $this->superAdmin);

        $this->artisan('invoices:mark-overdue', ['--date' => '2026-01-15'])
            ->assertExitCode(0);

        $issued->refresh();
        $this->assertSame('overdue', $issued->status);
        $this->assertDatabaseHas('invoice_audit_logs', [
            'invoice_id' => $issued->id,
            'action' => 'marked_overdue',
            'to_status' => 'overdue',
        ]);
    }

    public function test_credit_note_and_cancellation_require_reason_and_preserve_number(): void
    {
        $draft = $this->invoiceService->createDraft([
            'customer_id' => $this->customer->id,
            'series_id' => $this->series->id,
            'issue_date' => '2026-01-12',
        ], [
            ['description' => 'Cancelled Service', 'quantity' => 1, 'unit_price' => 30000],
        ], $this->superAdmin);
        $issued = $this->invoiceService->issue($draft, $this->superAdmin);
        $number = $issued->invoice_number;

        $cancelled = $this->invoiceService->cancel($issued, 'Client project postponed indefinitely', $this->superAdmin);
        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame($number, $cancelled->invoice_number);
        $this->assertEquals(0.00, (float) TaxRevenueReview::where('invoice_id', $cancelled->id)->value('taxable_income_recognised'));

        // Separate invoice with credit note
        $draft2 = $this->invoiceService->createDraft([
            'customer_id' => $this->customer->id,
            'series_id' => $this->series->id,
            'issue_date' => '2026-01-13',
        ], [
            ['description' => 'Retainer', 'quantity' => 1, 'unit_price' => 40000],
        ], $this->superAdmin);
        $issued2 = $this->invoiceService->issue($draft2, $this->superAdmin);

        $cn = $this->invoiceService->createCreditNote($issued2, [
            'subtotal' => 10000,
            'tax_total' => 0,
            'reason' => 'Scope reduction agreed with client',
        ], $this->superAdmin);

        $this->assertSame('CN-0001', $cn->credit_note_number);
        $this->assertEquals(30000.00, $issued2->fresh()->balance_due);
    }

    public function test_policy_blocks_non_super_admin_and_unassigned_company_user(): void
    {
        $draft = $this->invoiceService->createDraft([
            'customer_id' => $this->customer->id,
            'series_id' => $this->series->id,
            'issue_date' => '2026-01-10',
        ], [
            ['description' => 'Policy Test', 'quantity' => 1, 'unit_price' => 10000],
        ], $this->superAdmin);

        $employeeUser = User::factory()->create(['role' => 'employee', 'is_super_admin' => false, 'status' => 'active']);
        $this->assertFalse(Gate::forUser($employeeUser)->allows('view', $draft));
        $this->assertFalse(Gate::forUser($employeeUser)->allows('issue', $draft));

        $orgType = OrganizationType::firstOrFail();
        $otherCompany = Company::create([
            'legal_name' => 'Other Company Ltd',
            'organization_type_id' => $orgType->id,
            'country' => 'Sri Lanka',
            'tax_jurisdiction' => 'Sri Lanka (IRD)',
            'financial_year_start_month' => 4,
            'is_active' => true,
            'is_default' => false,
        ]);

        $otherAdmin = User::factory()->create(['role' => 'super_admin', 'is_super_admin' => true, 'status' => 'active']);
        $otherCompany->users()->syncWithoutDetaching([$otherAdmin->id => ['role' => 'admin']]);

        $this->assertFalse(Gate::forUser($otherAdmin)->allows('view', $draft));
        $this->assertTrue(Gate::forUser($this->superAdmin)->allows('issue', $draft));
    }
}
