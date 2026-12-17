<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Order, OrderItem, Product};
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $revenue = fn () => Order::whereIn('status', Order::REVENUE_STATUSES);

        $bestSellers = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', Order::REVENUE_STATUSES)
            ->select(
                'order_items.product_name_snapshot as name',
                DB::raw('SUM(order_items.quantity) as sold'),
                DB::raw('SUM(order_items.subtotal) as revenue')
            )
            ->groupBy('order_items.product_id', 'order_items.product_name_snapshot')
            ->orderByDesc('sold')
            ->limit(5)
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'revenue_total'     => (int) $revenue()->sum('total'),
                'revenue_month'     => (int) $revenue()->where('paid_at', '>=', now()->startOfMonth())->sum('total'),
                'orders_to_process' => Order::where('status', Order::PAID)->count(),
                'orders_pending'    => Order::where('status', Order::PENDING_PAYMENT)->count(),
            ],
            'bestSellers' => $bestSellers,
            'lowStock'    => Product::active()->where('stock', '<=', 5)
                                ->orderBy('stock')->limit(10)->get(['id', 'name', 'stock']),
        ]);
    }
}