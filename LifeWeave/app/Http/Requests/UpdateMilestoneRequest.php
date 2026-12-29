<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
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
                'integer',
                Rule::exists('goals', 'id')
                    ->where('user_id', $this->user()->id),
            ],

            'project_id' => [
                'sometimes',
                'nullable',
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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $milestone = $this->route('milestone');

            $goalId = $this->has('goal_id')
                ? $this->input('goal_id')
                : $milestone->goal_id;

            $projectId = $this->has('project_id')
                ? $this->input('project_id')
                : $milestone->project_id;

            $hasGoal = ! empty($goalId);
            $hasProject = ! empty($projectId);

            if ($hasGoal === $hasProject) {
                $validator->errors()->add(
                    'goal_id',
                    'A milestone must belong to either a goal or a project, but not both.'
                );
            }
        });
    }
}
