<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTestRideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('test-rides.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'lead_id' => ['nullable', 'integer', 'exists:leads,id'],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'licence_verified' => ['accepted'],
            'consent_recorded' => ['accepted'],
            'staff_notes' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
