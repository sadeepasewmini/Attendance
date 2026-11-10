<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserInvitation;
use Tests\TestCase;

class SuperAdminRoleTest extends TestCase
{
    protected User $superAdmin;

    protected User $standardAdmin;

    protected User $staffUser;

    protected User $employeeUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin_feature_test@inscript.test'],
            [
                'name' => 'Super Admin Tester',
                'role' => 'super_admin',
                'password' => bcrypt('password'),
                'status' => 'active',
            ]
        );
        $this->superAdmin->update(['role' => 'super_admin', 'status' => 'active']);

        $this->standardAdmin = User::firstOrCreate(
            ['email' => 'admin_feature_test@inscript.test'],
            [
                'name' => 'Standard Admin Tester',
                'role' => 'admin',
                'password' => bcrypt('password'),
                'status' => 'active',
            ]
        );
        $this->standardAdmin->update(['role' => 'admin', 'status' => 'active']);

        $this->staffUser = User::firstOrCreate(
            ['email' => 'staff_feature_test@inscript.test'],
            [
                'name' => 'Staff Tester',
                'role' => 'staff',
                'password' => bcrypt('password'),
                'status' => 'active',
            ]
        );

        $this->employeeUser = User::firstOrCreate(
            ['email' => 'employee_feature_test@inscript.test'],
            [
                'name' => 'Employee Tester',
                'role' => 'employee',
                'password' => bcrypt('password'),
                'status' => 'active',
            ]
        );
    }

    protected function tearDown(): void
    {
        UserInvitation::where('email', 'like', '%_feature_test@inscript.test')->delete();
        User::where('email', 'like', 'super_created_%@inscript.test')->delete();
        User::where('email', 'like', '%_feature_test@inscript.test')->delete();

        parent::tearDown();
    }

    /**
     * Test model helper methods for Super Admin.
     */
    public function test_super_admin_helper_methods(): void
    {
        $this->assertTrue($this->superAdmin->isSuperAdmin());
        $this->assertTrue($this->superAdmin->isAdmin());
        $this->assertTrue($this->superAdmin->hasFinanceAccess());
        $this->assertTrue($this->superAdmin->canApproveFinance());

        $this->assertFalse($this->standardAdmin->isSuperAdmin());
        $this->assertTrue($this->standardAdmin->isAdmin());
        $this->assertFalse($this->standardAdmin->hasFinanceAccess());
        $this->assertFalse($this->standardAdmin->canApproveFinance());

        $this->assertFalse($this->staffUser->isSuperAdmin());
        $this->assertFalse($this->staffUser->isAdmin());

        $this->assertFalse($this->employeeUser->isSuperAdmin());
        $this->assertFalse($this->employeeUser->isAdmin());
    }

    /**
     * Test that Super Admin passes role:admin middleware.
     */
    public function test_super_admin_can_access_admin_dashboard(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->actingAs($this->superAdmin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Super Admin');
    }

    /**
     * Test that Super Admin can access Finance Portal while Standard Admin is blocked.
     */
    public function test_super_admin_has_exclusive_finance_portal_access(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('finance.dashboard'))
            ->assertOk()
            ->assertViewIs('finance.dashboard');

        $this->actingAs($this->standardAdmin)
            ->get(route('finance.dashboard'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');
    }

    /**
     * Test creating a user with super_admin role via Admin User Controller.
     */
    public function test_can_create_user_with_super_admin_role(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.users.store'), [
            'name' => 'Brand New Super Admin',
            'email' => 'super_created_1@inscript.test',
            'role' => 'super_admin',
            'password' => 'SecurePass1234!',
            'password_confirmation' => 'SecurePass1234!',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'super_created_1@inscript.test',
            'role' => 'super_admin',
        ]);
    }

    /**
     * Test creating an invitation with super_admin role.
     */
    public function test_can_invite_super_admin(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.invitations.store'), [
            'name' => 'Invited Super Admin',
            'email' => 'super_feature_test@inscript.test',
            'role' => 'super_admin',
            'expires_in_days' => 7,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('user_invitations', [
            'email' => 'super_feature_test@inscript.test',
            'role' => 'super_admin',
            'status' => 'pending',
        ]);
    }

    /**
     * Test super_admin.dashboard renders successfully for Super Admin and is forbidden to Standard Admin.
     */
    public function test_super_admin_dashboard_renders_for_super_admin(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.dashboard'))
            ->assertOk()
            ->assertViewIs('super_admin.dashboard')
            ->assertSee('Super Admin Oversight');

        $this->actingAs($this->standardAdmin)
            ->get(route('super_admin.dashboard'))
            ->assertForbidden();
    }

    /**
     * Test login authentication with username or email for both Super Admin and System Admin.
     */
    public function test_login_with_username_and_password(): void
    {
        // 1. Super Admin login using username 'superadmin'
        $response = $this->post(route('login'), [
            'email' => 'superadmin',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('super_admin.dashboard'));
        $this->assertAuthenticatedAs(User::where('email', 'superadmin@attendance.com')->first());

        // 2. System Admin login using username 'admin'
        auth()->logout();
        $response = $this->post(route('login'), [
            'email' => 'admin',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs(User::where('email', 'admin@attendance.com')->first());
    }
}
