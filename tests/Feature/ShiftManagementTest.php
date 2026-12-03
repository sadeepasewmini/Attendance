<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ShiftManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_view_shifts_index_page(): void
    {
        $admin = User::where('role', 'admin')->first();
        $response = $this->actingAs($admin)->get(route('admin.shifts.index'));

        $response->assertStatus(200);
        $response->assertSee('Shift Schedules & Midnight Crossing Rules', false);
    }

    public function test_admin_can_view_create_shift_page(): void
    {
        $admin = User::where('role', 'admin')->first();
        $response = $this->actingAs($admin)->get(route('admin.shifts.create'));

        $response->assertStatus(200);
        $response->assertSee('Create Working Shift');
        $response->assertSee('Shift Type');
        $response->assertSee('Grace Period');
    }

    public function test_admin_can_view_edit_shift_page(): void
    {
        $admin = User::where('role', 'admin')->first();
        $shift = Shift::first();

        $response = $this->actingAs($admin)->get(route('admin.shifts.edit', $shift));

        $response->assertStatus(200);
        $response->assertSee('Edit Shift Schedule');
        $response->assertSee($shift->name);
    }

    public function test_admin_can_assign_or_rotate_employee_shift(): void
    {
        $admin = User::where('role', 'admin')->first();
        $employee = Employee::first();
        $targetShift = Shift::where('id', '!=', $employee->assigned_shift_id)->first() ?? Shift::first();

        $response = $this->actingAs($admin)->post(route('admin.shifts.assign'), [
            'employee_id' => $employee->id,
            'shift_id' => $targetShift->id,
            'effective_date' => now()->toDateString(),
            'notes' => 'Automated test rotation to night/day shift',
        ]);

        $response->assertRedirect(route('admin.shifts.index'));
        $this->assertEquals($targetShift->id, $employee->fresh()->assigned_shift_id);
    }
}
