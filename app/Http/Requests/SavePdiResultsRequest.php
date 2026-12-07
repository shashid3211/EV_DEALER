<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePdiResultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('delivery.pdi.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'results' => ['required', 'array', 'min:1'],
            'results.*.pdi_template_item_id' => ['required', 'integer', 'exists:pdi_template_items,id', 'distinct'],
            'results.*.result' => ['required', Rule::in(['pass', 'fail', 'not_applicable'])],
            'results.*.observed_value' => ['nullable', 'string', 'max:500'],
            'results.*.remarks' => ['nullable', 'string', 'max:1000'],
            'results.*.corrective_action' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
