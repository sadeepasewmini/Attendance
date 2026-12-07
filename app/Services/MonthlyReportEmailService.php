<?php

namespace App\Services;

use App\Mail\MonthlyWorkSummaryMail;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MonthlyReportEmailService
{
    public const VALID_PERIODS = ['last_month', 'this_month', 'last_30_days', 'custom'];

    public function __construct(
        protected WorkTimeClassificationService $classificationService
    ) {}

    /**
     * Parse a comma-separated email list into unique, lowercased addresses.
     *
     * @return array<int, string>
     */
    public static function parseEmailList(?string $raw): array
    {
        if (empty($raw)) {
            return [];
        }

        $parts = array_map(
            fn (string $item): string => strtolower(trim($item)),
            explode(',', $raw)
        );

        $filtered = array_filter($parts, fn (string $item): bool => $item !== '');

        return array_values(array_unique($filtered));
    }

    /**
     * Resolve start/end dates, human-readable label, range key, and filename slug for a period.
     *
     * @return array{
     *     period: string,
     *     start_date: Carbon,
     *     end_date: Carbon,
     *     range_key: string,
     *     period_label: string,
     *     file_slug: string,
     *     report_url: string
     * }
     */
    public function resolvePeriod(
        ?string $period = null,
        ?Carbon $specificMonth = null,
        ?string $customStart = null,
        ?string $customEnd = null
    ): array {
        $tz = config('app.timezone', 'Asia/Colombo');
        $now = Carbon::now($tz);

        if ($specificMonth !== null) {
            $start = $specificMonth->copy()->startOfMonth()->startOfDay();
            $end = $specificMonth->copy()->endOfMonth()->endOfDay();
            $label = $start->format('F Y');
            $monthStr = $start->format('Y-m');

            return [
                'period' => 'month',
                'start_date' => $start,
                'end_date' => $end,
                'range_key' => $start->toDateString().'_'.$end->toDateString(),
                'period_label' => $label,
                'file_slug' => $monthStr,
                'report_url' => route('admin.reports.monthly', ['month' => $monthStr]),
            ];
        }

        $period = in_array($period, self::VALID_PERIODS, true) ? $period : 'last_month';

        if ($period === 'custom') {
            $rawStart = $customStart ?: (string) Setting::get('monthly_report_email_custom_start', '');
            $rawEnd = $customEnd ?: (string) Setting::get('monthly_report_email_custom_end', '');

            $start = $rawStart !== ''
                ? Carbon::parse($rawStart, $tz)->startOfDay()
                : $now->copy()->startOfMonth()->startOfDay();
            $end = $rawEnd !== ''
                ? Carbon::parse($rawEnd, $tz)->endOfDay()
                : $now->copy()->endOfDay();

            if ($end->lt($start)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }

            if ($start->isSameDay($end)) {
                $label = $start->format('M j, Y');
                $slug = $start->toDateString();
            } else {
                $label = ($start->year === $end->year)
                    ? $start->format('M j').' - '.$end->format('M j, Y')
                    : $start->format('M j, Y').' - '.$end->format('M j, Y');
                $slug = $start->toDateString().'_to_'.$end->toDateString();
            }

            return [
                'period' => 'custom',
                'start_date' => $start,
                'end_date' => $end,
                'range_key' => $start->toDateString().'_'.$end->toDateString(),
                'period_label' => $label,
                'file_slug' => $slug,
                'report_url' => route('admin.reports.monthly', [
                    'range' => 'custom',
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                ]),
            ];
        }

        if ($period === 'this_month') {
            $start = $now->copy()->startOfMonth()->startOfDay();
            $end = $now->copy()->endOfDay();
            $label = $start->format('M j').' - '.$end->format('M j, Y');
            $slug = $start->toDateString().'_to_'.$end->toDateString();

            return [
                'period' => 'this_month',
                'start_date' => $start,
                'end_date' => $end,
                'range_key' => $start->toDateString().'_'.$end->toDateString(),
                'period_label' => $label,
                'file_slug' => $slug,
                'report_url' => route('admin.reports.monthly', [
                    'range' => 'this_month',
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                ]),
            ];
        }

        if ($period === 'last_30_days') {
            $start = $now->copy()->subDays(29)->startOfDay();
            $end = $now->copy()->endOfDay();
            $label = ($start->year === $end->year)
                ? $start->format('M j').' - '.$end->format('M j, Y')
                : $start->format('M j, Y').' - '.$end->format('M j, Y');
            $slug = $start->toDateString().'_to_'.$end->toDateString();

            return [
                'period' => 'last_30_days',
                'start_date' => $start,
                'end_date' => $end,
                'range_key' => $start->toDateString().'_'.$end->toDateString(),
                'period_label' => $label,
                'file_slug' => $slug,
                'report_url' => route('admin.reports.monthly', [
                    'range' => 'last_30_days',
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                ]),
            ];
        }

        // Default: last_month (full previous calendar month)
        $prevMonth = $now->copy()->startOfMonth()->subMonthNoOverflow();
        $start = $prevMonth->copy()->startOfMonth()->startOfDay();
        $end = $prevMonth->copy()->endOfMonth()->endOfDay();
        $label = $start->format('F Y');
        $monthStr = $start->format('Y-m');

        return [
            'period' => 'last_month',
            'start_date' => $start,
            'end_date' => $end,
            'range_key' => $start->toDateString().'_'.$end->toDateString(),
            'period_label' => $label,
            'file_slug' => $monthStr,
            'report_url' => route('admin.reports.monthly', [
                'range' => 'last_month',
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ]),
        ];
    }

    /**
     * Check whether DomPDF is installed and available.
     */
    public function isPdfLibraryAvailable(): bool
    {
        return class_exists(Pdf::class) || class_exists(Dompdf::class);
    }

    /**
     * Build the Monthly Work Summary CSV matching Admin\ReportController::exportMonthly().
     *
     * @param  array<string, mixed>  $data
     */
    public function buildCsvContent(array $data): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF));

        fputcsv($handle, [
            'Employee ID',
            'Employee Name',
            'Shift',
            'Working Days',
            'Weekend Off-Days',
            'Holiday Weekdays',
            'Total Holidays',
            'Expected Hours',
            'Regular Office Days',
            'Regular Office Hours',
            'OT Days',
            'Overtime (OT) Hours',
            'Night Work (Days)',
            'Remote Days',
            'Remote Work Hours',
            'Scheduled Off Days',
            'Off Days Worked',
            'Holiday Days Worked',
            'Off-Day Work Hours',
            'Off-Day Work %',
            'Combined Productive Hours',
            'Leave Days',
            'Late Days',
            'Attendance %',
        ]);

        foreach ($data['summary'] as $row) {
            $emp = $row['employee'];
            fputcsv($handle, [
                $emp->employee_id,
                $emp->full_name,
                $row['shift_name'],
                $row['working_days'],
                $data['weekend_days'] ?? 0,
                $data['holiday_weekdays'] ?? 0,
                $row['total_holidays'] ?? 0,
                format_hours_hm($row['expected_hours']),
                $row['regular_office_days'] ?? $row['days_worked'],
                format_hours_hm($row['regular_office_hours']),
                $row['ot_days'] ?? 0,
                format_hours_hm($row['total_overtime']),
                $row['night_days'],
                $row['remote_days'] ?? 0,
                format_hours_hm($row['remote_work_hours']),
                $row['scheduled_off_days'] ?? 0,
                $row['off_days_worked'] ?? 0,
                $row['holiday_days_worked'] ?? 0,
                format_hours_hm($row['off_day_hours'] ?? 0),
                number_format($row['off_day_work_percentage'] ?? 0, 1).'%',
                format_hours_hm($row['combined_total_hours']),
                $row['days_leave'],
                $row['days_late'],
                number_format($row['attendance_percentage'] ?? 0, 1).'%',
            ]);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Render the branded landscape A4 automated Monthly Work Summary PDF binary.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $periodInfo
     */
    public function buildReportPdfBinary(array $data, array $periodInfo): ?string
    {
        if (! $this->isPdfLibraryAvailable()) {
            return null;
        }

        $logoPath = public_path('images/inscript-logo-official.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        /** @var Carbon $start */
        $start = $periodInfo['start_date'];
        /** @var Carbon $end */
        $end = $periodInfo['end_date'];

        $viewData = array_merge($data, [
            'monthLabel' => $periodInfo['period_label'],
            'periodFormatted' => $start->format('M j, Y').' – '.$end->format('M j, Y'),
            'generatedAt' => Carbon::now(config('app.timezone', 'Asia/Colombo'))->format('M j, Y · H:i'),
            'logoBase64' => $logoBase64,
        ]);

        if (class_exists(Pdf::class)) {
            return Pdf::loadView('emails.monthly_work_summary_pdf', $viewData)
                ->setPaper('a4', 'landscape')
                ->output();
        }

        $html = view('emails.monthly_work_summary_pdf', $viewData)->render();
        $dompdf = new Dompdf;
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Generate and send the Monthly Work Summary email for a resolved period or specific month.
     *
     * @return array{ok: bool, message: string, range_key: string, period_label: string, to: array<int, string>, cc: array<int, string>, attachments: array<int, string>}
     */
    public function sendForPeriod(?Carbon $specificMonth = null, bool $isTestSend = false): array
    {
        $tz = config('app.timezone', 'Asia/Colombo');
        $savedPeriod = (string) Setting::get('monthly_report_email_period', 'last_month');
        $periodInfo = $this->resolvePeriod($savedPeriod, $specificMonth);

        $rangeKey = $periodInfo['range_key'];
        $periodLabel = $periodInfo['period_label'];
        $fileSlug = $periodInfo['file_slug'];

        $to = self::parseEmailList((string) Setting::get('monthly_report_email_to', ''));
        $cc = self::parseEmailList((string) Setting::get('monthly_report_email_cc', ''));
        $attachmentMode = (string) Setting::get('monthly_report_email_attachment', 'both');
        if (! in_array($attachmentMode, ['pdf', 'csv', 'both'], true)) {
            $attachmentMode = 'both';
        }

        $validTo = array_values(array_filter($to, fn (string $e): bool => (bool) filter_var($e, FILTER_VALIDATE_EMAIL)));
        $validCc = array_values(array_filter($cc, fn (string $e): bool => (bool) filter_var($e, FILTER_VALIDATE_EMAIL)));

        if (empty($validTo)) {
            $msg = 'No valid "To" email recipients configured for Monthly Report Email.';
            Log::error($msg, ['range_key' => $rangeKey]);

            return [
                'ok' => false,
                'message' => $msg,
                'range_key' => $rangeKey,
                'period_label' => $periodLabel,
                'to' => [],
                'cc' => $validCc,
                'attachments' => [],
            ];
        }

        $data = $this->classificationService->getWorkforceSummaryForDateRange(
            $periodInfo['start_date'],
            $periodInfo['end_date'],
            null,
            null,
            $periodInfo['period']
        );

        $wantPdf = in_array($attachmentMode, ['pdf', 'both'], true);
        $wantCsv = in_array($attachmentMode, ['csv', 'both'], true);

        $attachments = [];
        $attachmentLabels = [];

        if ($wantPdf) {
            $pdfBinary = $this->buildReportPdfBinary($data, $periodInfo);
            if ($pdfBinary !== null) {
                $pdfFilename = "monthly_work_summary_{$fileSlug}.pdf";
                $attachments[] = [
                    'data' => $pdfBinary,
                    'name' => $pdfFilename,
                    'mime' => 'application/pdf',
                ];
                $attachmentLabels[] = $pdfFilename;
            } else {
                Log::warning('Monthly Report Email: PDF library not installed; falling back to CSV.', [
                    'range_key' => $rangeKey,
                ]);
                $wantCsv = true;
            }
        }

        if ($wantCsv) {
            $csvContent = $this->buildCsvContent($data);
            $csvFilename = "monthly_work_summary_{$fileSlug}.csv";
            $attachments[] = [
                'data' => $csvContent,
                'name' => $csvFilename,
                'mime' => 'text/csv; charset=UTF-8',
            ];
            $attachmentLabels[] = $csvFilename;
        }

        try {
            $mailable = new MonthlyWorkSummaryMail(
                summaryData: $data,
                monthStr: $fileSlug,
                monthLabel: $periodLabel,
                reportUrl: $periodInfo['report_url'],
                fileAttachments: $attachments,
                isTestSend: $isTestSend
            );

            $pending = Mail::to($validTo);
            if (! empty($validCc)) {
                $pending->cc($validCc);
            }
            $pending->send($mailable);

            Setting::set('monthly_report_email_last_sent_at', Carbon::now($tz)->toDateTimeString(), 'monthly_report_email');
            if (! $isTestSend) {
                Setting::set('monthly_report_email_last_sent_range', $rangeKey, 'monthly_report_email');
            }

            return [
                'ok' => true,
                'message' => "Monthly Work Summary for {$periodLabel} sent to ".implode(', ', $validTo).'.',
                'range_key' => $rangeKey,
                'period_label' => $periodLabel,
                'to' => $validTo,
                'cc' => $validCc,
                'attachments' => $attachmentLabels,
            ];
        } catch (\Throwable $e) {
            Log::error('Failed to send Monthly Work Summary email', [
                'range_key' => $rangeKey,
                'to' => $validTo,
                'cc' => $validCc,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'message' => 'Failed to send Monthly Work Summary email: '.$e->getMessage(),
                'range_key' => $rangeKey,
                'period_label' => $periodLabel,
                'to' => $validTo,
                'cc' => $validCc,
                'attachments' => $attachmentLabels,
            ];
        }
    }
}
