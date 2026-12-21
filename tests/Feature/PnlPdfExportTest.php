<?php

namespace Tests\Feature;

use App\Models\Finance\MonthlyPlStatement;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PnlPdfExportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_super_admin_can_download_pnl_pdf_and_non_super_admin_is_blocked(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_super_admin' => false,
            'status' => 'active',
        ]);

        $statement = MonthlyPlStatement::updateOrCreate(
            ['year' => 2098, 'month' => 11],
            [
                'currency_code' => 'LKR',
                'status' => 'draft',
                'total_income' => 500000.00,
                'total_expenses' => 200000.00,
                'net_profit' => 300000.00,
                'tax_rate_percent' => 30.00,
                'tax_expense' => 90000.00,
                'net_earnings' => 210000.00,
            ]
        );

        $this->actingAs($admin)
            ->get(route('admin.finance.pnl.pdf', $statement))
            ->assertForbidden();

        $response = $this->actingAs($superAdmin)
            ->get(route('admin.finance.pnl.pdf', $statement));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('PnL_Statement_2098_11.pdf', (string) $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }
}
