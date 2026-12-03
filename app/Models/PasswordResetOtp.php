<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class PasswordResetOtp extends Model
{
    use HasFactory;

    protected $table = 'password_reset_otps';

    protected $fillable = [
        'email',
        'otp_hash',
        'reset_token',
        'attempts',
        'expires_at',
        'last_sent_at',
        'verified_at',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'verified_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    /**
     * Check if the OTP has expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Check if maximum attempts have been exceeded.
     */
    public function isLocked(): bool
    {
        return $this->attempts >= 5;
    }

    /**
     * Check if the given plain OTP matches the stored hash.
     */
    public function matches(string $plainOtp): bool
    {
        return Hash::check($plainOtp, $this->otp_hash);
    }

    /**
     * Determine if a resend is permitted (minimum 60-second cooldown).
     */
    public function canResend(): bool
    {
        if (! $this->last_sent_at) {
            return true;
        }

        return $this->last_sent_at->diffInSeconds(now(), false) >= 60;
    }

    /**
     * Get remaining cooldown seconds before resend is permitted.
     */
    public function resendCooldownSeconds(): int
    {
        if (! $this->last_sent_at) {
            return 0;
        }

        $elapsed = (int) $this->last_sent_at->diffInSeconds(now(), false);

        return max(0, 60 - $elapsed);
    }

    /**
     * Get remaining expiry seconds until code expires.
     */
    public function remainingExpirySeconds(): int
    {
        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }
}
