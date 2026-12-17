<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesShopData;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase, MakesShopData;

    public function test_user_cannot_view_someone_elses_order(): void
    {
        $owner = User::factory()->create();
        $order = $this->makeOrder($owner, $this->makeProduct(['stock' => 10]));

        $this->actingAs(User::factory()->create())
            ->get(route('orders.show', $order->order_code))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('orders.show', $order->order_code))
            ->assertOk();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('orders.index'))->assertRedirect(route('login'));
        $this->get(route('cart.index'))->assertRedirect(route('login'));
    }

    public function test_customer_cannot_open_admin_area(): void
    {
        $customer = User::factory()->create();

        foreach (['admin.dashboard', 'admin.products.index', 'admin.orders.index'] as $name) {
            $this->actingAs($customer)->get(route($name))->assertForbidden();
        }
    }

    public function test_admin_can_open_admin_area(): void
    {
        $admin = $this->makeAdmin();

        foreach (['admin.dashboard', 'admin.products.index', 'admin.orders.index'] as $name) {
            $this->actingAs($admin)->get(route($name))->assertOk();
        }
    }
}