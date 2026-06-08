<?php

namespace App\Models;

use Database\Factories\KycVerificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'full_name',
    'phone',
    'ghana_card_number',
    'address_line_one',
    'address_line_two',
    'city',
    'region',
    'country',
    'selfie_path',
    'id_front_path',
    'id_back_path',
    'status',
    'rejection_reason',
    'submitted_at',
    'reviewed_at',
])]
class KycVerification extends Model
{
    /** @use HasFactory<KycVerificationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
