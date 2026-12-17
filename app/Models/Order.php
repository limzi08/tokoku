<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const PENDING_PAYMENT = 'pending_payment';
    public const PAID            = 'paid';
    public const PROCESSING      = 'processing';
    public const SHIPPED         = 'shipped';
    public const COMPLETED       = 'completed';
    public const CANCELLED       = 'cancelled';
    public const EXPIRED         = 'expired';

    // Status yang dihitung sebagai pendapatan
    public const REVENUE_STATUSES = [
        self::PAID, self::PROCESSING, self::SHIPPED, self::COMPLETED,
    ];

    // Alur status yang boleh dilakukan admin (state machine sederhana)
    public const ADMIN_TRANSITIONS = [
        self::PAID       => [self::PROCESSING],
        self::PROCESSING => [self::SHIPPED],
        self::SHIPPED    => [self::COMPLETED],
    ];

    protected $fillable = [
        'order_code', 'user_id', 'shipping_name', 'shipping_phone', 'shipping_address',
        'subtotal', 'shipping_cost', 'total', 'status', 'snap_token',
        'paid_at', 'expires_at', 'tracking_number',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function user(): BelongsTo        { return $this->belongsTo(User::class); }
    public function items(): HasMany         { return $this->hasMany(OrderItem::class); }
    public function statusLogs(): HasMany    { return $this->hasMany(OrderStatusLog::class); }

    public static function generateCode(): string
    {
        do {
            $code = 'TKO-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (static::where('order_code', $code)->exists());

        return $code;
    }
    public function payment(): HasOne { return $this->hasOne(Payment::class); }

    // Ubah status sekaligus catat riwayatnya
    public function changeStatus(string $status, ?int $userId = null): void
    {
        $this->update(['status' => $status]);
        $this->statusLogs()->create(['status' => $status, 'changed_by' => $userId]);
    }

    // Kembalikan stok semua item (untuk order batal atau kedaluwarsa)
    public function restockItems(): void
    {
        $this->loadMissing('items');

        foreach ($this->items as $item) {
            if ($item->product_id) { // bisa null jika produk sudah dihapus
                Product::whereKey($item->product_id)->increment('stock', $item->quantity);
            }
        }
    }
}
