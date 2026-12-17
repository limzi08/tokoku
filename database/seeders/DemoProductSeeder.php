<?php

namespace Database\Seeders;

use App\Models\{Category, Product};
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoProductSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['Mouse', 'Mouse Gaming RGB Falcon X1', 189000, 25, 'Mouse gaming kabel 7200 DPI, 6 tombol programmable, lampu RGB.'],
            ['Mouse', 'Mouse Wireless Ringan Aero 59g', 279000, 15, 'Mouse nirkabel 2.4GHz seberat 59 gram, baterai hingga 80 jam.'],
            ['Mouse', 'Mouse Gaming Pro Viper 16K', 449000, 8, 'Sensor 16.000 DPI, switch optik, cocok untuk FPS kompetitif.'],
            ['Keyboard', 'Keyboard Mekanikal TKL Blue Switch', 329000, 20, 'Layout TKL, blue switch clicky, backlight putih.'],
            ['Keyboard', 'Keyboard Mekanikal 60% Hot-Swap', 549000, 6, 'Ukuran ringkas 60%, switch bisa diganti tanpa solder, Bluetooth dan kabel.'],
            ['Headset', 'Headset Gaming 7.1 Surround Cobra', 259000, 18, 'Suara surround virtual 7.1, mic bisa dilepas, bantalan empuk.'],
            ['Headset', 'Headset Wireless Nova Pro', 699000, 5, 'Nirkabel low-latency, baterai 30 jam, noise-cancelling mic.'],
            ['Mousepad', 'Mousepad Gaming XL 90x40 cm', 79000, 40, 'Ukuran besar untuk mouse dan keyboard, permukaan halus anti-slip.'],
            ['Mousepad', 'Mousepad Speed Edition Medium', 49000, 0, 'Permukaan speed untuk gerakan cepat. (Sengaja stok 0 untuk uji coba.)'],
            ['Merchandise', 'Kaos Esports TokoKu Hitam', 99000, 30, 'Kaos katun combed 30s, sablon tahan lama.'],
            ['Merchandise', 'Gantungan Kunci Esports', 25000, 100, 'Gantungan kunci akrilik dua sisi.'],
        ];

        foreach ($items as [$cat, $name, $price, $stock, $desc]) {
            $category = Category::firstOrCreate(
                ['slug' => Str::slug($cat)],
                ['name' => $cat]
            );

            Product::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'category_id' => $category->id,
                    'name'        => $name,
                    'description' => $desc,
                    'price'       => $price,
                    'stock'       => $stock,
                    'is_active'   => true,
                ]
            );
        }
    }
}