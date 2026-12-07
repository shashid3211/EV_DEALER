<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('procurement.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'order_date' => ['required', 'date'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.vehicle_variant_id' => ['nullable', 'integer', 'exists:vehicle_variants,id'],
            'items.*.spare_part_id' => ['nullable', 'integer', 'exists:spare_parts,id'],
            'items.*.description' => ['required', 'string', 'max:240'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3', 'max:1000000'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            foreach ((array) $this->input('items', []) as $index => $item) {
                $hasVehicle = ! empty($item['vehicle_variant_id']);
                $hasPart = ! empty($item['spare_part_id']);
                if ($hasVehicle === $hasPart) {
                    $validator->errors()->add("items.{$index}.vehicle_variant_id", 'Select exactly one vehicle variant or spare part for each purchase line.');
                }
            }
        });
    }

}
