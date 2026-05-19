<?php

namespace Database\Seeders;

use App\Domains\Inventory\Models\Product;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        $products = Product::all();

        if ($users->isEmpty() || $products->isEmpty()) {
            return;
        }

        for ($i = 0; $i < 10; $i++) {
            $user = $users->random();
            $order = Order::factory()->create(['user_id' => $user->id]);

            $itemCount = fake()->numberBetween(1, 4);
            $total = 0.0;

            for ($j = 0; $j < $itemCount; $j++) {
                $product = $products->random();
                $quantity = fake()->numberBetween(1, 5);
                $unitPrice = (float) $product->price;
                $totalPrice = $unitPrice * $quantity;
                $total += $totalPrice;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $totalPrice,
                ]);
            }

            $order->update(['total_amount' => $total]);
        }
    }
}
