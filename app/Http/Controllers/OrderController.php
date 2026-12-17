<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Orders/Index', [
            'orders' => $request->user()->orders()->latest()->paginate(10),
        ]);
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order); // bukan pemiliknya -> otomatis 403

        return Inertia::render('Orders/Show', [
            'order' => $order->load('items'),
            'clientKey' => config('services.midtrans.client_key'),
        ]);
    }
}