<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey    = config('services.midtrans.server_key');
        Config::$isProduction = config('services.midtrans.is_production');
        Config::$isSanitized  = true;
        Config::$is3ds        = true;
    }

    public function createSnapToken(Order $order): string
    {
        $order->loadMissing('items', 'user');

        $items = $order->items->map(fn ($i) => [
            'id'       => (string) ($i->product_id ?? $i->id),
            'price'    => $i->price_snapshot,
            'quantity' => $i->quantity,
            'name'     => Str::limit($i->product_name_snapshot, 50, ''), // batas Midtrans
        ])->all();

        // Ongkir juga harus jadi item, supaya jumlah item_details = gross_amount
        $items[] = [
            'id' => 'SHIPPING', 'price' => $order->shipping_cost,
            'quantity' => 1, 'name' => 'Ongkos kirim',
        ];

        return Snap::getSnapToken([
            'transaction_details' => [
                'order_id'     => $order->order_code,
                'gross_amount' => $order->total,
            ],
            'item_details'     => $items,
            'customer_details' => [
                'first_name' => $order->user->name,
                'email'      => $order->user->email,
                'phone'      => $order->shipping_phone,
            ],
            'expiry' => ['unit' => 'hours', 'duration' => 24],
        ]);
    }
}