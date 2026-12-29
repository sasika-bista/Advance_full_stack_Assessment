<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'goal_id' => [
                'sometimes',
                'nullable',
                'required_without:project_id',
                'prohibited_with:project_id',
                'integer',
                Rule::exists('goals', 'id')
                    ->where('user_id', $this->user()->id),
            ],

            'project_id' => [
                'sometimes',
                'nullable',
                'required_without:goal_id',
                'prohibited_with:goal_id',
                'integer',
                Rule::exists('projects', 'id')
                    ->where('user_id', $this->user()->id),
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

            'due_date' => [
                'nullable',
                'date',
            ],

            'status' => [
                'sometimes',
                Rule::in([
                    'not_started',
                    'in_progress',
                    'completed',
                ]),
            ],
        ];
    }
}
