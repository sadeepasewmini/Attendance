<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskComment;
use App\Models\User;
use App\Services\ProjectProgressService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class TaskTrackerSeeder extends Seeder
{
    public function run(): void
    {
        $adminUser = User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin', 'name' => 'System Admin']);

        $employees = Employee::orderBy('id')->get();
        if ($employees->isEmpty()) {
            return;
        }

        $ravindu = $employees->firstWhere('full_name', 'Ravindu') ?? $employees->first();
        $tharun = $employees->firstWhere('full_name', 'Tharun') ?? $employees->skip(1)->first() ?? $ravindu;
        $jerry = $employees->firstWhere('full_name', 'Jerry') ?? $employees->skip(2)->first() ?? $ravindu;
        $saduka = $employees->firstWhere('full_name', 'Saduka') ?? $employees->skip(3)->first() ?? $ravindu;
        $sadeepa = $employees->firstWhere('full_name', 'Sadeepa') ?? $employees->skip(4)->first() ?? $ravindu;

        $progressService = app(ProjectProgressService::class);

        // 1. Project 1: Enterprise Core Attendance Redesign
        $prj1 = Project::updateOrCreate(
            ['code' => 'PRJ-001'],
            [
                'name' => 'Enterprise Core Attendance Redesign',
                'description' => 'Architectural overhaul of real-time attendance ledger, automated shift classification, and multi-tenant security.',
                'leader_id' => $ravindu->id,
                'created_by' => $adminUser->id,
                'priority' => 'urgent',
                'status' => 'in_progress',
                'start_date' => Carbon::now()->subDays(15),
                'deadline' => Carbon::now()->addDays(20),
            ]
        );

        $this->syncProjectMembers($prj1, [$ravindu->id, $tharun->id, $jerry->id]);

        $t1_1 = Task::updateOrCreate(
            ['task_code' => 'PRJ-001-T01'],
            [
                'project_id' => $prj1->id,
                'title' => 'Design Normalized Attendance Schema & Migrations',
                'description' => 'Migrate legacy time logs into atomic attendance ledger records with composite indexing.',
                'assigned_to' => $ravindu->id,
                'created_by' => $adminUser->id,
                'priority' => 'high',
                'status' => 'completed',
                'start_date' => Carbon::now()->subDays(14),
                'due_date' => Carbon::now()->subDays(10),
                'estimated_hours' => 8.0,
                'actual_hours' => 7.5,
                'progress_percent' => 100,
                'completed_at' => Carbon::now()->subDays(10),
            ]
        );

        $t1_2 = Task::updateOrCreate(
            ['task_code' => 'PRJ-001-T02'],
            [
                'project_id' => $prj1->id,
                'title' => 'Develop Real-time Shift Rotation Engine',
                'description' => 'Calculate overnight crosses-midnight intervals and overtime brackets automatically.',
                'assigned_to' => $tharun->id,
                'created_by' => $ravindu->user_id,
                'priority' => 'urgent',
                'status' => 'in_progress',
                'start_date' => Carbon::now()->subDays(8),
                'due_date' => Carbon::now()->addDays(2),
                'estimated_hours' => 16.0,
                'actual_hours' => 10.0,
                'progress_percent' => 65,
            ]
        );
        $t1_2->dependencies()->sync([$t1_1->id]);

        $t1_3 = Task::updateOrCreate(
            ['task_code' => 'PRJ-001-T03'],
            [
                'project_id' => $prj1->id,
                'title' => 'Implement Webhook Integration with Biometric Devices',
                'description' => 'Integrate TCP punch streams with the cloud ledger service.',
                'assigned_to' => $jerry->id,
                'created_by' => $ravindu->user_id,
                'priority' => 'high',
                'status' => 'blocked',
                'start_date' => Carbon::now()->subDays(4),
                'due_date' => Carbon::now()->addDays(5),
                'estimated_hours' => 12.0,
                'actual_hours' => 3.0,
                'progress_percent' => 25,
                'blocker_reason' => 'Awaiting API security certificates and firewall clearance from the infrastructure team.',
            ]
        );

        $t1_4 = Task::updateOrCreate(
            ['task_code' => 'PRJ-001-T04'],
            [
                'project_id' => $prj1->id,
                'title' => 'Audit UI Responsiveness on Mobile Viewports',
                'description' => 'Verify sidebar collapse, topbar clocks, and status pill readability.',
                'assigned_to' => $ravindu->id,
                'created_by' => $adminUser->id,
                'priority' => 'medium',
                'status' => 'to_do',
                'start_date' => Carbon::now(),
                'due_date' => Carbon::now()->addDays(10),
                'estimated_hours' => 6.0,
                'progress_percent' => 0,
            ]
        );

        // 2. Project 2: Mobile Geofencing & Biometric Clock
        $prj2 = Project::updateOrCreate(
            ['code' => 'PRJ-002'],
            [
                'name' => 'Mobile Geofencing & Biometric Clock',
                'description' => 'Employee mobile web punch-in with high-precision GPS geofencing radius validation.',
                'leader_id' => $tharun->id,
                'created_by' => $adminUser->id,
                'priority' => 'high',
                'status' => 'in_progress',
                'start_date' => Carbon::now()->subDays(10),
                'deadline' => Carbon::now()->addDays(25),
            ]
        );

        $this->syncProjectMembers($prj2, [$tharun->id, $saduka->id, $sadeepa->id]);

        $t2_1 = Task::updateOrCreate(
            ['task_code' => 'PRJ-002-T01'],
            [
                'project_id' => $prj2->id,
                'title' => 'GPS Coordinate Validation & Haversine Distance Helper',
                'description' => 'Calculate distance between employee device and company branch geofence.',
                'assigned_to' => $saduka->id,
                'created_by' => $tharun->user_id,
                'priority' => 'high',
                'status' => 'completed',
                'start_date' => Carbon::now()->subDays(9),
                'due_date' => Carbon::now()->subDays(2),
                'estimated_hours' => 10.0,
                'actual_hours' => 9.0,
                'progress_percent' => 100,
                'completed_at' => Carbon::now()->subDays(2),
            ]
        );

        $t2_2 = Task::updateOrCreate(
            ['task_code' => 'PRJ-002-T02'],
            [
                'project_id' => $prj2->id,
                'title' => 'Leaflet Map Geofence Boundary Visualizer',
                'description' => 'Render company branch location circle on the mobile clocking interface.',
                'assigned_to' => $sadeepa->id,
                'created_by' => $tharun->user_id,
                'priority' => 'medium',
                'status' => 'in_progress',
                'start_date' => Carbon::now()->subDays(2),
                'due_date' => Carbon::now()->addDays(4),
                'estimated_hours' => 8.0,
                'actual_hours' => 4.0,
                'progress_percent' => 50,
            ]
        );

        $t2_3 = Task::updateOrCreate(
            ['task_code' => 'PRJ-002-T03'],
            [
                'project_id' => $prj2->id,
                'title' => 'Offline Queue & IndexedDB Punch Sync',
                'description' => 'Store clock records locally when cellular connection drops and auto-resync.',
                'assigned_to' => $tharun->id,
                'created_by' => $adminUser->id,
                'priority' => 'urgent',
                'status' => 'in_review',
                'start_date' => Carbon::now()->subDays(5),
                'due_date' => Carbon::now()->today(),
                'estimated_hours' => 14.0,
                'actual_hours' => 13.5,
                'progress_percent' => 95,
            ]
        );

        // 3. Project 3: Analytics Plugin & Cloud Payroll Sync
        $prj3 = Project::updateOrCreate(
            ['code' => 'PRJ-003'],
            [
                'name' => 'Analytics Plugin & Cloud Payroll Sync',
                'description' => 'Deep reporting engine with monthly overtime aggregates and payroll export formats.',
                'leader_id' => $jerry->id,
                'created_by' => $adminUser->id,
                'priority' => 'medium',
                'status' => 'in_progress',
                'start_date' => Carbon::now()->subDays(5),
                'deadline' => Carbon::now()->addDays(35),
            ]
        );

        $this->syncProjectMembers($prj3, [$jerry->id, $ravindu->id, $sadeepa->id]);

        $t3_1 = Task::updateOrCreate(
            ['task_code' => 'PRJ-003-T01'],
            [
                'project_id' => $prj3->id,
                'title' => 'Design Monthly Payroll Export CSV Matrix',
                'description' => 'Format regular, overtime, and extra work hours according to labor standards.',
                'assigned_to' => $sadeepa->id,
                'created_by' => $jerry->user_id,
                'priority' => 'high',
                'status' => 'in_progress',
                'start_date' => Carbon::now()->subDays(3),
                'due_date' => Carbon::now()->addDays(7),
                'estimated_hours' => 10.0,
                'actual_hours' => 4.0,
                'progress_percent' => 40,
            ]
        );

        $t3_2 = Task::updateOrCreate(
            ['task_code' => 'PRJ-003-T02'],
            [
                'project_id' => $prj3->id,
                'title' => 'Cross-Department Workload Analytics Report',
                'description' => 'Aggregated capacity breakdown chart with overload warning indicators.',
                'assigned_to' => $ravindu->id,
                'created_by' => $jerry->user_id,
                'priority' => 'medium',
                'status' => 'to_do',
                'start_date' => Carbon::now(),
                'due_date' => Carbon::now()->addDays(14),
                'estimated_hours' => 8.0,
                'progress_percent' => 0,
            ]
        );

        // 4. Project 4: Security Hardening & OAuth SSO
        $prj4 = Project::updateOrCreate(
            ['code' => 'PRJ-004'],
            [
                'name' => 'Security Hardening & OAuth SSO',
                'description' => 'Enterprise single sign-on, session encryption, and role policy auditing.',
                'leader_id' => $saduka->id,
                'created_by' => $adminUser->id,
                'priority' => 'high',
                'status' => 'in_progress',
                'start_date' => Carbon::now()->subDays(12),
                'deadline' => Carbon::now()->subDays(1), // Overdue project!
            ]
        );

        $this->syncProjectMembers($prj4, [$saduka->id, $ravindu->id, $tharun->id]);

        $t4_1 = Task::updateOrCreate(
            ['task_code' => 'PRJ-004-T01'],
            [
                'project_id' => $prj4->id,
                'title' => 'Enforce Role-based Gate Authorization on All Endpoints',
                'description' => 'Verify server-side authorization checks on all mutating controller routes.',
                'assigned_to' => $saduka->id,
                'created_by' => $adminUser->id,
                'priority' => 'urgent',
                'status' => 'completed',
                'start_date' => Carbon::now()->subDays(10),
                'due_date' => Carbon::now()->subDays(6),
                'estimated_hours' => 12.0,
                'actual_hours' => 11.0,
                'progress_percent' => 100,
                'completed_at' => Carbon::now()->subDays(6),
            ]
        );

        $t4_2 = Task::updateOrCreate(
            ['task_code' => 'PRJ-004-T02'],
            [
                'project_id' => $prj4->id,
                'title' => 'Penetration Testing & Input Sanitization',
                'description' => 'Audit form request rules for file upload mimes and sql injection prevention.',
                'assigned_to' => $tharun->id,
                'created_by' => $saduka->user_id,
                'priority' => 'high',
                'status' => 'in_progress',
                'start_date' => Carbon::now()->subDays(5),
                'due_date' => Carbon::now()->subDays(2), // Overdue task!
                'estimated_hours' => 8.0,
                'actual_hours' => 6.0,
                'progress_percent' => 70,
            ]
        );

        // Add some realistic comments & activity logs
        TaskComment::firstOrCreate([
            'task_id' => $t1_3->id,
            'user_id' => $jerry->user_id,
        ], [
            'comment' => 'Firewall request ticket #4492 submitted to DevOps. Waiting for approval before socket testing.',
        ]);

        TaskActivityLog::firstOrCreate([
            'task_id' => $t1_3->id,
            'action' => 'blocker_reported',
        ], [
            'user_id' => $jerry->user_id,
            'description' => 'Blocker reported: Awaiting API security certificates and firewall clearance.',
        ]);

        // Recalculate progress for all projects
        $progressService->recalculate($prj1);
        $progressService->recalculate($prj2);
        $progressService->recalculate($prj3);
        $progressService->recalculate($prj4);
    }

    protected function syncProjectMembers(Project $project, array $employeeIds): void
    {
        foreach ($employeeIds as $empId) {
            ProjectMember::firstOrCreate([
                'project_id' => $project->id,
                'employee_id' => $empId,
            ], [
                'role' => ($empId == $project->leader_id) ? 'leader' : 'member',
                'joined_at' => now(),
            ]);
        }
    }
}
