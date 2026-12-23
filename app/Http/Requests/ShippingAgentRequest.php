<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ShippingAgentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'max:255'],
            'type' => ['required', 'in:local,international'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'country_ids' => ['required', 'array'],
            'account_email' => ['required', 'email'],
            'account_password' => ['required'],
            'api_live_key' => ['required', 'max:200'],
            'api_test_key' => ['required', 'max:200'],
            'status' => ['required', 'in:live,test'],
        ];

    }
}
