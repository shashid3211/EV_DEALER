<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('catalogue.manage') ?? false;
    }

    public function rules(): array
    {
        $model = $this->route('model');

        return [
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'required', 'alpha_dash', 'max:40',
                Rule::unique('vehicle_models', 'code')
                    ->where('brand_id', $this->input('brand_id'))
                    ->ignore($model),
            ],
            'vehicle_type' => ['required', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:3000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
