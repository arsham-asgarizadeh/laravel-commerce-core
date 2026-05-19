<?php

use App\Domains\ERP\Jobs\SendOrderToErpJob;
use App\Domains\Inventory\Jobs\ReserveInventoryJob;
use App\Domains\Inventory\Models\InventoryItem;
use App\Domains\Inventory\Models\Product;
use App\Domains\Notifications\Jobs\SendWebhookJob;
use App\Domains\Orders\Events\OrderPlaced;
use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Jobs\ProcessPaymentJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

function createProduct(array $attributes = []): Product
{
    $product = Product::factory()->create($attributes);
    InventoryItem::create([
        'product_id' => $product->id,
        'quantity_available' => 100,
        'quantity_reserved' => 0,
    ]);

    return $product;
}

it('creates an order successfully', function () {
    $user = actingAsUser();
    $product = createProduct();

    $this->postJson('/api/v1/orders', [
        'items' => [
            ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 49.99],
        ],
    ])->assertCreated()
        ->assertJsonStructure([
            'data' => ['id', 'status', 'status_label', 'total_amount', 'currency', 'items'],
        ]);

    $this->assertDatabaseHas('orders', ['user_id' => $user->id]);
    $this->assertDatabaseHas('order_items', ['product_id' => $product->id, 'quantity' => 2]);
});

it('requires authentication', function () {
    $this->postJson('/api/v1/orders', [])->assertUnauthorized();
});

it('validates that items are required', function () {
    actingAsUser();

    $this->postJson('/api/v1/orders', [])->assertUnprocessable()
        ->assertJsonValidationErrors('items');
});

it('validates that product exists', function () {
    actingAsUser();

    $this->postJson('/api/v1/orders', [
        'items' => [['product_id' => 9999, 'quantity' => 1, 'unit_price' => 10.00]],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('items.0.product_id');
});

it('validates minimum quantity', function () {
    actingAsUser();
    $product = Product::factory()->create();

    $this->postJson('/api/v1/orders', [
        'items' => [['product_id' => $product->id, 'quantity' => 0, 'unit_price' => 10.00]],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('items.0.quantity');
});

it('dispatches OrderPlaced event when order is created', function () {
    Event::fake();
    actingAsUser();
    $product = createProduct();

    $this->postJson('/api/v1/orders', [
        'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10.00]],
    ])->assertCreated();

    Event::assertDispatched(OrderPlaced::class, function (OrderPlaced $event) {
        return $event->order instanceof Order;
    });
});

it('dispatches all downstream jobs via the listener', function () {
    Queue::fake();
    actingAsUser();
    $product = createProduct();

    $this->postJson('/api/v1/orders', [
        'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10.00]],
    ])->assertCreated();

    Queue::assertPushedOn('inventory', ReserveInventoryJob::class);
    Queue::assertPushedOn('payments', ProcessPaymentJob::class);
    Queue::assertPushedOn('erp', SendOrderToErpJob::class);
    Queue::assertPushedOn('webhooks', SendWebhookJob::class);
});
