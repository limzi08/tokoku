<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Models\{Cart, Order, Product};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CheckoutController extends Controller
{
    private const SHIPPING_COST = 15000; // tarif tetap dulu, nanti bisa per wilayah

    public function create(Request $request)
    {
        $cart = Cart::with('items.product')->where('user_id', $request->user()->id)->first();

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        $subtotal = $cart->items->sum(fn ($i) => $i->quantity * $i->product->price);

        return Inertia::render('Checkout/Index', [
            'items'        => $cart->items,
            'addresses'    => $request->user()->addresses()->latest()->get(),
            'subtotal'     => $subtotal,
            'shippingCost' => self::SHIPPING_COST,
            'total'        => $subtotal + self::SHIPPING_COST,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'address_id' => [
                'required',
                // alamat harus milik user yang sedang login
                Rule::exists('addresses', 'id')->where('user_id', $request->user()->id),
            ],
        ]);

        $address = $request->user()->addresses()->findOrFail($data['address_id']);

        try {
            $order = DB::transaction(function () use ($request, $address) {
                $cart  = Cart::where('user_id', $request->user()->id)->firstOrFail();
                $items = $cart->items()->get();

                if ($items->isEmpty()) {
                    throw new CheckoutException('Keranjangmu kosong.');
                }

                // 1) Kunci semua produk yang dibeli. orderBy('id') agar urutan kunci
                //    selalu sama dan tidak terjadi deadlock antar pembeli.
                $products = Product::whereIn('id', $items->pluck('product_id'))
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                // 2) Cek stok dan hitung harga dari DATABASE (bukan dari frontend)
                $subtotal = 0;
                $lines    = [];

                foreach ($items as $item) {
                    $product = $products->get($item->product_id);

                    if (! $product) {
                        throw new CheckoutException('Ada produk di keranjangmu yang sudah tidak tersedia.');
                    }
                    if ($product->stock < $item->quantity) {
                        throw new CheckoutException(
                            "Stok \"{$product->name}\" tidak cukup (tersisa {$product->stock})."
                        );
                    }

                    $lineTotal = $product->price * $item->quantity;
                    $subtotal += $lineTotal;

                    $lines[] = [
                        'product_id'            => $product->id,
                        'product_name_snapshot' => $product->name,
                        'price_snapshot'        => $product->price,
                        'quantity'              => $item->quantity,
                        'subtotal'              => $lineTotal,
                    ];

                    // 3) Stok langsung dicadangkan (dikurangi)
                    $product->decrement('stock', $item->quantity);
                }

                // 4) Buat order
                $order = Order::create([
                    'order_code'       => Order::generateCode(),
                    'user_id'          => $request->user()->id,
                    'shipping_name'    => $address->recipient_name,
                    'shipping_phone'   => $address->phone,
                    'shipping_address' => "{$address->address}, {$address->city} {$address->postal_code}",
                    'subtotal'         => $subtotal,
                    'shipping_cost'    => self::SHIPPING_COST,
                    'total'            => $subtotal + self::SHIPPING_COST,
                    'status'           => Order::PENDING_PAYMENT,
                    'expires_at'       => now()->addHours(24),
                ]);

                $order->items()->createMany($lines);

                $order->statusLogs()->create([
                    'status'     => Order::PENDING_PAYMENT,
                    'changed_by' => $request->user()->id,
                ]);

                // 5) Kosongkan keranjang
                $cart->items()->delete();

                return $order;
            });
        } catch (CheckoutException $e) {
            return back()->withErrors(['checkout' => $e->getMessage()]);
        }

        return redirect()->route('orders.show', $order->order_code);
    }
}
