<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        return Inertia::render('Admin/Orders/Index', [
            'orders'  => Order::with('user:id,name')
                ->when($status, fn ($q, $s) => $q->where('status', $s))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'filters' => ['status' => $status],
        ]);
    }

    public function show(Order $order)
    {
        $order->load([
            'user:id,name,email',
            'items',
            'statusLogs' => fn ($q) => $q->orderBy('id'),
        ]);

        return Inertia::render('Admin/Orders/Show', [
            'order'        => $order,
            'nextStatuses' => Order::ADMIN_TRANSITIONS[$order->status] ?? [],
        ]);
        
    }

    public function update(Request $request, Order $order)
    {
        $allowed = Order::ADMIN_TRANSITIONS[$order->status] ?? [];

        $data = $request->validate([
            'status'          => ['required', Rule::in($allowed)],
            'tracking_number' => [
                Rule::requiredIf($request->input('status') === Order::SHIPPED), // resi wajib saat dikirim
                'nullable', 'string', 'max:100',
            ],
        ]);

        DB::transaction(function () use ($order, $data, $request) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();

            // Cek ulang setelah dikunci: mungkin admin lain baru saja mengubahnya
            abort_unless(
                in_array($data['status'], Order::ADMIN_TRANSITIONS[$locked->status] ?? [], true),
                409,
                'Status pesanan sudah berubah. Muat ulang halaman.'
            );

            if (! empty($data['tracking_number'])) {
                $locked->tracking_number = $data['tracking_number'];
                $locked->save();
            }

            $locked->changeStatus($data['status'], $request->user()->id);
        });

        return back();
    }
}