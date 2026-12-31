<?php

namespace App\Http\Requests;

use App\Models\Goal;
use App\Models\Milestone;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'category_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('user_id', $userId),
            ],

            'goal_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('goals', 'id')
                    ->where('user_id', $userId),
            ],

            'project_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('projects', 'id')
                    ->where('user_id', $userId),
            ],

            'milestone_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('milestones', 'id')
                    ->where('user_id', $userId),
            ],

            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'start_date' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'due_date' => [
                'sometimes',
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],

            'priority' => [
                'sometimes',
                'nullable',
                Rule::in(['low', 'medium', 'high', 'urgent']),
            ],

            'status' => [
                'sometimes',
                Rule::in([
                    'pending',
                    'in_progress',
                    'completed',
                    'cancelled',
                ]),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $task = $this->route('task');

            $goalId = $this->has('goal_id')
                ? $this->input('goal_id')
                : $task->goal_id;

            $projectId = $this->has('project_id')
                ? $this->input('project_id')
                : $task->project_id;

            $milestoneId = $this->has('milestone_id')
                ? $this->input('milestone_id')
                : $task->milestone_id;

            $goal = $goalId ? Goal::find($goalId) : null;
            $project = $projectId ? Project::find($projectId) : null;
            $milestone = $milestoneId ? Milestone::find($milestoneId) : null;

            $this->validateRelationships(
                $validator,
                $goal,
                $project,
                $milestone
            );
        });
    }

    private function validateRelationships(
        Validator $validator,
        ?Goal $goal,
        ?Project $project,
        ?Milestone $milestone
    ): void {
        if ($project && $goal && $project->goal_id !== $goal->id) {
            $validator->errors()->add(
                'project_id',
                'The selected project does not belong to the selected goal.'
            );
        }

        if ($milestone) {
            if ($milestone->goal_id && $goal?->id !== $milestone->goal_id) {
                $validator->errors()->add(
                    'goal_id',
                    'The selected milestone does not belong to the selected goal.'
                );
            }

            if ($milestone->project_id && $project?->id !== $milestone->project_id) {
                $validator->errors()->add(
                    'project_id',
                    'The selected milestone does not belong to the selected project.'
                );
            }

            if (
                $milestone->project_id &&
                $goal &&
                $project?->goal_id !== $goal->id
            ) {
                $validator->errors()->add(
                    'goal_id',
                    'The selected goal does not match the milestone project.'
                );
            }

            if (
                $milestone->goal_id &&
                $project &&
                $project->goal_id !== $milestone->goal_id
            ) {
                $validator->errors()->add(
                    'project_id',
                    'The selected project does not belong to the milestone goal.'
                );
            }
        }
    }
}
