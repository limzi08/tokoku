<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SimulateMidtrans extends Command
{
    protected $signature = 'midtrans:simulate {order_code} {status=settlement}';
    protected $description = 'DEV ONLY: kirim webhook Midtrans palsu ke aplikasi sendiri';

    public function handle(): int
    {
        if (! app()->isLocal()) {
            $this->error('Hanya boleh dijalankan di lingkungan lokal.');
            return self::FAILURE;
        }

        $order = Order::where('order_code', $this->argument('order_code'))->firstOrFail();

        $statusCode = '200';
        $gross      = number_format($order->total, 2, '.', ''); // "150000.00", seperti kiriman Midtrans
        $key        = config('services.midtrans.signature_key') ?: config('services.midtrans.server_key');

        $payload = [
            'order_id'           => $order->order_code,
            'status_code'        => $statusCode,
            'gross_amount'       => $gross,
            'transaction_status' => $this->argument('status'),
            'fraud_status'       => 'accept',
            'payment_type'       => 'bank_transfer',
            'transaction_id'     => (string) Str::uuid(),
            'signature_key'      => hash('sha512', $order->order_code.$statusCode.$gross.$key),
        ];

        $res = Http::asJson()->post(rtrim(config('app.url'), '/').'/midtrans/notification', $payload);

        $this->info("Respons: {$res->status()} {$res->body()}");

        return self::SUCCESS;
    }
}