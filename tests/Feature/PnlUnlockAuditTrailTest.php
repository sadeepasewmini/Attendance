<?php

namespace Tests\Feature;

use App\Models\Finance\AccountingPeriod;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\PlAuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PnlUnlockAuditTrailTest extends TestCase
{
    use DatabaseTransactions;

    protected function createLockedStatement(User $locker, int $year = 2099, int $month = 10): MonthlyPlStatement
    {
        AccountingPeriod::updateOrCreate(
            ['period_key' => sprintf('%04d-%02d', $year, $month)],
            [
                'year' => $year,
                'month' => $month,
                'is_locked' => true,
                'locked_at' => now(),
                'locked_by' => $locker->id,
            ]
        );

        return MonthlyPlStatement::updateOrCreate(
            ['year' => $year, 'month' => $month],
            [
                'currency_code' => 'LKR',
                'status' => 'finalized',
                'tax_rate_percent' => 30.00,
                'finalized_by' => $locker->id,
                'finalized_at' => now(),
            ]
        );
    }

    public function test_1_authorised_user_unlocks_locked_pnl_and_records_user_date_time_and_reason(): void
    {
        $tz = config('app.timezone', 'Asia/Colombo');
        Carbon::setTestNow(Carbon::parse('2026-12-09 10:35:00', $tz));

        try {
            $superAdmin = User::factory()->create([
                'name' => 'Finance Lead Alpha',
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]);

            $statement = $this->createLockedStatement($superAdmin, 2099, 8);

            $response = $this->actingAs($superAdmin)->post(route('admin.finance.pnl.reopen', $statement), [
                'reason' => 'Correction of expense entry',
            ]);

            $response->assertRedirect();
            $this->assertSame('draft', $statement->fresh()->status);

            $log = PlAuditLog::where('statement_id', $statement->id)
                ->where('action', 'reopened')
                ->latest('id')
                ->first();

            $this->assertNotNull($log);
            $this->assertSame($superAdmin->id, $log->user_id);
            $this->assertSame('Correction of expense entry', $log->reason);
            $this->assertSame('locked', $log->old_value);
            $this->assertSame('unlocked', $log->new_value);

            $page = $this->actingAs($superAdmin)->get(route('admin.finance.pnl.index', ['year' => 2099, 'month' => 8]));
            $page->assertOk();
            $page->assertSee('P&amp;L Unlock History', false);
            $page->assertSee('Finance Lead Alpha');
            $page->assertSee('09 Dec 2026');
            $page->assertSee('10:35 AM');
            $page->assertSee('Correction of expense entry');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_2_unlock_without_reason_is_rejected_and_does_not_unlock(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $statement = $this->createLockedStatement($superAdmin, 2099, 7);

        $response = $this->actingAs($superAdmin)->post(route('admin.finance.pnl.reopen', $statement), [
            'reason' => '   ',
        ]);

        $response->assertSessionHasErrors('reason');
        $this->assertSame('finalized', $statement->fresh()->status);
        $this->assertSame(0, PlAuditLog::where('statement_id', $statement->id)->where('action', 'reopened')->count());
    }

    public function test_3_unlock_relock_and_unlock_again_records_independent_events_and_blocks_duplicate_submit(): void
    {
        $superAdmin = User::factory()->create([
            'name' => 'Super Admin One',
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $statement = $this->createLockedStatement($superAdmin, 2099, 6);

        // First unlock
        $this->actingAs($superAdmin)->post(route('admin.finance.pnl.reopen', $statement), [
            'reason' => 'Incorrect expense entry',
        ])->assertRedirect();

        // Repeated unlock on already-unlocked statement should not create a duplicate audit record
        $this->actingAs($superAdmin)->post(route('admin.finance.pnl.reopen', $statement), [
            'reason' => 'Duplicate click attempt',
        ])->assertRedirect();

        $this->assertSame(1, PlAuditLog::where('statement_id', $statement->id)->where('action', 'reopened')->count());

        // Relock
        $this->actingAs($superAdmin)->post(route('admin.finance.pnl.lock', $statement))->assertRedirect();
        $this->assertSame('finalized', $statement->fresh()->status);

        // Second unlock
        $this->actingAs($superAdmin)->post(route('admin.finance.pnl.reopen', $statement), [
            'reason' => 'Audit correction after relock',
        ])->assertRedirect();

        $unlockLogs = PlAuditLog::where('statement_id', $statement->id)
            ->where('action', 'reopened')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $unlockLogs);
        $this->assertSame('Incorrect expense entry', $unlockLogs[0]->reason);
        $this->assertSame('Audit correction after relock', $unlockLogs[1]->reason);
    }

    public function test_4_different_authorised_user_unlocks_and_records_their_own_identity(): void
    {
        $userA = User::factory()->create([
            'name' => 'Operator Alpha',
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);
        $userB = User::factory()->create([
            'name' => 'Operator Beta',
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $statement = $this->createLockedStatement($userA, 2099, 5);

        $this->actingAs($userA)->post(route('admin.finance.pnl.reopen', $statement), [
            'reason' => 'Initial unlock by Alpha',
        ])->assertRedirect();

        $this->actingAs($userB)->post(route('admin.finance.pnl.lock', $statement))->assertRedirect();

        // Even if spoofed user_id is sent, backend uses authenticated userB
        $this->actingAs($userB)->post(route('admin.finance.pnl.reopen', $statement), [
            'reason' => 'Second unlock by Beta',
            'user_id' => $userA->id,
        ])->assertRedirect();

        $logs = PlAuditLog::where('statement_id', $statement->id)
            ->where('action', 'reopened')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $logs);
        $this->assertSame($userA->id, $logs[0]->user_id);
        $this->assertSame($userB->id, $logs[1]->user_id);
    }

    public function test_5_unauthorised_users_are_blocked_from_unlocking_or_viewing_pnl_audit_history(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);
        $admin = User::factory()->create(['role' => 'admin', 'is_super_admin' => false, 'status' => 'active']);
        $staff = User::factory()->create(['role' => 'staff', 'is_super_admin' => false, 'status' => 'active']);
        $employee = User::factory()->create(['role' => 'employee', 'is_super_admin' => false, 'status' => 'active']);

        $statement = $this->createLockedStatement($superAdmin, 2099, 4);

        foreach ([$admin, $staff, $employee] as $unauthorised) {
            $this->actingAs($unauthorised)
                ->post(route('admin.finance.pnl.reopen', $statement), ['reason' => 'Unauthorized attempt'])
                ->assertForbidden();

            $this->actingAs($unauthorised)
                ->get(route('admin.finance.pnl.index', ['year' => 2099, 'month' => 4]))
                ->assertForbidden();
        }

        $this->assertSame('finalized', $statement->fresh()->status);
        $this->assertSame(0, PlAuditLog::where('statement_id', $statement->id)->where('action', 'reopened')->count());
    }

    public function test_6_historical_audit_records_remain_unchanged_after_subsequent_unlocks(): void
    {
        $tz = config('app.timezone', 'Asia/Colombo');
        $userA = User::factory()->create([
            'name' => 'First Auditor',
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);
        $userB = User::factory()->create([
            'name' => 'Second Auditor',
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $statement = $this->createLockedStatement($userA, 2099, 3);

        Carbon::setTestNow(Carbon::parse('2026-12-09 09:15:00', $tz));
        try {
            $this->actingAs($userA)->post(route('admin.finance.pnl.reopen', $statement), [
                'reason' => 'First historical reason',
            ])->assertRedirect();
        } finally {
            Carbon::setTestNow();
        }

        $firstLogBefore = PlAuditLog::where('statement_id', $statement->id)
            ->where('action', 'reopened')
            ->firstOrFail();

        Carbon::setTestNow(Carbon::parse('2026-12-10 14:15:00', $tz));
        try {
            $this->actingAs($userB)->post(route('admin.finance.pnl.lock', $statement))->assertRedirect();
            $this->actingAs($userB)->post(route('admin.finance.pnl.reopen', $statement), [
                'reason' => 'Second historical reason',
            ])->assertRedirect();
        } finally {
            Carbon::setTestNow();
        }

        $firstLogAfter = PlAuditLog::findOrFail($firstLogBefore->id);
        $this->assertSame($firstLogBefore->user_id, $firstLogAfter->user_id);
        $this->assertSame($firstLogBefore->reason, $firstLogAfter->reason);
        $this->assertSame($firstLogBefore->old_value, $firstLogAfter->old_value);
        $this->assertSame($firstLogBefore->new_value, $firstLogAfter->new_value);
        $this->assertEquals($firstLogBefore->created_at, $firstLogAfter->created_at);
    }
}
