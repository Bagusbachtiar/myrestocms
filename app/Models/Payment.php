<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'amount', 'method', 'status',
        'channel_code', 'tripay_reference', 'pay_code', 'pay_url',
        'checkout_url', 'qr_url', 'expired_time', 'instructions',
        'reference', 'notes', 'paid_at',
    ];

    protected $casts = [
        'amount'       => 'integer',
        'expired_time' => 'integer',
        'instructions' => 'array',
        'paid_at'      => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
