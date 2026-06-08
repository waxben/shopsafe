<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'seller' => [
                'id' => $this->seller?->id,
                'name' => $this->seller?->name,
                'email' => $this->seller?->email,
            ],
            'buyer' => [
                'id' => $this->buyer?->id,
                'name' => $this->buyer_name,
                'phone' => $this->buyer_phone,
                'email' => $this->buyer_email,
            ],
            'item_name' => $this->item_name,
            'description' => $this->description,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'delivery_duration_days' => $this->delivery_duration_days,
            'status' => $this->status,
            'accepted_at' => $this->accepted_at,
            'items' => $this->items->map(static function ($item): array {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'line_total' => $item->line_total,
                ];
            })->values(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
