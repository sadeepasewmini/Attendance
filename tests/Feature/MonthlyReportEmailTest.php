<?php

namespace Tests\Feature;

use App\Mail\MonthlyWorkSummaryMail;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Services\MonthlyReportEmailService;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MonthlyReportEmailTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => 'active',
        ]);
    }

    public function test_access_control_allows_only_system_admin_and_hides_menu_from_others(): void
    {
        $admin = $this->makeUser('admin');
        $superAdmin = $this->makeUser('super_admin');
        $staff = $this->makeUser('staff');
        $employee = $this->makeUser('employee');

        // Guest redirects to login
        $this->get(route('admin.settings.monthly-report-email'))->assertRedirect(route('login'));

        // Non-admin roles receive 403 on all endpoints
        foreach ([$superAdmin, $staff, $employee] as $user) {
            $this->actingAs($user)
                ->get(route('admin.settings.monthly-report-email'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('admin.settings.monthly-report-email.update'), [])
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('admin.settings.monthly-report-email.send-now'))
                ->assertForbidden();
        }

        // Super admin does not see the Monthly Report Email tab/link on general settings
        $this->actingAs($superAdmin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertDontSee('Monthly Report Email');

        // System admin sees and accesses the page
        $this->actingAs($admin)
            ->get(route('admin.settings.monthly-report-email'))
            ->assertOk()
            ->assertSee('Monthly Report Email')
            ->assertSee('Send Now');
    }

    public function test_settings_validation_normalizes_emails_and_enforces_constraints(): void
    {
        $admin = $this->makeUser('admin');

        // Rejects > 10 addresses in To or CC
        $eleven = implode(', ', array_map(fn (int $i): string => "user{$i}@inscript.lk", range(1, 11)));
        $this->actingAs($admin)
            ->post(route('admin.settings.monthly-report-email.update'), [
                'monthly_report_email_enabled' => '1',
                'monthly_report_email_to' => $eleven,
                'monthly_report_email_cc' => $eleven,
                'monthly_report_email_period' => 'last_month',
                'monthly_report_email_day' => 15,
                'monthly_report_email_time' => '09:30',
                'monthly_report_email_attachment' => 'both',
            ])
            ->assertSessionHasErrors([
                'monthly_report_email_to',
                'monthly_report_email_cc',
            ]);

        // Invalid inputs fail validation
        $this->actingAs($admin)
            ->post(route('admin.settings.monthly-report-email.update'), [
                'monthly_report_email_enabled' => '1',
                'monthly_report_email_to' => 'not-an-email',
                'monthly_report_email_cc' => 'also-bad',
                'monthly_report_email_period' => 'invalid_period',
                'monthly_report_email_day' => 31,
                'monthly_report_email_time' => '25:99',
                'monthly_report_email_attachment' => 'xlsx',
            ])
            ->assertSessionHasErrors([
                'monthly_report_email_to',
                'monthly_report_email_cc',
                'monthly_report_email_period',
                'monthly_report_email_day',
                'monthly_report_email_time',
                'monthly_report_email_attachment',
            ]);

        // Valid inputs trim, lowercase, and deduplicate
        $this->actingAs($admin)
            ->post(route('admin.settings.monthly-report-email.update'), [
                'monthly_report_email_enabled' => '1',
                'monthly_report_email_to' => ' HR@Inscript.LK , director@inscript.lk, hr@inscript.lk ',
                'monthly_report_email_cc' => ' Finance@Inscript.lk, finance@inscript.lk , ops@inscript.lk ',
                'monthly_report_email_period' => 'this_month',
                'monthly_report_email_day' => 15,
                'monthly_report_email_time' => '09:30',
                'monthly_report_email_attachment' => 'both',
            ])
            ->assertRedirect(route('admin.settings.monthly-report-email'))
            ->assertSessionHas('success');

        $this->assertSame('1', Setting::get('monthly_report_email_enabled'));
        $this->assertSame('hr@inscript.lk, director@inscript.lk', Setting::get('monthly_report_email_to'));
        $this->assertSame('finance@inscript.lk, ops@inscript.lk', Setting::get('monthly_report_email_cc'));
        $this->assertSame('this_month', Setting::get('monthly_report_email_period'));
        $this->assertSame('15', Setting::get('monthly_report_email_day'));
        $this->assertSame('09:30', Setting::get('monthly_report_email_time'));
        $this->assertSame('both', Setting::get('monthly_report_email_attachment'));

        // Page displays last sent time, today's period preview, and warns if PDF library is unavailable
        Setting::set('monthly_report_email_last_sent_at', '2026-12-01 09:30:00', 'monthly_report_email');
        $this->actingAs($admin)
            ->get(route('admin.settings.monthly-report-email'))
            ->assertOk()
            ->assertSee('2026-12-01 09:30:00')
            ->assertSee('If run today, this report would cover:');

        $warningHtml = view('admin.settings.monthly_report_email', [
            'settings' => [
                'enabled' => true,
                'to' => 'hr@inscript.lk',
                'cc' => '',
                'period' => 'last_month',
                'day' => 1,
                'time' => '08:00',
                'attachment' => 'both',
                'last_sent_at' => '',
                'last_sent_range' => '',
            ],
            'periodPreviews' => [
                'last_month' => ['label' => 'November 2026', 'dates' => 'Nov 1, 2026 – Nov 30, 2026'],
            ],
            'pdfLibraryAvailable' => false,
            'appTimezone' => 'Asia/Colombo',
        ])->render();
        $this->assertStringContainsString('PDF library is not installed', $warningHtml);
    }

    public function test_command_respects_day_of_month_duplicate_protection_and_force_with_pdf_and_csv(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 4, 8, 0, 0, config('app.timezone', 'Asia/Colombo')));

        $shift = Shift::first() ?? Shift::create([
            'name' => 'Day Shift',
            'type' => 'day',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'status' => 'active',
        ]);

        $empUser = $this->makeUser('employee');
        $emp = Employee::create([
            'user_id' => $empUser->id,
            'employee_id' => 'EMP-MAIL-'.uniqid(),
            'full_name' => 'Mail Test Employee',
            'email' => $empUser->email,
            'assigned_shift_id' => $shift->id,
            'status' => 'active',
            'joining_date' => '2026-01-01',
            'job_position' => 'Engineer',
        ]);

        Attendance::create([
            'employee_id' => $emp->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-11-10',
            'check_in' => '2026-11-10 09:00:00',
            'check_out' => '2026-11-10 17:00:00',
            'status' => 'present',
            'work_location' => 'office',
            'regular_hours' => 8.0,
            'working_hours' => 8.0,
        ]);

        Setting::set('monthly_report_email_enabled', '1', 'monthly_report_email');
        Setting::set('monthly_report_email_to', 'hr@inscript.lk, ceo@inscript.lk', 'monthly_report_email');
        Setting::set('monthly_report_email_cc', 'finance@inscript.lk', 'monthly_report_email');
        Setting::set('monthly_report_email_period', 'last_month', 'monthly_report_email');
        Setting::set('monthly_report_email_day', '10', 'monthly_report_email'); // Today is 4th -> wrong day
        Setting::set('monthly_report_email_attachment', 'both', 'monthly_report_email');
        Setting::set('monthly_report_email_last_sent_range', '', 'monthly_report_email');

        // 1. Wrong day of month -> does not send
        $this->artisan('report:send-monthly')->assertSuccessful();
        Mail::assertNothingSent();

        // 2. Right day of month (4th) -> sends previous month (2026-11)
        Setting::set('monthly_report_email_day', '4', 'monthly_report_email');
        $this->artisan('report:send-monthly')->assertSuccessful();

        Mail::assertSent(MonthlyWorkSummaryMail::class, function (MonthlyWorkSummaryMail $mail) use ($emp): bool {
            $hasTo = $mail->hasTo('hr@inscript.lk') && $mail->hasTo('ceo@inscript.lk');
            $hasCc = $mail->hasCc('finance@inscript.lk');
            $isPrevMonth = $mail->monthStr === '2026-11';
            $hasBoth = count($mail->fileAttachments) === 2;

            $pdf = collect($mail->fileAttachments)->firstWhere('name', 'monthly_work_summary_2026-11.pdf');
            $csv = collect($mail->fileAttachments)->firstWhere('name', 'monthly_work_summary_2026-11.csv');

            return $hasTo
                && $hasCc
                && $isPrevMonth
                && $hasBoth
                && $pdf !== null
                && str_starts_with($pdf['data'], '%PDF-')
                && $csv !== null
                && str_contains($csv['data'], 'Employee ID')
                && str_contains($csv['data'], $emp->employee_id);
        });

        // 3. Duplicate protection (stored as start_end range key): running again on same day skips
        $this->assertSame('2026-11-01_2026-11-30', Setting::get('monthly_report_email_last_sent_range'));
        Mail::fake();
        $this->artisan('report:send-monthly')->assertSuccessful();
        Mail::assertNothingSent();

        // 4. --force & --month=2026-10 overrides duplicate protection and sends specified month
        $this->artisan('report:send-monthly', ['--month' => '2026-10', '--force' => true])
            ->assertSuccessful();
        Mail::assertSent(MonthlyWorkSummaryMail::class, fn (MonthlyWorkSummaryMail $m): bool => $m->monthStr === '2026-10' && $m->monthLabel === 'October 2026');

        // 5. Rolling periods ("this_month" and "last_30_days") resolve exact dates, labels & filenames
        Mail::fake();
        Setting::set('monthly_report_email_period', 'this_month', 'monthly_report_email');
        $this->artisan('report:send-monthly', ['--force' => true])->assertSuccessful();
        Mail::assertSent(MonthlyWorkSummaryMail::class, function (MonthlyWorkSummaryMail $mail): bool {
            return $mail->monthLabel === 'Dec 1 - Dec 4, 2026'
                && $mail->monthStr === '2026-12-01_to_2026-12-04'
                && collect($mail->fileAttachments)->contains('name', 'monthly_work_summary_2026-12-01_to_2026-12-04.pdf');
        });

        $last30 = app(MonthlyReportEmailService::class)->resolvePeriod('last_30_days');
        $this->assertSame('2026-11-05_2026-12-04', $last30['range_key']);
        $this->assertSame('Nov 5 - Dec 4, 2026', $last30['period_label']);

        // 6. Custom range ("custom") saves start/end, validates end >= start, and sends exact range
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)
            ->post(route('admin.settings.monthly-report-email.update'), [
                'monthly_report_email_enabled' => '1',
                'monthly_report_email_to' => 'hr@inscript.lk',
                'monthly_report_email_period' => 'custom',
                'monthly_report_email_custom_start' => '2026-11-25',
                'monthly_report_email_custom_end' => '2026-10-25',
                'monthly_report_email_day' => 4,
                'monthly_report_email_time' => '08:00',
                'monthly_report_email_attachment' => 'pdf',
            ])
            ->assertSessionHasErrors(['monthly_report_email_custom_end']);

        $this->actingAs($admin)
            ->post(route('admin.settings.monthly-report-email.update'), [
                'monthly_report_email_enabled' => '1',
                'monthly_report_email_to' => 'hr@inscript.lk',
                'monthly_report_email_period' => 'custom',
                'monthly_report_email_custom_start' => '2026-10-25',
                'monthly_report_email_custom_end' => '2026-11-25',
                'monthly_report_email_day' => 4,
                'monthly_report_email_time' => '08:00',
                'monthly_report_email_attachment' => 'pdf',
            ])
            ->assertRedirect(route('admin.settings.monthly-report-email'))
            ->assertSessionHas('success');

        Mail::fake();
        $this->artisan('report:send-monthly', ['--force' => true])->assertSuccessful();
        Mail::assertSent(MonthlyWorkSummaryMail::class, function (MonthlyWorkSummaryMail $mail): bool {
            return $mail->monthLabel === 'Oct 25 - Nov 25, 2026'
                && $mail->monthStr === '2026-10-25_to_2026-11-25'
                && collect($mail->fileAttachments)->contains('name', 'monthly_work_summary_2026-10-25_to_2026-11-25.pdf');
        });

        Carbon::setTestNow();
    }

    public function test_send_now_button_sends_test_email_and_logs_failures_gracefully(): void
    {
        Mail::fake();
        $admin = $this->makeUser('admin');

        Setting::set('monthly_report_email_to', 'test@inscript.lk', 'monthly_report_email');
        Setting::set('monthly_report_email_cc', 'copy@inscript.lk', 'monthly_report_email');
        Setting::set('monthly_report_email_attachment', 'csv', 'monthly_report_email');

        $this->actingAs($admin)
            ->post(route('admin.settings.monthly-report-email.send-now'))
            ->assertRedirect(route('admin.settings.monthly-report-email'))
            ->assertSessionHas('success');

        Mail::assertSent(MonthlyWorkSummaryMail::class, function (MonthlyWorkSummaryMail $mail): bool {
            return $mail->isTestSend === true
                && $mail->hasTo('test@inscript.lk')
                && $mail->hasCc('copy@inscript.lk')
                && count($mail->fileAttachments) === 1
                && str_ends_with($mail->fileAttachments[0]['name'], '.csv');
        });

        // Failure with missing To logs error and returns cleanly without crashing
        Log::spy();
        Setting::set('monthly_report_email_to', '', 'monthly_report_email');
        $result = app(MonthlyReportEmailService::class)->sendForPeriod(Carbon::parse('2026-11-01'), true);
        $this->assertFalse($result['ok']);
        Log::shouldHaveReceived('error')->once();
    }

    public function test_scheduler_registers_monthly_report_command(): void
    {
        $schedule = app(Schedule::class);
        $events = collect($schedule->events());

        $matched = $events->first(function ($event): bool {
            return str_contains((string) $event->command, 'report:send-monthly');
        });

        $this->assertNotNull($matched, 'Expected report:send-monthly to be registered in Laravel Schedule.');
    }
}
