<?php

namespace App\Models;

use Database\Factories\DisputeMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'dispute_id',
    'user_id',
    'message',
])]
class DisputeMessage extends Model
{
    /** @use HasFactory<DisputeMessageFactory> */
    use HasFactory;

    public function dispute(): BelongsTo
    {
        return $this->belongsTo(Dispute::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
