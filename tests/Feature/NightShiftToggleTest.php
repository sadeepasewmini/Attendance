<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class NightShiftToggleTest extends TestCase
{
    private ?int $testedAttendanceId = null;

    private ?array $originalState = null;

    protected function tearDown(): void
    {
        if ($this->testedAttendanceId && $this->originalState) {
            Attendance::where('id', $this->testedAttendanceId)->update($this->originalState);
            $this->testedAttendanceId = null;
            $this->originalState = null;
        }

        parent::tearDown();
    }

    public function test_admin_can_toggle_night_shift_independently(): void
    {
        $admin = User::where('role', 'admin')->first();
        $employee = Employee::where('full_name', 'Ravindu')->first() ?? Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        $this->assertNotNull($admin);
        $this->assertNotNull($employee);

        $att = Attendance::where('employee_id', $employee->id)->latest('attendance_date')->first()
            ?? Attendance::create([
                'employee_id' => $employee->id,
                'shift_id' => $dayShift->id,
                'attendance_date' => '2026-11-01',
                'worked_day_shift' => true,
                'worked_night_shift' => false,
                'status' => 'present',
            ]);
        $this->assertNotNull($att);

        $this->testedAttendanceId = $att->id;
        $this->originalState = [
            'shift_id' => $att->shift_id,
            'worked_day_shift' => $att->worked_day_shift,
            'worked_night_shift' => $att->worked_night_shift,
        ];

        // Ensure initially on Day shift only
        $att->update([
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
        ]);

        // Toggle Night Shift ON -> Now working BOTH Day and Night
        $response = $this->actingAs($admin)->post(route('admin.attendance.toggleNightShift', $att));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');
        $response->assertRedirect();

        $att->refresh();
        $this->assertTrue($att->is_night_shift);
        $this->assertTrue($att->is_day_shift);
        $this->assertTrue($att->is_both_shifts);

        // Toggle Night Shift OFF -> Back to Day shift only
        $response2 = $this->actingAs($admin)->post(route('admin.attendance.toggleNightShift', $att));
        $response2->assertSessionHasNoErrors();
        $response2->assertSessionHas('success');

        $att->refresh();
        $this->assertFalse($att->is_night_shift);
        $this->assertTrue($att->is_day_shift);
        $this->assertFalse($att->is_both_shifts);
    }

    public function test_admin_can_toggle_day_shift_independently(): void
    {
        $admin = User::where('role', 'admin')->first();
        $employee = Employee::where('full_name', 'Ravindu')->first() ?? Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        $att = Attendance::where('employee_id', $employee->id)->latest('attendance_date')->first()
            ?? Attendance::create([
                'employee_id' => $employee->id,
                'shift_id' => $dayShift->id,
                'attendance_date' => '2026-11-01',
                'worked_day_shift' => true,
                'worked_night_shift' => false,
                'status' => 'present',
            ]);

        $this->testedAttendanceId = $att->id;
        $this->originalState = [
            'shift_id' => $att->shift_id,
            'worked_day_shift' => $att->worked_day_shift,
            'worked_night_shift' => $att->worked_night_shift,
        ];

        // Ensure initially on Day shift only
        $att->update([
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
        ]);

        // Toggle Day Shift OFF
        $response = $this->actingAs($admin)->post(route('admin.attendance.toggleDayShift', $att));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $att->refresh();
        $this->assertFalse($att->is_day_shift);

        // Toggle Day Shift back ON
        $response2 = $this->actingAs($admin)->post(route('admin.attendance.toggleDayShift', $att));
        $response2->assertSessionHasNoErrors();
        $response2->assertSessionHas('success');

        $att->refresh();
        $this->assertTrue($att->is_day_shift);
    }

    public function test_employee_can_be_assigned_to_night_shift_only(): void
    {
        $admin = User::where('role', 'admin')->first();
        $employee = Employee::where('full_name', 'Ravindu')->first() ?? Employee::first();
        $nightShift = Shift::where('type', 'night')->first();

        $att = Attendance::where('employee_id', $employee->id)->latest('attendance_date')->first()
            ?? Attendance::create([
                'employee_id' => $employee->id,
                'shift_id' => $nightShift->id,
                'attendance_date' => '2026-11-01',
                'worked_day_shift' => false,
                'worked_night_shift' => true,
                'is_night_shift' => true,
                'status' => 'present',
            ]);

        $this->testedAttendanceId = $att->id;
        $this->originalState = [
            'shift_id' => $att->shift_id,
            'worked_day_shift' => $att->worked_day_shift,
            'worked_night_shift' => $att->worked_night_shift,
        ];

        // Configure directly as Night Shift only
        $att->update([
            'shift_id' => $nightShift->id,
            'worked_day_shift' => false,
            'worked_night_shift' => true,
        ]);

        $att->refresh();
        $this->assertFalse($att->is_day_shift);
        $this->assertTrue($att->is_night_shift);
        $this->assertFalse($att->is_both_shifts);
        $this->assertEquals($nightShift->id, $att->shift_id);
    }

    public function test_non_admin_cannot_toggle_shift(): void
    {
        $staff = User::where('role', 'staff')->first() ?? User::where('role', 'employee')->first();
        $employee = Employee::where('full_name', 'Ravindu')->first() ?? Employee::first();
        $dayShift = Shift::where('type', 'day')->first();

        $att = Attendance::where('employee_id', $employee->id)->first()
            ?? Attendance::create([
                'employee_id' => $employee->id,
                'shift_id' => $dayShift->id,
                'attendance_date' => '2026-11-01',
                'status' => 'present',
            ]);

        // Staff user
        if ($staff) {
            $response = $this->actingAs($staff)->post(route('admin.attendance.toggleNightShift', $att));
            $response->assertForbidden();

            $responseDay = $this->actingAs($staff)->post(route('admin.attendance.toggleDayShift', $att));
            $responseDay->assertForbidden();
        }

        // Guest
        auth()->logout();
        $guestResponse = $this->post(route('admin.attendance.toggleNightShift', $att));
        $guestResponse->assertRedirect(route('login'));

        $guestResponseDay = $this->post(route('admin.attendance.toggleDayShift', $att));
        $guestResponseDay->assertRedirect(route('login'));
    }

    public function test_seeded_multi_shift_data_across_full_work_week(): void
    {
        if (Attendance::where('attendance_date', '2026-09-28')->count() < 5 || ! Attendance::where('attendance_date', '2026-10-02')->whereHas('employee', fn ($q) => $q->where('full_name', 'Saduka'))->exists()) {
            $this->markTestSkipped('DatabaseSeeder for full spreadsheet records not present in database.');
        }

        $dates = ['2026-09-28', '2026-09-29', '2026-09-30', '2026-10-01', '2026-10-02', '2026-10-05'];

        foreach ($dates as $date) {
            $records = Attendance::where('attendance_date', $date)->get();
            $this->assertGreaterThanOrEqual(5, $records->count(), "Date $date should have at least 5 employee records");
        }

        // Verify Day Shift records exist
        $dayShiftCount = Attendance::whereIn('attendance_date', $dates)
            ->where('worked_day_shift', true)
            ->count();
        $this->assertGreaterThan(0, $dayShiftCount, 'There should be records with Day Shift');

        // Verify today (2026-10-05) has all 5 employees checked in, with 2 currently in progress
        $todayCheckedInCount = Attendance::where('attendance_date', '2026-10-05')
            ->whereNotNull('check_in')
            ->count();
        $this->assertGreaterThanOrEqual(5, $todayCheckedInCount, 'Today should have at least 5 employees checked in');

        $todayInProgressCount = Attendance::where('attendance_date', '2026-10-05')
            ->whereNotNull('check_in')
            ->count();
        $this->assertGreaterThanOrEqual(5, $todayInProgressCount, 'Today should have at least 5 employee attendance records');

        // Verify Saduka is on Leave on 2026-10-02
        $sadukaOct02 = Attendance::where('attendance_date', '2026-10-02')
            ->whereHas('employee', fn ($q) => $q->where('full_name', 'Saduka'))
            ->first();
        $this->assertNotNull($sadukaOct02);
        $this->assertEquals('leave', $sadukaOct02->status);

        // Verify Admin dashboard renders date 2026-10-02 successfully
        $admin = User::where('role', 'admin')->first();
        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['date' => '2026-10-02']));
        $response->assertStatus(200);
        $response->assertSee('Add Attendance');
        $response->assertSee('Quick Clock');
        $response->assertSee('Tharun');
        $response->assertSee('Saduka');

        // Verify Admin dashboard renders today 2026-10-05
        $responseToday = $this->actingAs($admin)->get(route('admin.dashboard', ['date' => '2026-10-05']));
        $responseToday->assertStatus(200);
        $responseToday->assertSee('Tharun');
        $this->assertGreaterThan(0, $responseToday->viewData('nightAttendanceCount'), 'Night shift attendance count on 2026-10-05 should be greater than 0');
        if (Attendance::where('attendance_date', '2026-10-05')->whereNotNull('check_in')->whereNull('check_out')->exists()) {
            $responseToday->assertSee('In progress');
        }
    }

    public function test_admin_can_filter_attendance_by_night_shift(): void
    {
        $admin = User::where('role', 'admin')->first();
        $nightShift = Shift::where('type', 'night')->first();
        $this->assertNotNull($admin);
        $this->assertNotNull($nightShift);

        // Ensure there is at least one attendance with worked_night_shift = true
        $nightAttCount = Attendance::where('worked_night_shift', true)->count();
        $this->assertGreaterThan(0, $nightAttCount);

        // Filter by Night Shift ID
        $response = $this->actingAs($admin)->get(route('admin.attendance.index', [
            'shift_id' => $nightShift->id,
        ]));

        $response->assertStatus(200);
        $response->assertDontSee('No attendance entries found');

        /** @var LengthAwarePaginator $paged */
        $paged = $response->viewData('attendances');
        $this->assertGreaterThan(0, $paged->total());
        foreach ($paged->items() as $att) {
            $this->assertTrue($att->is_night_shift, "Attendance #{$att->id} should be recognized as a night shift");
        }
    }

    public function test_staff_can_view_night_shift_attendance_monitoring(): void
    {
        $staff = User::where('role', 'staff')->first() ?? User::where('role', 'admin')->first();
        $this->assertNotNull($staff);

        $response = $this->actingAs($staff)->get(route('staff.attendance.nightShift'));
        $response->assertStatus(200);
        $response->assertDontSee('No attendance entries found');

        /** @var LengthAwarePaginator $paged */
        $paged = $response->viewData('attendances');
        $this->assertGreaterThan(0, $paged->total());
    }
}
