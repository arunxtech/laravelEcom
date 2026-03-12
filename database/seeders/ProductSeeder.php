<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect(['Stickers', 'Labels', 'Custom'])->map(function ($name) {
            return Category::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );
        });

        $samples = [
            ['Holographic Sticker Pack', 'Eye-catching holographic stickers', 9.99, 100],
            ['Vinyl Label Set', 'Durable vinyl labels for packages', 7.49, 200],
            ['Custom Name Sticker', 'Personalized name stickers', 5.00, 300],
        ];

        foreach ($samples as [$name, $desc, $price, $stock]) {
            $product = Product::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => $desc,
                    'price' => $price,
                    'image_url' => null,
                    'stock' => $stock,
                ]
            );
            $product->categories()->sync($categories->random(2)->pluck('id')->all());
        }
    }
}

