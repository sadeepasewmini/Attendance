<?php

namespace App\Console\Commands;

use App\Models\Finance\MonthlyPlStatement;
use App\Models\User;
use App\Services\Finance\FinanceSettings;
use App\Services\Finance\FinanceSynchronizationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AutoLockFinancePeriodsCommand extends Command
{
    protected $signature = 'finance:auto-lock-periods';

    protected $description = 'Automatically lock draft P&L accounting periods once the configured Auto-Lock Period Window after month-end has elapsed';

    public function handle(FinanceSettings $settings, FinanceSynchronizationService $syncService): int
    {
        $autoLockDays = max(1, $settings->getAutoLockDays());
        $tz = config('app.timezone', 'Asia/Colombo');
        $today = Carbon::now($tz)->startOfDay();

        $systemUserId = User::where('role', 'super_admin')->value('id')
            ?? User::where('role', 'admin')->value('id')
            ?? User::value('id');

        if (! $systemUserId) {
            $this->warn('No user found to attribute auto-lock action.');

            return self::SUCCESS;
        }

        $draftStatements = MonthlyPlStatement::query()
            ->where('status', 'draft')
            ->whereNull('reopened_at')
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        $lockedCount = 0;

        foreach ($draftStatements as $statement) {
            $monthEnd = Carbon::createFromDate($statement->year, $statement->month, 1, $tz)
                ->endOfMonth()
                ->startOfDay();
            $lockDate = $monthEnd->copy()->addDays($autoLockDays);

            if ($today->greaterThanOrEqualTo($lockDate)) {
                $syncService->lockStatement(
                    $statement,
                    (int) $systemUserId,
                    "Auto-locked {$autoLockDays} days after month-end (Auto-Lock Period Window)"
                );
                $lockedCount++;
            }
        }

        $this->info("Auto-locked {$lockedCount} eligible P&L period(s) (window: {$autoLockDays} days after month-end).");

        return self::SUCCESS;
    }
}
