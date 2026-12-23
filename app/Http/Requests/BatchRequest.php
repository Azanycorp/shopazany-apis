<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BatchRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'origin_hub' => ['required', 'string', 'max:255'],
            'items_count' => ['required', 'numeric', 'min:0'],
            'destination_hub' => ['required', 'string', 'max:255'],
            'weight' => ['required', 'numeric', 'min:0'],
            'priority' => ['required', 'in:low,medium,high'],
            'shipment_ids' => ['required', 'array'],
            'shipment_ids.*' => ['required', 'integer', 'exists:shippments,id'],
        ];
    }
}
