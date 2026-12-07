<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreGoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('procurement.receive') ?? false;
    }

    public function rules(): array
    {
        return [
            'received_at' => ['required', 'date'],
            'delivery_note_number' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_order_item_id' => ['required', 'integer', 'exists:purchase_order_items,id'],
            'items.*.vehicles' => ['nullable', 'array', 'min:1'],
            'items.*.vehicles.*.chassis_number' => ['required_with:items.*.vehicles', 'string', 'max:80', 'distinct', 'unique:vehicles,chassis_number'],
            'items.*.vehicles.*.vin' => ['nullable', 'string', 'max:80', 'distinct', 'unique:vehicles,vin'],
            'items.*.vehicles.*.motor_serial_number' => ['nullable', 'string', 'max:100'],
            'items.*.vehicles.*.colour_id' => ['nullable', 'integer', 'exists:colours,id'],
            'items.*.vehicles.*.stock_location_id' => ['required_with:items.*.vehicles', 'integer', 'exists:stock_locations,id'],
            'items.*.vehicles.*.manufacturing_month' => ['nullable', 'integer', 'between:1,12'],
            'items.*.vehicles.*.manufacturing_year' => ['nullable', 'integer', 'between:2000,2100'],
            'items.*.parts' => ['nullable', 'array'],
            'items.*.parts.quantity_received' => ['required_with:items.*.parts', 'numeric', 'gt:0', 'decimal:0,3'],
            'items.*.parts.part_location_id' => ['required_with:items.*.parts', 'integer', 'exists:part_locations,id'],
            'items.*.parts.part_bin_id' => ['nullable', 'integer', 'exists:part_bins,id'],
            'items.*.parts.remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            foreach ((array) $this->input('items', []) as $index => $item) {
                $hasVehicles = ! empty($item['vehicles']);
                $hasParts = ! empty($item['parts']);
                if ($hasVehicles === $hasParts) {
                    $validator->errors()->add("items.{$index}", 'Provide either serialized vehicle details or a spare-parts receipt quantity, not both.');
                }
            }
        }];
    }
}
