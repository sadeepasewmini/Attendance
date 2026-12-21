<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\Shift;
use App\Models\User;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkFromHomeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_roles_can_access_work_from_home_page_and_see_sidebar_link(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->first() ?? User::where('role', 'admin')->firstOrFail();
        $staff = User::where('role', 'staff')->first() ?? User::factory()->create(['role' => 'staff']);
        $superAdmin = User::where('role', 'super_admin')->orWhere('is_super_admin', true)->first() ?? User::factory()->create(['role' => 'super_admin', 'is_super_admin' => true]);

        foreach ([$employeeUser, $admin, $staff, $superAdmin] as $user) {
            $response = $this->actingAs($user)->get('/work-from-home');
            $response->assertStatus(200);
            $response->assertSee('Work From Home', false);
            $response->assertSee('data-lucide="house"', false);
        }
    }

    public function test_employee_can_submit_wfh_request_with_attachment_and_admin_approval_syncs_attendance(): void
    {
        Storage::fake('local');

        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->firstOrFail();

        ExtraWork::where('employee_id', $employee->id)->whereDate('work_date', '2027-03-08')->delete();
        ExtraWork::where('employee_id', $employee->id)->whereDate('work_date', '2027-03-09')->delete();

        // Pick a weekday (Monday) in a clean future month with no existing records
        $workDate = Carbon::parse('2027-02-08'); // Monday
        Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', $workDate)->delete();
        ExtraWork::where('employee_id', $employee->id)->whereDate('work_date', $workDate)->delete();

        // Pre-existing absent record on that workday should be updated without duplication
        $existingAtt = Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $employee->shift_id ?? Shift::value('id'),
            'attendance_date' => $workDate->toDateString(),
            'work_location' => 'office',
            'status' => 'absent',
            'regular_hours' => 0,
            'working_hours' => 0,
        ]);

        $submitResponse = $this->actingAs($employeeUser)->post('/work-from-home', [
            'work_date' => $workDate->toDateString(),
            'work_location' => 'remote',
            'day_type' => 'full_day',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'reason' => 'Working remotely on sprint deliverables',
            'attachment' => UploadedFile::fake()->create('wfh-proof.pdf', 100, 'application/pdf'),
        ]);

        $submitResponse->assertRedirect(route('work-from-home.index'));

        $wfh = ExtraWork::where('employee_id', $employee->id)
            ->whereDate('work_date', $workDate)
            ->latest('id')
            ->firstOrFail();

        $this->assertEquals('pending', $wfh->status);
        $this->assertEquals('remote_work', $wfh->work_type);
        $this->assertEquals('remote', $wfh->work_location);
        $this->assertEquals('full_day', $wfh->day_type);
        $this->assertEquals(8.00, (float) $wfh->duration_hours);
        $this->assertNotNull($wfh->attachment_path);

        // Admin approves the WFH request
        $approveResponse = $this->actingAs($admin)->patch("/work-from-home/{$wfh->id}/status", [
            'status' => 'approved',
        ]);
        $approveResponse->assertRedirect(route('work-from-home.index'));

        $wfh->refresh();
        $existingAtt->refresh();

        $this->assertEquals('approved', $wfh->status);
        $this->assertEquals('wfh', $existingAtt->status);
        $this->assertEquals('remote', $existingAtt->work_location);
        $this->assertEquals(1, Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', $workDate)->count());

        // Verify Monthly Work Summary calculations for 2027-02
        $service = app(WorkTimeClassificationService::class);
        $summary = $service->getSummaryForEmployeeDateRange($employee, Carbon::parse('2027-02-01'), Carbon::parse('2027-02-28'));

        $this->assertEquals(8.00, (float) $summary['remote_hours']);
        $this->assertEquals(1, (int) $summary['remote_work_days']);
        $this->assertEquals(0, (int) $summary['days_absent']);
        $this->assertEquals(0.00, (float) $summary['regular_office_hours']);
    }

    public function test_staff_and_super_admin_cannot_submit_or_approve_wfh_requests(): void
    {
        $staff = User::where('role', 'staff')->first() ?? User::factory()->create(['role' => 'staff']);
        $superAdmin = User::where('role', 'super_admin')->orWhere('is_super_admin', true)->first()
            ?? User::factory()->create(['role' => 'super_admin', 'is_super_admin' => true]);

        $employee = Employee::firstOrFail();
        $wfh = ExtraWork::create([
            'employee_id' => $employee->id,
            'work_date' => '2027-02-10',
            'work_type' => 'remote_work',
            'work_location' => 'remote',
            'day_type' => 'full_day',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'duration_hours' => 8.00,
            'reason' => 'Test WFH',
            'status' => 'pending',
        ]);

        $this->actingAs($staff)->post('/work-from-home', [
            'work_date' => '2027-02-11',
            'work_location' => 'remote',
            'day_type' => 'full_day',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'reason' => 'Staff attempt',
        ])->assertStatus(403);

        $this->actingAs($staff)->patch("/work-from-home/{$wfh->id}/status", [
            'status' => 'approved',
        ])->assertStatus(403);

        $this->actingAs($superAdmin)->post('/work-from-home', [
            'employee_id' => $employee->id,
            'work_date' => '2027-02-11',
            'work_location' => 'remote',
            'day_type' => 'full_day',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'reason' => 'Super admin attempt',
        ])->assertStatus(403);

        $this->actingAs($superAdmin)->patch("/work-from-home/{$wfh->id}/status", [
            'status' => 'approved',
        ])->assertStatus(403);
    }

    public function test_employee_can_submit_full_and_half_day_wfh_without_reason_and_admin_can_approve_or_reject_with_optional_reason(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->firstOrFail();

        ExtraWork::where('employee_id', $employee->id)->whereDate('work_date', '2027-03-08')->delete();
        ExtraWork::where('employee_id', $employee->id)->whereDate('work_date', '2027-03-09')->delete();

        // Full Day without reason
        $this->actingAs($employeeUser)->post('/work-from-home', [
            'work_date' => '2027-03-08',
            'work_location' => 'remote',
            'day_type' => 'full_day',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'reason' => '',
        ])->assertRedirect(route('work-from-home.index'))->assertSessionHasNoErrors();

        $fullDayWfh = ExtraWork::where('employee_id', $employee->id)
            ->whereDate('work_date', '2027-03-08')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('', $fullDayWfh->reason);

        // Admin approves without employee reason
        $this->actingAs($admin)->patch("/work-from-home/{$fullDayWfh->id}/status", [
            'status' => 'approved',
        ])->assertRedirect(route('work-from-home.index'));
        $this->assertEquals('approved', $fullDayWfh->fresh()->status);

        // Half Day without reason
        $this->actingAs($employeeUser)->post('/work-from-home', [
            'work_date' => '2027-03-09',
            'work_location' => 'remote',
            'day_type' => 'half_day',
            'start_time' => '09:00',
            'end_time' => '13:00',
        ])->assertRedirect(route('work-from-home.index'))->assertSessionHasNoErrors();

        $halfDayWfh = ExtraWork::where('employee_id', $employee->id)
            ->whereDate('work_date', '2027-03-09')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('half_day', $halfDayWfh->day_type);

        // Admin rejects with optional rejection reason
        $this->actingAs($admin)->patch("/work-from-home/{$halfDayWfh->id}/status", [
            'status' => 'rejected',
            'admin_notes' => 'On-site sprint demo required',
        ])->assertRedirect(route('work-from-home.index'));

        $halfDayWfh->refresh();
        $this->assertEquals('rejected', $halfDayWfh->status);
        $this->assertEquals('On-site sprint demo required', $halfDayWfh->admin_notes);
    }
}
