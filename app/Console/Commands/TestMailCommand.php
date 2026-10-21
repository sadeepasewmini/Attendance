<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TestMailCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mail:test 
                            {email? : Recipient email address to send test message}
                            {--mailer= : The mailer to test (defaults to default mailer)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Safely test SMTP connectivity and email delivery without exposing sensitive credentials';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $mailer = $this->option('mailer') ?: config('mail.default', 'smtp');
        $smtpConfig = config("mail.mailers.{$mailer}", []);

        $this->info('====================================================');
        $this->info('   Laravel Mail / SMTP Connectivity Diagnostics     ');
        $this->info('====================================================');

        // Safely mask username and password
        $rawUsername = $smtpConfig['username'] ?? null;
        $rawPassword = $smtpConfig['password'] ?? null;

        $maskedUsername = $this->maskUsername($rawUsername);
        $maskedPassword = ! empty($rawPassword)
            ? '[CONFIGURED ('.strlen((string) $rawPassword).' chars)]'
            : '<fg=yellow>[NOT SET]</>';

        $this->table(
            ['Configuration Option', 'Configured Value'],
            [
                ['Default Mailer', $mailer],
                ['Transport Driver', $smtpConfig['transport'] ?? 'N/A'],
                ['SMTP Host', $smtpConfig['host'] ?? 'N/A'],
                ['SMTP Port', $smtpConfig['port'] ?? 'N/A'],
                ['Encryption / Scheme', ($smtpConfig['encryption'] ?? $smtpConfig['scheme'] ?? null) ?: 'auto / STARTTLS'],
                ['From Address', config('mail.from.address') ?? 'N/A'],
                ['From Name', config('mail.from.name') ?? 'N/A'],
                ['Username (Masked)', $maskedUsername],
                ['Password (Protected)', $maskedPassword],
            ]
        );

        $recipient = $this->argument('email');
        if (! $recipient) {
            $recipient = config('mail.from.address');
            $this->comment("No recipient specified. Using default sender address: <fg=cyan>{$recipient}</>");
        }

        if (empty($recipient) || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->error('Please provide a valid recipient email address (e.g. php artisan mail:test user@company.com).');

            return Command::FAILURE;
        }

        if ($mailer === 'smtp' && (empty($rawUsername) || empty($rawPassword))) {
            $this->warn('Notice: MAIL_USERNAME and/or MAIL_PASSWORD are empty in your environment configuration.');
            $this->warn('If using Gmail or authenticated SMTP, ensure credentials are set in your .env file.');
        }

        $this->line('');
        $this->info("Attempting to dispatch test email to: <fg=cyan>{$recipient}</> via [{$mailer}]...");

        $startTime = microtime(true);

        try {
            Mail::mailer($mailer)->send([], [], function (Message $message) use ($recipient) {
                $appName = config('app.name', 'Employee Attendance Dashboard');
                $message->to($recipient)
                    ->subject("SMTP Connection Test — {$appName}")
                    ->html(
                        '<div style="font-family: Arial, sans-serif; padding: 20px; color: #1e293b; background-color: #f8fafc; border-radius: 8px;">'
                        .'<h2 style="color: #0f172a; margin-top: 0;">SMTP Delivery Successful</h2>'
                        .'<p>This is an automated test message sent from <strong>'.e($appName).'</strong>.</p>'
                        .'<p>If you are seeing this email, your Laravel SMTP transport is configured correctly and functioning as expected.</p>'
                        .'<hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">'
                        .'<p style="font-size: 12px; color: #64748b;">Timestamp: '.now()->toIso8601String().' | Environment: '.e(app()->environment()).'</p>'
                        .'</div>'
                    );
            });

            $duration = round(microtime(true) - $startTime, 2);

            $this->info("✓ Success! Test email delivered successfully to [{$recipient}] in {$duration}s.");
            $this->line('');

            return Command::SUCCESS;
        } catch (Throwable $e) {
            $duration = round(microtime(true) - $startTime, 2);

            $this->line('');
            $this->error("✗ SMTP Connection / Delivery Failed after {$duration}s!");
            $this->line('');
            $this->error('Error Message: '.$e->getMessage());
            $this->line('');
            $this->comment('--- Diagnostic & Troubleshooting Guide ---');

            $host = $smtpConfig['host'] ?? '';
            if (str_contains($host, 'gmail.com')) {
                $this->line('1. Gmail requires a 16-character App Password (not your personal Google account password).');
                $this->line('   Create one at: https://myaccount.google.com/apppasswords (requires 2-Step Verification enabled).');
                $this->line('2. Ensure MAIL_PORT=587 and MAIL_ENCRYPTION=tls (or MAIL_PORT=465 and MAIL_ENCRYPTION=ssl).');
            } else {
                $this->line('1. Verify your SMTP host and port are reachable from your server network.');
                $this->line('2. Ensure outbound ports (587 or 465) are not blocked by firewall or ISP rules.');
                $this->line('3. Check username, password, and encryption parameters in .env.');
            }

            return Command::FAILURE;
        }
    }

    /**
     * Safely mask an email or username string.
     */
    protected function maskUsername(?string $username): string
    {
        if (empty($username)) {
            return '<fg=yellow>[NOT SET]</>';
        }

        if (filter_var($username, FILTER_VALIDATE_EMAIL)) {
            $parts = explode('@', $username);
            $name = $parts[0];
            $domain = $parts[1] ?? '';
            $maskedName = strlen($name) > 2
                ? substr($name, 0, 2).str_repeat('*', max(1, strlen($name) - 2))
                : $name.'*';

            return $maskedName.'@'.$domain;
        }

        return strlen($username) > 3
            ? substr($username, 0, 2).str_repeat('*', strlen($username) - 2)
            : '***';
    }
}
