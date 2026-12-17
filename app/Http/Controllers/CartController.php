<?php
namespace App\Http\Controllers;

use App\Models\{Cart, CartItem, Product};
use Illuminate\Http\Request;
use Inertia\Inertia;

class CartController extends Controller
{
    private function cart(Request $request): Cart
    {
        // Ambil keranjang user, kalau belum ada langsung buatkan
        return Cart::firstOrCreate(['user_id' => $request->user()->id]);
    }

    public function index(Request $request)
    {
        $items = $this->cart($request)->items()->with('product')->get();

        return Inertia::render('Cart/Index', [
            'items'    => $items,
            'subtotal' => $items->sum(fn ($i) => $i->quantity * $i->product->price),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity'   => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $product = Product::active()->findOrFail($data['product_id']);

        if ($product->stock < 1) {
            return back()->withErrors(['stock' => 'Maaf, stok produk ini habis.']);
        }

        $item = $this->cart($request)->items()->firstOrNew(['product_id' => $product->id]);
        $newQty = ($item->exists ? $item->quantity : 0) + ($data['quantity'] ?? 1);

        $item->quantity = min($newQty, $product->stock); // jangan melebihi stok
        $item->save();

        return redirect()->route('cart.index');
    }

    public function update(Request $request, CartItem $item)
    {
        $this->ensureOwner($request, $item);

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);

        $item->update([
            'quantity' => max(1, min($data['quantity'], $item->product->stock)),
        ]);

        return back();
    }

    public function destroy(Request $request, CartItem $item)
    {
        $this->ensureOwner($request, $item);
        $item->delete();

        return back();
    }

    private function ensureOwner(Request $request, CartItem $item): void
    {
        abort_unless($item->cart->user_id === $request->user()->id, 403);
    }
}