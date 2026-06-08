<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class KycVerificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => [
                'id' => $this->user?->id,
                'name' => $this->user?->name,
                'email' => $this->user?->email,
            ],
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'ghana_card_number' => $this->ghana_card_number,
            'address_line_one' => $this->address_line_one,
            'address_line_two' => $this->address_line_two,
            'city' => $this->city,
            'region' => $this->region,
            'country' => $this->country,
            'selfie_url' => $this->selfie_path ? Storage::disk('public')->url($this->selfie_path) : null,
            'id_front_url' => $this->id_front_path ? Storage::disk('public')->url($this->id_front_path) : null,
            'id_back_url' => $this->id_back_path ? Storage::disk('public')->url($this->id_back_path) : null,
            'status' => $this->status,
            'rejection_reason' => $this->rejection_reason,
            'submitted_at' => $this->submitted_at,
            'reviewed_at' => $this->reviewed_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
