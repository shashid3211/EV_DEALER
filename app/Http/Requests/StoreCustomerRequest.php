<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('customers.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'customer_type' => ['required', Rule::in(['individual', 'business'])],
            'first_name' => ['required_if:customer_type,individual', 'nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'business_name' => ['required_if:customer_type,business', 'nullable', 'string', 'max:180'],
            'phone' => ['required', 'string', 'max:20'],
            'alternate_phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:190'],
            'gstin' => ['nullable', 'string', 'size:15'],
            'pan_number' => ['nullable', 'string', 'size:10'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
