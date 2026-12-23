<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\Shift;
use App\Models\User;
use App\Services\WorkTimeClassificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class WorkCategoryClassificationTest extends TestCase
{
    use DatabaseTransactions;

    private WorkTimeClassificationService $classifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->classifier = app(WorkTimeClassificationService::class);
    }

    public function test_weekday_full_day_home_is_wfh_with_no_reason_required(): void
    {
        $result = $this->classifier->classifyExtraWorkInterval(
            '2026-12-23', // Wednesday
            'remote',
            '09:00',
            '17:00',
            'remote_work',
            'full_day'
        );

        $this->assertSame('remote_work', $result['work_type']);
        $this->assertSame('WFH', $result['code']);
        $this->assertSame('full_day', $result['day_type']);
        $this->assertSame('Full Day', $result['day_type_label']);
        $this->assertSame(8.0, $result['duration_hours']);
        $this->assertFalse($result['requires_reason']);
        $this->assertFalse($result['is_additional_work']);
        $this->assertFalse($result['crosses_midnight']);
    }

    public function test_weekday_short_home_shift_is_not_labeled_full_day(): void
    {
        $result = $this->classifier->classifyExtraWorkInterval(
            '2026-12-10', // Thursday
            'remote',
            '10:00',
            '11:30',
            'remote_work',
            'full_day'
        );

        $this->assertSame('remote_work', $result['work_type']);
        $this->assertSame('partial', $result['day_type']);
        $this->assertSame('Partial Shift', $result['day_type_label']);
        $this->assertSame(1.5, $result['duration_hours']);
        $this->assertSame('1h 30m', $result['duration_formatted']);
    }

    public function test_weekday_after_hours_home_is_ahr_not_wfh(): void
    {
        $result = $this->classifier->classifyExtraWorkInterval(
            '2026-12-09', // Wednesday
            'remote',
            '20:00',
            '22:00',
            'remote_work',
            'full_day'
        );

        $this->assertSame('after_hours_remote', $result['work_type']);
        $this->assertSame('AHR', $result['code']);
        $this->assertSame(2.0, $result['duration_hours']);
        $this->assertTrue($result['is_additional_work']);
        $this->assertNotNull($result['mismatch_reason']);
    }

    public function test_overnight_weekday_remote_crossing_midnight_tracks_end_date(): void
    {
        $result = $this->classifier->classifyExtraWorkInterval(
            '2026-12-10', // Thursday
            'remote',
            '20:30',
            '01:45',
            'remote_work',
            'full_day'
        );

        $this->assertSame('after_hours_remote', $result['work_type']);
        $this->assertSame('AHR', $result['code']);
        $this->assertTrue($result['crosses_midnight']);
        $this->assertSame('2026-12-10', $result['start_date']);
        $this->assertSame('2026-12-11', $result['end_date']);
        $this->assertSame(5.25, $result['duration_hours']);
        $this->assertSame('5h 15m', $result['duration_formatted']);
        $this->assertFalse($result['is_full_day_wfh']);
    }

    public function test_weekend_home_and_office_are_wr_and_wo(): void
    {
        $satHome = $this->classifier->classifyExtraWorkInterval('2026-12-05', 'remote', '16:00', '20:00', 'remote_work');
        $this->assertSame('weekend_remote', $satHome['work_type']);
        $this->assertSame('WR', $satHome['code']);
        $this->assertTrue($satHome['is_weekend']);
        $this->assertSame(4.0, $satHome['duration_hours']);

        $sunHomeOvernight = $this->classifier->classifyExtraWorkInterval('2026-12-06', 'remote', '23:00', '03:00', 'remote_work');
        $this->assertSame('weekend_remote', $sunHomeOvernight['work_type']);
        $this->assertSame('2026-12-07', $sunHomeOvernight['end_date']);
        $this->assertTrue($sunHomeOvernight['crosses_midnight']);

        $satOffice = $this->classifier->classifyExtraWorkInterval('2026-12-05', 'office', '09:00', '14:00', 'overtime');
        $this->assertSame('weekend_office', $satOffice['work_type']);
        $this->assertSame('WO', $satOffice['code']);
        $this->assertSame(5.0, $satOffice['duration_hours']);
    }

    public function test_weekday_office_after_hours_is_ot_not_wfh(): void
    {
        $result = $this->classifier->classifyExtraWorkInterval(
            '2026-12-02', // Wednesday
            'office',
            '22:00',
            '02:00',
            'remote_work'
        );

        $this->assertSame('overtime', $result['work_type']);
        $this->assertSame('OT', $result['code']);
        $this->assertSame('office', $result['work_location']);
        $this->assertTrue($result['crosses_midnight']);
        $this->assertSame(4.0, $result['duration_hours']);
    }

    public function test_scheduled_wfh_scope_excludes_misclassified_after_hours_weekend_and_office_rows(): void
    {
        $shift = Shift::first() ?? Shift::create([
            'name' => 'Day Shift',
            'type' => 'day',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'grace_period' => 15,
            'break_duration' => 0,
        ]);

        $employee = Employee::where('status', 'active')->first();
        if (! $employee) {
            $user = User::factory()->create(['role' => 'employee']);
            $employee = Employee::create([
                'user_id' => $user->id,
                'employee_id' => 'TST-CLF-01',
                'full_name' => 'Classifier Test User',
                'email' => 'clf-test@inscript.local',
                'status' => 'active',
                'shift_id' => $shift->id,
            ]);
        }

        $validWfh = ExtraWork::create([
            'employee_id' => $employee->id,
            'work_date' => '2026-12-23',
            'work_type' => 'remote_work',
            'work_location' => 'remote',
            'day_type' => 'full_day',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'duration_hours' => 8.00,
            'reason' => '',
            'status' => 'approved',
        ]);

        $badAfterHours = ExtraWork::create([
            'employee_id' => $employee->id,
            'work_date' => '2026-12-09',
            'work_type' => 'remote_work',
            'work_location' => 'remote',
            'day_type' => 'full_day',
            'start_time' => '20:00:00',
            'end_time' => '22:00:00',
            'duration_hours' => 2.00,
            'reason' => 'BWIS',
            'status' => 'approved',
        ]);

        $badWeekend = ExtraWork::create([
            'employee_id' => $employee->id,
            'work_date' => '2026-12-06', // Sunday
            'work_type' => 'remote_work',
            'work_location' => 'remote',
            'day_type' => 'full_day',
            'start_time' => '11:00:00',
            'end_time' => '18:00:00',
            'duration_hours' => 7.00,
            'reason' => 'ZRA',
            'status' => 'approved',
        ]);

        $badOffice = ExtraWork::create([
            'employee_id' => $employee->id,
            'work_date' => '2026-12-01', // Tuesday
            'work_type' => 'remote_work',
            'work_location' => 'office',
            'day_type' => 'full_day',
            'start_time' => '20:00:00',
            'end_time' => '22:00:00',
            'duration_hours' => 2.00,
            'reason' => 'Muses',
            'status' => 'approved',
        ]);

        $wfhIds = ExtraWork::scheduledWfh()->where('employee_id', $employee->id)->pluck('id')->all();
        $extraIds = ExtraWork::additionalWork()->where('employee_id', $employee->id)->pluck('id')->all();

        $this->assertContains($validWfh->id, $wfhIds);
        $this->assertNotContains($badAfterHours->id, $wfhIds);
        $this->assertNotContains($badWeekend->id, $wfhIds);
        $this->assertNotContains($badOffice->id, $wfhIds);
        $this->assertContains($badAfterHours->id, $extraIds);
        $this->assertContains($badWeekend->id, $extraIds);
        $this->assertContains($badOffice->id, $extraIds);
        $this->assertNotContains($validWfh->id, $extraIds);

        // Verify day_type_label never falsely shows "Full Day" for short/after-hours/weekend rows
        $this->assertSame('Full Day', $validWfh->day_type_label);
        $this->assertSame('After-Hours', $badAfterHours->day_type_label);
        $this->assertSame('Weekend Work', $badWeekend->day_type_label);
        $this->assertSame('After-Hours', $badOffice->day_type_label);
    }

    public function test_weekday_early_morning_home_and_office_are_emr_and_emo(): void
    {
        $emr = $this->classifier->classifyExtraWorkInterval(
            '2026-12-22', // Tuesday
            'remote',
            '05:00',
            '08:00',
            'after_hours_remote'
        );

        $this->assertSame('early_morning_remote', $emr['work_type']);
        $this->assertSame('EMR', $emr['code']);
        $this->assertSame('early_morning', $emr['day_type']);
        $this->assertSame(3.0, $emr['duration_hours']);
        $this->assertSame('3h 00m', $emr['duration_formatted']);
        $this->assertTrue($emr['is_additional_work']);
        $this->assertNotNull($emr['mismatch_reason']);

        $emo = $this->classifier->classifyExtraWorkInterval(
            '2026-12-22', // Tuesday
            'office',
            '05:00',
            '08:00',
            'overtime'
        );

        $this->assertSame('early_morning_office', $emo['work_type']);
        $this->assertSame('EMO', $emo['code']);
        $this->assertSame('early_morning', $emo['day_type']);
        $this->assertSame(3.0, $emo['duration_hours']);
        $this->assertTrue($emo['is_additional_work']);
        $this->assertNotNull($emo['mismatch_reason']);
    }

    public function test_wfh_store_rejects_after_hours_remote_submission(): void
    {
        $user = User::where('role', 'admin')->first();
        $employee = Employee::where('status', 'active')->first();

        if (! $user || ! $employee) {
            $this->markTestSkipped('Admin user or active employee not available.');
        }

        $response = $this->actingAs($user)->post(route('work-from-home.store'), [
            'employee_id' => $employee->id,
            'work_date' => '2026-12-09', // Wednesday
            'work_location' => 'remote',
            'day_type' => 'half_day',
            'start_time' => '20:00',
            'end_time' => '22:00',
            'reason' => 'After hours test',
        ]);

        $response->assertSessionHasErrors('start_time');
    }
}
