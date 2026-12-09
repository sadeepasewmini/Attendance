<?php

namespace Tests\Feature;

use App\Models\Finance\AccountingPeriod;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\PlAuditLog;
use App\Models\User;
use App\Services\Finance\FinanceSettings;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AutoLockFinancePeriodsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_auto_lock_locks_eligible_draft_periods_after_window_and_skips_recent_or_reopened_ones(): void
    {
        $tz = config('app.timezone', 'Asia/Colombo');
        Carbon::setTestNow(Carbon::parse('2026-12-15 00:15:00', $tz));

        try {
            User::factory()->create([
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]);

            FinanceSetting::set('auto_lock_days', '10', 'general');
            app(FinanceSettings::class)->flushCache();

            // 1. Nov 2026 (month end = Nov 30, +10 days = Dec 10 <= Dec 15) -> SHOULD auto-lock
            $novStatement = MonthlyPlStatement::updateOrCreate(
                ['year' => 2026, 'month' => 11],
                ['currency_code' => 'LKR', 'status' => 'draft', 'tax_rate_percent' => 30.00, 'reopened_at' => null]
            );

            // 2. Dec 2026 (current month, month end = Dec 31) -> should NOT lock
            $decStatement = MonthlyPlStatement::updateOrCreate(
                ['year' => 2026, 'month' => 12],
                ['currency_code' => 'LKR', 'status' => 'draft', 'tax_rate_percent' => 30.00, 'reopened_at' => null]
            );

            // 3. Oct 2026 manually reopened -> should NOT silently re-lock
            $octStatement = MonthlyPlStatement::updateOrCreate(
                ['year' => 2026, 'month' => 10],
                [
                    'currency_code' => 'LKR',
                    'status' => 'draft',
                    'tax_rate_percent' => 30.00,
                    'reopened_at' => now()->subDay(),
                    'reopen_reason' => 'Manual correction in progress',
                ]
            );

            $this->artisan('finance:auto-lock-periods')->assertSuccessful();

            $this->assertSame('finalized', $novStatement->fresh()->status);
            $this->assertTrue(AccountingPeriod::isPeriodLocked(2026, 11));
            $this->assertDatabaseHas('pl_audit_logs', [
                'statement_id' => $novStatement->id,
                'action' => 'locked',
                'reason' => 'Auto-locked 10 days after month-end (Auto-Lock Period Window)',
            ]);

            $this->assertSame('draft', $decStatement->fresh()->status);
            $this->assertSame('draft', $octStatement->fresh()->status);
            $this->assertSame(0, PlAuditLog::where('statement_id', $octStatement->id)->where('action', 'locked')->count());
        } finally {
            Carbon::setTestNow();
        }
    }
}
