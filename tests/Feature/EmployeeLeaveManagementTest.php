<?php

namespace Tests\Feature;

use App\Models\LeaveType;
use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

class EmployeeLeaveManagementTest extends TestCase
{
    public function test_employee_can_view_leave_index_with_responsive_elements_and_cards(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->first();
        $this->assertNotNull($employeeUser);

        $response = $this->actingAs($employeeUser)->get(route('employee.leave.index'));
        $response->assertStatus(200);

        // Header & Metric Pillars
        $response->assertSee('Leave Balance & Requests', false);
        $response->assertSee('Total Allotted', false);
        $response->assertSee('Days Taken', false);
        $response->assertSee('Available Balance', false);
        $response->assertSee('Quota Breakdown', false);

        // Responsive Cards & Table switcher
        $response->assertSee("viewMode: 'cards'", false);
        $response->assertSee('Cards', false);
        $response->assertSee('Table', false);

        // Touch-friendly touch targets & mobile swipe hint
        $response->assertSee('Swipe table horizontally', false);
        $response->assertSee('overscroll-x-contain', false);
        $response->assertSee('min-h-[44px]', false);
        $response->assertSee('min-h-[42px]', false);

        // Modal dialog
        $response->assertSee('id="applyLeaveModal"', false);
        $response->assertSee('Submit Request', false);
    }

    public function test_employee_leave_form_validation_rejects_missing_fields_and_weekends(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->first();
        $this->assertNotNull($employeeUser);

        // 1. Missing required fields
        $response = $this->actingAs($employeeUser)
            ->from(route('employee.leave.index'))
            ->post(route('employee.leave.store'), [
                'leave_type_id' => '',
                'start_date' => '',
                'end_date' => '',
                'reason' => '',
            ]);

        $response->assertSessionHasErrors(['leave_type_id', 'start_date', 'end_date', 'reason']);

        // 2. Dates falling entirely on weekend
        $leaveType = LeaveType::first();
        $this->assertNotNull($leaveType);

        $nextSaturday = Carbon::now()->next(Carbon::SATURDAY);
        $nextSunday = $nextSaturday->copy()->addDay();

        $weekendResponse = $this->actingAs($employeeUser)
            ->from(route('employee.leave.index'))
            ->post(route('employee.leave.store'), [
                'leave_type_id' => $leaveType->id,
                'start_date' => $nextSaturday->toDateString(),
                'end_date' => $nextSunday->toDateString(),
                'reason' => 'Weekend leave attempt',
            ]);

        $weekendResponse->assertSessionHasErrors(['leave']);
    }

    public function test_employee_can_submit_valid_leave_request(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->first();
        $this->assertNotNull($employeeUser);

        $employee = $employeeUser->employee;
        $this->assertNotNull($employee);

        $leaveType = LeaveType::first();
        $this->assertNotNull($leaveType);

        $nextMonday = Carbon::now()->next(Carbon::MONDAY);
        $nextTuesday = $nextMonday->copy()->addDay();

        $response = $this->actingAs($employeeUser)
            ->from(route('employee.leave.index'))
            ->post(route('employee.leave.store'), [
                'leave_type_id' => $leaveType->id,
                'start_date' => $nextMonday->toDateString(),
                'end_date' => $nextTuesday->toDateString(),
                'reason' => 'Annual family vacation leave request',
            ]);

        $response->assertRedirect(route('employee.leave.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('leave_requests', [
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => $nextMonday->toDateString(),
            'end_date' => $nextTuesday->toDateString(),
            'days' => 2.0,
            'reason' => 'Annual family vacation leave request',
            'status' => 'pending',
        ]);
    }
}
