<?php

namespace Tests\Feature;

use App\Models\{Cart, Order, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesShopData;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase, MakesShopData;

    private function addressFor(User $user)
    {
        return $user->addresses()->create([
            'recipient_name' => 'Budi', 'phone' => '08123456789',
            'address' => 'Jl. Mawar 1', 'city' => 'Purbalingga',
            'postal_code' => '53391', 'is_default' => true,
        ]);
    }

    public function test_checkout_creates_order_and_reduces_stock(): void
    {
        $user    = User::factory()->create();
        $product = $this->makeProduct(['price' => 100000, 'stock' => 5]);
        $address = $this->addressFor($user);

        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 2]);

        $response = $this->actingAs($user)->post(route('checkout.store'), ['address_id' => $address->id]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order->order_code));

        $this->assertSame(215000, $order->total);               // 2 x 100.000 + ongkir 15.000
        $this->assertSame(Order::PENDING_PAYMENT, $order->status);
        $this->assertSame(3, $product->fresh()->stock);          // stok berkurang
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id, 'price_snapshot' => 100000, 'quantity' => 2,
        ]);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id, 'status' => Order::PENDING_PAYMENT,
        ]);
        $this->assertDatabaseCount('cart_items', 0);             // keranjang dikosongkan
    }

    public function test_insufficient_stock_rolls_everything_back(): void
    {
        $user = User::factory()->create();
        $ok   = $this->makeProduct(['stock' => 5]);
        $low  = $this->makeProduct(['stock' => 1]);
        $address = $this->addressFor($user);

        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['product_id' => $ok->id,  'quantity' => 2]);
        $cart->items()->create(['product_id' => $low->id, 'quantity' => 3]); // stok tidak cukup

        $this->actingAs($user)
            ->post(route('checkout.store'), ['address_id' => $address->id])
            ->assertSessionHasErrors('checkout');

        $this->assertSame(5, $ok->fresh()->stock);   // bukti rollback: stok produk pertama utuh
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_cannot_checkout_with_someone_elses_address(): void
    {
        $user    = User::factory()->create();
        $other   = User::factory()->create();
        $product = $this->makeProduct(['stock' => 5]);
        $foreign = $this->addressFor($other);

        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($user)
            ->post(route('checkout.store'), ['address_id' => $foreign->id])
            ->assertSessionHasErrors('address_id');

        $this->assertDatabaseCount('orders', 0);
    }
}