<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sales.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'quotation_id' => ['nullable', 'integer', 'exists:quotations,id'],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'booking_date' => ['required', 'date'],
            'expected_delivery_date' => ['nullable', 'date', 'after_or_equal:booking_date'],
            'vehicle_price' => ['required', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['required', 'numeric', 'min:0'],
            'advance_required' => ['required', 'numeric', 'min:0'],
            'advance_received' => ['required', 'numeric', 'min:0'],
            'payment_method_id' => [
                'nullable', 'integer', Rule::exists('payment_methods', 'id')->where('is_active', true),
                Rule::requiredIf(fn () => (float) $this->input('advance_received', 0) > 0),
            ],
            'transaction_reference' => [
                'nullable', 'string', 'max:120',
                Rule::requiredIf(fn () => (float) $this->input('advance_received', 0) > 0
                    && $this->selectedPaymentMethodRequiresReference()),
            ],
        ];
    }

    private function selectedPaymentMethodRequiresReference(): bool
    {
        if (! $this->filled('payment_method_id')) {
            return false;
        }

        return (bool) PaymentMethod::query()->whereKey($this->input('payment_method_id'))
            ->where('is_active', true)->value('requires_reference');
    }
}
