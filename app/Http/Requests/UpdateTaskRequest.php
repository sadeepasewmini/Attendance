<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $this->user()?->can('update', $task) || $this->user()?->isAdmin() || false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'exists:employees,id'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'status' => ['required', 'in:backlog,to_do,in_progress,blocked,in_review,revision_required,completed,cancelled'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'estimated_hours' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'actual_hours' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'progress_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'blocker_reason' => ['nullable', 'string'],
            'review_notes' => ['nullable', 'string'],
            'dependencies' => ['nullable', 'array'],
            'dependencies.*' => ['exists:tasks,id'],
        ];
    }
}
