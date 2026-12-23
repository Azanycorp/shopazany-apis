<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BusinessInfoRequest extends FormRequest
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
            'first_name' => ['required', 'string'],
            'last_name' => ['required', 'string'],
            'business_location' => ['required', 'string'],
            'business_type' => ['required', 'string'],
            'identity_type' => ['required', 'string'],
            'file' => ['required', 'file', 'mimes:png,jpg,jpeg,pdf,docx,xlsx,xls', 'max:10240'],
        ];
    }
}
