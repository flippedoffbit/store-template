<?php

namespace App\Models;

use App\Enums\ActorType;
use App\Enums\RefundState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundTransition extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'from_state' => RefundState::class,
            'to_state' => RefundState::class,
            'actor_type' => ActorType::class,
            'context' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }
}
