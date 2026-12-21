<?php

namespace App\Models;

use App\Models\Finance\Company;
use App\Notifications\ResetPasswordNotification;
use App\Services\AvatarService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_super_admin',
        'phone',
        'avatar',
        'status',
        'email_verified_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_super_admin' => 'boolean',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->role === 'super_admin') {
                $user->is_super_admin = true;
            } elseif ($user->isDirty('role') && $user->role !== 'super_admin') {
                $user->is_super_admin = false;
            } elseif ((bool) $user->is_super_admin && $user->role === 'admin') {
                $user->role = 'super_admin';
            }
        });
    }

    public function sentInvitations(): HasMany
    {
        return $this->hasMany(UserInvitation::class, 'invited_by');
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin'], true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin' || ($this->isAdmin() && (bool) $this->is_super_admin);
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    public function isEmployee(): bool
    {
        return $this->role === 'employee';
    }

    public function dashboardRoute(): string
    {
        if ($this->isSuperAdmin()) {
            return route('super_admin.dashboard');
        }
        if ($this->isAdmin()) {
            return route('admin.dashboard');
        }
        if ($this->isStaff()) {
            return route('staff.dashboard');
        }

        return route('employee.dashboard');
    }

    public function getFirstNameAttribute(): string
    {
        $name = trim($this->name ?? '');
        if ($name === '') {
            return 'User';
        }

        return explode(' ', $name)[0];
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'super_admin' => 'Super Admin',
            'admin' => 'Admin',
            'staff' => 'Staff',
            'employee' => 'Employee',
            default => ucfirst(str_replace('_', ' ', (string) $this->role)),
        };
    }

    public function isProjectLeader(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->employee ? $this->employee->ledProjects()->exists() : false;
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function staff(): HasOne
    {
        return $this->hasOne(Staff::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(SystemNotification::class);
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar && file_exists(public_path('uploads/'.$this->avatar))) {
            return asset('uploads/'.$this->avatar);
        }

        return AvatarService::createSvgDataUri($this->name);
    }

    public function getDefaultAvatarUrlAttribute(): string
    {
        return AvatarService::createSvgDataUri($this->name);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_user')
            ->withPivot('role')
            ->withTimestamps();
    }
}
