<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('catalogue.manage') ?? false;
    }

    public function rules(): array
    {
        $variant = $this->route('variant');

        return [
            'vehicle_model_id' => ['required', 'integer', 'exists:vehicle_models,id'],
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'required', 'alpha_dash', 'max:40',
                Rule::unique('vehicle_variants', 'code')
                    ->where('vehicle_model_id', $this->input('vehicle_model_id'))
                    ->ignore($variant),
            ],
            'battery_capacity_kwh' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'claimed_range_km' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'motor_power_kw' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'ex_showroom_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'specifications' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
