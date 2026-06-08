<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class PaymentWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'provider_reference' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', 'in:pending,processing,succeeded,failed'],
            'raw_payload' => ['nullable', 'array'],
            'failed_reason' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
