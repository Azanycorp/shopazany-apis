<?php

namespace App\Http\Requests;

use App\Rules\NoDisposableEmail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AdminUserRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:240'],
            'last_name' => ['required', 'string', 'max:240'],
            'phone_number' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email:rfc,dns', 'unique:admins,email', new NoDisposableEmail],
        ];
    }
}
