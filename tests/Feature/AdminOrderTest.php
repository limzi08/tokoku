<?php

namespace Tests\Feature;

use App\Models\{Order, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesShopData;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase, MakesShopData;

    public function test_admin_moves_paid_order_to_processing(): void
    {
        $admin = $this->makeAdmin();
        $order = $this->makeOrder(User::factory()->create(), $this->makeProduct(['stock' => 10]), status: Order::PAID);

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => Order::PROCESSING])
            ->assertSessionHasNoErrors();

        $this->assertSame(Order::PROCESSING, $order->fresh()->status);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id, 'status' => Order::PROCESSING, 'changed_by' => $admin->id,
        ]);
    }

    public function test_admin_cannot_skip_steps(): void
    {
        $order = $this->makeOrder(User::factory()->create(), $this->makeProduct(['stock' => 10]), status: Order::PAID);

        $this->actingAs($this->makeAdmin())
            ->patch(route('admin.orders.update', $order), ['status' => Order::COMPLETED])
            ->assertSessionHasErrors('status');

        $this->assertSame(Order::PAID, $order->fresh()->status);
    }

    public function test_shipping_requires_tracking_number(): void
    {
        $admin = $this->makeAdmin();
        $order = $this->makeOrder(User::factory()->create(), $this->makeProduct(['stock' => 10]), status: Order::PROCESSING);

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => Order::SHIPPED])
            ->assertSessionHasErrors('tracking_number');

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => Order::SHIPPED, 'tracking_number' => 'JNE123456'])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(Order::SHIPPED, $order->status);
        $this->assertSame('JNE123456', $order->tracking_number);
    }
}