<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class DisputeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status,
            'outcome' => $this->outcome,
            'reason' => $this->reason,
            'resolved_at' => $this->resolved_at,
            'transaction' => [
                'id' => $this->transaction?->id,
                'reference' => $this->transaction?->reference,
                'status' => $this->transaction?->status,
            ],
            'opened_by' => [
                'id' => $this->openedBy?->id,
                'name' => $this->openedBy?->name,
                'email' => $this->openedBy?->email,
            ],
            'resolved_by' => [
                'id' => $this->resolvedBy?->id,
                'name' => $this->resolvedBy?->name,
                'email' => $this->resolvedBy?->email,
            ],
            'messages' => $this->whenLoaded('messages', function () {
                return $this->messages->map(static function ($message): array {
                    return [
                        'id' => $message->id,
                        'user' => [
                            'id' => $message->user?->id,
                            'name' => $message->user?->name,
                            'email' => $message->user?->email,
                        ],
                        'message' => $message->message,
                        'created_at' => $message->created_at,
                    ];
                })->values();
            }),
            'evidence' => $this->whenLoaded('evidence', function () {
                return $this->evidence->map(static function ($evidence): array {
                    return [
                        'id' => $evidence->id,
                        'user' => [
                            'id' => $evidence->user?->id,
                            'name' => $evidence->user?->name,
                        ],
                        'file_url' => Storage::disk('public')->url($evidence->file_path),
                        'original_name' => $evidence->original_name,
                        'mime_type' => $evidence->mime_type,
                        'created_at' => $evidence->created_at,
                    ];
                })->values();
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
