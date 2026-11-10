<?php

namespace App\Models;

use App\Services\AvatarService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'employee_id',
        'full_name',
        'email',
        'phone',
        'address',
        'job_position',
        'joining_date',
        'assigned_shift_id',
        'status',
        'annual_leave_quota',
        'sick_leave_quota',
        'casual_leave_quota',
        'profile_photo',
    ];

    protected $casts = [
        'joining_date' => 'date',
        'annual_leave_quota' => 'integer',
        'sick_leave_quota' => 'integer',
        'casual_leave_quota' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'assigned_shift_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function overtimes(): HasMany
    {
        return $this->hasMany(Overtime::class);
    }

    public function shiftHistory(): HasMany
    {
        return $this->hasMany(EmployeeShift::class);
    }

    public function extraWorks(): HasMany
    {
        return $this->hasMany(ExtraWork::class);
    }

    public function ledProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'leader_id');
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function salaryStructure(): HasOne
    {
        return $this->hasOne(EmployeeSalaryStructure::class);
    }

    public function salaryRevisions(): HasMany
    {
        return $this->hasMany(SalaryRevision::class)->latest();
    }

    public function salaryAdjustments(): HasMany
    {
        return $this->hasMany(SalaryAdjustment::class);
    }

    public function payrollRecords(): HasMany
    {
        return $this->hasMany(PayrollRecord::class);
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function getBasicSalaryAttribute(): float
    {
        return (float) ($this->salaryStructure?->basic_salary ?? 0.0);
    }

    public function getUsedLeaveDaysAttribute(): float
    {
        return (float) $this->leaveRequests()
            ->where('status', 'approved')
            ->whereYear('start_date', date('Y'))
            ->sum('days');
    }

    public function getTotalLeaveQuotaAttribute(): int
    {
        return $this->annual_leave_quota + $this->sick_leave_quota + $this->casual_leave_quota;
    }

    public function getRemainingLeaveDaysAttribute(): float
    {
        return max(0, $this->total_leave_quota - $this->used_leave_days);
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->profile_photo && file_exists(public_path('uploads/'.$this->profile_photo))) {
            return asset('uploads/'.$this->profile_photo);
        }

        return AvatarService::createSvgDataUri($this->full_name);
    }

    public function getDefaultAvatarUrlAttribute(): string
    {
        return AvatarService::createSvgDataUri($this->full_name);
    }
}
