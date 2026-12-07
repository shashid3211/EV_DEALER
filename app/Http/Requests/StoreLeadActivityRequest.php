<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('leads.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'activity_type' => ['required', Rule::in([
                'call', 'whatsapp', 'email', 'meeting', 'follow_up', 'note',
            ])],
            'subject' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'scheduled_at' => ['nullable', 'date'],
            'outcome' => ['nullable', 'string', 'max:500'],
        ];
    }
}
