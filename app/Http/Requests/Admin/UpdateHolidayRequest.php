<?php

namespace App\Http\Requests\Admin;

use App\Models\Holiday;
use App\Services\HolidayService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHolidayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'type' => ['required', 'string', 'in:public,company,special'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'string', 'in:active,inactive'],
            'confirm_overlap' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The holiday name is required.',
            'type.required' => 'Please select a valid holiday type.',
            'type.in' => 'Holiday type must be Public, Company, or Special Holiday.',
            'start_date.required' => 'The start date is required.',
            'end_date.required' => 'The end date is required.',
            'end_date.after_or_equal' => 'The end date cannot be earlier than the start date.',
            'status.in' => 'Status must be either Active or Inactive.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('start_date') && $this->filled('end_date')) {
                $holidayId = $this->route('holiday') instanceof Holiday
                    ? $this->route('holiday')->id
                    : (int) $this->route('holiday');

                $startStr = Carbon::parse($this->input('start_date'))->toDateString();
                $endStr = Carbon::parse($this->input('end_date'))->toDateString();

                if ($this->filled('name')) {
                    $duplicateExists = Holiday::where('id', '!=', $holidayId)
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($this->input('name')))])
                        ->whereDate('start_date', $startStr)
                        ->whereDate('end_date', $endStr)
                        ->exists();

                    if ($duplicateExists) {
                        $validator->errors()->add(
                            'name',
                            'A duplicate holiday record with this exact name and date range already exists.'
                        );

                        return;
                    }
                }

                if ($this->input('status') === Holiday::STATUS_ACTIVE && ! $this->boolean('confirm_overlap')) {
                    $holidayService = app(HolidayService::class);
                    $overlap = $holidayService->checkOverlap($startStr, $endStr, $holidayId);

                    if ($overlap) {
                        $overlapRange = $overlap->formatted_period;
                        $validator->errors()->add(
                            'start_date',
                            "These dates overlap with an existing holiday period ({$overlap->name}: {$overlapRange}). Please review the existing holiday before proceeding."
                        );
                        $validator->errors()->add('overlap_detected', $overlap->id);
                    }
                }
            }
        });
    }
}
