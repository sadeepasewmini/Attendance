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
     * Remove pending-action notifications for a completed (approved, rejected, or cancelled) request
     * across all recipients, without touching unrelated or other pending notifications.
     */
    public function completeRequestNotifications(
        string $requestType,
        int $requestId,
        ?Employee $employee = null,
        ?string $dateText = null
    ): int {
        $expectedType = match ($requestType) {
            'wfh' => 'wfh_submitted',
            'extra_work' => 'extra_work_submitted',
            'leave' => 'leave_submitted',
            'overtime' => 'overtime_submitted',
            'late_arrival' => 'late_arrival_submitted',
            default => null,
        };

        $deleted = SystemNotification::query()
            ->whereIn('type', self::SUBMITTED_TYPES)
            ->where('data->request_type', $requestType)
            ->where('data->request_id', $requestId)
            ->delete();

        // Fallback cleanup for any legacy actionable notification created without structured data
        if ($expectedType && $employee && $dateText) {
            $legacyQuery = SystemNotification::query()
                ->where('type', $expectedType)
                ->whereNull('data')
                ->where('title', 'like', '%'.$employee->full_name.'%')
                ->where('message', 'like', '%'.$dateText.'%');

            $deleted += $legacyQuery->delete();
        }

        return $deleted;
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
