<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('leads.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'source' => ['nullable', 'string', 'max:50'],
            'interested_vehicle_variant_id' => ['nullable', 'integer', 'exists:vehicle_variants,id'],
            'expected_purchase_date' => ['nullable', 'date', 'after_or_equal:today'],
            'budget_min' => ['nullable', 'numeric', 'min:0'],
            'budget_max' => ['nullable', 'numeric', 'gte:budget_min'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
