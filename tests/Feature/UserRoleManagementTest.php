<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UserRoleManagementTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;

    private User $admin;

    private User $staff;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'email' => 'test_superadmin_'.uniqid().'@example.com',
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->admin = User::factory()->create([
            'email' => 'test_admin_'.uniqid().'@example.com',
            'role' => 'admin',
            'is_super_admin' => false,
            'status' => 'active',
        ]);

        $this->staff = User::factory()->create([
            'email' => 'test_staff_'.uniqid().'@example.com',
            'role' => 'staff',
            'is_super_admin' => false,
            'status' => 'active',
        ]);

        $this->employee = User::factory()->create([
            'email' => 'test_employee_'.uniqid().'@example.com',
            'role' => 'employee',
            'is_super_admin' => false,
            'status' => 'active',
        ]);
    }

    public function test_super_admin_can_create_users_with_any_role(): void
    {
        $roles = ['super_admin', 'admin', 'staff', 'employee'];

        foreach ($roles as $role) {
            $email = "test-{$role}-".uniqid().'@inscript.lk';
            $response = $this->actingAs($this->superAdmin)->post(route('admin.users.store'), [
                'name' => "Test {$role}",
                'email' => $email,
                'role' => $role,
                'password' => 'SecurePass123!',
                'password_confirmation' => 'SecurePass123!',
                'status' => 'active',
            ]);

            $response->assertRedirect(route('admin.users.index'));
            $this->assertDatabaseHas('users', [
                'email' => $email,
                'role' => $role,
                'is_super_admin' => $role === 'super_admin',
            ]);
        }
    }

    public function test_admin_can_create_users_with_admin_staff_and_employee_roles(): void
    {
        $allowedRoles = ['admin', 'staff', 'employee'];

        foreach ($allowedRoles as $role) {
            $email = "admin-created-{$role}-".uniqid().'@inscript.lk';
            $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
                'name' => "Admin Created {$role}",
                'email' => $email,
                'role' => $role,
                'password' => 'SecurePass123!',
                'password_confirmation' => 'SecurePass123!',
                'status' => 'active',
            ]);

            $response->assertRedirect(route('admin.users.index'));
            $this->assertDatabaseHas('users', [
                'email' => $email,
                'role' => $role,
                'is_super_admin' => false,
            ]);
        }
    }

    public function test_admin_cannot_create_super_admin_user(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Attempted Super Admin',
            'email' => 'attempted-sa-'.uniqid().'@inscript.lk',
            'role' => 'super_admin',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'status' => 'active',
        ]);

        $response->assertSessionHasErrors(['role']);
    }

    public function test_super_admin_can_invite_any_role(): void
    {
        $roles = ['super_admin', 'admin', 'staff', 'employee'];

        foreach ($roles as $role) {
            $email = "invite-{$role}-".uniqid().'@inscript.lk';
            $response = $this->actingAs($this->superAdmin)->post(route('admin.invitations.store'), [
                'name' => "Invited {$role}",
                'email' => $email,
                'role' => $role,
                'expires_in_days' => 7,
            ]);

            $response->assertRedirect();
            $this->assertDatabaseHas('user_invitations', [
                'email' => $email,
                'role' => $role,
            ]);
        }
    }

    public function test_admin_cannot_invite_super_admin(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.invitations.store'), [
            'name' => 'Unauthorized SA Invite',
            'email' => 'unauth-sa-'.uniqid().'@inscript.lk',
            'role' => 'super_admin',
            'expires_in_days' => 7,
        ]);

        $response->assertSessionHasErrors(['role']);
    }

    public function test_admin_cannot_edit_super_admin_account(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.edit', $this->superAdmin));
        $response->assertForbidden();
    }

    public function test_admin_cannot_update_super_admin_account(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.users.update', $this->superAdmin), [
            'name' => 'Hacked SA',
            'email' => $this->superAdmin->email,
            'role' => 'admin',
            'status' => 'active',
        ]);

        $response->assertForbidden();
    }

    public function test_admin_cannot_toggle_status_of_super_admin(): void
    {
        $response = $this->actingAs($this->admin)->patch(route('admin.users.toggleStatus', $this->superAdmin), [
            'status' => 'inactive',
        ]);

        $response->assertForbidden();
        $this->assertEquals('active', $this->superAdmin->fresh()->status);
    }

    public function test_admin_cannot_send_password_reset_to_super_admin(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.sendReset', $this->superAdmin));
        $response->assertForbidden();
    }

    public function test_super_admin_cannot_demote_last_active_super_admin(): void
    {
        // Ensure only one active super admin exists for the lockout safeguard test
        User::where('id', '!=', $this->superAdmin->id)
            ->where(function ($q) {
                $q->where('role', 'super_admin')->orWhere('is_super_admin', true);
            })
            ->delete();

        $response = $this->actingAs($this->superAdmin)->put(route('admin.users.update', $this->superAdmin), [
            'name' => $this->superAdmin->name,
            'email' => $this->superAdmin->email,
            'role' => 'admin',
            'status' => 'active',
        ]);

        $response->assertSessionHasErrors(['role']);
        $this->assertEquals('super_admin', $this->superAdmin->fresh()->role);
    }

    public function test_super_admin_cannot_deactivate_last_active_super_admin(): void
    {
        // Ensure only one active super admin exists for the lockout safeguard test
        User::where('id', '!=', $this->superAdmin->id)
            ->where(function ($q) {
                $q->where('role', 'super_admin')->orWhere('is_super_admin', true);
            })
            ->delete();

        $response = $this->actingAs($this->superAdmin)->patch(route('admin.users.toggleStatus', $this->superAdmin), [
            'status' => 'inactive',
        ]);

        $response->assertSessionHasErrors();
        $this->assertEquals('active', $this->superAdmin->fresh()->status);
    }

    public function test_user_roles_dashboard_routes(): void
    {
        $this->assertEquals(route('admin.dashboard'), $this->superAdmin->dashboardRoute());
        $this->assertEquals(route('admin.dashboard'), $this->admin->dashboardRoute());
        $this->assertEquals(route('staff.dashboard'), $this->staff->dashboardRoute());
        $this->assertEquals(route('employee.dashboard'), $this->employee->dashboardRoute());
    }
}
