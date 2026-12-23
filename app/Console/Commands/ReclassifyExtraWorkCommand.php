<?php

namespace App\Console\Commands;

use App\Models\ExtraWork;
use App\Models\Finance\Payroll;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ReclassifyExtraWorkCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'extra-work:reclassify
        {--apply : Apply safe reclassifications (defaults to dry-run preview)}
        {--include-locked : Report counts for locked payroll months without modifying them}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Audit and safely reclassify misclassified WFH / AHR / WR / OT / WO extra_works records using the centralized WorkTimeClassificationService.';

    public function handle(WorkTimeClassificationService $classifier): int
    {
        $apply = (bool) $this->option('apply');
        $records = ExtraWork::with('employee')
            ->orderBy('work_date')
            ->orderBy('id')
            ->get();

        $rows = [];
        $updated = 0;
        $skippedLocked = 0;

        $lockedMonths = Payroll::query()
            ->get()
            ->filter(fn (Payroll $payroll): bool => $payroll->isLocked() || in_array($payroll->status, ['approved', 'paid', 'finalized', 'locked'], true))
            ->pluck('payroll_month')
            ->map(fn ($d) => Carbon::parse($d, 'Asia/Colombo')->format('Y-m'))
            ->unique()
            ->all();

        foreach ($records as $ew) {
            if (! $ew->work_date || ! $ew->start_time || ! $ew->end_time) {
                continue;
            }

            $c = $classifier->classifyExtraWorkInterval(
                $ew->work_date,
                $ew->work_location,
                $ew->start_time,
                $ew->end_time,
                $ew->work_type,
                $ew->day_type,
            );

            $needsChange = ($ew->work_type !== $c['work_type'])
                || ($ew->work_location !== $c['work_location'])
                || ($ew->day_type !== $c['day_type']);

            if (! $needsChange) {
                continue;
            }

            $monthKey = Carbon::parse($ew->work_date, 'Asia/Colombo')->format('Y-m');
            $isLocked = in_array($monthKey, $lockedMonths, true);

            $rows[] = [
                $ew->id,
                Carbon::parse($ew->work_date, 'Asia/Colombo')->format('Y-m-d (D)'),
                $ew->employee?->full_name ?? 'N/A',
                substr((string) $ew->start_time, 0, 5).'–'.substr((string) $ew->end_time, 0, 5).($c['crosses_midnight'] ? ' (+1d)' : ''),
                $c['duration_formatted'],
                "{$ew->work_type}/{$ew->day_type}/{$ew->work_location}",
                "{$c['work_type']}/{$c['day_type']}/{$c['work_location']}",
                $ew->status,
                $isLocked ? 'SKIP (locked)' : ($apply ? 'UPDATED' : 'PREVIEW'),
            ];

            if ($isLocked) {
                $skippedLocked++;

                continue;
            }

            if ($apply) {
                $auditStamp = now('Asia/Colombo')->format('Y-m-d H:i');
                $auditNote = "[Reclassified {$auditStamp}: {$ew->work_type}/{$ew->day_type}/{$ew->work_location} -> {$c['work_type']}/{$c['day_type']}/{$c['work_location']}]";

                $ew->update([
                    'work_type' => $c['work_type'],
                    'work_location' => $c['work_location'],
                    'day_type' => $c['day_type'],
                    'duration_hours' => $c['duration_hours'],
                    'admin_notes' => trim(($ew->admin_notes ? $ew->admin_notes.' | ' : '').$auditNote),
                ]);

                $updated++;
            }
        }

        if (empty($rows)) {
            $this->info('All extra_works records match centralized classification rules. Nothing to change.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Date', 'Employee', 'Window', 'Duration', 'Current', 'Proposed', 'Status', 'Action'],
            $rows
        );

        if ($apply) {
            $this->info("Updated {$updated} record(s). Skipped {$skippedLocked} record(s) in locked/approved/paid payroll months.");
        } else {
            $this->warn('DRY RUN ONLY — no records were modified. Re-run with --apply to apply safe changes.');
            $this->line('Total candidates: '.count($rows)." | In locked payroll months (will be skipped): {$skippedLocked}");
        }

        return self::SUCCESS;
    }
}
