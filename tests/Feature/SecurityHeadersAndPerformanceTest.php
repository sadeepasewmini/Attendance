<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Project;
use App\Models\SystemNotification;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHeadersAndPerformanceTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $admin;

    protected User $employeeUser;

    protected User $otherEmployeeUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'sec_superadmin@attendance.com'],
            [
                'name' => 'Security Super Admin',
                'password' => bcrypt('password12345'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        $this->admin = User::firstOrCreate(
            ['email' => 'sec_admin@attendance.com'],
            [
                'name' => 'Security System Admin',
                'password' => bcrypt('password12345'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        $this->employeeUser = User::firstOrCreate(
            ['email' => 'sec_employee1@attendance.com'],
            [
                'name' => 'Security Employee One',
                'password' => bcrypt('password12345'),
                'role' => 'employee',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        $this->otherEmployeeUser = User::firstOrCreate(
            ['email' => 'sec_employee2@attendance.com'],
            [
                'name' => 'Security Employee Two',
                'password' => bcrypt('password12345'),
                'role' => 'employee',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        Employee::firstOrCreate(
            ['user_id' => $this->employeeUser->id],
            [
                'employee_id' => 'EMP-SEC-01',
                'full_name' => 'Security Employee One',
                'email' => $this->employeeUser->email,
                'job_position' => 'Developer',
                'status' => 'active',
                'joining_date' => '2026-01-01',
            ]
        );
    }

    public function test_http_security_headers_are_applied_to_guest_and_authenticated_pages(): void
    {
        $guestRes = $this->get(route('login'));
        $guestRes->assertOk();
        $guestRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $guestRes->assertHeader('X-Frame-Options', 'DENY');
        $guestRes->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $guestRes->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
        $guestRes->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $guestRes->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
        $this->assertNotEmpty($guestRes->headers->get('Permissions-Policy'));
        $loginCsp = (string) $guestRes->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $loginCsp);
        $this->assertStringContainsString("'nonce-", $loginCsp);
        $this->assertStringContainsString("frame-ancestors 'none'", $loginCsp);
        $this->assertStringNotContainsString("'unsafe-inline'", $loginCsp);
        $this->assertStringNotContainsString("'unsafe-eval'", $loginCsp);
        $this->assertFalse($guestRes->headers->has('X-Powered-By'));
        $this->assertFalse($guestRes->headers->has('Strict-Transport-Security'));

        // Reverse-proxy TLS termination (X-Forwarded-Proto: https) also emits HSTS
        $proxyHttpsRes = $this->get(route('login'), ['X-Forwarded-Proto' => 'https']);
        $proxyHttpsRes->assertOk();
        $this->assertSame('max-age=31536000', (string) $proxyHttpsRes->headers->get('Strict-Transport-Security'));

        // HTTPS requests (or X-Forwarded-Proto: https) receive HSTS (max-age=31536000) and authenticated pages receive no-store cache control
        $authHttpsRes = $this->actingAs($this->admin)->get('https://localhost/admin/dashboard');
        $authHttpsRes->assertOk();
        $this->assertSame('max-age=31536000', (string) $authHttpsRes->headers->get('Strict-Transport-Security'));
        $this->assertStringContainsString("default-src 'self'", (string) $authHttpsRes->headers->get('Content-Security-Policy'));
        $reportOnlyCsp = (string) $authHttpsRes->headers->get('Content-Security-Policy-Report-Only');
        $this->assertStringContainsString("default-src 'self'", $reportOnlyCsp);
        $this->assertStringContainsString('report-uri /csp-report', $reportOnlyCsp);
        $this->assertStringContainsString('no-store', (string) $authHttpsRes->headers->get('Cache-Control'));
        $this->assertFalse($authHttpsRes->headers->has('X-Powered-By'));
    }

    public function test_notification_mark_as_read_prevents_idor_across_users(): void
    {
        $privateNotif = SystemNotification::create([
            'user_id' => $this->superAdmin->id,
            'type' => 'finance_alert',
            'title' => 'Confidential Finance Notification',
            'message' => 'Sensitive payroll notice.',
            'is_read' => false,
        ]);

        // Employee cannot mark another user's notification as read
        $this->actingAs($this->employeeUser)
            ->post(route('notifications.read', $privateNotif))
            ->assertForbidden();

        $this->assertFalse((bool) $privateNotif->fresh()->is_read);

        // Owner can mark their own notification as read
        $this->actingAs($this->superAdmin)
            ->post(route('notifications.read', $privateNotif))
            ->assertRedirect();

        $this->assertTrue((bool) $privateNotif->fresh()->is_read);
    }

    public function test_role_based_access_control_and_login_rate_limiting(): void
    {
        // Employee blocked from Admin & Finance endpoints
        $this->actingAs($this->employeeUser)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->employeeUser)->get(route('admin.finance.dashboard'))->assertForbidden();

        // Standard admin blocked from Super Admin & Finance endpoints
        $this->actingAs($this->admin)->get(route('super_admin.dashboard'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.finance.dashboard'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.finance.payroll.index'))->assertForbidden();

        // Login rate limiting after 5 failed attempts on same account/IP
        auth()->logout();
        $throttleKey = 'login:rate_test@attendance.com|127.0.0.1';
        RateLimiter::clear($throttleKey);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'rate_test@attendance.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $res = $this->post('/login', [
            'email' => 'rate_test@attendance.com',
            'password' => 'wrong-password',
        ]);
        $res->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        RateLimiter::clear($throttleKey);
    }

    public function test_conditional_chart_loading_and_optimized_dashboard_query_counts(): void
    {
        // Non-chart page omits Chart.js bundle while deferring Lucide icons
        $settingsRes = $this->actingAs($this->admin)->get(route('admin.settings.index'));
        $settingsRes->assertOk();
        $settingsRes->assertDontSee('chart.umd.min.js', false);
        $settingsRes->assertSee('defer src="', false);

        // Chart dashboard includes Chart.js bundle and executes consolidated queries
        DB::flushQueryLog();
        DB::enableQueryLog();
        $adminDashRes = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $adminQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $adminDashRes->assertOk();
        $adminDashRes->assertSee('chart.umd.min.js', false);
        $this->assertLessThanOrEqual(50, $adminQueries, "Admin dashboard executed too many queries: {$adminQueries}");

        // Super Admin summary dashboard executes <= 22 queries (down from ~42)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $superDashRes = $this->actingAs($this->superAdmin)->get(route('super_admin.dashboard'));
        $superQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $superDashRes->assertOk();
        $this->assertLessThanOrEqual(22, $superQueries, "Super Admin dashboard executed too many queries: {$superQueries}");
    }

    public function test_avatar_upload_sanitizes_extension_without_trusting_client_filename(): void
    {
        $fakeImage = UploadedFile::fake()->image('malicious.php.png', 100, 100);

        $res = $this->actingAs($this->employeeUser)
            ->patch(route('profile.update'), [
                'name' => 'Security Employee One',
                'phone' => '0771234567',
                'avatar' => $fakeImage,
            ]);

        $res->assertRedirect();
        $savedAvatar = $this->employeeUser->fresh()->avatar;
        $this->assertNotNull($savedAvatar);
        $this->assertStringEndsWith('.png', $savedAvatar);
        $this->assertStringNotContainsString('.php', $savedAvatar);

        // Clean up uploaded test file from public/uploads
        if (file_exists(public_path('uploads/'.$savedAvatar))) {
            @unlink(public_path('uploads/'.$savedAvatar));
        }
    }

    public function test_csp_report_endpoint_accepts_report_and_rejects_oversized_payload(): void
    {
        $this->postJson('/csp-report', [
            'csp-report' => [
                'blocked-uri' => 'inline',
                'violated-directive' => 'script-src',
            ],
        ])->assertNoContent();

        $oversized = str_repeat('a', 5000);
        $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], $oversized)
            ->assertStatus(413);
    }

    public function test_task_attachments_are_stored_on_private_disk_and_protected_by_authorization(): void
    {
        Storage::fake('local');

        $employee = Employee::where('user_id', $this->employeeUser->id)->firstOrFail();

        $project = Project::create([
            'name' => 'Security Audit Project',
            'code' => 'PRJ-SEC-'.uniqid(),
            'status' => 'active',
            'priority' => 'medium',
            'created_by' => $this->admin->id,
        ]);

        $task = Task::create([
            'task_code' => 'TSK-SEC-'.uniqid(),
            'project_id' => $project->id,
            'title' => 'Private Attachment Task',
            'assigned_to' => $employee->id,
            'created_by' => $this->admin->id,
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        $file = UploadedFile::fake()->create('secret-payroll.pdf', 32, 'application/pdf');

        $this->actingAs($this->admin)
            ->post(route('tasktracker.tasks.uploadAttachment', $task), [
                'file' => $file,
            ])
            ->assertRedirect();

        $attachment = TaskAttachment::where('task_id', $task->id)->firstOrFail();
        $this->assertStringStartsWith('task_attachments/', $attachment->file_path);
        $this->assertStringNotContainsString('secret-payroll', $attachment->file_path);
        Storage::disk('local')->assertExists($attachment->file_path);

        // Unrelated employee cannot download the private task attachment
        $this->actingAs($this->otherEmployeeUser)
            ->get(route('tasktracker.tasks.downloadAttachment', $attachment))
            ->assertForbidden();

        // Assigned employee can download it with no-store & nosniff headers
        $downloadRes = $this->actingAs($this->employeeUser)
            ->get(route('tasktracker.tasks.downloadAttachment', $attachment));
        $downloadRes->assertOk();
        $downloadRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $downloadRes->headers->get('Cache-Control'));
    }

    public function test_auth_hardening_enforces_password_policy_and_prevents_inactive_user_enumeration(): void
    {
        $inactiveUser = User::firstOrCreate(
            ['email' => 'sec_inactive@attendance.com'],
            [
                'name' => 'Inactive User',
                'password' => bcrypt('StrongPass1234'),
                'role' => 'employee',
                'is_super_admin' => false,
                'status' => 'inactive',
            ]
        );

        RateLimiter::clear('login:sec_inactive@attendance.com|127.0.0.1');
        RateLimiter::clear('login:nonexistent_sec@attendance.com|127.0.0.1');
        RateLimiter::clear('login-ip:127.0.0.1');

        $inactiveRes = $this->post('/login', [
            'email' => $inactiveUser->email,
            'password' => 'StrongPass1234',
        ]);
        $inactiveRes->assertSessionHasErrors('email');
        $inactiveMsg = session('errors')->first('email');

        $unknownRes = $this->post('/login', [
            'email' => 'nonexistent_sec@attendance.com',
            'password' => 'StrongPass1234',
        ]);
        $unknownRes->assertSessionHasErrors('email');
        $unknownMsg = session('errors')->first('email');

        $this->assertSame($unknownMsg, $inactiveMsg);

        // Password policy rejects short / weak passwords on profile update
        $this->actingAs($this->employeeUser)
            ->put(route('profile.password.update'), [
                'current_password' => 'password12345',
                'password' => 'short1A',
                'password_confirmation' => 'short1A',
            ])
            ->assertSessionHasErrors('password');
    }
}
