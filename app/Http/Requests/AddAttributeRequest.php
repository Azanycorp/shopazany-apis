<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AddAttributeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'attributes' => ['required', 'array'],
            'attributes.*.name' => ['required', 'string', 'max:100'],
            'attributes.*.values' => ['required', 'array'],
            'attributes.*.use_for_variation' => ['required', 'boolean'],
        ];
    }
}
