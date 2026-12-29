<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'location_id' => [
                'required',
                'integer',
                'exists:locations,id',
                Rule::unique('user_locations', 'location_id')
                    ->where('user_id', $userId),
            ],

            'label' => [
                'required',
                'string',
                'max:100',
            ],
        ];
    }
}
