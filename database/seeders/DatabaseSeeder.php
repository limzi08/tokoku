<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Str;
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
         // Akun demo
    User::firstOrCreate(
    ['email' => 'admin@tokoku.test'],
    [
        'name' => 'Admin TokoKu',
        'password' => 'password', // otomatis di-hash jika ada cast 'hashed' di model User
        'email_verified_at' => now(),
        'role' => 'admin',
    ]
);
    User::factory()->create([
        'name' => 'Pelanggan Demo',
        'email' => 'user@tokoku.test',
    ]);

    // Kategori
    $categories = collect(['Mouse', 'Keyboard', 'Headset', 'Mousepad', 'Merchandise'])
        ->map(fn ($name) => Category::create([
            'name' => $name,
            'slug' => Str::slug($name),
        ]));

    // 40 produk, tiap produk dapat kategori acak
    Product::factory(40)
        ->state(fn () => ['category_id' => $categories->random()->id])
        ->create();
    }
}
