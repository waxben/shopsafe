<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transaction' => [
                'id' => $this->transaction?->id,
                'reference' => $this->transaction?->reference,
            ],
            'provider' => $this->provider,
            'provider_reference' => $this->provider_reference,
            'channel' => $this->channel,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'payer_name' => $this->payer_name,
            'payer_phone' => $this->payer_phone,
            'payer_email' => $this->payer_email,
            'failed_reason' => $this->failed_reason,
            'initiated_at' => $this->initiated_at,
            'paid_at' => $this->paid_at,
            'processed_at' => $this->processed_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
