<?php

use App\Domains\Orders\Enums\OrderStatus;

it('has the correct values', function () {
    expect(OrderStatus::PENDING->value)->toBe('pending')
        ->and(OrderStatus::PROCESSING->value)->toBe('processing')
        ->and(OrderStatus::COMPLETED->value)->toBe('completed')
        ->and(OrderStatus::CANCELLED->value)->toBe('cancelled');
});

it('returns a human-readable label', function () {
    expect(OrderStatus::PENDING->label())->toBe('Pending')
        ->and(OrderStatus::PROCESSING->label())->toBe('Processing')
        ->and(OrderStatus::COMPLETED->label())->toBe('Completed')
        ->and(OrderStatus::CANCELLED->label())->toBe('Cancelled');
});

it('returns all values as an array', function () {
    $values = OrderStatus::values();

    expect($values)->toBe(['pending', 'processing', 'completed', 'cancelled']);
});

it('returns options for API responses', function () {
    $options = OrderStatus::options();

    expect($options)->toHaveCount(4)
        ->and($options[0])->toHaveKeys(['value', 'label']);
});
