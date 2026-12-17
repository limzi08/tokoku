<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireUnpaidOrders extends Command
{
    protected $signature = 'orders:expire';
    protected $description = 'Batalkan order yang lewat batas waktu bayar dan kembalikan stok';

    public function handle(): int
    {
        $ids = Order::where('status', Order::PENDING_PAYMENT)
            ->where('expires_at', '<', now())
            ->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id) {
                // Kunci baris yang sama dengan webhook, jadi tidak bisa bentrok
                $order = Order::whereKey($id)->lockForUpdate()->first();

                if ($order->status !== Order::PENDING_PAYMENT) {
                    return; // keburu dibayar
                }

                $order->restockItems();
                $order->changeStatus(Order::EXPIRED);
            });
        }

        $this->info("{$ids->count()} order diperiksa.");

        return self::SUCCESS;
    }
}