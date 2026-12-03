<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Project;
use App\Models\SystemNotification;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use App\Services\ProjectProgressService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TaskTrackerTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected User $leaderUser;

    protected Employee $leaderEmployee;

    protected User $employeeUser;

    protected Employee $regularEmployee;

    protected User $otherEmployeeUser;

    protected Employee $otherEmployee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::where('role', 'admin')->first();

        // Ensure at least 3 employees exist for testing
        while (Employee::count() < 3) {
            $idx = Employee::count() + 1;
            $u = User::factory()->create(['role' => 'employee']);
            Employee::create([
                'user_id' => $u->id,
                'employee_id' => 'EMP-TT-'.$idx,
                'full_name' => 'TaskTracker Employee '.$idx,
                'email' => $u->email,
                'job_position' => 'Developer',
                'joining_date' => '2026-01-01',
                'status' => 'active',
            ]);
        }

        // Get employees from database
        $employees = Employee::with('user')->get();
        $this->leaderEmployee = $employees[0];
        $this->leaderUser = $employees[0]->user ?? User::factory()->create(['role' => 'employee']);

        $this->regularEmployee = $employees[1];
        $this->employeeUser = $employees[1]->user ?? User::factory()->create(['role' => 'employee']);

        $this->otherEmployee = $employees[2];
        $this->otherEmployeeUser = $employees[2]->user ?? User::factory()->create(['role' => 'employee']);

        $project = Project::firstOrCreate(
            ['code' => 'TST-PRJ'],
            [
                'name' => 'Default Test Project',
                'leader_id' => $this->leaderEmployee->id,
                'created_by' => $this->adminUser->id,
                'status' => 'active',
            ]
        );
        $project->members()->syncWithoutDetaching([$this->leaderEmployee->id, $this->regularEmployee->id, $this->otherEmployee->id]);

        Task::firstOrCreate(
            ['task_code' => 'TST-001'],
            [
                'project_id' => $project->id,
                'title' => 'Task for Regular Employee',
                'assigned_to' => $this->regularEmployee->id,
                'created_by' => $this->adminUser->id,
                'status' => 'to_do',
                'priority' => 'medium',
                'weight' => 1,
            ]
        );

        Task::firstOrCreate(
            ['task_code' => 'TST-002'],
            [
                'project_id' => $project->id,
                'title' => 'Task for Other Employee',
                'assigned_to' => $this->otherEmployee->id,
                'created_by' => $this->adminUser->id,
                'status' => 'in_progress',
                'priority' => 'high',
                'weight' => 2,
            ]
        );
    }

    protected function tearDown(): void
    {
        SystemNotification::where('type', 'like', 'task_%')->delete();
        Task::where('task_code', 'like', 'WP%')
            ->orWhere('task_code', 'like', 'MPT-%')
            ->orWhere('task_code', 'like', 'TST-%')
            ->orWhere('task_code', 'like', 'LP-%')
            ->orWhereDoesntHave('project')
            ->delete();

        Project::where('code', 'like', 'ATP-%')
            ->orWhere('code', 'like', 'UNAUTH-%')
            ->orWhere('code', 'like', 'LP-%')
            ->orWhere('code', 'like', 'AMP-%')
            ->orWhere('code', 'like', 'BMP-%')
            ->orWhere('code', 'like', 'WPP-%')
            ->delete();

        parent::tearDown();
    }

    /**
     * Test admin can access Task Tracker Dashboard.
     */
    public function test_admin_can_access_task_tracker_dashboard(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('tasktracker.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Task Tracker');
        $response->assertSee('Active Projects');
        $response->assertSee('Total Tasks');
    }

    /**
     * Test regular employee can access Task Tracker Dashboard with restricted scope.
     */
    public function test_employee_can_access_task_tracker_dashboard(): void
    {
        $response = $this->actingAs($this->employeeUser)->get(route('tasktracker.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Task Tracker');
        $response->assertSee('My Active Projects');
        $response->assertSee('My Assigned Tasks');
    }

    /**
     * Test admin can create a new project.
     */
    public function test_admin_can_create_project(): void
    {
        $projectData = [
            'name' => 'Automated Test Project '.uniqid(),
            'code' => 'ATP-'.rand(100, 999),
            'description' => 'Test project description',
            'leader_id' => $this->leaderEmployee->id,
            'start_date' => Carbon::today()->toDateString(),
            'deadline' => Carbon::today()->addMonths(2)->toDateString(),
            'priority' => 'high',
            'status' => 'in_progress',
            'estimated_hours' => 120,
            'members' => [$this->regularEmployee->id, $this->otherEmployee->id],
        ];

        $response = $this->actingAs($this->adminUser)->post(route('tasktracker.projects.store'), $projectData);

        $response->assertRedirect();
        $this->assertDatabaseHas('projects', [
            'code' => $projectData['code'],
            'leader_id' => $this->leaderEmployee->id,
        ]);

        $project = Project::where('code', $projectData['code'])->first();
        $this->assertTrue($project->members->contains($this->regularEmployee->id));
        $this->assertTrue($project->members->contains($this->otherEmployee->id));
    }

    /**
     * Test create page pre-fills the next sequential PRJ code and store auto-generates it when omitted.
     */
    public function test_project_create_prefills_and_store_autogenerates_project_code(): void
    {
        $expectedCode = Project::generateNextCode();

        $createResponse = $this->actingAs($this->adminUser)->get(route('tasktracker.projects.create'));
        $createResponse->assertOk();
        $createResponse->assertSee('value="'.$expectedCode.'"', false);

        $storeResponse = $this->actingAs($this->adminUser)->post(route('tasktracker.projects.store'), [
            'name' => 'Auto Code Project',
            'priority' => 'medium',
            'status' => 'planning',
        ]);

        $storeResponse->assertRedirect();
        $this->assertDatabaseHas('projects', [
            'name' => 'Auto Code Project',
            'code' => $expectedCode,
        ]);
    }

    /**
     * Test employee cannot create a project (Server-side 403 authorization).
     */
    public function test_regular_employee_cannot_create_project(): void
    {
        $projectData = [
            'name' => 'Unauthorized Project',
            'code' => 'UNAUTH-'.rand(100, 999),
            'description' => 'Should fail',
            'leader_id' => $this->regularEmployee->id,
            'start_date' => Carbon::today()->toDateString(),
            'deadline' => Carbon::today()->addMonth()->toDateString(),
            'priority' => 'medium',
            'status' => 'planning',
        ];

        $response = $this->actingAs($this->employeeUser)->post(route('tasktracker.projects.store'), $projectData);
        $response->assertStatus(403);
    }

    /**
     * Test Project Leader can create a task inside their led project.
     */
    public function test_project_leader_can_create_task_in_led_project(): void
    {
        // Find or create a project led by leaderEmployee
        $project = Project::where('leader_id', $this->leaderEmployee->id)->first();
        if (! $project) {
            $project = Project::create([
                'name' => 'Leader Project '.uniqid(),
                'code' => 'LP-'.rand(100, 999),
                'leader_id' => $this->leaderEmployee->id,
                'start_date' => Carbon::today()->toDateString(),
                'deadline' => Carbon::today()->addMonth()->toDateString(),
                'priority' => 'high',
                'status' => 'in_progress',
                'created_by' => $this->adminUser->id,
            ]);
            $project->members()->attach([$this->regularEmployee->id]);
        }

        $taskData = [
            'project_id' => $project->id,
            'title' => 'Feature Implementation Task',
            'description' => 'Write feature code and automated tests',
            'assigned_to' => $this->regularEmployee->id,
            'priority' => 'urgent',
            'status' => 'to_do',
            'start_date' => Carbon::today()->toDateString(),
            'due_date' => Carbon::today()->addDays(5)->toDateString(),
            'estimated_hours' => 16,
        ];

        $response = $this->actingAs($this->leaderUser)->post(route('tasktracker.tasks.store'), $taskData);
        $response->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'project_id' => $project->id,
            'title' => 'Feature Implementation Task',
            'assigned_to' => $this->regularEmployee->id,
        ]);
    }

    /**
     * Test employee can update their own task status and progress.
     */
    public function test_employee_can_update_own_task_status(): void
    {
        $task = Task::where('assigned_to', $this->regularEmployee->id)->first();
        $this->assertNotNull($task, 'Seeded task for regular employee should exist');
        $task->update(['status' => 'todo', 'progress_percent' => 0]);

        $response = $this->actingAs($this->employeeUser)->patch(
            route('tasktracker.tasks.updateStatus', $task),
            [
                'status' => 'in_progress',
                'progress_percent' => 50,
                'note' => 'Halfway done with this task',
            ]
        );

        $response->assertRedirect();
        $task->refresh();
        $this->assertEquals('in_progress', $task->status);
        $this->assertEquals(50, $task->progress_percent);

        // Verify activity log was written
        $this->assertDatabaseHas('task_activity_logs', [
            'task_id' => $task->id,
            'action' => 'status_changed',
        ]);
    }

    /**
     * Test employee cannot update someone else's task.
     */
    public function test_employee_cannot_update_other_employees_task(): void
    {
        $otherTask = Task::where('assigned_to', $this->otherEmployee->id)->first();
        $this->assertNotNull($otherTask, 'Seeded task for other employee should exist');

        $response = $this->actingAs($this->employeeUser)->patch(
            route('tasktracker.tasks.updateStatus', $otherTask),
            [
                'status' => 'completed',
                'progress_percent' => 100,
            ]
        );

        $response->assertStatus(403);
    }

    /**
     * Test employee can report a blocker with a note.
     */
    public function test_employee_can_report_task_blocker(): void
    {
        $task = Task::where('assigned_to', $this->regularEmployee->id)->first();

        $response = $this->actingAs($this->employeeUser)->patch(
            route('tasktracker.tasks.updateStatus', $task),
            [
                'status' => 'blocked',
                'blocker_reason' => 'Waiting on API credentials from 3rd party',
            ]
        );

        $response->assertRedirect();
        $task->refresh();
        $this->assertEquals('blocked', $task->status);
        $this->assertEquals('Waiting on API credentials from 3rd party', $task->blocker_reason);

        // Check that a notification was sent to project leader / admin
        $this->assertDatabaseHas('system_notifications', [
            'type' => 'task_blocked',
        ]);
    }

    /**
     * Test Multiple Projects per Employee:
     * An employee assigned to multiple projects can see all of them in My Projects and My Tasks.
     */
    public function test_employee_multi_project_visibility(): void
    {
        $projectA = Project::create([
            'name' => 'Alpha Multi Project '.uniqid(),
            'code' => 'AMP-'.rand(100, 999).'-'.uniqid(),
            'leader_id' => $this->leaderEmployee->id,
            'start_date' => Carbon::today()->toDateString(),
            'deadline' => Carbon::today()->addMonths(2)->toDateString(),
            'priority' => 'high',
            'status' => 'in_progress',
            'created_by' => $this->adminUser->id,
        ]);
        $projectA->members()->attach($this->regularEmployee->id);

        $projectB = Project::create([
            'name' => 'Beta Multi Project '.uniqid(),
            'code' => 'BMP-'.rand(100, 999).'-'.uniqid(),
            'leader_id' => $this->leaderEmployee->id,
            'start_date' => Carbon::today()->toDateString(),
            'deadline' => Carbon::today()->addMonths(2)->toDateString(),
            'priority' => 'medium',
            'status' => 'in_progress',
            'created_by' => $this->adminUser->id,
        ]);
        $projectB->members()->attach($this->regularEmployee->id);

        Task::create([
            'project_id' => $projectA->id,
            'task_code' => 'MPT-A-'.uniqid(),
            'title' => 'Alpha Multi Task',
            'assigned_to' => $this->regularEmployee->id,
            'created_by' => $this->adminUser->id,
            'priority' => 'medium',
            'status' => 'in_progress',
            'start_date' => Carbon::today()->toDateString(),
            'due_date' => Carbon::today()->addDays(3)->toDateString(),
            'estimated_hours' => 8,
            'progress_percent' => 30,
        ]);

        Task::create([
            'project_id' => $projectB->id,
            'task_code' => 'MPT-B-'.uniqid(),
            'title' => 'Beta Multi Task',
            'assigned_to' => $this->regularEmployee->id,
            'created_by' => $this->adminUser->id,
            'priority' => 'high',
            'status' => 'to_do',
            'start_date' => Carbon::today()->toDateString(),
            'due_date' => Carbon::today()->addDays(5)->toDateString(),
            'estimated_hours' => 12,
            'progress_percent' => 0,
        ]);

        // Test My Projects page
        $projResponse = $this->actingAs($this->employeeUser)->get(route('tasktracker.my-projects'));
        $projResponse->assertStatus(200);
        $projResponse->assertSee($projectA->name);
        $projResponse->assertSee($projectB->name);

        // Test My Tasks page
        $tasksResponse = $this->actingAs($this->employeeUser)->get(route('tasktracker.my-tasks'));
        $tasksResponse->assertStatus(200);
        $tasksResponse->assertSee('Alpha Multi Task');
        $tasksResponse->assertSee('Beta Multi Task');
    }

    /**
     * Test My Tasks views: list, kanban, calendar, table.
     */
    public function test_my_tasks_all_view_modes(): void
    {
        foreach (['kanban', 'list', 'calendar', 'table'] as $view) {
            $response = $this->actingAs($this->employeeUser)->get(route('tasktracker.my-tasks', ['view' => $view]));
            $response->assertStatus(200);
        }
    }

    /**
     * Test weighted progress calculation in ProjectProgressService.
     */
    public function test_project_progress_service_weighted_calculation(): void
    {
        $service = app(ProjectProgressService::class);

        $project = Project::create([
            'name' => 'Weighted Progress Test Project '.uniqid(),
            'code' => 'WPP-'.rand(100, 999).'-'.uniqid(),
            'leader_id' => $this->leaderEmployee->id,
            'start_date' => Carbon::today()->toDateString(),
            'deadline' => Carbon::today()->addMonth()->toDateString(),
            'priority' => 'high',
            'status' => 'in_progress',
            'created_by' => $this->adminUser->id,
        ]);

        // Task 1: 10 hours, 100% complete
        Task::create([
            'project_id' => $project->id,
            'task_code' => 'WP1-'.uniqid(),
            'title' => 'Task 1',
            'created_by' => $this->adminUser->id,
            'status' => 'completed',
            'priority' => 'medium',
            'estimated_hours' => 10,
            'progress_percent' => 100,
        ]);

        // Task 2: 30 hours, 0% complete
        Task::create([
            'project_id' => $project->id,
            'task_code' => 'WP2-'.uniqid(),
            'title' => 'Task 2',
            'created_by' => $this->adminUser->id,
            'status' => 'to_do',
            'priority' => 'high',
            'estimated_hours' => 30,
            'progress_percent' => 0,
        ]);

        // Total hours = 40.
        // Weighted progress = (10*100 + 30*0) / 40 = 1000 / 40 = 25%.
        $updated = $service->recalculate($project);
        $this->assertEquals(25, $updated->progress_percent);
    }

    /**
     * Test commenting on a task.
     */
    public function test_user_can_comment_on_task(): void
    {
        $task = Task::first();

        $response = $this->actingAs($this->adminUser)->post(
            route('tasktracker.tasks.addComment', $task),
            ['comment' => 'Reviewing the latest updates on this ticket.']
        );

        $response->assertRedirect();
        $this->assertDatabaseHas('task_comments', [
            'task_id' => $task->id,
            'comment' => 'Reviewing the latest updates on this ticket.',
        ]);
    }

    /**
     * Test file attachment upload and download.
     */
    public function test_task_attachment_upload_and_download(): void
    {
        Storage::fake('public');

        $task = Task::first();
        $file = UploadedFile::fake()->create('architecture_doc.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->adminUser)->post(
            route('tasktracker.tasks.uploadAttachment', $task),
            ['file' => $file]
        );

        $response->assertRedirect();
        $attachment = TaskAttachment::where('task_id', $task->id)->latest()->first();
        $this->assertNotNull($attachment);
        $this->assertEquals('architecture_doc.pdf', $attachment->file_name);

        // Download attachment
        $downloadResponse = $this->actingAs($this->adminUser)->get(
            route('tasktracker.tasks.downloadAttachment', $attachment)
        );
        $downloadResponse->assertStatus(200);
    }

    /**
     * Test team workload page access and capacity calculation.
     */
    public function test_team_workload_page_accessible_by_admin(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('tasktracker.workload'));
        $response->assertStatus(200);
        $response->assertSee('Capacity Threshold Standards');
        $response->assertSee('Optimal');
        $response->assertSee('Team Size', false);
        $response->assertSee('Optimal Load', false);
        $response->assertSee('High Load', false);
        $response->assertSee('Overloaded', false);
        $response->assertSee('workloadCapacityChart', false);
        $response->assertSee('workloadEffortChart', false);
        $response->assertSee('Swipe table horizontally', false);
        $response->assertSee('min-h-[42px]', false);
    }

    /**
     * Test task reports page and CSV export.
     */
    public function test_reports_page_and_csv_export(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('tasktracker.reports'));
        $response->assertStatus(200);
        $response->assertSee('Export CSV Report');

        // CSV Export
        $csvResponse = $this->actingAs($this->adminUser)->get(route('tasktracker.reports.export'));
        $csvResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));
        $this->assertStringContainsString('Task Code', $csvResponse->streamedContent());
        $this->assertStringContainsString('Project Name', $csvResponse->streamedContent());
    }

    /**
     * Test that Admin and Employee dashboards continue to render seamlessly with the integrated Task Tracker widgets.
     */
    public function test_attendance_dashboards_with_task_tracker_widgets(): void
    {
        // Admin Dashboard
        $adminResp = $this->actingAs($this->adminUser)->get('/admin/dashboard');
        $adminResp->assertStatus(200);
        $adminResp->assertSee('Task Tracker Overview');

        // Employee Dashboard
        $empResp = $this->actingAs($this->employeeUser)->get('/employee/dashboard');
        $empResp->assertStatus(200);
        $empResp->assertSee('My Assigned Tasks');
        $empResp->assertSee('My Projects Progress');
    }

    /**
     * Test Monthly Project Summary spreadsheet page and CSV export.
     */
    public function test_monthly_project_summary_page_and_csv_export(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('tasktracker.reports.monthly-summary'));
        $response->assertStatus(200);
        $response->assertSee('Monthly Project Summary');
        $response->assertSee('ORGANIZATION TOTALS');
        $response->assertSee($this->regularEmployee->full_name);

        // CSV export
        $csvResp = $this->actingAs($this->adminUser)->get(route('tasktracker.reports.monthly-summary-export'));
        $csvResp->assertStatus(200);
        $this->assertStringContainsString('Employee ID', $csvResp->streamedContent());
        $this->assertStringContainsString('Employee Name', $csvResp->streamedContent());
        $this->assertStringContainsString('Active Projects', $csvResp->streamedContent());
        $this->assertStringContainsString('TOTALS', $csvResp->streamedContent());
    }

    /**
     * Test My Tasks Project Grouped view.
     */
    public function test_my_tasks_project_grouped_view(): void
    {
        $response = $this->actingAs($this->employeeUser)->get(route('tasktracker.my-tasks', ['view' => 'project']));
        $response->assertStatus(200);
        $response->assertSee('By Project');
    }

    /**
     * Test task tracker dashboard renders responsive elements and controls.
     */
    public function test_task_tracker_dashboard_renders_responsive_elements(): void
    {
        // Test employee dashboard responsive rendering
        $empResponse = $this->actingAs($this->employeeUser)->get(route('tasktracker.dashboard'));
        $empResponse->assertStatus(200);
        $empResponse->assertSee('grid-cols-2 md:grid-cols-4 2xl:grid-cols-8', false);
        $empResponse->assertSee('tasksStatusChart', false);
        $empResponse->assertSee('tasksPriorityChart', false);
        $empResponse->assertSee('min-h-[42px]', false);
        $empResponse->assertSee('View All Tasks', false);
        $empResponse->assertSee('My Kanban Board', false);

        // Test admin dashboard responsive rendering
        $adminResponse = $this->actingAs($this->adminUser)->get(route('tasktracker.dashboard'));
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('New Task', false);
        $adminResponse->assertSee('New Project', false);
        $adminResponse->assertSee('min-h-[42px]', false);
    }

    /**
     * Test My Tasks renders mobile responsive elements across view modes.
     */
    public function test_my_tasks_renders_mobile_responsive_elements(): void
    {
        // 1. Kanban View
        $kanbanResp = $this->actingAs($this->employeeUser)->get(route('tasktracker.my-tasks', ['view' => 'kanban']));
        $kanbanResp->assertStatus(200);
        $kanbanResp->assertSee('kanbanScrollContainer', false);
        $kanbanResp->assertSee('scrollKanbanTo', false);
        $kanbanResp->assertSee('snap-x snap-mandatory', false);
        $kanbanResp->assertSee('draggable="true"', false);
        $kanbanResp->assertSee('min-h-[42px]', false);
        $kanbanResp->assertSee('openStatusModal', false);

        // 2. List View
        $listResp = $this->actingAs($this->employeeUser)->get(route('tasktracker.my-tasks', ['view' => 'list']));
        $listResp->assertStatus(200);
        $listResp->assertSee('min-h-[38px]', false);

        // 3. Calendar View
        $calResp = $this->actingAs($this->employeeUser)->get(route('tasktracker.my-tasks', ['view' => 'calendar']));
        $calResp->assertStatus(200);
        $calResp->assertSee('grid grid-cols-7', false);
        $calResp->assertSee('Today', false);

        // 4. Table View
        $tableResp = $this->actingAs($this->employeeUser)->get(route('tasktracker.my-tasks', ['view' => 'table']));
        $tableResp->assertStatus(200);
        $tableResp->assertSee('Swipe table horizontally', false);
        $tableResp->assertSee('min-w-[760px]', false);

        // 5. Project View
        $projResp = $this->actingAs($this->employeeUser)->get(route('tasktracker.my-tasks', ['view' => 'project']));
        $projResp->assertStatus(200);
        $projResp->assertSee('Swipe tasks table horizontally', false);
    }

    /**
     * Test My Projects renders responsive KPI cards, filters, and touch controls.
     */
    public function test_my_projects_renders_mobile_responsive_elements(): void
    {
        $response = $this->actingAs($this->employeeUser)->get(route('tasktracker.my-projects'));
        $response->assertStatus(200);

        // Banner & Actions
        $response->assertSee('My Active Projects', false);
        $response->assertSee('Go to My Tasks Board', false);

        // 4 KPI Summary Cards
        $response->assertSee('Active Projects', false);
        $response->assertSee('Projects Led', false);
        $response->assertSee('Team Member', false);
        $response->assertSee('Assigned Tasks', false);

        // Responsive Grid & View Toggle
        $response->assertSee('grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3', false);
        $response->assertSee("viewMode: 'grid'", false);
        $response->assertSee('Cards', false);
        $response->assertSee('List', false);

        // Search & Touch Targets
        $response->assertSee('min-h-[42px]', false);
        $response->assertSee('Search project name or code', false);
        $response->assertSee('Overall Delivery', false);
    }

    /**
     * Test Project Tasks page renders mobile responsive elements.
     */
    public function test_project_tasks_index_renders_mobile_responsive_elements(): void
    {
        $response = $this->actingAs($this->employeeUser)->get(route('tasktracker.tasks.index'));
        $response->assertStatus(200);

        // Banner & Responsive Toolbar
        $response->assertSee('Project Tasks Management', false);
        $response->assertSee('My Kanban Board', false);
        $response->assertSee('min-h-[42px]', false);

        // View Mode Switcher
        $response->assertSee("viewMode: 'table'", false);
        $response->assertSee('Cards', false);
        $response->assertSee('Table', false);

        // Responsive Cards & Table Containers
        $response->assertSee('grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3', false);
        $response->assertSee('Swipe table horizontally', false);
        $response->assertSee('min-w-[850px]', false);

        // Touch Targets
        $response->assertSee('min-h-[38px]', false);
        $response->assertSee('min-h-[34px]', false);
    }

    /**
     * Test Task Reports page renders mobile responsive elements.
     */
    public function test_task_reports_renders_mobile_responsive_elements(): void
    {
        $response = $this->actingAs($this->employeeUser)->get(route('tasktracker.reports'));
        $response->assertStatus(200);

        // Header Actions & Banner
        $response->assertSee('Task & Project Analytics', false);
        $response->assertSee('Export CSV Report', false);
        $response->assertSee('Monthly Summary', false);
        $response->assertSee('Print', false);

        // 6 Responsive Metric Pillars
        $response->assertSee('grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6', false);
        $response->assertSee('Total Tasks', false);
        $response->assertSee('Completed', false);
        $response->assertSee('In Progress', false);
        $response->assertSee('Overdue', false);
        $response->assertSee('In Review', false);
        $response->assertSee('Completion', false);

        // Responsive Filters Bar
        $response->assertSee('grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6', false);
        $response->assertSee('min-h-[42px]', false);

        // Responsive Charts Containers
        $response->assertSee('reportStatusChart', false);
        $response->assertSee('reportPriorityChart', false);
        $response->assertSee('h-56 sm:h-64', false);

        // View Mode Switcher
        $response->assertSee("viewMode: 'table'", false);
        $response->assertSee('Cards', false);
        $response->assertSee('Table', false);

        // Table Contained Scrolling & Mobile Cards
        $response->assertSee('Swipe report table horizontally', false);
        $response->assertSee('min-w-[820px]', false);
        $response->assertSee('grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3', false);
    }
}
