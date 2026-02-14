<?php

namespace Botble\PIX\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class PixTransaction extends Model
{
    protected $table = 'pix_transactions';

    protected $fillable = [
        'token',
        'provider',
        'provider_reference',
        'amount',
        'currency',
        'order_ids',
        'checkout_token',
        'status',
        'brcode',
        'qr_image',
        'expires_at',
        'paid_at',
        'metadata',
    ];

    protected $casts = [
        'order_ids' => 'array',
        'metadata' => 'array',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function isPaid(): bool
    {
        return $this->status === 'completed';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && now()->greaterThanOrEqualTo($this->expires_at);
    }

    protected function orderIds(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? (is_array($value) ? $value : json_decode((string) $value, true)) : [],
        );
    }
}
