<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
    'order_id', 'midtrans_transaction_id', 'payment_type',
    'transaction_status', 'gross_amount', 'raw_notification', 'signature_valid',
];

protected function casts(): array
{
    return ['raw_notification' => 'array', 'signature_valid' => 'boolean'];
}

public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
