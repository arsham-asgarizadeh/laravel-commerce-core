<?php

namespace Database\Seeders;

use App\Domains\Inventory\Models\InventoryItem;
use App\Domains\Inventory\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::factory()
            ->count(50)
            ->create()
            ->each(function (Product $product) {
                InventoryItem::create([
                    'product_id' => $product->id,
                    'quantity_available' => fake()->numberBetween(10, 200),
                    'quantity_reserved' => 0,
                ]);
            });
    }
}
