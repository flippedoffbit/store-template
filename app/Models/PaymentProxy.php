<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentProxy extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'shared_secret' => 'encrypted',
            'is_active' => 'boolean',
            'config' => 'array',
        ];
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'gateway_id');
    }
}
