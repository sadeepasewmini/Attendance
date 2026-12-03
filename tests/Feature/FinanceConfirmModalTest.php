<?php

namespace Tests\Feature;

use App\Models\Finance\MonthlyPlLine;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\PlAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class FinanceConfirmModalTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin_confirm_test@attendance.com'],
            [
                'name' => 'Super Admin Confirm Tester',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );
    }

    public function test_pnl_page_renders_delete_form_with_confirm_data_attributes_and_no_inline_confirm(): void
    {
        $statement = MonthlyPlStatement::updateOrCreate(
            ['year' => 2031, 'month' => 11],
            [
                'status' => 'draft',
                'total_income' => 500000,
                'total_expenses' => 120000,
                'net_profit' => 380000,
                'net_profit_margin' => 76,
            ]
        );

        $line = MonthlyPlLine::create([
            'statement_id' => $statement->id,
            'section' => 'expense',
            'label' => 'Rent',
            'amount' => 120000,
            'is_standard' => false,
            'is_linked' => false,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.finance.pnl.index', ['year' => 2031, 'month' => 11]));

        $response->assertStatus(200);
        $response->assertSee('data-confirm=', false);
        $response->assertSee('Delete line item?', false);
        $response->assertSee('Rent', false);
        $response->assertSee(route('admin.finance.pnl.destroyLine', [$statement, $line]), false);
        $response->assertDontSee('onsubmit="return confirm(', false);
        $response->assertDontSee('onclick="return confirm(', false);
    }

    public function test_no_inline_confirm_remains_in_finance_portal_views(): void
    {
        $financeViewsPath = resource_path('views/admin/finance');
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($financeViewsPath));
        $offenders = [];

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            if ($contents !== false && preg_match('/\bconfirm\s*\(/', $contents) === 1) {
                $offenders[] = $file->getPathname();
            }
        }

        $this->assertSame([], $offenders, 'Found native confirm() calls in Finance Portal views: '.implode(', ', $offenders));
    }

    public function test_destroy_line_deletes_line_writes_audit_log_and_is_blocked_for_locked_periods(): void
    {
        $openStatement = MonthlyPlStatement::updateOrCreate(
            ['year' => 2031, 'month' => 10],
            [
                'status' => 'draft',
                'total_income' => 250000,
                'total_expenses' => 50000,
                'net_profit' => 200000,
                'net_profit_margin' => 80,
            ]
        );

        $openLine = MonthlyPlLine::create([
            'statement_id' => $openStatement->id,
            'section' => 'expense',
            'label' => 'Office Internet',
            'amount' => 15000,
            'is_standard' => false,
            'is_linked' => false,
            'sort_order' => 1,
        ]);

        $deleteResponse = $this->actingAs($this->superAdmin)
            ->delete(route('admin.finance.pnl.destroyLine', [$openStatement, $openLine]));

        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('monthly_pl_lines', ['id' => $openLine->id]);
        $this->assertDatabaseHas('pl_audit_logs', [
            'statement_id' => $openStatement->id,
            'action' => 'line_deleted',
            'line_key' => 'Office Internet',
            'user_id' => $this->superAdmin->id,
        ]);

        $lockedStatement = MonthlyPlStatement::updateOrCreate(
            ['year' => 2031, 'month' => 9],
            [
                'status' => 'finalized',
                'total_income' => 250000,
                'total_expenses' => 50000,
                'net_profit' => 200000,
                'net_profit_margin' => 80,
            ]
        );

        $lockedLine = MonthlyPlLine::create([
            'statement_id' => $lockedStatement->id,
            'section' => 'expense',
            'label' => 'Locked Rent',
            'amount' => 50000,
            'is_standard' => false,
            'is_linked' => false,
            'sort_order' => 1,
        ]);

        $lockedResponse = $this->actingAs($this->superAdmin)
            ->delete(route('admin.finance.pnl.destroyLine', [$lockedStatement, $lockedLine]));

        $lockedResponse->assertRedirect();
        $lockedResponse->assertSessionHas('error');
        $this->assertDatabaseHas('monthly_pl_lines', ['id' => $lockedLine->id]);
        $this->assertSame(0, PlAuditLog::where('statement_id', $lockedStatement->id)->where('action', 'line_deleted')->count());
    }

    public function test_confirm_modal_has_mobile_stacked_buttons_and_minimum_44px_height(): void
    {
        $modalBlade = file_get_contents(resource_path('views/components/confirm-modal.blade.php'));
        $this->assertIsString($modalBlade);

        $this->assertStringContainsString('flex flex-col-reverse sm:flex-row', $modalBlade);
        $this->assertStringContainsString('min-h-[44px]', $modalBlade);
        $this->assertStringContainsString('role="alertdialog"', $modalBlade);
        $this->assertStringContainsString('aria-modal="true"', $modalBlade);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $modalBlade);
    }
}
