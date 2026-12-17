<?php

namespace Tests\Feature;

use App\Models\{Order, OrderStatusLog, User};
use App\Notifications\OrderPaid;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\MakesShopData;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase, MakesShopData;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.signature_key' => 'test-signature-key',
            'services.midtrans.server_key'    => 'test-server-key',
        ]);

        Notification::fake();
    }

    private function payload(Order $order, string $status, string $key = 'test-signature-key', ?string $gross = null): array
    {
        $statusCode = '200';
        $gross    ??= number_format($order->total, 2, '.', '');

        return [
            'order_id'           => $order->order_code,
            'status_code'        => $statusCode,
            'gross_amount'       => $gross,
            'transaction_status' => $status,
            'fraud_status'       => 'accept',
            'payment_type'       => 'bank_transfer',
            'transaction_id'     => 'trx-123',
            'signature_key'      => hash('sha512', $order->order_code.$statusCode.$gross.$key),
        ];
    }

    public function test_settlement_marks_order_as_paid(): void
    {
        $order = $this->makeOrder(User::factory()->create(), $this->makeProduct(['stock' => 10]));

        $this->postJson(route('midtrans.notification'), $this->payload($order, 'settlement'))->assertOk();

        $order->refresh();
        $this->assertSame(Order::PAID, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'transaction_status' => 'settlement']);
        Notification::assertSentTo($order->user, OrderPaid::class);
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $order = $this->makeOrder(User::factory()->create(), $this->makeProduct(['stock' => 10]));

        $this->postJson(route('midtrans.notification'), $this->payload($order, 'settlement', 'kunci-palsu'))
            ->assertForbidden();

        $this->assertSame(Order::PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_duplicate_notifications_are_idempotent(): void
    {
        $order = $this->makeOrder(User::factory()->create(), $this->makeProduct(['stock' => 10]));
        $payload = $this->payload($order, 'settlement');

        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();

        $this->assertSame(1, OrderStatusLog::where('order_id', $order->id)->where('status', Order::PAID)->count());
        Notification::assertSentToTimes($order->user, OrderPaid::class, 1);
    }

    public function test_cancel_restocks_items(): void
    {
        $product = $this->makeProduct(['stock' => 10]);
        $order   = $this->makeOrder(User::factory()->create(), $product, qty: 2);
        $this->assertSame(8, $product->fresh()->stock);

        $this->postJson(route('midtrans.notification'), $this->payload($order, 'cancel'))->assertOk();

        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock);   // stok kembali
    }

    public function test_amount_mismatch_does_not_mark_as_paid(): void
    {
        $order = $this->makeOrder(User::factory()->create(), $this->makeProduct(['stock' => 10]));

        // Tanda tangan benar, tapi nominal berbeda dari total di database
        $this->postJson(route('midtrans.notification'), $this->payload($order, 'settlement', gross: '1000.00'))
            ->assertOk();

        $this->assertSame(Order::PENDING_PAYMENT, $order->fresh()->status);
    }
}