<?php

namespace App\Http\Requests\B2B;

use App\Rules\NoDisposableEmail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class SignupRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'email:rfc,dns', 'unique:users,email', new NoDisposableEmail],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'state_id' => ['nullable', 'integer', 'exists:states,id'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'type' => ['nullable', 'string'],
        ];
    }
}
