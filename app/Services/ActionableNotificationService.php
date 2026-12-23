<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Support\Collection;

class ActionableNotificationService
{
    public const SUBMITTED_TYPES = [
        'wfh_submitted',
        'extra_work_submitted',
        'leave_submitted',
        'overtime_submitted',
        'late_arrival_submitted',
    ];

    /**
     * Notify authorized approvers (admins & super admins) of a pending actionable request,
     * avoiding duplicate unread notifications for the same request.
     *
     * @param  array<string, mixed>  $extraData
     */
    public function notifyApprovers(
        string $requestType,
        int $requestId,
        string $type,
        string $title,
        string $message,
        string $icon = 'bell',
        array $extraData = []
    ): void {
        $approvers = $this->resolveApprovers($requestType);

        foreach ($approvers as $approver) {
            $exists = SystemNotification::query()
                ->where('user_id', $approver->id)
                ->where('type', $type)
                ->where('data->request_type', $requestType)
                ->where('data->request_id', $requestId)
                ->exists();

            if ($exists) {
                continue;
            }

            SystemNotification::create([
                'user_id' => $approver->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'icon' => $icon,
                'is_read' => false,
                'data' => array_merge($extraData, [
                    'request_type' => $requestType,
                    'request_id' => $requestId,
                    'actionable' => true,
                ]),
            ]);
        }
    }

    /**
     * Resolve pending-action notifications for a completed (approved, rejected, or cancelled) request
     * across all recipients. Preserves records in notification history for auditing while
     * immediately removing them from the pending-action badge count.
     */
    public function completeRequestNotifications(
        string $requestType,
        int $requestId,
        ?Employee $employee = null,
        ?string $dateText = null,
        string $resolvedStatus = 'completed',
        ?string $resolvedBy = null
    ): int {
        $expectedType = match ($requestType) {
            'wfh' => 'wfh_submitted',
            'extra_work' => 'extra_work_submitted',
            'leave' => 'leave_submitted',
            'overtime' => 'overtime_submitted',
            'late_arrival' => 'late_arrival_submitted',
            default => null,
        };

        $approverName = $resolvedBy ?? auth()->user()?->name ?? 'System';
        $resolvedAt = now('Asia/Colombo')->toIso8601String();
        $updated = 0;

        $records = SystemNotification::query()
            ->whereIn('type', self::SUBMITTED_TYPES)
            ->where('data->request_type', $requestType)
            ->where('data->request_id', $requestId)
            ->get();

        foreach ($records as $record) {
            $data = is_array($record->data) ? $record->data : [];
            $data['actionable'] = false;
            $data['resolved'] = true;
            $data['resolved_status'] = $resolvedStatus;
            $data['resolved_by'] = $approverName;
            $data['resolved_at'] = $resolvedAt;

            $record->update([
                'is_read' => true,
                'data' => $data,
            ]);
            $updated++;
        }

        // Fallback cleanup for any legacy actionable notification created without structured data
        if ($expectedType && $employee && $dateText) {
            $legacyRecords = SystemNotification::query()
                ->where('type', $expectedType)
                ->whereNull('data')
                ->where('title', 'like', '%'.$employee->full_name.'%')
                ->where('message', 'like', '%'.$dateText.'%')
                ->get();

            foreach ($legacyRecords as $record) {
                $record->update([
                    'is_read' => true,
                    'data' => [
                        'request_type' => $requestType,
                        'request_id' => $requestId,
                        'actionable' => false,
                        'resolved' => true,
                        'resolved_status' => $resolvedStatus,
                        'resolved_by' => $approverName,
                        'resolved_at' => $resolvedAt,
                    ],
                ]);
                $updated++;
            }
        }

        return $updated;
    }

    /**
     * Resolve the direct link to the corresponding request management page for the viewer's role.
     */
    public static function resolveActionUrl(?string $requestType, ?string $role = null): string
    {
        $isEmployee = $role === 'employee';
        $isStaff = $role === 'staff';

        return match ($requestType) {
            'wfh' => route('work-from-home.index'),
            'extra_work' => $isEmployee
                ? route('employee.extra-work.index')
                : ($isStaff ? route('staff.extra-work.index') : route('admin.extra-work.index')),
            'leave' => $isEmployee
                ? route('employee.leave.index')
                : route('admin.leave.index'),
            'overtime' => route('admin.overtime.index'),
            'late_arrival' => $isEmployee
                ? route('employee.late-arrival-requests.index')
                : route('admin.late-arrival-requests.index'),
            default => route('notifications.index'),
        };
    }

    /**
     * Resolve authorized approvers for a request category.
     *
     * @return Collection<int, User>
     */
    protected function resolveApprovers(string $requestType): Collection
    {
        return User::query()
            ->where('status', 'active')
            ->where(function ($q) {
                $q->where('role', 'admin')
                    ->orWhere('role', 'super_admin')
                    ->orWhere('is_super_admin', true);
            })
            ->get()
            ->unique('id')
            ->values();
    }
}
