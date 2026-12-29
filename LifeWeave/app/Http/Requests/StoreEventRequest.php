<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRequest extends FormRequest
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
                'required',
                'date',
            ],

            'end_at' => [
                'required',
                'date',
                'after:start_at',
            ],

            'recurrence_frequency' => [
                'nullable',
                Rule::in(['daily', 'weekly', 'monthly']),
            ],

            'recurrence_interval' => [
                'sometimes',
                'integer',
                'min:1',
            ],

            'recurrence_days' => [
                Rule::requiredIf(
                    $this->input('recurrence_frequency') === 'weekly'
                ),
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
                'nullable',
                'date',
                'after_or_equal:start_at',
            ],
        ];
    }
}
