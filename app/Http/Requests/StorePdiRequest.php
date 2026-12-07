<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePdiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('delivery.pdi.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'sales_order_id' => ['required', 'integer', 'exists:sales_orders,id'],
            'pdi_template_id' => ['required', 'integer', 'exists:pdi_templates,id'],
            'overall_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
