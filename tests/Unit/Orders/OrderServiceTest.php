<?php

use App\Domains\Inventory\Models\InventoryItem;
use App\Domains\Inventory\Models\Product;
use App\Domains\Orders\DTOs\OrderDTO;
use App\Domains\Orders\Events\OrderPlaced;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\OrderService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates an order and items within a transaction', function () {
    Queue::fake();

    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 50.00]);
    InventoryItem::create(['product_id' => $product->id, 'quantity_available' => 10]);

    $dto = OrderDTO::fromArray([
        'user_id' => $user->id,
        'currency' => 'USD',
        'notes' => null,
        'items' => [
            ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 50.00],
        ],
    ]);

    $order = app(OrderService::class)->createOrder($dto);

    expect($order)->toBeInstanceOf(Order::class)
        ->and($order->user_id)->toBe($user->id)
        ->and($order->items)->toHaveCount(1)
        ->and((float) $order->total_amount)->toBe(100.0);

    $this->assertDatabaseHas('orders', ['id' => $order->id]);
    $this->assertDatabaseHas('order_items', ['order_id' => $order->id]);
});

it('fires the OrderPlaced event after order creation', function () {
    Event::fake([OrderPlaced::class]);

    $user = User::factory()->create();
    $product = Product::factory()->create();

    $dto = OrderDTO::fromArray([
        'user_id' => $user->id,
        'currency' => 'USD',
        'notes' => null,
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 25.00],
        ],
    ]);

    app(OrderService::class)->createOrder($dto);

    Event::assertDispatched(OrderPlaced::class);
});
