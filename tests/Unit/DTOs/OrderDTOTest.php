<?php

use App\Domains\Orders\DTOs\OrderDTO;
use App\Domains\Orders\DTOs\OrderItemDTO;

it('constructs an OrderDTO from an array correctly', function () {
    $dto = OrderDTO::fromArray([
        'user_id' => 1,
        'currency' => 'EUR',
        'notes' => 'rush order',
        'items' => [
            ['product_id' => 5, 'quantity' => 3, 'unit_price' => 19.99],
        ],
    ]);

    expect($dto->userId)->toBe(1)
        ->and($dto->currency)->toBe('EUR')
        ->and($dto->notes)->toBe('rush order')
        ->and($dto->items)->toHaveCount(1)
        ->and($dto->items[0])->toBeInstanceOf(OrderItemDTO::class);
});

it('defaults currency to USD when not provided', function () {
    $dto = OrderDTO::fromArray([
        'user_id' => 1,
        'items' => [
            ['product_id' => 1, 'quantity' => 1, 'unit_price' => 10.00],
        ],
    ]);

    expect($dto->currency)->toBe('USD')
        ->and($dto->notes)->toBeNull();
});

it('creates nested OrderItemDTO objects from the items array', function () {
    $dto = OrderDTO::fromArray([
        'user_id' => 1,
        'items' => [
            ['product_id' => 10, 'quantity' => 2, 'unit_price' => 5.50],
            ['product_id' => 11, 'quantity' => 1, 'unit_price' => 20.00],
        ],
    ]);

    expect($dto->items[0]->productId)->toBe(10)
        ->and($dto->items[0]->quantity)->toBe(2)
        ->and($dto->items[0]->unitPrice)->toBe(5.5)
        ->and($dto->items[1]->productId)->toBe(11);
});

it('serializes to array via toArray', function () {
    $dto = OrderItemDTO::fromArray(['product_id' => 3, 'quantity' => 1, 'unit_price' => 9.99]);
    $array = $dto->toArray();

    expect($array)->toHaveKeys(['productId', 'quantity', 'unitPrice']);
});
