<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Shift;
use App\Models\User;
use App\Services\MonthlySummaryPdfService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MonthlySummaryPdfExportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_cannot_download_monthly_summary_pdf(): void
    {
        $response = $this->get(route('admin.reports.monthly.pdf', ['month' => '2026-11']));

        $response->assertRedirect(route('login'));
    }

    public function test_admin_can_see_export_pdf_button_and_download_monthly_pdf(): void
    {
        $admin = User::where('role', 'admin')->first();
        if (! $admin) {
            $admin = User::factory()->create(['role' => 'admin']);
        }

        $pageResponse = $this->actingAs($admin)->get(route('admin.reports.monthly', ['month' => '2026-11']));
        $pageResponse->assertOk();
        $pageResponse->assertSee('Export PDF');
        $pageResponse->assertSee(route('admin.reports.monthly.pdf'), false);

        $pdfResponse = $this->actingAs($admin)->get(route('admin.reports.monthly.pdf', ['month' => '2026-11']));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');

        $content = $pdfResponse->getContent();
        $this->assertNotEmpty($content);
        $this->assertStringStartsWith('%PDF-', $content);
    }

    public function test_admin_can_download_pdf_for_custom_day_and_custom_range(): void
    {
        $admin = User::where('role', 'admin')->first();
        if (! $admin) {
            $admin = User::factory()->create(['role' => 'admin']);
        }

        $singleDayResponse = $this->actingAs($admin)->get(route('admin.reports.monthly.pdf', [
            'range' => 'custom',
            'start_date' => '2026-11-12',
            'end_date' => '2026-11-12',
        ]));

        $singleDayResponse->assertOk();
        $singleDayResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('work-summary-2026-11-12.pdf', (string) $singleDayResponse->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $singleDayResponse->getContent());

        $rangeResponse = $this->actingAs($admin)->get(route('admin.reports.monthly.pdf', [
            'range' => 'custom',
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-15',
        ]));

        $rangeResponse->assertOk();
        $rangeResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('work-summary-2026-11-10_to_2026-11-15.pdf', (string) $rangeResponse->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $rangeResponse->getContent());
    }

    public function test_calendar_highlights_employee_working_on_public_holiday(): void
    {
        $shift = Shift::first() ?? Shift::create([
            'name' => 'Day Shift',
            'type' => 'day',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'status' => 'active',
        ]);

        $workerUser = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $nonWorkerUser = User::factory()->create(['role' => 'employee', 'status' => 'active']);

        $worker = Employee::create([
            'user_id' => $workerUser->id,
            'employee_id' => 'EMP-HW-1-'.uniqid(),
            'full_name' => 'Holiday Worker',
            'email' => $workerUser->email,
            'status' => 'active',
            'joining_date' => '2026-01-01',
            'job_position' => 'Engineer',
        ]);

        $nonWorker = Employee::create([
            'user_id' => $nonWorkerUser->id,
            'employee_id' => 'EMP-HW-2-'.uniqid(),
            'full_name' => 'Holiday Off',
            'email' => $nonWorkerUser->email,
            'status' => 'active',
            'joining_date' => '2026-01-01',
            'job_position' => 'Engineer',
        ]);

        $holidayDate = '2026-12-10';
        Holiday::create([
            'name' => 'Test Public Holiday',
            'start_date' => $holidayDate,
            'end_date' => $holidayDate,
            'date' => $holidayDate,
            'type' => Holiday::TYPE_PUBLIC,
            'status' => Holiday::STATUS_ACTIVE,
        ]);

        Attendance::updateOrCreate(
            ['employee_id' => $worker->id, 'attendance_date' => $holidayDate],
            [
                'shift_id' => $shift->id,
                'status' => 'present',
                'work_location' => 'office',
                'regular_hours' => 8.0,
                'working_hours' => 8.0,
                'overtime_hours' => 0.0,
                'night_hours' => 0.0,
                'is_night_shift' => false,
            ]
        );

        Attendance::where('employee_id', $nonWorker->id)
            ->where('attendance_date', $holidayDate)
            ->delete();

        $payload = app(MonthlySummaryPdfService::class)->build(
            Carbon::parse($holidayDate),
            Carbon::parse($holidayDate),
            'Custom Range'
        );

        $rowsByCode = collect($payload['calendar']['rows'])->keyBy('code');

        $this->assertSame('HW', $rowsByCode[$worker->employee_id]['cells'][0]['code']);
        $this->assertSame('holiday-work', $rowsByCode[$worker->employee_id]['cells'][0]['type']);

        $this->assertSame('H', $rowsByCode[$nonWorker->employee_id]['cells'][0]['code']);
        $this->assertSame('holiday', $rowsByCode[$nonWorker->employee_id]['cells'][0]['type']);
    }
}
