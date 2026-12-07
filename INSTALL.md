# Monthly Work Summary Email — Installation & Setup

## 1. Install PDF Dependency (Already Included in This Repo)

If deploying to an environment without `dompdf`, install it via Composer:

```bash
composer require barryvdh/laravel-dompdf
```

*(If `dompdf` is not installed, the Settings page displays a warning and automated emails automatically fall back to attaching the CSV report.)*

## 2. Configure Mail & Timezone

Verify your `.env` mail settings (`MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`) and `APP_TIMEZONE` (defaults to `Asia/Colombo`).

## 3. Enable Laravel Scheduler Cron

Add the standard Laravel cron entry on your server so `report:send-monthly` runs at the configured time:

```cron
* * * * * cd /path/to/Attendance && php artisan schedule:run >> /dev/null 2>&1
```

## 4. Configure Recipients & Schedule in the App

1. Sign in as a **System Admin** (`role = admin`).
2. Open **Settings → Monthly Report Email** (`/admin/settings/monthly-report-email`).
3. Toggle **Enable Automated Email** on.
4. Enter comma-separated **To** (required, max 10) and **CC** (optional, max 10) email addresses.
5. Choose **Date Period** (`Previous month`, `This month so far`, or `Last 30 days`), **Day of Month** (`1–28`), **Send Time** (`HH:MM` in app timezone), and **Attachment Format** (`Both`, `PDF Only`, or `CSV Only`).
6. Click **Save Settings**, then optionally click **Send Now** to send a test email for the saved period.

## 5. Manual CLI Execution

```bash
# Send previous month's report (respects enabled flag, day of month, and duplicate guard)
php artisan report:send-monthly

# Force-send a specific month
php artisan report:send-monthly --month=2026-11 --force
```
