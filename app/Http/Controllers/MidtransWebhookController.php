<?php

namespace App\Http\Controllers;

use App\Models\{Order, Payment};
use App\Notifications\OrderPaid;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Log};

class MidtransWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        // 1) Verifikasi signature
        if (! $this->validSignature($payload)) {
            Log::warning('Midtrans: signature tidak valid', ['order_id' => $payload['order_id'] ?? null]);
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        // 2) Cari order. Kalau tidak ada (misal tes dari dashboard), balas 200 agar tidak di-retry.
        $order = Order::where('order_code', $payload['order_id'])->first();
        if (! $order) {
            Log::info('Midtrans: order tidak ditemukan', ['order_id' => $payload['order_id']]);
            return response()->json(['message' => 'Order ignored']);
        }

        $newStatus = $this->mapStatus(
            $payload['transaction_status'] ?? '',
            $payload['fraud_status'] ?? null
        );

        // 3) Proses dalam transaction + lock
        $becamePaid = DB::transaction(function () use ($order, $payload, $newStatus) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();

            // Idempotent: order sudah final (paid/cancelled/expired/...) -> abaikan
            if ($locked->status !== Order::PENDING_PAYMENT) {
                Log::info('Midtrans: notifikasi diabaikan, order sudah final', [
                    'order' => $locked->order_code, 'status' => $locked->status,
                    'incoming' => $payload['transaction_status'] ?? null,
                ]);
                return false;
            }

            $amount = (int) round((float) $payload['gross_amount']);

            Payment::updateOrCreate(
                ['order_id' => $locked->id],
                [
                    'midtrans_transaction_id' => $payload['transaction_id'] ?? null,
                    'payment_type'            => $payload['payment_type'] ?? null,
                    'transaction_status'      => $payload['transaction_status'] ?? 'unknown',
                    'gross_amount'            => $amount,
                    'raw_notification'        => $payload,
                    'signature_valid'         => true,
                ]
            );

            if ($newStatus === null) {
                return false; // pending / challenge: tidak ada perubahan status order
            }

            if ($newStatus === Order::PAID) {
                if ($amount !== $locked->total) {
                    Log::error('Midtrans: nominal tidak cocok', [
                        'order' => $locked->order_code, 'expected' => $locked->total, 'got' => $amount,
                    ]);
                    return false;
                }
                $locked->update(['paid_at' => now()]);
                $locked->changeStatus(Order::PAID);
                return true;
            }

            // cancelled / expired -> stok dikembalikan
            $locked->restockItems();
            $locked->changeStatus($newStatus);
            return false;
        });

        // 4) Kirim email (lewat queue) setelah transaction selesai
        if ($becamePaid) {
            $order->user->notify(new OrderPaid($order));
        }

        return response()->json(['message' => 'OK']);
    }

    private function validSignature(array $p): bool
    {
        $input = ($p['order_id'] ?? '').($p['status_code'] ?? '').($p['gross_amount'] ?? '');
        $given = (string) ($p['signature_key'] ?? '');

        $keys = array_unique(array_filter([
            config('services.midtrans.signature_key'),
            config('services.midtrans.server_key'),
        ]));

        foreach ($keys as $key) {
            if (hash_equals(hash('sha512', $input.$key), $given)) {
                return true;
            }
        }

        return false;
    }

    private function mapStatus(string $status, ?string $fraud): ?string
    {
        return match (true) {
            $status === 'settlement'                      => Order::PAID,
            $status === 'capture' && $fraud === 'accept'  => Order::PAID,
            in_array($status, ['deny', 'cancel', 'failure']) => Order::CANCELLED,
            $status === 'expire'                          => Order::EXPIRED,
            default                                       => null, // pending, capture+challenge, dst.
        };
    }
}