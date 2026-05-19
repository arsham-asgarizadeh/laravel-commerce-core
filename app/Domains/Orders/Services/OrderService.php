<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\DTOs\OrderDTO;
use App\Domains\Orders\DTOs\OrderItemDTO;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Events\OrderPlaced;
use App\Domains\Orders\Models\Order;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class OrderService
{
    public function createOrder(OrderDTO $dto): Order
    {
        $order = DB::transaction(function () use ($dto): Order {
            $totalAmount = array_reduce(
                $dto->items,
                fn (float $carry, OrderItemDTO $item) => $carry + ($item->unitPrice * $item->quantity),
                0.0
            );

            $order = Order::create([
                'user_id' => $dto->userId,
                'status' => 'pending',
                'total_amount' => $totalAmount,
                'currency' => $dto->currency,
                'notes' => $dto->notes,
            ]);

            foreach ($dto->items as $item) {
                $order->items()->create([
                    'product_id' => $item->productId,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unitPrice,
                    'total_price' => $item->unitPrice * $item->quantity,
                ]);
            }

            return $order;
        });

        event(new OrderPlaced($order));

        return $order->load('items.product');
    }

    public function updateStatus(Order $order, OrderStatus $newStatus): Order
    {
        if (! $order->status->canTransitionTo($newStatus)) {
            throw new UnprocessableEntityHttpException(
                "Cannot transition from '{$order->status->value}' to '{$newStatus->value}'."
            );
        }

        $order->update(['status' => $newStatus->value]);

        return $order->fresh();
    }
}
