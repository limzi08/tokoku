<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function pay(Order $order, MidtransService $midtrans): JsonResponse
    {
        Gate::authorize('pay', $order);

        if ($order->status !== Order::PENDING_PAYMENT || $order->expires_at->isPast()) {
            abort(422, 'Pesanan ini sudah tidak bisa dibayar.');
        }

        // Pakai ulang token lama. Midtrans menolak order_id yang sama didaftarkan dua kali.
        if (! $order->snap_token) {
            try {
                $order->update(['snap_token' => $midtrans->createSnapToken($order)]);
            } catch (\Throwable $e) {
                Log::error('Midtrans: gagal membuat Snap token', [
                    'order' => $order->order_code, 'error' => $e->getMessage(),
                ]);
                abort(502, 'Layanan pembayaran sedang bermasalah. Coba lagi sebentar.');
            }
        }

        return response()->json(['token' => $order->snap_token]);
    }
}