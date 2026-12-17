<?php

namespace Tests\Concerns;

use App\Models\{Category, Order, Product, User};

trait MakesShopData
{
    protected function makeProduct(array $attrs = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'mouse'], ['name' => 'Mouse']);

        return Product::factory()->create($attrs + ['category_id' => $category->id]);
    }

    protected function makeAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /** Order berisi 1 produk. Stok sudah dikurangi, seperti checkout yang asli. */
    protected function makeOrder(
        User $user,
        Product $product,
        int $qty = 2,
        string $status = Order::PENDING_PAYMENT
    ): Order {
        $subtotal = $product->price * $qty;

        $order = Order::create([
            'order_code'       => Order::generateCode(),
            'user_id'          => $user->id,
            'shipping_name'    => 'Penerima Tes',
            'shipping_phone'   => '08123456789',
            'shipping_address' => 'Jl. Tes No. 1, Purbalingga 53391',
            'subtotal'         => $subtotal,
            'shipping_cost'    => 15000,
            'total'            => $subtotal + 15000,
            'status'           => $status,
            'expires_at'       => now()->addDay(),
        ]);

        $order->items()->create([
            'product_id'            => $product->id,
            'product_name_snapshot' => $product->name,
            'price_snapshot'        => $product->price,
            'quantity'              => $qty,
            'subtotal'              => $subtotal,
        ]);

        $product->decrement('stock', $qty);

        return $order;
    }
}