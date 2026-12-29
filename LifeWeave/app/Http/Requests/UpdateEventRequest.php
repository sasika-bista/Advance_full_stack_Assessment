<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'user_location_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('user_locations', 'id')
                    ->where('user_id', $userId),
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'start_at' => [
                'sometimes',
                'required',
                'date',
            ],

            'end_at' => [
                'sometimes',
                'required',
                'date',
            ],

            'recurrence_frequency' => [
                'sometimes',
                'nullable',
                Rule::in(['daily', 'weekly', 'monthly']),
            ],

            'recurrence_interval' => [
                'sometimes',
                'integer',
                'min:1',
            ],

            'recurrence_days' => [
                'sometimes',
                'nullable',
                'array',
                'min:1',
            ],

            'recurrence_days.*' => [
                'required',
                'string',
                'distinct',
                Rule::in([
                    'monday',
                    'tuesday',
                    'wednesday',
                    'thursday',
                    'friday',
                    'saturday',
                    'sunday',
                ]),
            ],

            'recurrence_until' => [
                'sometimes',
                'nullable',
                'date',
            ],
        ];
    }
}
