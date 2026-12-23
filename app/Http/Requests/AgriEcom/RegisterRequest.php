<?php

namespace App\Http\Requests\AgriEcom;

use App\Rules\NoDisposableEmail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email', new NoDisposableEmail],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
