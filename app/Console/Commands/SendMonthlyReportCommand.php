<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\MonthlyReportEmailService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendMonthlyReportCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'report:send-monthly
        {--month= : Target specific calendar month in YYYY-MM format}
        {--force : Send now, ignoring enabled switch, day of month, and duplicate-period guard}';

    /**
     * The console command description.
     */
    protected $description = 'Automatically email the Monthly Work Summary (PDF and/or CSV) to configured recipients.';

    public function handle(MonthlyReportEmailService $emailService): int
    {
        $tz = config('app.timezone', 'Asia/Colombo');
        $now = Carbon::now($tz);
        $force = (bool) $this->option('force');
        $monthOption = $this->option('month');

        $specificMonth = null;
        if ($monthOption !== null && $monthOption !== '') {
            if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $monthOption)) {
                $msg = "Invalid --month format '{$monthOption}'. Expected YYYY-MM.";
                $this->error($msg);
                Log::warning('report:send-monthly aborted: '.$msg);

                return self::FAILURE;
            }
            $specificMonth = Carbon::createFromFormat('Y-m-d', $monthOption.'-01', $tz)->startOfMonth();
        }

        $savedPeriod = (string) Setting::get('monthly_report_email_period', 'last_month');
        $periodInfo = $emailService->resolvePeriod($savedPeriod, $specificMonth);
        $rangeKey = $periodInfo['range_key'];

        if (! $force) {
            $enabled = Setting::get('monthly_report_email_enabled', '0') === '1';
            if (! $enabled) {
                $this->info('Monthly Report Email is disabled. Skipping (use --force to override).');

                return self::SUCCESS;
            }

            $configuredDay = max(1, min(28, (int) Setting::get('monthly_report_email_day', '1')));
            if ($now->day !== $configuredDay) {
                $this->info("Today is day {$now->day}; configured send day is {$configuredDay}. Skipping.");

                return self::SUCCESS;
            }

            $lastSentRange = (string) Setting::get('monthly_report_email_last_sent_range', '');
            if ($lastSentRange === $rangeKey) {
                $this->info("Monthly Work Summary for period {$rangeKey} was already sent. Skipping (use --force to resend).");

                return self::SUCCESS;
            }
        }

        $result = $emailService->sendForPeriod($specificMonth, false);

        if (! $result['ok']) {
            $this->error($result['message']);

            return self::FAILURE;
        }

        $this->info($result['message']);

        return self::SUCCESS;
    }
}
