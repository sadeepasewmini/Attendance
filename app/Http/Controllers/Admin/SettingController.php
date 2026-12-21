<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Finance\Company;
use App\Models\Finance\FinanceSetting;
use App\Models\Setting;
use App\Models\User;
use App\Services\MonthlyReportEmailService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key');

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:191',
            'company_email' => 'required|email|max:191',
            'company_phone' => 'nullable|string|max:50',
            'company_address' => 'nullable|string|max:500',
            'company_website' => 'nullable|string|max:191',
            'default_grace_period' => 'required|integer|min:0|max:120',
            'overtime_rate' => 'required|numeric|min:1.0|max:3.0',
            'allow_employee_web_clock' => 'nullable|boolean',
        ]);

        foreach ($validated as $key => $value) {
            Setting::set($key, (string) $value, 'general');
        }

        // Sync company name to Finance/Tax Profile and default Company record
        FinanceSetting::set('tax_company_name', $validated['company_name'], 'tax', 'Company legal name for tax');
        if (Schema::hasTable('companies')) {
            Company::where('is_default', true)->update([
                'legal_name' => $validated['company_name'],
            ]);
        }

        // Handle checkbox boolean
        Setting::set('allow_employee_web_clock', $request->has('allow_employee_web_clock') ? '1' : '0', 'attendance');

        return redirect()->route('admin.settings.index')->with('success', 'System settings saved successfully.');
    }

    public function emailRecipients()
    {
        abort_unless(auth()->user()?->isAdmin() || auth()->user()?->isSuperAdmin(), 403, 'Only authorized administrators can configure Email Recipients Settings.');

        $toEmail = Setting::get('leave_notification_to_email');
        if (empty($toEmail)) {
            $toEmail = User::where('role', 'super_admin')->value('email')
                ?: Setting::get('company_email', 'info@inscript.lk');
        }

        $ccEmail = Setting::get('leave_notification_cc_email', '');

        return view('admin.settings.email_recipients', compact('toEmail', 'ccEmail'));
    }

    public function updateEmailRecipients(Request $request)
    {
        abort_unless(auth()->user()?->isAdmin() || auth()->user()?->isSuperAdmin(), 403, 'Only authorized administrators can update Email Recipients Settings.');

        $validated = $request->validate([
            'leave_notification_to_email' => 'required|email|max:191',
            'leave_notification_cc_email' => 'nullable|email|max:191',
        ]);

        Setting::set('leave_notification_to_email', trim($validated['leave_notification_to_email']), 'notifications');
        Setting::set('leave_notification_cc_email', ! empty($validated['leave_notification_cc_email']) ? trim($validated['leave_notification_cc_email']) : '', 'notifications');

        return redirect()->route('admin.settings.email-recipients')->with('success', 'Email notification recipients updated successfully.');
    }

    public function monthlyReportEmail(MonthlyReportEmailService $emailService)
    {
        abort_unless(auth()->user()?->role === 'admin', 403, 'Only System Admin can configure Monthly Report Email settings.');

        $period = (string) Setting::get('monthly_report_email_period', 'last_month');
        if (! in_array($period, MonthlyReportEmailService::VALID_PERIODS, true)) {
            $period = 'last_month';
        }

        $settings = [
            'enabled' => Setting::get('monthly_report_email_enabled', '0') === '1',
            'to' => (string) Setting::get('monthly_report_email_to', ''),
            'cc' => (string) Setting::get('monthly_report_email_cc', ''),
            'period' => $period,
            'custom_start' => (string) Setting::get('monthly_report_email_custom_start', Carbon::now(config('app.timezone', 'Asia/Colombo'))->startOfMonth()->toDateString()),
            'custom_end' => (string) Setting::get('monthly_report_email_custom_end', Carbon::now(config('app.timezone', 'Asia/Colombo'))->toDateString()),
            'day' => (int) Setting::get('monthly_report_email_day', '1'),
            'time' => (string) Setting::get('monthly_report_email_time', '08:00'),
            'attachment' => (string) Setting::get('monthly_report_email_attachment', 'both'),
            'last_sent_at' => (string) Setting::get('monthly_report_email_last_sent_at', ''),
            'last_sent_range' => (string) Setting::get('monthly_report_email_last_sent_range', ''),
        ];

        $periodPreviews = [];
        foreach (MonthlyReportEmailService::VALID_PERIODS as $p) {
            $resolved = $emailService->resolvePeriod($p);
            $periodPreviews[$p] = [
                'label' => $resolved['period_label'],
                'dates' => $resolved['start_date']->format('M j, Y').' – '.$resolved['end_date']->format('M j, Y'),
            ];
        }

        $pdfLibraryAvailable = $emailService->isPdfLibraryAvailable();
        $appTimezone = config('app.timezone', 'Asia/Colombo');

        return view('admin.settings.monthly_report_email', compact('settings', 'periodPreviews', 'pdfLibraryAvailable', 'appTimezone'));
    }

    public function updateMonthlyReportEmail(Request $request)
    {
        abort_unless(auth()->user()?->role === 'admin', 403, 'Only System Admin can update Monthly Report Email settings.');

        $enabled = $request->boolean('monthly_report_email_enabled');

        $validated = $request->validate([
            'monthly_report_email_enabled' => 'nullable|boolean',
            'monthly_report_email_to' => [
                $enabled ? 'required' : 'nullable',
                'string',
                'max:2000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $emails = MonthlyReportEmailService::parseEmailList((string) $value);
                    if (count($emails) > 10) {
                        $fail('You may specify at most 10 To email addresses.');

                        return;
                    }
                    foreach ($emails as $email) {
                        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $fail("Invalid email address in To list: {$email}");

                            return;
                        }
                    }
                },
            ],
            'monthly_report_email_cc' => [
                'nullable',
                'string',
                'max:2000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $emails = MonthlyReportEmailService::parseEmailList((string) $value);
                    if (count($emails) > 10) {
                        $fail('You may specify at most 10 CC email addresses.');

                        return;
                    }
                    foreach ($emails as $email) {
                        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $fail("Invalid email address in CC list: {$email}");

                            return;
                        }
                    }
                },
            ],
            'monthly_report_email_period' => 'required|in:last_month,this_month,last_30_days,custom',
            'monthly_report_email_custom_start' => 'required_if:monthly_report_email_period,custom|nullable|date',
            'monthly_report_email_custom_end' => 'required_if:monthly_report_email_period,custom|nullable|date|after_or_equal:monthly_report_email_custom_start',
            'monthly_report_email_day' => 'required|integer|min:1|max:28',
            'monthly_report_email_time' => 'required|date_format:H:i',
            'monthly_report_email_attachment' => 'required|in:pdf,csv,both',
        ]);

        $cleanTo = implode(', ', MonthlyReportEmailService::parseEmailList($validated['monthly_report_email_to'] ?? ''));
        $cleanCc = implode(', ', MonthlyReportEmailService::parseEmailList($validated['monthly_report_email_cc'] ?? ''));

        if ($enabled && $cleanTo === '') {
            return back()
                ->withErrors(['monthly_report_email_to' => 'At least one valid To email address is required when enabled.'])
                ->withInput();
        }

        Setting::set('monthly_report_email_enabled', $enabled ? '1' : '0', 'monthly_report_email');
        Setting::set('monthly_report_email_to', $cleanTo, 'monthly_report_email');
        Setting::set('monthly_report_email_cc', $cleanCc, 'monthly_report_email');
        Setting::set('monthly_report_email_period', $validated['monthly_report_email_period'], 'monthly_report_email');
        if ($validated['monthly_report_email_period'] === 'custom') {
            Setting::set('monthly_report_email_custom_start', (string) ($validated['monthly_report_email_custom_start'] ?? ''), 'monthly_report_email');
            Setting::set('monthly_report_email_custom_end', (string) ($validated['monthly_report_email_custom_end'] ?? ''), 'monthly_report_email');
        }
        Setting::set('monthly_report_email_day', (string) $validated['monthly_report_email_day'], 'monthly_report_email');
        Setting::set('monthly_report_email_time', $validated['monthly_report_email_time'], 'monthly_report_email');
        Setting::set('monthly_report_email_attachment', $validated['monthly_report_email_attachment'], 'monthly_report_email');

        return redirect()
            ->route('admin.settings.monthly-report-email')
            ->with('success', 'Monthly Report Email settings saved successfully.');
    }

    public function sendMonthlyReportNow(MonthlyReportEmailService $emailService)
    {
        abort_unless(auth()->user()?->role === 'admin', 403, 'Only System Admin can send Monthly Report Email.');

        $result = $emailService->sendForPeriod(null, true);

        if (! $result['ok']) {
            return redirect()
                ->route('admin.settings.monthly-report-email')
                ->with('error', $result['message']);
        }

        return redirect()
            ->route('admin.settings.monthly-report-email')
            ->with('success', $result['message']);
    }
}
