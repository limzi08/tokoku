<?php

namespace App\Services;

use App\Models\{Category, Product};
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ShopTools
{
    /** Daftar alat yang diumumkan ke LLM (skema JSON). */
    public function definitions(): array
    {
        $categories = Category::orderBy('name')->pluck('name')->implode(', ');

        return [
            [
                'name' => 'search_products',
                'description' => 'Cari produk aktif TokoKu di database. Gunakan untuk pertanyaan seperti '
                    .'"cari mouse murah". Mengembalikan maksimal 5 produk beserta harga, stok, dan link.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => [
                            'type' => 'string',
                            'description' => 'Kata kunci produk, misalnya "mouse gaming"',
                        ],
                        'max_price' => [
                            'type' => 'integer',
                            'description' => 'Harga maksimal dalam rupiah, misalnya 300000',
                        ],
                        'category' => [
                            'type' => 'string',
                            'description' => "Nama kategori. Pilihan yang ada: {$categories}",
                        ],
                    ],
                ],
            ],
            [
                'name' => 'get_product',
                'description' => 'Ambil detail satu produk (termasuk deskripsi) berdasarkan id dari hasil search_products.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'ID produk'],
                    ],
                    'required' => ['id'],
                ],
            ],
        ];
    }

    /** Menjalankan alat. Input dari model dianggap TIDAK tepercaya. */
    public function run(string $name, array $input): string
    {
        try {
            $result = match ($name) {
                'search_products' => $this->searchProducts($input),
                'get_product'     => $this->getProduct($input),
                default           => ['error' => 'Tool tidak dikenal.'],
            };
        } catch (\Throwable $e) {
            Log::warning('ShopTools gagal', ['tool' => $name, 'error' => $e->getMessage()]);
            $result = ['error' => 'Terjadi kesalahan saat mengambil data produk.'];
        }

        return json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function searchProducts(array $input): array
    {
        $query    = Str::limit(trim((string) ($input['query'] ?? '')), 100, '');
        $category = Str::limit(trim((string) ($input['category'] ?? '')), 50, '');
        $maxPrice = isset($input['max_price']) ? max(0, (int) $input['max_price']) : null;

        $words = collect(preg_split('/\s+/', $query, -1, PREG_SPLIT_NO_EMPTY))->take(5);

        $products = Product::query()
            ->with('category')
            ->active()
            ->when($maxPrice, fn ($q, $max) => $q->where('price', '<=', $max))
            ->when($category !== '', fn ($q) => $q->whereHas('category',
                fn ($c) => $c->where('name', 'like', '%'.$this->like($category).'%')))
            ->where(function ($q) use ($words) {
                // Setiap kata harus cocok di nama, deskripsi, atau nama kategori
                foreach ($words as $word) {
                    $like = '%'.$this->like($word).'%';
                    $q->where(fn ($x) => $x
                        ->where('name', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like)));
                }
            })
            ->orderBy('price')
            ->limit(5)
            ->get();

        if ($products->isEmpty()) {
            return ['count' => 0, 'message' => 'Tidak ada produk yang cocok dengan kriteria itu.'];
        }

        return [
            'count'    => $products->count(),
            'products' => $products->map(fn ($p) => $this->format($p))->all(),
        ];
    }

    private function getProduct(array $input): array
    {
        $product = Product::with('category')->active()->find((int) ($input['id'] ?? 0));

        return $product
            ? $this->format($product, detail: true)
            : ['error' => 'Produk tidak ditemukan.'];
    }

    private function format(Product $p, bool $detail = false): array
    {
        $data = [
            'id'         => $p->id,
            'name'       => $p->name,
            'category'   => $p->category?->name,
            'price_text' => 'Rp '.number_format($p->price, 0, ',', '.'),
            'stock'      => $p->stock,
            'url'        => route('catalog.show', $p->slug),
        ];

        if ($detail) {
            $data['description'] = Str::limit((string) $p->description, 600);
        }

        return $data;
    }

    // Escape karakter khusus LIKE (% dan _) dari input
    private function like(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}