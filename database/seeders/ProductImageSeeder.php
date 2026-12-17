<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductImageSeeder extends Seeder
{
    public function run(): void
    {
        Storage::disk('public')->makeDirectory('products');

        $colors = [
            'Mouse'       => '#6366f1',
            'Keyboard'    => '#0ea5e9',
            'Headset'     => '#10b981',
            'Mousepad'    => '#f59e0b',
            'Merchandise' => '#ec4899',
        ];

        Product::with('category')->whereNull('image_path')->each(function (Product $p) use ($colors) {
            $color = $colors[$p->category->name] ?? '#64748b';
            $cat   = e($p->category->name);
            $label = e(Str::limit($p->name, 28, '...'));

            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="400" viewBox="0 0 600 400">
  <rect width="600" height="400" fill="{$color}"/>
  <text x="300" y="180" font-family="Arial, sans-serif" font-size="30" font-weight="bold" fill="#ffffff" text-anchor="middle">{$cat}</text>
  <text x="300" y="230" font-family="Arial, sans-serif" font-size="20" fill="#ffffff" text-anchor="middle">{$label}</text>
</svg>
SVG;

            $path = "products/{$p->slug}.svg";
            Storage::disk('public')->put($path, $svg);

            $p->update(['image_path' => $path]);
        });
    }
}