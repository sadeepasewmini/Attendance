<?php

namespace Tests\Feature;

use App\Mail\LeaveRequestSubmitted;
use Carbon\Carbon;
use Tests\TestCase;

class LeaveRequestSubmittedMailableTest extends TestCase
{
    public function test_mailable_renders_single_day_leave_request_correctly(): void
    {
        $leave = (object) [
            'employee_name' => 'Ravindu Perera',
            'employee_id' => 'EMP-001',
            'job_position' => 'Fullstack Developer',
            'leave_type' => 'Medical / Sick Leave',
            'start_date' => Carbon::parse('2026-11-23'),
            'end_date' => Carbon::parse('2026-11-23'),
            'total_days' => 1,
            'reason' => 'Severe fever and doctor advised rest.',
            'recorded_by' => 'Ravindu Perera (Self)',
            'created_at' => Carbon::parse('2026-11-20 09:30:00'),
        ];

        $portalUrl = 'http://localhost:8000/super-admin/leaves-extra-work-summary';

        $mailable = new LeaveRequestSubmitted($leave, $portalUrl);

        // Subject check
        $this->assertEquals('New leave request from Ravindu Perera', $mailable->envelope()->subject);

        $html = $mailable->render();

        // 1. Structure & Branding
        $this->assertStringContainsString('background-color: #e02b35', $html);
        $this->assertStringContainsString('INSCRIPT Workforce', $html);
        $this->assertStringContainsString('Awaiting review', $html);

        // 2. Headline & Subline
        $this->assertStringContainsString('Ravindu Perera has requested leave', $html);
        $this->assertStringContainsString('Please review this request in the portal to approve or reject it.', $html);

        // 3. Date Highlight Tile
        $this->assertStringContainsString('Nov', $html);
        $this->assertStringContainsString('23', $html);
        $this->assertStringContainsString('Monday, November 23, 2026', $html);
        $this->assertStringContainsString('1 working day', $html);

        // 4. Details List
        $this->assertStringContainsString('Ravindu Perera (EMP-001)', $html);
        $this->assertStringContainsString('Fullstack Developer', $html);
        $this->assertStringContainsString('Ravindu Perera (Self)', $html);
        $this->assertStringContainsString('Nov 20, 2026, 9:30 AM', $html);

        // 5. Reason Box
        $this->assertStringContainsString('border-left: 4px solid #0b2a3b', $html);
        $this->assertStringContainsString('Reason', $html);
        $this->assertStringContainsString('Severe fever and doctor advised rest.', $html);

        // 6. Action Button (Strictly sentence case, plain text without arrows or emojis)
        $this->assertStringContainsString($portalUrl, $html);
        $this->assertStringContainsString('Review leave request', $html);
        $this->assertStringNotContainsString('Review leave request &rarr;', $html);
        $this->assertStringNotContainsString('→', $html);

        // 7. Footer
        $this->assertStringContainsString('This is an automated notification from the INSCRIPT Attendance &amp; Workforce Management System.', $html);
        $this->assertStringContainsString('INSCRIPT (Private) Limited. All rights reserved.', $html);
    }

    public function test_mailable_renders_date_range_and_plural_days_correctly(): void
    {
        $leave = (object) [
            'employee_name' => 'Saduka Dias',
            'employee_id' => 'EMP-004',
            'job_position' => 'UI/UX Designer',
            'leave_type' => 'Casual Leave',
            'start_date' => Carbon::parse('2026-11-25'),
            'end_date' => Carbon::parse('2026-11-27'),
            'total_days' => 3,
            'reason' => 'Attending family wedding ceremony.',
            'recorded_by' => 'Operations Admin',
            'created_at' => Carbon::parse('2026-11-21 14:15:00'),
        ];

        $portalUrl = 'http://localhost:8000/super-admin/leaves-extra-work-summary';

        $mailable = new LeaveRequestSubmitted($leave, $portalUrl);

        $this->assertEquals('New leave request from Saduka Dias', $mailable->envelope()->subject);

        $html = $mailable->render();

        $this->assertStringContainsString('Saduka Dias has requested leave', $html);
        $this->assertStringContainsString('3 working days', $html);
        $this->assertStringContainsString('Nov 25, 2026 to Nov 27, 2026', $html);
    }
}
