<?php

namespace App\Http\Requests;

use App\Models\Habit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHabitLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'habit_id' => [
                'required',
                'integer',
                Rule::exists('habits', 'id')
                    ->where('user_id', $this->user()->id),
            ],

            'log_date' => [
                'required',
                'date',
            ],

            'status' => [
                'required',
                Rule::in(['completed', 'missed']),
            ],
        ];
    }
}
