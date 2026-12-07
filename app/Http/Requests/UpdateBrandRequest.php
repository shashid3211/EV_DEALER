<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('catalogue.manage') ?? false;
    }

    public function rules(): array
    {
        $brand = $this->route('brand');

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('brands', 'name')->ignore($brand)],
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique('brands', 'code')->ignore($brand)],
            'description' => ['nullable', 'string', 'max:3000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
