<?php

namespace Tests\Feature;

use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxEvidenceDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TaxPhase5EvidenceExportsLockTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $regularAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin_phase5@attendance.com'],
            [
                'name' => 'Super Admin Phase 5',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        $this->regularAdmin = User::firstOrCreate(
            ['email' => 'admin_phase5@attendance.com'],
            [
                'name' => 'Regular Admin Phase 5',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', '2025/26')
            ->delete();
        TaxEvidenceDocument::where('tax_year', '2025/26')->delete();
    }

    public function test_evidence_upload_download_and_lock_protection(): void
    {
        Storage::fake('local');

        $assessment = TaxAssessment::create([
            'financial_year' => '2025/26',
            'period_month' => '2026-03-31',
            'assessment_scope' => 'annual',
            'accounting_profit_before_tax' => 1675636.56,
            'taxable_profit' => 1675636.56,
            'applicable_tax_rate' => 30,
            'estimated_tax_payable' => 502690.97,
            'outstanding_tax' => 502690.97,
            'status' => 'estimated',
        ]);

        // Upload PDF evidence
        $file = UploadedFile::fake()->create('uk-contract-bank-advice.pdf', 120, 'application/pdf');
        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.evidence.store'), [
                'tax_year' => '2025/26',
                'document_type' => 'bank_remittance',
                'title' => 'BOC FX Remittance Advice',
                'file' => $file,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $doc = TaxEvidenceDocument::where('title', 'BOC FX Remittance Advice')->first();
        $this->assertNotNull($doc);
        Storage::disk('local')->assertExists($doc->file_path);

        // Regular admin cannot download evidence
        $this->actingAs($this->regularAdmin)
            ->get(route('admin.finance.tax.evidence.download', $doc))
            ->assertForbidden();

        // Super admin can download evidence
        $this->actingAs($this->superAdmin)
            ->get(route('admin.finance.tax.evidence.download', $doc))
            ->assertOk();

        // Mark Reviewed, then Lock & Confirm
        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.assessment.lock', $assessment), ['action' => 'mark_reviewed'])
            ->assertRedirect();

        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.assessment.lock', $assessment), ['action' => 'lock_confirmed'])
            ->assertRedirect();

        $this->assertSame('confirmed', $assessment->fresh()->status);

        // Once locked, evidence deletion must be blocked
        $this->actingAs($this->superAdmin)
            ->delete(route('admin.finance.tax.evidence.destroy', $doc))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNotNull(TaxEvidenceDocument::find($doc->id));
    }

    public function test_excel_and_pdf_exports_are_restricted_to_super_admin_and_valid(): void
    {
        $this->actingAs($this->regularAdmin)
            ->get(route('admin.finance.tax.export.excel', ['tax_year' => '2025/26']))
            ->assertForbidden();

        $excelResp = $this->actingAs($this->superAdmin)
            ->get(route('admin.finance.tax.export.excel', ['tax_year' => '2025/26']));

        $excelResp->assertOk();
        $this->assertStringContainsString('application/vnd.ms-excel', (string) $excelResp->headers->get('Content-Type'));
        $this->assertStringContainsString('<Worksheet ss:Name="Section 7 Reconciliation">', $excelResp->getContent());
        $this->assertStringContainsString('<Worksheet ss:Name="Calendar &amp; Penalties">', $excelResp->getContent());

        $pdfResp = $this->actingAs($this->superAdmin)
            ->get(route('admin.finance.tax.reconciliation.print', ['tax_year' => '2025/26', 'format' => 'pdf']));

        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));
    }
}
