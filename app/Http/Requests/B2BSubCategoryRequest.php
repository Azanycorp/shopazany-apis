<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class B2BSubCategoryRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:b2b_product_categories,id'],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', Rule::in(['b2b', 'agriecom_b2b'])],
        ];
    }
}
