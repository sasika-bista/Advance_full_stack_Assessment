<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateJournalEntryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'max:255',
            ],
            'content' => [
                'required',
                'string',
            ],
            'entry_date' =>[
                'required',
                'date',
            ],
            'mood' => [
                'nullable',
                'string',
                'max:50',
            ],
            'tags' => [
                'sometimes',
                'nullable',
                'array',
            ],
            'tasgs.*' => [
                'integer',
                'distinct',
                Rule::exists('tags','id')
                    ->where('user_id', $this->user()->id),
            ],

        ];
    }
}
