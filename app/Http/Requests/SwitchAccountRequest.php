<?php

namespace App\Http\Requests;

use App\Enum\UserType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SwitchAccountRequest extends FormRequest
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
            'type' => [
                'required',
                'string',
                Rule::in([UserType::CUSTOMER, UserType::SELLER, UserType::AGRIECOM_SELLER]),
            ],
        ];
    }
}
