<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $this->user()?->can('updateStatus', $task) || false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:backlog,to_do,in_progress,blocked,in_review,revision_required,completed,cancelled'],
            'progress_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'explanation' => ['nullable', 'string', 'max:1000'],
            'blocker_reason' => ['nullable', 'string', 'max:1000'],
            'review_notes' => ['nullable', 'string', 'max:1000'],
            'actual_hours' => ['nullable', 'numeric', 'min:0', 'max:9999'],
        ];
    }
}
