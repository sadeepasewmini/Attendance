<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;

class PasswordChangeOtp extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'password_change_otps';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'otp_hash',
        'pending_password_hash',
        'expires_at',
        'attempts',
        'max_attempts',
        'last_sent_at',
        'verified_at',
        'ip_address',
        'user_agent',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'otp_hash',
        'pending_password_hash',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'expires_at' => 'datetime',
        'last_sent_at' => 'datetime',
        'verified_at' => 'datetime',
        'attempts' => 'integer',
        'max_attempts' => 'integer',
    ];

    /**
     * The user associated with this OTP request.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope to only query active (unverified, unexpired, within attempts limit) OTPs.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('verified_at')
            ->where('expires_at', '>', Carbon::now())
            ->whereColumn('attempts', '<', 'max_attempts');
    }

    /**
     * Check if the OTP has expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }

    /**
     * Check if the maximum verification attempts have been reached.
     */
    public function hasExceededAttempts(): bool
    {
        return $this->attempts >= $this->max_attempts;
    }

    /**
     * Check if the OTP is currently valid for verification.
     */
    public function isValid(): bool
    {
        return $this->verified_at === null && ! $this->isExpired() && ! $this->hasExceededAttempts();
    }

    /**
     * Check if a resend request is permitted (60 seconds cooldown).
     */
    public function canResend(): bool
    {
        if ($this->last_sent_at === null) {
            return true;
        }

        return $this->last_sent_at->copy()->addSeconds(60)->isPast();
    }

    /**
     * Get remaining cooldown seconds before a resend is permitted.
     */
    public function secondsUntilResend(): int
    {
        if ($this->canResend()) {
            return 0;
        }

        return max(0, (int) Carbon::now()->diffInSeconds($this->last_sent_at->copy()->addSeconds(60), false));
    }

    /**
     * Get remaining expiration seconds for the active OTP.
     */
    public function remainingSeconds(): int
    {
        if ($this->isExpired()) {
            return 0;
        }

        return max(0, (int) Carbon::now()->diffInSeconds($this->expires_at, false));
    }

    /**
     * Remaining incorrect attempts allowed before the OTP is invalidated.
     */
    public function remainingAttempts(): int
    {
        return max(0, $this->max_attempts - $this->attempts);
    }

    /**
     * Verify whether the supplied plain OTP matches the stored hash.
     */
    public function verify(string $plainOtp): bool
    {
        return Hash::check($plainOtp, $this->otp_hash);
    }
}
