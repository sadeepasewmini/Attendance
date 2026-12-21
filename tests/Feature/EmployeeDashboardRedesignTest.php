<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EmployeeDashboardRedesignTest extends TestCase
{
    use DatabaseTransactions;

    public function test_employee_can_view_redesigned_workday_dashboard(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->first();
        $this->assertNotNull($employeeUser);

        $response = $this->actingAs($employeeUser)->get(route('employee.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('My Workday');
        $response->assertSee('Good');
        $response->assertSee('This week');
        $response->assertSee('Leave balance');
        $response->assertSee('This month');
        $response->assertSee('Upcoming Holidays');
    }
}
