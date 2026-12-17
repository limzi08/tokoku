<?php

namespace App\Http\Controllers;

// app/Http/Controllers/CatalogController.php
use Inertia\Inertia;
use Inertia\Response;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $sort = $request->query('sort');

        $products = Product::query()
            ->with('category')                       // eager loading: cegah N+1 query
            ->active()
            ->when($request->query('search'), fn ($q, $s) =>
                $q->where('name', 'like', "%{$s}%"))
            ->when($request->query('category'), fn ($q, $c) =>
                $q->whereHas('category', fn ($q) => $q->where('slug', $c)))
            ->when($sort === 'price_asc',  fn ($q) => $q->orderBy('price'))
            ->when($sort === 'price_desc', fn ($q) => $q->orderByDesc('price'))
            ->when(! in_array($sort, ['price_asc', 'price_desc']), fn ($q) => $q->latest())
            ->paginate(12)
            ->withQueryString();                     // filter tetap terbawa saat pindah halaman

        return Inertia::render('Catalog/Index', [
            'products'   => $products,
            'categories' => Category::orderBy('name')->get(['id', 'name', 'slug']),
            'filters'    => $request->only('search', 'category', 'sort'),
        ]);
    }

    public function show(Product $product): Response
    {
        abort_unless($product->is_active, 404);

        return Inertia::render('Catalog/Show', [
            'product' => $product->load('category'),
        ]);
    }
}
