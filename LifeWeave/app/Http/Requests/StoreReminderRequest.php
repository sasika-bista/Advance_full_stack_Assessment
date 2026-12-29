<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\Validator;

class StoreReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'task_id' => [
                'required',
                'integer',
                Rule::exists('tasks', 'id')
                    ->where('user_id', $userId),
            ],

            'type' => [
                'required',
                Rule::in(['time', 'location']),
            ],

            'trigger_mode' => [
                'nullable',
                Rule::in(['exact', 'relative']),
            ],

            'trigger_at' => [
                'nullable',
                'date',
            ],

            'offset_minutes' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'user_location_id' => [
                'nullable',
                'integer',
                Rule::exists('user_locations', 'id')
                    ->where('user_id', $userId),
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $type = $this->input('type');
            $mode = $this->input('trigger_mode');

            if ($type === 'time') {
                if (! in_array($mode, ['exact', 'relative'], true)) {
                    $validator->errors()->add(
                        'trigger_mode',
                        'Time reminders require an exact or relative trigger mode.'
                    );
                }

                if ($mode === 'exact' && ! $this->filled('trigger_at')) {
                    $validator->errors()->add(
                        'trigger_at',
                        'Exact reminders require a trigger date and time.'
                    );
                }

                if ($mode === 'relative' && ! $this->filled('offset_minutes')) {
                    $validator->errors()->add(
                        'offset_minutes',
                        'Relative reminders require an offset in minutes.'
                    );
                }

                if ($this->filled('user_location_id')) {
                    $validator->errors()->add(
                        'user_location_id',
                        'Time reminders cannot have a saved location.'
                    );
                }
            }

            if ($type === 'location') {
                if (! $this->filled('user_location_id')) {
                    $validator->errors()->add(
                        'user_location_id',
                        'Location reminders require a saved location.'
                    );
                }

                if (
                    $this->filled('trigger_mode') ||
                    $this->filled('trigger_at') ||
                    $this->filled('offset_minutes')
                ) {
                    $validator->errors()->add(
                        'trigger_mode',
                        'Location reminders cannot have time trigger settings.'
                    );
                }
            }
        });
    }
}