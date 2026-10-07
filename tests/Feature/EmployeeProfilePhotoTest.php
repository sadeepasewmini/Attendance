<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class EmployeeProfilePhotoTest extends TestCase
{
    public function test_admin_can_remove_employee_profile_photo_via_direct_endpoint(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        $employee = Employee::first();
        $this->assertNotNull($employee);

        // Put a fake file
        $fakeFilename = 'test_photo_'.time().'.jpg';
        File::ensureDirectoryExists(public_path('uploads'));
        file_put_contents(public_path('uploads/'.$fakeFilename), 'test content');

        $employee->update(['profile_photo' => $fakeFilename]);
        $employee->user->update(['avatar' => $fakeFilename]);

        $this->assertFileExists(public_path('uploads/'.$fakeFilename));

        $response = $this->actingAs($admin)->post(route('admin.employees.removePhoto', $employee));
        $response->assertStatus(302);

        $employee->refresh();
        $this->assertNull($employee->profile_photo);
        $this->assertNull($employee->user->avatar);
        $this->assertFileDoesNotExist(public_path('uploads/'.$fakeFilename));
    }

    public function test_admin_can_remove_employee_profile_photo_via_update_checkbox(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        $employee = Employee::first();
        $this->assertNotNull($employee);

        $fakeFilename = 'test_photo_cb_'.time().'.jpg';
        File::ensureDirectoryExists(public_path('uploads'));
        file_put_contents(public_path('uploads/'.$fakeFilename), 'test content');

        $employee->update(['profile_photo' => $fakeFilename]);
        $employee->user->update(['avatar' => $fakeFilename]);

        $response = $this->actingAs($admin)->put(route('admin.employees.update', $employee), [
            'employee_id' => $employee->employee_id,
            'full_name' => $employee->full_name,
            'email' => $employee->email,
            'job_position' => $employee->job_position,
            'joining_date' => $employee->joining_date->format('Y-m-d'),
            'assigned_shift_id' => $employee->assigned_shift_id,
            'status' => $employee->status,
            'annual_leave_quota' => $employee->annual_leave_quota,
            'sick_leave_quota' => $employee->sick_leave_quota,
            'casual_leave_quota' => $employee->casual_leave_quota,
            'remove_profile_photo' => '1',
        ]);

        $response->assertStatus(302);

        $employee->refresh();
        $this->assertNull($employee->profile_photo);
        $this->assertNull($employee->user->avatar);
        $this->assertFileDoesNotExist(public_path('uploads/'.$fakeFilename));
    }

    public function test_employee_can_remove_their_own_profile_photo(): void
    {
        $employeeUser = User::where('role', 'employee')->first();
        $this->assertNotNull($employeeUser);

        $employee = $employeeUser->employee;
        $this->assertNotNull($employee);

        $fakeFilename = 'test_emp_photo_'.time().'.jpg';
        File::ensureDirectoryExists(public_path('uploads'));
        file_put_contents(public_path('uploads/'.$fakeFilename), 'test content');

        $employee->update(['profile_photo' => $fakeFilename]);
        $employeeUser->update(['avatar' => $fakeFilename]);

        $response = $this->actingAs($employeeUser)->post(route('employee.profile.removePhoto'));
        $response->assertStatus(302);

        $employee->refresh();
        $employeeUser->refresh();
        $this->assertNull($employee->profile_photo);
        $this->assertNull($employeeUser->avatar);
        $this->assertFileDoesNotExist(public_path('uploads/'.$fakeFilename));
    }
}
