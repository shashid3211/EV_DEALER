<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('vehicles.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'colour_id' => ['nullable', 'integer', Rule::exists('colours', 'id')->where('is_active', true)],
            'motor_serial_number' => ['nullable', 'string', 'max:100'],
            'manufacturing_month' => ['nullable', 'integer', 'between:1,12'],
            'manufacturing_year' => ['nullable', 'integer', 'between:2000,2100'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
