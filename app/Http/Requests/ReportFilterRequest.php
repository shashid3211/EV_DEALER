<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('reports.operational.view') ?? false;
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'brand_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:40'],
            'group_by' => ['nullable', 'in:day,week,month'],
            'per_page' => ['nullable', 'integer', 'between:10,100'],
        ];
    }

    public function range(): array
    {
        return [
            'from' => $this->date('from')?->startOfDay() ?? now()->subDays(29)->startOfDay(),
            'to' => $this->date('to')?->endOfDay() ?? now()->endOfDay(),
        ];
    }
}
