<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'product_price' => ['required', 'integer'],
            'current_stock_quantity' => ['required', 'integer'],
            'minimum_order_quantity' => ['required', 'integer'],
            'front_image' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'images' => ['required', 'array'],
            'images.*' => ['required', 'image', 'max:2048'],
        ];
    }
}
